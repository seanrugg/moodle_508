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
 * Contract every 508 check must implement.
 *
 * Checks are grouped under classes/checks/. Each check is a pure HTML
 * analyser: analyze_html() must not touch the database or Moodle global
 * state so that checks can be unit tested in isolation (see
 * tests/checker_test.php). The engine (classes/checker.php) feeds content
 * items to the checks, fills in item links and stores the results.
 *
 * @package    local_a11y508
 * @copyright  2026 Sean Rugge
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_a11y508\checks;

defined('MOODLE_INTERNAL') || die();

interface check_interface {

    /**
     * Machine-readable check code (for example img_alt).
     *
     * @return string
     */
    public static function get_code(): string;

    /**
     * WCAG 2.x success criterion this check relates to (for example 1.1.1).
     *
     * @return string
     */
    public static function get_wcag(): string;

    /**
     * Severity of issues found by this check.
     *
     * One of: critical (WCAG Level A), major (WCAG Level AA),
     * minor (WCAG Level AAA), manual (needs human review).
     *
     * @return string
     */
    public static function get_severity(): string;

    /**
     * Whether the check can be fully automated.
     *
     * @return bool False when issues are review flags rather than verdicts.
     */
    public static function is_automated(): bool;

    /**
     * Human-readable check name.
     *
     * @return string
     */
    public static function get_name(): string;

    /**
     * Action needed to correct issues found by this check.
     *
     * @return string
     */
    public static function get_remediation(): string;

    /**
     * Analyse a parsed content item.
     *
     * Returns the number of opportunities (elements the check evaluated,
     * each of which could have failed) and the issues found. Each issue is
     * an array with at least a 'detail' key describing the finding. The
     * score is computed from opportunities and issues across all checks.
     *
     * @param \DOMXPath $xpath XPath over the parsed content item.
     * @return array ['opportunities' => int, 'issues' => array[]]
     */
    public static function analyze(\DOMXPath $xpath): array;

    /**
     * Convenience wrapper: parse an HTML fragment and return only its issues.
     *
     * @param string $html The content to analyse.
     * @return array List of issue arrays.
     */
    public static function analyze_html(string $html): array;

    /**
     * Convenience wrapper: parse an HTML fragment and return its opportunity count.
     *
     * @param string $html The content to analyse.
     * @return int
     */
    public static function count_opportunities(string $html): int;
}
