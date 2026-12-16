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
 * Check: embedded frames (iframes) have no title.
 *
 * WCAG 2.4.1 (Level A): Bypass Blocks. An iframe without a title cannot
 * be identified by screen readers, so users cannot tell what the embedded
 * frame contains or bypass it reliably.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

class iframe_title extends abstract_check {

    protected static $wcag = '2.4.1';
    protected static $severity = 'critical';
    protected static $automated = true;

    public static function get_code(): string {
        return 'iframe_title';
    }

    public static function analyze_html(string $html): array {
        $dom = self::load_dom($html);
        if ($dom === null) {
            return [];
        }
        $xpath = self::get_xpath($dom);
        $issues = [];
        $nodes = $xpath->query('//iframe[not(@title)]');
        if ($nodes === false) {
            return [];
        }
        foreach ($nodes as $node) {
            /** @var \DOMElement $node */
            $src = $node->getAttribute('src');
            $issues[] = [
                'detail' => $src !== '' ? $src : '(iframe without a src attribute)',
            ];
        }
        return $issues;
    }
}
