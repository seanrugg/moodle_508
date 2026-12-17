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

/**
 * Check: media elements may be missing captions (manual review).
 *
 * WCAG 1.2.2 (Level A): Captions. Whether captions actually exist cannot
 * be verified from the markup alone, so video and audio elements without
 * a track element (and media file resources) are flagged for human review
 * rather than counted as failures.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

class media_captions extends abstract_check {

    protected static $wcag = '1.2.2';
    protected static $severity = 'manual';
    protected static $automated = false;

    public static function get_code(): string {
        return 'media_captions';
    }

    public static function analyze(\DOMXPath $xpath): array {
        $issues = [];
        foreach ($xpath->query('//video[not(.//track)] | //audio[not(.//track)]') as $node) {
            /** @var \DOMElement $node */
            $src = $node->getAttribute('src');
            $issues[] = ['detail' => $node->nodeName . ($src !== '' ? ': ' . $src : '')];
        }
        // Manual check: opportunities are reported for information only and
        // never enter the score.
        return ['opportunities' => self::count($xpath, '//video | //audio'), 'issues' => $issues];
    }
}
