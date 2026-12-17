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
 * Collects every piece of checkable content in a course.
 *
 * Two kinds of output:
 * - HTML items: rich text the automated checks analyse (course summary,
 *   section summaries, every activity's description, and the body content
 *   of Page, Book, Lesson, Wiki, Glossary, Forum, Assignment and Quiz
 *   questions, plus HTML blocks on the course page).
 * - Manual-review items: content whose accessibility cannot be verified
 *   from markup (document and media files anywhere in the course, and
 *   packaged or external content: SCORM, H5P, IMS content, external tools).
 *
 * Curriculum content only. Learner-generated content is excluded:
 * - forum posts, glossary entries and wiki pages are checked only when a
 *   course staff member wrote them (see is_staff());
 * - individual and group wikis are learner workspaces and are skipped;
 * - assignment submissions and feedback, database entries, workshop
 *   submissions, lesson essay answers and quiz responses are never read;
 * - files are skipped in learner areas, and in forum, glossary and wiki
 *   areas unless a staff member uploaded them.
 *
 * Each item carries a link to the place where it is edited, so the report
 * can send the user straight to the thing that needs fixing.
 *
 * Portability: every query uses Moodle's DML layer with named parameters
 * and no vendor SQL, and text (CLOB) columns are never compared in SQL,
 * so the collector runs on every database Moodle supports (MySQL, MariaDB,
 * PostgreSQL, MS SQL Server, Oracle where still supported). Empty-content
 * filtering is done in PHP for the same reason.
 *
 * Activities whose module is not installed on a site are skipped: the
 * course's modinfo only lists installed module types.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_collector {

    /** @var \stdClass The course. */
    protected $course;

    /** @var \course_modinfo Course module information. */
    protected $modinfo;

    /** @var array Collected HTML items. */
    protected $items = [];

    /** @var string[] Capabilities that make an author course staff. */
    protected $staffcaps;

    /** @var array userid => bool cache for is_staff(). */
    protected $staffcache = [];

    /**
     * Constructor.
     *
     * @param int $courseid
     */
    public function __construct(int $courseid) {
        $this->course = get_course($courseid);
        $this->modinfo = get_fast_modinfo($this->course);
        $this->staffcaps = checker::defaults()['staff_capabilities']
            ?? ['moodle/course:manageactivities', 'moodle/grade:viewall'];
    }

    /**
     * Whether a user is course staff (wrote curriculum, not learner work).
     *
     * A user who no longer holds a staff role in the course is treated as
     * a learner, so content written by a departed teacher is not checked.
     *
     * @param int $userid
     * @return bool
     */
    public function is_staff(int $userid): bool {
        if ($userid <= 0) {
            return false;
        }
        if (!isset($this->staffcache[$userid])) {
            $context = \context_course::instance($this->course->id);
            $this->staffcache[$userid] = has_any_capability($this->staffcaps, $context, $userid);
        }
        return $this->staffcache[$userid];
    }

    /**
     * Collect every HTML item in the course.
     *
     * @return array Items: itemtype, itemid, itemname, itemurl, content.
     */
    public function get_html_items(): array {
        $this->items = [];
        $this->collect_course_summary();
        $this->collect_sections();
        $this->collect_module_intros();
        $this->collect_pages();
        $this->collect_books();
        $this->collect_lessons();
        $this->collect_wikis();
        $this->collect_glossaries();
        $this->collect_forums();
        $this->collect_assignments();
        $this->collect_quiz_questions();
        $this->collect_html_blocks();
        return $this->items;
    }

    /**
     * Convert stored rich text to HTML without running filters.
     *
     * Plain-text content returns an empty string: it cannot contain the
     * markup the checks evaluate.
     *
     * @param string|null $text
     * @param int|string|null $format
     * @return string
     */
    public static function to_html(?string $text, $format): string {
        $text = (string) $text;
        if (trim($text) === '') {
            return '';
        }
        switch ((int) $format) {
            case FORMAT_HTML:
                return $text;
            case FORMAT_MARKDOWN:
                return markdown_to_html($text);
            case FORMAT_MOODLE:
                return text_to_html($text, false, false, true);
            default:
                return '';
        }
    }

    /**
     * Add an HTML item when it has content.
     *
     * @param string $type Item type (matches an itemtype_* language string).
     * @param int $id Item id used for the stored issue.
     * @param string $name Display name.
     * @param \moodle_url $url Where the item is edited.
     * @param string|null $text Stored text.
     * @param int|string|null $format Stored text format.
     */
    protected function add(string $type, int $id, string $name, \moodle_url $url, ?string $text, $format): void {
        $html = self::to_html($text, $format);
        if ($html === '') {
            return;
        }
        $this->items[] = [
            'itemtype' => $type,
            'itemid' => $id,
            'itemname' => shorten_text(strip_tags($name), 120),
            'itemurl' => $url->out(false),
            'content' => $html,
        ];
    }

    /**
     * Build a display name "Activity name: part".
     *
     * @param \cm_info $cm
     * @param string $part
     * @return string
     */
    protected static function name(\cm_info $cm, string $part = ''): string {
        $name = $cm->get_formatted_name();
        return $part === '' ? $name : $name . ': ' . strip_tags($part);
    }

    /**
     * Instances of an installed module type keyed by instance id.
     *
     * @param string $modname
     * @return \cm_info[]
     */
    protected function instances(string $modname): array {
        return $this->modinfo->get_instances_of($modname);
    }

    /**
     * Load rows for the given instance ids of a module, or none.
     *
     * @param string $table
     * @param string $field Foreign key field holding the instance id.
     * @param array $ids
     * @param string $fields
     * @return array
     */
    protected static function rows_for(string $table, string $field, array $ids, string $fields = '*'): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        return $DB->get_records_select($table, "$field $insql", $params, 'id', $fields);
    }

    /**
     * Course summary.
     */
    protected function collect_course_summary(): void {
        $this->add('course', $this->course->id, format_string($this->course->fullname),
            new \moodle_url('/course/edit.php', ['id' => $this->course->id]),
            $this->course->summary, $this->course->summaryformat);
    }

    /**
     * Section summaries.
     */
    protected function collect_sections(): void {
        global $DB;
        $sections = $DB->get_records('course_sections', ['course' => $this->course->id], 'section',
            'id, section, name, summary, summaryformat');
        foreach ($sections as $section) {
            $name = ($section->name !== null && $section->name !== '')
                ? $section->name
                : get_string('sectionfallback', 'local_a11y508', $section->section);
            $this->add('section', $section->id, $name,
                new \moodle_url('/course/editsection.php', ['id' => $section->id]),
                $section->summary, $section->summaryformat);
        }
    }

    /**
     * The description (intro) of every activity and resource, including
     * Text and media areas (labels), whose whole content is the intro.
     */
    protected function collect_module_intros(): void {
        global $DB;
        $bymod = [];
        foreach ($this->modinfo->get_cms() as $cm) {
            $bymod[$cm->modname][$cm->instance] = $cm;
        }
        foreach ($bymod as $modname => $cms) {
            $columns = $DB->get_columns($modname);
            if (!isset($columns['intro'], $columns['introformat'])) {
                continue;
            }
            foreach (self::rows_for($modname, 'id', array_keys($cms), 'id, intro, introformat') as $row) {
                $cm = $cms[$row->id];
                $this->add('module', $cm->id, self::name($cm),
                    new \moodle_url('/course/modedit.php', ['update' => $cm->id]),
                    $row->intro, $row->introformat);
            }
        }
    }

    /**
     * Page resource content.
     */
    protected function collect_pages(): void {
        $cms = $this->instances('page');
        foreach (self::rows_for('page', 'id', array_keys($cms), 'id, content, contentformat') as $row) {
            $cm = $cms[$row->id];
            $this->add('page', $cm->id, self::name($cm),
                new \moodle_url('/course/modedit.php', ['update' => $cm->id]),
                $row->content, $row->contentformat);
        }
    }

    /**
     * Book chapters.
     */
    protected function collect_books(): void {
        $cms = $this->instances('book');
        $rows = self::rows_for('book_chapters', 'bookid', array_keys($cms),
            'id, bookid, title, content, contentformat');
        foreach ($rows as $row) {
            $cm = $cms[$row->bookid];
            $this->add('bookchapter', $row->id, self::name($cm, $row->title),
                new \moodle_url('/mod/book/edit.php', ['cmid' => $cm->id, 'id' => $row->id]),
                $row->content, $row->contentformat);
        }
    }

    /**
     * Lesson pages.
     */
    protected function collect_lessons(): void {
        $cms = $this->instances('lesson');
        $rows = self::rows_for('lesson_pages', 'lessonid', array_keys($cms),
            'id, lessonid, title, contents, contentsformat');
        foreach ($rows as $row) {
            $cm = $cms[$row->lessonid];
            $this->add('lessonpage', $row->id, self::name($cm, $row->title),
                new \moodle_url('/mod/lesson/editpage.php', ['id' => $cm->id, 'pageid' => $row->id, 'edit' => 1]),
                $row->contents, $row->contentsformat);
        }
    }

    /**
     * Wiki pages (the rendered page content) in collaborative, whole-class
     * wikis, last edited by staff. Individual and group subwikis are
     * learner workspaces and are skipped.
     */
    protected function collect_wikis(): void {
        global $DB;
        $cms = $this->instances('wiki');
        if (!$cms) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($cms), SQL_PARAMS_NAMED);
        $sql = "SELECT p.id, p.title, p.cachedcontent, p.userid, s.wikiid
                  FROM {wiki_pages} p
                  JOIN {wiki_subwikis} s ON s.id = p.subwikiid
                 WHERE s.wikiid $insql
                   AND s.userid = 0
                   AND s.groupid = 0";
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            if (!$this->is_staff((int) $row->userid)) {
                continue;
            }
            $cm = $cms[$row->wikiid];
            $this->add('wikipage', $row->id, self::name($cm, $row->title),
                new \moodle_url('/mod/wiki/edit.php', ['pageid' => $row->id]),
                $row->cachedcontent, FORMAT_HTML);
        }
    }

    /**
     * Glossary entries written by staff.
     */
    protected function collect_glossaries(): void {
        $cms = $this->instances('glossary');
        $rows = self::rows_for('glossary_entries', 'glossaryid', array_keys($cms),
            'id, glossaryid, userid, concept, definition, definitionformat');
        foreach ($rows as $row) {
            if (!$this->is_staff((int) $row->userid)) {
                continue;
            }
            $cm = $cms[$row->glossaryid];
            $this->add('glossaryentry', $row->id, self::name($cm, $row->concept),
                new \moodle_url('/mod/glossary/edit.php', ['cmid' => $cm->id, 'id' => $row->id]),
                $row->definition, $row->definitionformat);
        }
    }

    /**
     * Forum posts written by staff (announcements, discussion prompts and
     * staff replies). Learner posts are not checked.
     */
    protected function collect_forums(): void {
        global $DB;
        $cms = $this->instances('forum');
        if (!$cms) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($cms), SQL_PARAMS_NAMED);
        $sql = "SELECT p.id, p.userid, p.subject, p.message, p.messageformat, d.forum
                  FROM {forum_posts} p
                  JOIN {forum_discussions} d ON d.id = p.discussion
                 WHERE d.forum $insql";
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            if (!$this->is_staff((int) $row->userid)) {
                continue;
            }
            $cm = $cms[$row->forum];
            $this->add('forumpost', $row->id, self::name($cm, $row->subject),
                new \moodle_url('/mod/forum/post.php', ['edit' => $row->id]),
                $row->message, $row->messageformat);
        }
    }

    /**
     * Assignment activity instructions (the description is an intro).
     */
    protected function collect_assignments(): void {
        global $DB;
        $cms = $this->instances('assign');
        $columns = $cms ? $DB->get_columns('assign') : [];
        if (!isset($columns['activity'], $columns['activityformat'])) {
            return;
        }
        foreach (self::rows_for('assign', 'id', array_keys($cms), 'id, activity, activityformat') as $row) {
            $cm = $cms[$row->id];
            $this->add('module', $cm->id, self::name($cm, get_string('assigninstructions', 'local_a11y508')),
                new \moodle_url('/course/modedit.php', ['update' => $cm->id]),
                $row->activity, $row->activityformat);
        }
    }

    /**
     * Questions used in this course's quizzes: question text, general
     * feedback and answers/feedback.
     *
     * Uses the question_references model, present in Moodle 4.0 onwards and
     * unchanged by the shared question banks of Moodle 5.0+. Each slot uses
     * the version it pins, or the latest version when it follows "always
     * latest". Random-question slots (question_set_references) are not
     * expanded: the questions they draw from are in the bank, not the quiz.
     */
    protected function collect_quiz_questions(): void {
        global $DB;
        $cms = $this->instances('quiz');
        if (!$cms) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($cms), SQL_PARAMS_NAMED);
        $sql = "SELECT qs.id AS slotid, qs.quizid, q.id AS questionid, q.name,
                       q.questiontext, q.questiontextformat, q.generalfeedback, q.generalfeedbackformat
                  FROM {quiz_slots} qs
                  JOIN {question_references} qr ON qr.itemid = qs.id
                       AND qr.component = :component AND qr.questionarea = :area
                  JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
                  JOIN {question} q ON q.id = qv.questionid
                 WHERE qs.quizid $insql
                   AND qv.version = COALESCE(qr.version,
                       (SELECT MAX(v2.version) FROM {question_versions} v2
                         WHERE v2.questionbankentryid = qr.questionbankentryid))";
        $params += ['component' => 'mod_quiz', 'area' => 'slot'];
        $rows = $DB->get_records_sql($sql, $params);
        if (!$rows) {
            return;
        }

        $answers = [];
        $qids = array_unique(array_column($rows, 'questionid'));
        foreach (self::rows_for('question_answers', 'question', $qids,
                'id, question, answer, answerformat, feedback, feedbackformat') as $a) {
            $answers[$a->question][] = $a;
        }

        $seen = [];
        foreach ($rows as $row) {
            $cm = $cms[$row->quizid];
            // The same question can appear in several quizzes; report it once per quiz.
            $key = $cm->id . ':' . $row->questionid;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $url = new \moodle_url('/question/bank/editquestion/question.php',
                ['id' => $row->questionid, 'cmid' => $cm->id]);
            $name = self::name($cm, $row->name);
            $this->add('question', $row->questionid, $name, $url, $row->questiontext, $row->questiontextformat);
            $this->add('question', $row->questionid, $name, $url, $row->generalfeedback, $row->generalfeedbackformat);
            foreach ($answers[$row->questionid] ?? [] as $a) {
                $this->add('question', $row->questionid, $name, $url, $a->answer, $a->answerformat);
                $this->add('question', $row->questionid, $name, $url, $a->feedback, $a->feedbackformat);
            }
        }
    }

    /**
     * Text blocks (block_html) placed on the course page.
     */
    protected function collect_html_blocks(): void {
        global $DB;
        $context = \context_course::instance($this->course->id);
        $blocks = $DB->get_records('block_instances',
            ['blockname' => 'html', 'parentcontextid' => $context->id], 'id', 'id, configdata');
        foreach ($blocks as $block) {
            if (empty($block->configdata)) {
                continue;
            }
            $config = unserialize(base64_decode($block->configdata), ['allowed_classes' => ['stdClass']]);
            if (!is_object($config) || empty($config->text)) {
                continue;
            }
            $title = !empty($config->title) ? $config->title : get_string('pluginname', 'block_html');
            $this->add('block', $block->id, $title,
                new \moodle_url('/course/view.php', ['id' => $this->course->id]),
                $config->text, $config->format ?? FORMAT_HTML);
        }
    }

    /**
     * Manual-review inventory: document and media files anywhere in the
     * course's content areas, and packaged or external content.
     *
     * @param array $docexts Document extensions (lower case).
     * @param array $mediaexts Media extensions (lower case).
     * @param array $excludedcomponents File components that hold learner or system files.
     * @param array $learnerareas component => file areas that only hold learner work.
     * @param array $authorchecked Components whose files count only when staff uploaded them.
     * @return array Items: checkcode, wcag, itemtype, itemid, itemname, itemurl, detail.
     */
    public function get_manual_items(array $docexts, array $mediaexts, array $excludedcomponents,
            array $learnerareas = [], array $authorchecked = []): array {
        global $DB;
        $items = [];

        // Files in the course context and every context beneath it.
        $context = \context_course::instance($this->course->id);
        $params = [
            'coursectx' => $context->id,
            'pathlike' => $context->path . '/%',
            'dot' => '.',
            'draft' => 'draft',
        ];
        $exclude = '';
        if ($excludedcomponents) {
            [$notin, $exparams] = $DB->get_in_or_equal($excludedcomponents, SQL_PARAMS_NAMED, 'ex', false);
            $exclude = "AND f.component $notin";
            $params += $exparams;
        }
        $sql = "SELECT f.id, f.filename, f.component, f.filearea, f.userid, cx.contextlevel, cx.instanceid
                  FROM {files} f
                  JOIN {context} cx ON cx.id = f.contextid
                 WHERE (cx.id = :coursectx OR " . $DB->sql_like('cx.path', ':pathlike') . ")
                   AND f.filename <> :dot
                   AND f.filearea <> :draft
                   $exclude";
        $seen = [];
        foreach ($DB->get_records_sql($sql, $params) as $file) {
            if (self::is_learner_area($file->component, $file->filearea, $learnerareas)) {
                continue;
            }
            if (in_array($file->component, $authorchecked, true) && !$this->is_staff((int) $file->userid)) {
                continue;
            }
            $ext = strtolower(pathinfo($file->filename, PATHINFO_EXTENSION));
            if (in_array($ext, $docexts, true)) {
                $checkcode = 'document_files';
                $wcag = '1.1.1';
            } else if (in_array($ext, $mediaexts, true)) {
                $checkcode = 'media_captions';
                $wcag = '1.2.2';
            } else {
                continue;
            }

            $url = new \moodle_url('/course/edit.php', ['id' => $this->course->id]);
            $where = format_string($this->course->fullname);
            $itemid = $this->course->id;
            if ((int) $file->contextlevel === CONTEXT_MODULE) {
                $cm = $this->modinfo->get_cms()[$file->instanceid] ?? null;
                if (!$cm) {
                    continue; // Module being deleted.
                }
                $url = new \moodle_url('/course/modedit.php', ['update' => $cm->id]);
                $where = $cm->get_formatted_name();
                $itemid = $cm->id;
            } else if ((int) $file->contextlevel === CONTEXT_BLOCK) {
                $url = new \moodle_url('/course/view.php', ['id' => $this->course->id]);
            }
            // The same file stored in several revisions or areas of one item is listed once.
            $key = $checkcode . ':' . $itemid . ':' . $file->filename;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $items[] = [
                'checkcode' => $checkcode,
                'wcag' => $wcag,
                'itemtype' => 'file',
                'itemid' => $itemid,
                'itemname' => $file->filename . ' (' . $where . ')',
                'itemurl' => $url->out(false),
                'detail' => $file->filename,
            ];
        }

        // Packaged and external content: accessibility depends on the package
        // or the external tool, which cannot be inspected from Moodle.
        foreach (['scorm', 'h5pactivity', 'imscp', 'lti'] as $modname) {
            foreach ($this->instances($modname) as $cm) {
                $items[] = [
                    'checkcode' => 'packaged_content',
                    'wcag' => '4.1.2',
                    'itemtype' => 'module',
                    'itemid' => $cm->id,
                    'itemname' => $cm->get_formatted_name(),
                    'itemurl' => (new \moodle_url('/course/modedit.php', ['update' => $cm->id]))->out(false),
                    'detail' => get_string('modulename', $modname),
                ];
            }
        }

        return $items;
    }

    /**
     * Whether a file area holds only learner work.
     *
     * @param string $component
     * @param string $filearea
     * @param array $learnerareas component => file areas (a trailing * matches a prefix)
     * @return bool
     */
    public static function is_learner_area(string $component, string $filearea, array $learnerareas): bool {
        foreach ($learnerareas[$component] ?? [] as $pattern) {
            if (substr($pattern, -1) === '*'
                    ? strpos($filearea, substr($pattern, 0, -1)) === 0
                    : $filearea === $pattern) {
                return true;
            }
        }
        return false;
    }
}
