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

defined('MOODLE_INTERNAL') || die();

/**
 * 508 compliance check engine.
 *
 * Collects the course's content (content_collector), runs every check over
 * it, computes the score, and stores the run, per-check statistics and
 * issues so the course and site reports render from stored results.
 *
 * Scoring model (a true percentage):
 * - An opportunity is one element a check evaluated and that could have
 *   failed: one image for the alt-text check, one link for the link-text
 *   check, one data table for the table-header check, and so on.
 * - score = floor(100 x (opportunities - failures) / opportunities).
 *   Rounding down means a course with any failure never shows 100.
 *   A course with nothing to evaluate scores 100.
 * - Manual-review items (captions, document tagging, packaged content)
 *   are listed but never enter the score: they need a person's verdict.
 * - Compliant = score >= threshold AND (if critical issues block
 *   compliance) zero critical issues.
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

    /** @var array Manual-only checks raised by the file and package inventory. */
    const MANUAL_CHECKS = [
        'media_captions' => ['wcag' => '1.2.2'],
        'document_files' => ['wcag' => '1.1.1'],
        'packaged_content' => ['wcag' => '4.1.2'],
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
     * Compute a score from opportunities and failures.
     *
     * @param int $opportunities
     * @param int $failures
     * @return int 0-100
     */
    public static function compute_score(int $opportunities, int $failures): int {
        if ($opportunities <= 0) {
            return 100;
        }
        $failures = min($failures, $opportunities);
        return (int) floor(100 * ($opportunities - $failures) / $opportunities);
    }

    /**
     * Run the full 508 compliance check on a course and store the results.
     *
     * @param int $courseid The course to check.
     * @param int $userid The user running the check (0 for the system).
     * @return int The id of the stored run.
     */
    public static function run_course_check(int $courseid, int $userid): int {
        global $DB;

        $defaults = self::defaults();
        $collector = new content_collector($courseid);
        $items = $collector->get_html_items();

        $issues = [];
        $stats = [];
        foreach (self::CHECK_CLASSES as $checkclass) {
            $stats[$checkclass::get_code()] = ['opportunities' => 0, 'failures' => 0];
        }

        // 1. Automated checks over every HTML item; parse each item once.
        foreach ($items as $item) {
            $xpath = checks\abstract_check::xpath_for($item['content']);
            if ($xpath === null) {
                continue;
            }
            foreach (self::CHECK_CLASSES as $checkclass) {
                $result = $checkclass::analyze($xpath);
                $code = $checkclass::get_code();
                $stats[$code]['opportunities'] += (int) $result['opportunities'];
                $stats[$code]['failures'] += count($result['issues']);
                foreach ($result['issues'] as $found) {
                    $issues[] = self::build_issue($code, $checkclass::get_wcag(),
                        $checkclass::get_severity(), $found['detail'] ?? '', $item);
                }
            }
        }

        // 2. Manual review inventory: files and packaged content.
        $manual = $collector->get_manual_items(
            $defaults['document_extensions'] ?? [],
            $defaults['media_extensions'] ?? [],
            $defaults['excluded_file_components'] ?? [],
            $defaults['learner_file_areas'] ?? [],
            $defaults['author_checked_file_components'] ?? []
        );
        foreach ($manual as $m) {
            $stats[$m['checkcode']] = $stats[$m['checkcode']] ?? ['opportunities' => 0, 'failures' => 0];
            $stats[$m['checkcode']]['opportunities']++;
            $stats[$m['checkcode']]['failures']++;
            $issues[] = self::build_issue($m['checkcode'], $m['wcag'], 'manual', $m['detail'], $m);
        }

        // 3. Score: automated checks only.
        $counts = ['critical' => 0, 'major' => 0, 'minor' => 0, 'manual' => 0];
        foreach ($issues as $issue) {
            $counts[$issue['severity']]++;
        }
        $opportunities = 0;
        $failures = 0;
        foreach (self::CHECK_CLASSES as $checkclass) {
            if ($checkclass::is_automated()) {
                $opportunities += $stats[$checkclass::get_code()]['opportunities'];
                $failures += $stats[$checkclass::get_code()]['failures'];
            }
        }
        $score = self::compute_score($opportunities, $failures);

        $threshold = (int) self::get_setting('threshold', $defaults['threshold'] ?? 90);
        $criticalblocks = (int) self::get_setting('criticalblocks', $defaults['criticalblocks'] ?? 1);
        $compliant = ($score >= $threshold) && (!$criticalblocks || $counts['critical'] === 0);

        // 4. Persist.
        $transaction = $DB->start_delegated_transaction();
        $runid = $DB->insert_record('local_a11y508_runs', (object) [
            'courseid' => $courseid,
            'userid' => $userid,
            'timemodified' => time(),
            'score' => $score,
            'status' => $compliant ? 'compliant' : 'noncompliant',
            'itemcount' => count($items),
            'totalchecks' => $opportunities,
            'failedchecks' => $failures,
            'criticalcount' => $counts['critical'],
            'majorcount' => $counts['major'],
            'minorcount' => $counts['minor'],
            'manualcount' => $counts['manual'],
        ]);
        $statrows = [];
        foreach ($stats as $code => $s) {
            $statrows[] = (object) [
                'runid' => $runid,
                'checkcode' => $code,
                'opportunities' => $s['opportunities'],
                'failures' => $s['failures'],
            ];
        }
        $DB->insert_records('local_a11y508_checkstats', $statrows);
        $issuerows = [];
        foreach ($issues as $issue) {
            $issuerows[] = (object) (['runid' => $runid, 'courseid' => $courseid] + $issue);
        }
        if ($issuerows) {
            $DB->insert_records('local_a11y508_issues', $issuerows);
        }
        $transaction->allow_commit();

        return $runid;
    }

    /**
     * Build a stored-issue array.
     *
     * @param string $code
     * @param string $wcag
     * @param string $severity
     * @param string $detail
     * @param array $item Content item (itemtype, itemid, itemname, itemurl).
     * @return array
     */
    protected static function build_issue(string $code, string $wcag, string $severity,
            string $detail, array $item): array {
        return [
            'checkcode' => $code,
            'wcag' => $wcag,
            'severity' => $severity,
            'itemtype' => $item['itemtype'],
            'itemid' => (int) $item['itemid'],
            'itemname' => \core_text::substr((string) $item['itemname'], 0, 255),
            'itemurl' => $item['itemurl'],
            'description' => get_string('issue_' . $code, 'local_a11y508',
                (object) ['detail' => \core_text::substr($detail, 0, 500)]),
            'remediation' => get_string('remediation_' . $code, 'local_a11y508'),
        ];
    }

    /**
     * Queue a background (adhoc task) check for each course.
     *
     * @param int[] $courseids
     * @param int $userid User who requested the checks.
     * @return int Number of courses queued.
     */
    public static function queue_course_checks(array $courseids, int $userid): int {
        $queued = 0;
        foreach ($courseids as $courseid) {
            $task = new task\run_course_check();
            $task->set_custom_data(['courseid' => (int) $courseid, 'userid' => $userid]);
            // Deduplicate: a course already queued is not queued twice.
            \core\task\manager::queue_adhoc_task($task, true);
            $queued++;
        }
        return $queued;
    }

    /**
     * Ids of every course except the site front page.
     *
     * @return int[]
     */
    public static function all_course_ids(): array {
        global $DB;
        return array_map('intval', $DB->get_fieldset_select('course', 'id', 'id <> :siteid',
            ['siteid' => SITEID]));
    }

    /**
     * Get the most recent stored run for a course.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function get_latest_run(int $courseid): ?\stdClass {
        global $DB;
        // limitnum rather than LIMIT so this works on every supported database.
        $runs = $DB->get_records('local_a11y508_runs', ['courseid' => $courseid], 'id DESC', '*', 0, 1);
        $run = reset($runs);
        return $run ?: null;
    }

    /**
     * Per-check statistics for a run keyed by check code.
     *
     * @param int $runid
     * @return array
     */
    public static function get_check_stats(int $runid): array {
        global $DB;
        $result = [];
        foreach ($DB->get_records('local_a11y508_checkstats', ['runid' => $runid]) as $row) {
            $result[$row->checkcode] = $row;
        }
        return $result;
    }

    /**
     * Get the stored issues for a run, ordered by severity then item.
     *
     * @param int $runid
     * @return array
     */
    public static function get_issues(int $runid): array {
        global $DB;
        $issues = array_values($DB->get_records('local_a11y508_issues', ['runid' => $runid], 'id'));
        usort($issues, function ($a, $b) {
            return [self::SEVERITY_RANK[$a->severity] ?? 9, $a->id]
                <=> [self::SEVERITY_RANK[$b->severity] ?? 9, $b->id];
        });
        return $issues;
    }

    /**
     * Latest run for every course, keyed by course id.
     *
     * @return array
     */
    public static function get_latest_runs_by_course(): array {
        global $DB;
        $sql = "SELECT r.*
                  FROM {local_a11y508_runs} r
                  JOIN (SELECT courseid, MAX(id) AS maxid
                          FROM {local_a11y508_runs}
                      GROUP BY courseid) t ON t.maxid = r.id";
        // get_records_sql() keys rows by the first column (run id); re-key by course.
        $runs = [];
        foreach ($DB->get_records_sql($sql) as $run) {
            $runs[$run->courseid] = $run;
        }
        return $runs;
    }

    /**
     * Latest notification for every course, keyed by course id.
     *
     * @return array
     */
    public static function get_latest_notices_by_course(): array {
        global $DB;
        $sql = "SELECT n.*
                  FROM {local_a11y508_notices} n
                  JOIN (SELECT courseid, MAX(id) AS maxid
                          FROM {local_a11y508_notices}
                      GROUP BY courseid) t ON t.maxid = n.id";
        $notices = [];
        foreach ($DB->get_records_sql($sql) as $notice) {
            $notices[$notice->courseid] = $notice;
        }
        return $notices;
    }

    /**
     * Whether a stored run has any issue that needs fixing.
     *
     * @param \stdClass|null $run
     * @return bool
     */
    public static function run_has_issues(?\stdClass $run): bool {
        return $run && ($run->criticalcount + $run->majorcount + $run->minorcount) > 0;
    }

    /**
     * Summarise site-wide compliance across all courses.
     *
     * @return array
     */
    public static function get_site_summary(): array {
        $courseids = self::all_course_ids();
        $runs = self::get_latest_runs_by_course();
        $summary = [
            'totalcourses' => count($courseids),
            'withruns' => 0,
            'withissues' => 0,
            'compliant' => 0,
            'noncompliant' => 0,
            'noreport' => 0,
            'avgscore' => 0,
        ];
        $scores = [];
        foreach ($courseids as $courseid) {
            $run = $runs[$courseid] ?? null;
            if (!$run) {
                $summary['noreport']++;
                continue;
            }
            $summary['withruns']++;
            $scores[] = (int) $run->score;
            $summary[$run->status === 'compliant' ? 'compliant' : 'noncompliant']++;
            if (self::run_has_issues($run)) {
                $summary['withissues']++;
            }
        }
        $summary['avgscore'] = $scores ? (int) floor(array_sum($scores) / count($scores)) : 0;
        return $summary;
    }

    /**
     * Read a site setting, falling back to the config.php default.
     *
     * @param string $setting The setting name (without the plugin prefix).
     * @param mixed $default The fallback value.
     * @return mixed
     */
    public static function get_setting(string $setting, $default) {
        $value = get_config('local_a11y508', $setting);
        if ($value === false || $value === '') {
            return $default;
        }
        return $value;
    }
}
