<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_a11y508;

use local_a11y508\checks\check_interface;

defined('MOODLE_INTERNAL') || die();

/**
 * 508 compliance check engine.
 *
 * Collects the course's checkable content, runs every registered check
 * over it, computes the compliance score, and persists the run and its
 * issues so the course report and the site-wide report can be rendered
 * from stored results.
 *
 * Scoring model:
 * - Every (content item x automated check) pair is one check. The score is
 *   the percentage of checks that found nothing wrong.
 * - Manual-review items (captions, document tagging) are listed but do not
 *   affect the score; they are a review backlog, not verdicts.
 * - A course is compliant when its score is at or above the configured
 *   threshold and (when critical issues block compliance is enabled) it has
 *   no critical issues.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checker {

    /** @var array Check classes implementing check_interface, run in order. */
    const CHECK_CLASSES = [
        \local_a11y508\checks\image_alt::class,
        \local_a11y508\checks\heading_structure::class,
        \local_a11y508\checks\link_text::class,
        \local_a11y508\checks\iframe_title::class,
        \local_a11y508\checks\table_headers::class,
        \local_a11y508\checks\media_captions::class,
    ];

    /** @var array Severity sort order used when displaying issues. */
    const SEVERITY_RANK = ['critical' => 0, 'major' => 1, 'minor' => 2, 'manual' => 3];

    /**
     * Return the code-level defaults from config.php.
     *
     * @return array
     */
    public static function defaults(): array {
        static $defaults = null;
        if ($defaults === null) {
            require_once(__DIR__ . '/../config.php');
            $defaults = $GLOBALS['LOCAL_A11Y508_DEFAULTS'] ?? [];
        }
        return $defaults;
    }

    /**
     * Run the full 508 compliance check on a course and store the results.
     *
     * @param int $courseid The course to check.
     * @param int $userid The user running the check.
     * @return int The id of the stored run.
     */
    public static function run_course_check(int $courseid, int $userid): int {
        global $DB;

        $defaults = self::defaults();
        $issues = [];
        $totalchecks = 0;

        // 1. HTML content items: section summaries and page resources.
        foreach (self::get_html_items($courseid) as $item) {
            foreach (self::CHECK_CLASSES as $checkclass) {
                $totalchecks++;
                $found = $checkclass::analyze_html($item['content']);
                foreach ($found as $issue) {
                    $issues[] = self::build_issue($checkclass, $issue, $item);
                }
            }
        }

        // 2. Manual review inventory: document and media file resources.
        foreach (self::get_file_inventory_items($courseid) as $fileissue) {
            $issues[] = $fileissue;
        }

        // 3. Score and compliance status.
        $counts = ['critical' => 0, 'major' => 0, 'minor' => 0, 'manual' => 0];
        foreach ($issues as $issue) {
            $counts[$issue['severity']] = ($counts[$issue['severity']] ?? 0) + 1;
        }
        $failed = count($issues) - $counts['manual'];
        $score = $totalchecks > 0
            ? (int) round(100 * ($totalchecks - $failed) / $totalchecks)
            : 100;
        $score = max(0, min(100, $score));

        $threshold = self::get_setting('threshold', $defaults['threshold'] ?? 90);
        $criticalblocks = (int) self::get_setting('criticalblocks', $defaults['criticalblocks'] ?? 1);
        $compliant = ($score >= (int) $threshold)
            && ($criticalblocks ? $counts['critical'] === 0 : true);
        $status = $compliant ? 'compliant' : 'noncompliant';

        // 4. Persist the run and its issues.
        $runid = $DB->insert_record('local_a11y508_runs', (object) [
            'courseid' => $courseid,
            'userid' => $userid,
            'timemodified' => time(),
            'score' => $score,
            'status' => $status,
            'totalchecks' => $totalchecks,
            'criticalcount' => $counts['critical'],
            'majorcount' => $counts['major'],
            'minorcount' => $counts['minor'],
            'manualcount' => $counts['manual'],
        ]);

        foreach ($issues as $issue) {
            $DB->insert_record('local_a11y508_issues', (object) [
                'runid' => $runid,
                'courseid' => $courseid,
                'checkcode' => $issue['checkcode'],
                'severity' => $issue['severity'],
                'wcag' => $issue['wcag'],
                'itemtype' => $issue['itemtype'],
                'itemid' => $issue['itemid'],
                'itemname' => $issue['itemname'],
                'itemurl' => $issue['itemurl'],
                'description' => $issue['description'],
                'remediation' => $issue['remediation'],
            ]);
        }

        return $runid;
    }

    /**
     * Run the check on every course (excluding the front page) within a
     * time budget, one course at a time.
     *
     * @param int $userid The user running the checks.
     * @param int $budgetseconds Maximum seconds to spend; 0 uses the default.
     * @return array With 'processed' and 'remaining' course counts.
     */
    public static function run_all_courses(int $userid, int $budgetseconds = 0): array {
        global $DB;

        $defaults = self::defaults();
        $budget = $budgetseconds > 0 ? $budgetseconds : (int) ($defaults['run_budget_seconds'] ?? 120);
        $start = microtime(true);

        $courseids = $DB->get_fieldset_sql('SELECT id FROM {course} WHERE id <> :siteid ORDER BY id', ['siteid' => SITEID]);
        $processed = 0;
        $remaining = 0;
        foreach ($courseids as $courseid) {
            if ((microtime(true) - $start) > $budget) {
                $remaining = count($courseids) - $processed;
                break;
            }
            self::run_course_check((int) $courseid, $userid);
            $processed++;
        }

        return ['processed' => $processed, 'remaining' => $remaining];
    }

    /**
     * Get the most recent stored run for a course.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function get_latest_run(int $courseid): ?\stdClass {
        global $DB;

        // Use limitnum rather than LIMIT so the query works on every DB
        // driver Moodle supports (MSSQL and Oracle have no LIMIT clause).
        $runs = $DB->get_records('local_a11y508_runs', ['courseid' => $courseid], 'id DESC', '*', 0, 1);
        $run = reset($runs);
        return $run ?: null;
    }

    /**
     * Get the stored issues for a run, ordered by severity.
     *
     * @param int $runid
     * @return array
     */
    public static function get_issues(int $runid): array {
        global $DB;

        $issues = $DB->get_records('local_a11y508_issues', ['runid' => $runid], 'id');
        usort($issues, function ($a, $b) {
            return (self::SEVERITY_RANK[$a->severity] ?? 9)
                <=> (self::SEVERITY_RANK[$b->severity] ?? 9);
        });
        return $issues;
    }

    /**
     * Get every course (excluding the front page) with its latest run.
     *
     * @return array Rows with courseid, coursename, courseurl, reporturl and run.
     */
    public static function get_latest_runs(): array {
        global $DB;

        // Most recent run per course.
        $sql = "SELECT r.*
                  FROM {local_a11y508_runs} r
                  JOIN (SELECT courseid, MAX(id) AS maxid
                          FROM {local_a11y508_runs}
                      GROUP BY courseid) t
                    ON t.maxid = r.id";
        // get_records_sql() keys rows by the first column (the run id), so
        // re-key by course id before looking runs up per course.
        $runs = [];
        foreach ($DB->get_records_sql($sql) as $run) {
            $runs[$run->courseid] = $run;
        }

        $courses = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname ASC');

        $result = [];
        foreach ($courses as $course) {
            $result[] = (object) [
                'courseid' => $course->id,
                'coursename' => $course->fullname,
                'courseurl' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'reporturl' => (new \moodle_url('/local/a11y508/check.php', ['id' => $course->id]))->out(false),
                'run' => $runs[$course->id] ?? null,
            ];
        }
        return $result;
    }

    /**
     * Summarise site-wide compliance across all courses.
     *
     * @return array Totals used by the site report.
     */
    public static function get_site_summary(): array {
        $rows = self::get_latest_runs();

        $summary = [
            'totalcourses' => count($rows),
            'withruns' => 0,
            'compliant' => 0,
            'noncompliant' => 0,
            'noreport' => 0,
            'avgscore' => 0,
        ];
        $scores = [];
        foreach ($rows as $row) {
            if ($row->run) {
                $summary['withruns']++;
                $scores[] = $row->run->score;
                if ($row->run->status === 'compliant') {
                    $summary['compliant']++;
                } else {
                    $summary['noncompliant']++;
                }
            } else {
                $summary['noreport']++;
            }
        }
        $summary['avgscore'] = $scores
            ? (int) round(array_sum($scores) / count($scores))
            : 0;
        return $summary;
    }

    /**
     * Collect the HTML content items to check: section summaries (labels)
     * and page resources, both stored in HTML format.
     *
     * @param int $courseid
     * @return array
     */
    protected static function get_html_items(int $courseid): array {
        global $DB;

        $items = [];

        // Section summaries.
        $sections = $DB->get_records_select(
            'course_sections',
            "course = :course AND summaryformat = :format AND summary <> ''",
            ['course' => $courseid, 'format' => FORMAT_HTML]
        );
        foreach ($sections as $section) {
            $name = !empty($section->name)
                ? $section->name
                : get_string('sectionfallback', 'local_a11y508', $section->section);
            $items[] = [
                'itemtype' => 'section',
                'itemid' => $section->id,
                'itemname' => $name,
                'itemurl' => (new \moodle_url('/course/editsection.php', ['id' => $section->id]))->out(false),
                'content' => $section->summary,
            ];
        }

        // Page resources.
        $sql = "SELECT p.id, p.name, p.content, cm.id AS cmid
                  FROM {page} p
                  JOIN {course_modules} cm ON cm.instance = p.id
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = 'page'
                   AND cm.course = :courseid
                   AND cm.deletioninprogress = 0
                   AND p.contentformat = :format
                   AND p.content <> ''";
        $pages = $DB->get_records_sql($sql, ['courseid' => $courseid, 'format' => FORMAT_HTML]);
        foreach ($pages as $page) {
            $items[] = [
                'itemtype' => 'page',
                'itemid' => $page->cmid,
                'itemname' => $page->name,
                'itemurl' => (new \moodle_url('/course/mod.php', ['update' => $page->cmid]))->out(false),
                'content' => $page->content,
            ];
        }

        return $items;
    }

    /**
     * Collect manual-review inventory items: document and media file
     * resources in the course.
     *
     * Note: this assumes mod/file resources keep their files in the files
     * table under the course module context. Verify against a live site;
     * if storage differs, adjust the query (the check degrades gracefully
     * to "no items" rather than failing).
     *
     * @param int $courseid
     * @return array
     */
    protected static function get_file_inventory_items(int $courseid): array {
        global $DB;

        $defaults = self::defaults();
        $docexts = $defaults['document_extensions'] ?? [];
        $mediaexts = $defaults['media_extensions'] ?? [];
        $issues = [];

        // The File resource is mod_resource; its files live in the module
        // context, component mod_resource, filearea content. Directory
        // entries have filename '.' and are skipped.
        $sql = "SELECT f.id, f.filename, cm.id AS cmid
                  FROM {files} f
                  JOIN {context} cx ON cx.id = f.contextid AND cx.contextlevel = :ctxlevel
                  JOIN {course_modules} cm ON cm.id = cx.instanceid
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = 'resource'
                   AND cm.course = :courseid
                   AND cm.deletioninprogress = 0
                   AND f.component = 'mod_resource'
                   AND f.filearea = 'content'
                   AND f.filename <> '.'";
        $records = $DB->get_records_sql($sql, ['courseid' => $courseid, 'ctxlevel' => CONTEXT_MODULE]);

        foreach ($records as $record) {
            $ext = strtolower(pathinfo($record->filename, PATHINFO_EXTENSION));
            if (in_array($ext, $docexts, true)) {
                $checkcode = 'document_files';
                $wcag = '1.1.1';
            } else if (in_array($ext, $mediaexts, true)) {
                $checkcode = 'media_captions';
                $wcag = '1.2.2';
            } else {
                continue;
            }
            $issues[] = [
                'checkcode' => $checkcode,
                'wcag' => $wcag,
                'severity' => 'manual',
                'itemtype' => 'file',
                'itemid' => $record->cmid,
                'itemname' => $record->filename,
                'itemurl' => (new \moodle_url('/course/mod.php', ['update' => $record->cmid]))->out(false),
                'description' => get_string('issue_' . $checkcode, 'local_a11y508',
                    (object) ['detail' => $record->filename]),
                'remediation' => get_string('remediation_' . $checkcode, 'local_a11y508'),
            ];
        }

        return $issues;
    }

    /**
     * Build a stored-issue array from a check finding and its content item.
     *
     * @param string $checkclass The check class name.
     * @param array $found The finding returned by the check.
     * @param array $item The content item the finding was found in.
     * @return array
     */
    protected static function build_issue(string $checkclass, array $found, array $item): array {
        return [
            'checkcode' => $checkclass::get_code(),
            'wcag' => $checkclass::get_wcag(),
            'severity' => $checkclass::get_severity(),
            'itemtype' => $item['itemtype'],
            'itemid' => $item['itemid'],
            'itemname' => $item['itemname'],
            'itemurl' => $item['itemurl'],
            'description' => get_string('issue_' . $checkclass::get_code(), 'local_a11y508',
                (object) ['detail' => $found['detail'] ?? '']),
            'remediation' => get_string('remediation_' . $checkclass::get_code(), 'local_a11y508'),
        ];
    }

    /**
     * Read a site setting, falling back to the config.php default.
     *
     * @param string $setting The setting name (without the plugin prefix).
     * @param mixed $default The fallback value.
     * @return mixed
     */
    protected static function get_setting(string $setting, $default) {
        $value = get_config('local_a11y508', $setting);
        if ($value === false || $value === '') {
            return $default;
        }
        return $value;
    }
}
