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
 * Base class for HTML-based 508 checks.
 *
 * Provides the shared DOM loading helper and the language-string
 * accessors. Subclasses declare their code, WCAG reference, severity and
 * automation status, and implement analyze().
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

abstract class abstract_check implements check_interface {

    /** @var string WCAG success criterion reference. */
    protected static $wcag = '';

    /** @var string Severity: critical, major, minor or manual. */
    protected static $severity = 'minor';

    /** @var bool Whether the check is fully automated. */
    protected static $automated = true;

    public static function get_wcag(): string {
        return static::$wcag;
    }

    public static function get_severity(): string {
        return static::$severity;
    }

    public static function is_automated(): bool {
        return static::$automated;
    }

    public static function get_name(): string {
        return get_string('check_' . static::get_code(), 'local_a11y508');
    }

    public static function get_remediation(): string {
        return get_string('remediation_' . static::get_code(), 'local_a11y508');
    }

    public static function analyze_html(string $html): array {
        $xpath = self::xpath_for($html);
        return $xpath ? static::analyze($xpath)['issues'] : [];
    }

    public static function count_opportunities(string $html): int {
        $xpath = self::xpath_for($html);
        return $xpath ? (int) static::analyze($xpath)['opportunities'] : 0;
    }

    /**
     * Parse an HTML fragment once and return an XPath over it.
     *
     * The engine calls this once per content item and hands the same XPath
     * to every check. Returns null when the fragment is empty or cannot be
     * parsed, so callers can skip it.
     *
     * @param string $html The fragment to load.
     * @return \DOMXPath|null
     */
    public static function xpath_for(string $html): ?\DOMXPath {
        if (trim($html) === '') {
            return null;
        }
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_COMPACT | LIBXML_NOWARNING | LIBXML_NOERROR
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $loaded ? new \DOMXPath($dom) : null;
    }

    /**
     * Count the nodes matching an XPath expression.
     *
     * @param \DOMXPath $xpath
     * @param string $expression
     * @return int
     */
    protected static function count(\DOMXPath $xpath, string $expression): int {
        $nodes = $xpath->query($expression);
        return $nodes === false ? 0 : $nodes->length;
    }
}
