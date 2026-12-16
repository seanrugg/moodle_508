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
 * Check: heading levels skip a level.
 *
 * WCAG 1.3.1 (Level A): Info and Relationships. Headings must increase by
 * one level at a time (h1, h2, h3...) so the document outline stays
 * meaningful for screen reader users. A fragment that starts partway
 * through a document is not penalised for its first heading.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

class heading_structure extends abstract_check {

    protected static $wcag = '1.3.1';
    protected static $severity = 'critical';
    protected static $automated = true;

    public static function get_code(): string {
        return 'heading_structure';
    }

    public static function analyze_html(string $html): array {
        $dom = self::load_dom($html);
        if ($dom === null) {
            return [];
        }
        $xpath = self::get_xpath($dom);
        $issues = [];
        // The XPath union returns nodes in document order.
        $nodes = $xpath->query('//h1 | //h2 | //h3 | //h4 | //h5 | //h6');
        if ($nodes === false) {
            return [];
        }
        $previouslevel = 0;
        foreach ($nodes as $node) {
            /** @var \DOMElement $node */
            $level = (int) substr($node->nodeName, 1);
            if ($previouslevel > 0 && $level > $previouslevel + 1) {
                $issues[] = [
                    'detail' => 'h' . $previouslevel . ' followed by h' . $level,
                ];
            }
            $previouslevel = $level;
        }
        return $issues;
    }
}
