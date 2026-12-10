<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * SCSS callbacks for theme_gamedevacademy.
 *
 * @package    theme_gamedevacademy
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Returns the main SCSS: Boost's default preset followed by this theme's own rules.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_gamedevacademy_get_main_scss_content($theme) {
    global $CFG;

    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    $scss .= file_get_contents(__DIR__ . '/scss/gamedevacademy.scss');
    return $scss;
}

/**
 * Returns the variables injected before the main SCSS, built from the theme settings.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_gamedevacademy_get_pre_scss($theme) {
    $scss = file_get_contents(__DIR__ . '/scss/pre.scss');

    $colours = [
        'brandcolor' => ['primary', 'gda-primary'],
        'accentcolor' => ['info', 'gda-accent'],
    ];
    foreach ($colours as $setting => $variables) {
        $value = $theme->settings->{$setting} ?? '';
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $value)) {
            continue;
        }
        foreach ($variables as $variable) {
            $scss .= '$' . $variable . ': ' . $value . ";\n";
        }
    }
    return $scss;
}

/**
 * Returns extra raw SCSS typed by an administrator in the theme settings.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_gamedevacademy_get_extra_scss($theme) {
    return $theme->settings->scss ?? '';
}
