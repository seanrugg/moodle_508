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
 * Check: tables have no header cells.
 *
 * WCAG 1.3.1 (Level A): Info and Relationships. Data tables need header
 * cells (th) so screen readers can associate each data cell with its
 * headers. Note: a table used purely for layout will also be reported;
 * such tables are best rebuilt with divs (see the remediation guidance).
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

class table_headers extends abstract_check {

    protected static $wcag = '1.3.1';
    protected static $severity = 'critical';
    protected static $automated = true;

    public static function get_code(): string {
        return 'table_headers';
    }

    public static function analyze(\DOMXPath $xpath): array {
        $issues = [];
        // A table marked role="presentation" or role="none" is a declared
        // layout table and is not a data table.
        $datatables = "//table[not(@role='presentation') and not(@role='none')]";
        foreach ($xpath->query($datatables . '[not(.//th)]') as $node) {
            /** @var \DOMElement $node */
            $snippet = preg_replace('/\s+/', ' ', trim($node->textContent));
            $snippet = mb_substr($snippet, 0, 60);
            $issues[] = [
                'detail' => $snippet !== '' ? 'table starting: "' . $snippet . '..."' : '(empty table)',
            ];
        }
        return ['opportunities' => self::count($xpath, $datatables), 'issues' => $issues];
    }
}
