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

use local_a11y508\checks\heading_structure;
use local_a11y508\checks\iframe_title;
use local_a11y508\checks\image_alt;
use local_a11y508\checks\link_text;
use local_a11y508\checks\media_captions;
use local_a11y508\checks\table_headers;

defined('MOODLE_INTERNAL') || die();

/**
 * Unit tests for the 508 check analyzers.
 *
 * The analyzers are pure (no database, no Moodle global state), so these
 * tests run without a course or data generator. Run them with the Moodle
 * PHPUnit harness:
 *
 *   vendor/bin/phpunit local/a11y508/tests/checker_test.php
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checker_test extends \basic_testcase {

    public function test_image_alt_finds_missing_alt(): void {
        $html = '<p>Intro</p><img src="https://example.com/photo.jpg"><p>More</p>';
        $issues = image_alt::analyze_html($html);
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('photo.jpg', $issues[0]['detail']);
    }

    public function test_image_alt_accepts_empty_alt_as_decorative(): void {
        $html = '<img src="decoration.jpg" alt="">';
        $this->assertCount(0, image_alt::analyze_html($html));
    }

    public function test_image_alt_passes_when_alt_present(): void {
        $html = '<img src="photo.jpg" alt="A campus map">';
        $this->assertCount(0, image_alt::analyze_html($html));
    }

    public function test_heading_structure_finds_skipped_level(): void {
        $html = '<h1>Title</h1><p>Text</p><h3>Skipped a level</h3>';
        $issues = heading_structure::analyze_html($html);
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('h1 followed by h3', $issues[0]['detail']);
    }

    public function test_heading_structure_passes_on_consecutive_levels(): void {
        $html = '<h1>Title</h1><h2>Sub</h2><h3>Subsub</h3>';
        $this->assertCount(0, heading_structure::analyze_html($html));
    }

    public function test_link_text_finds_generic_label(): void {
        $html = '<p>See <a href="syllabus.pdf">click here</a> for details.</p>';
        $issues = link_text::analyze_html($html);
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('click here', $issues[0]['detail']);
    }

    public function test_link_text_finds_empty_link(): void {
        $html = '<a href="https://example.com"></a>';
        $issues = link_text::analyze_html($html);
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('no accessible name', $issues[0]['detail']);
    }

    public function test_link_text_passes_descriptive_link(): void {
        $html = '<a href="syllabus.pdf">Read the course syllabus</a>';
        $this->assertCount(0, link_text::analyze_html($html));
    }

    public function test_iframe_title_finds_untitled_frame(): void {
        $html = '<iframe src="https://example.com/embed"></iframe>';
        $issues = iframe_title::analyze_html($html);
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('example.com', $issues[0]['detail']);
    }

    public function test_iframe_title_passes_titled_frame(): void {
        $html = '<iframe src="embed" title="Course introduction video"></iframe>';
        $this->assertCount(0, iframe_title::analyze_html($html));
    }

    public function test_table_headers_finds_headerless_table(): void {
        $html = '<table><tr><td>Cell one</td><td>Cell two</td></tr></table>';
        $issues = table_headers::analyze_html($html);
        $this->assertCount(1, $issues);
    }

    public function test_table_headers_passes_table_with_headers(): void {
        $html = '<table><tr><th>Header</th></tr><tr><td>Data</td></tr></table>';
        $this->assertCount(0, table_headers::analyze_html($html));
    }

    public function test_media_captions_finds_video_without_track(): void {
        $html = '<video src="lecture.mp4" controls></video>';
        $issues = media_captions::analyze_html($html);
        $this->assertCount(1, $issues);
        $this->assertSame('manual', media_captions::get_severity());
        $this->assertFalse(media_captions::is_automated());
    }

    public function test_media_captions_passes_video_with_track(): void {
        $html = '<video src="lecture.mp4"><track src="captions.vtt" kind="captions"></video>';
        $this->assertCount(0, media_captions::analyze_html($html));
    }

    public function test_empty_html_returns_no_issues(): void {
        foreach (\local_a11y508\checker::CHECK_CLASSES as $checkclass) {
            $this->assertCount(0, $checkclass::analyze_html(''));
            $this->assertCount(0, $checkclass::analyze_html('   '));
        }
    }

    public function test_opportunities_count_every_evaluated_element(): void {
        $html = '<img src="a.jpg" alt="A"><img src="b.jpg"><img src="c.jpg" alt="">'
            . '<a href="x">Syllabus</a><a href="y">click here</a>'
            . '<h1>T</h1><h2>S</h2><h4>Skip</h4>'
            . '<iframe src="v" title="Video"></iframe><iframe src="w" title=" "></iframe>'
            . '<table><tr><td>1</td></tr></table><table role="presentation"><tr><td>x</td></tr></table>';
        $this->assertSame(3, image_alt::count_opportunities($html));
        $this->assertCount(1, image_alt::analyze_html($html));
        $this->assertSame(2, link_text::count_opportunities($html));
        $this->assertCount(1, link_text::analyze_html($html));
        $this->assertSame(2, heading_structure::count_opportunities($html));
        $this->assertCount(1, heading_structure::analyze_html($html));
        $this->assertSame(2, iframe_title::count_opportunities($html));
        $this->assertCount(1, iframe_title::analyze_html($html), 'A blank title counts as missing.');
        $this->assertSame(1, table_headers::count_opportunities($html), 'Layout tables are not data tables.');
        $this->assertCount(1, table_headers::analyze_html($html));
    }

    public function test_link_text_ignores_anchors_without_href(): void {
        $html = '<a id="top"></a><a name="section2"></a>';
        $this->assertSame(0, link_text::count_opportunities($html));
        $this->assertCount(0, link_text::analyze_html($html));
    }

    public function test_link_text_generic_label_with_punctuation(): void {
        $this->assertCount(1, link_text::analyze_html('<a href="x">Read more...</a>'));
        $this->assertCount(0, link_text::analyze_html('<a href="x" aria-label="Read more about grading">Read more</a>'));
    }

    public function test_compute_score_is_true_percentage(): void {
        $this->assertSame(100, checker::compute_score(0, 0), 'Nothing to evaluate scores 100.');
        $this->assertSame(90, checker::compute_score(10, 1));
        $this->assertSame(99, checker::compute_score(1000, 1), 'Any failure keeps the score below 100.');
        $this->assertSame(0, checker::compute_score(4, 4));
        $this->assertSame(0, checker::compute_score(4, 9), 'Failures are capped at opportunities.');
    }

    public function test_learner_file_areas_are_excluded(): void {
        $areas = ['mod_data' => ['content'], 'question' => ['response_*'], 'mod_lesson' => ['essay_responses']];
        $this->assertTrue(content_collector::is_learner_area('mod_data', 'content', $areas));
        $this->assertTrue(content_collector::is_learner_area('question', 'response_attachments', $areas));
        $this->assertTrue(content_collector::is_learner_area('mod_lesson', 'essay_responses', $areas));
        $this->assertFalse(content_collector::is_learner_area('question', 'questiontext', $areas));
        $this->assertFalse(content_collector::is_learner_area('mod_lesson', 'page_contents', $areas));
        $this->assertFalse(content_collector::is_learner_area('mod_page', 'content', $areas));
    }
}
