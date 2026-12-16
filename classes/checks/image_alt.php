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
 * Check: images are missing alternative text.
 *
 * WCAG 1.1.1 (Level A): Non-text Content. Every img element must have an
 * alt attribute. An empty alt (alt="") is accepted as a decorative image;
 * a missing attribute is reported.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

class image_alt extends abstract_check {

    protected static $wcag = '1.1.1';
    protected static $severity = 'critical';
    protected static $automated = true;

    public static function get_code(): string {
        return 'img_alt';
    }

    public static function analyze_html(string $html): array {
        $dom = self::load_dom($html);
        if ($dom === null) {
            return [];
        }
        $xpath = self::get_xpath($dom);
        $issues = [];
        $nodes = $xpath->query('//img[not(@alt)]');
        if ($nodes === false) {
            return [];
        }
        foreach ($nodes as $node) {
            /** @var \DOMElement $node */
            $src = $node->getAttribute('src');
            $issues[] = [
                'detail' => $src !== '' ? $src : '(image without a src attribute)',
            ];
        }
        return $issues;
    }
}
