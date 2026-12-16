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
 * Check: link text is missing or not descriptive.
 *
 * WCAG 2.4.4 (Level AA): Link Purpose (In Context). Links must have an
 * accessible name (text, aria-label, title or an image with alt text) and
 * that name should describe the link destination. Generic labels such as
 * "click here" are reported.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

class link_text extends abstract_check {

    protected static $wcag = '2.4.4';
    protected static $severity = 'major';
    protected static $automated = true;

    /** @var array Generic link labels that carry no meaning out of context. */
    const GENERIC_LABELS = [
        'click here',
        'click',
        'here',
        'go',
        'go here',
        'this link',
        'link',
        'more',
        'read more',
        'details',
    ];

    public static function get_code(): string {
        return 'link_text';
    }

    public static function analyze_html(string $html): array {
        $dom = self::load_dom($html);
        if ($dom === null) {
            return [];
        }
        $xpath = self::get_xpath($dom);
        $issues = [];
        $nodes = $xpath->query('//a');
        if ($nodes === false) {
            return [];
        }
        foreach ($nodes as $node) {
            /** @var \DOMElement $node */
            $text = trim($node->textContent);
            $arialabel = trim($node->getAttribute('aria-label'));
            $title = trim($node->getAttribute('title'));

            // An image with alt text inside the link gives it an accessible name.
            $imgalt = '';
            foreach ($node->getElementsByTagName('img') as $img) {
                $alt = trim($img->getAttribute('alt'));
                if ($alt !== '') {
                    $imgalt = $alt;
                    break;
                }
            }

            $hasname = $text !== '' || $arialabel !== '' || $title !== '' || $imgalt !== '';
            if (!$hasname) {
                $href = $node->getAttribute('href');
                $issues[] = [
                    'detail' => 'link with no accessible name (href: ' . $href . ')',
                ];
                continue;
            }

            if ($text !== '' && in_array(strtolower($text), self::GENERIC_LABELS, true)) {
                $issues[] = [
                    'detail' => '"' . $text . '"',
                ];
            }
        }
        return $issues;
    }
}
