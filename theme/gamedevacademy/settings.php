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
 * Admin settings for theme_gamedevacademy.
 *
 * @package    theme_gamedevacademy
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new admin_settingpage('themesettinggamedevacademy', get_string('configtitle', 'theme_gamedevacademy'));

    $settings->add(new admin_setting_heading(
        'theme_gamedevacademy/brandingheading',
        get_string('brandingheading', 'theme_gamedevacademy'),
        ''
    ));

    foreach (['brandcolor' => '#6d28d9', 'accentcolor' => '#0e7490'] as $name => $default) {
        $setting = new admin_setting_configcolourpicker(
            'theme_gamedevacademy/' . $name,
            get_string($name, 'theme_gamedevacademy'),
            get_string($name . '_desc', 'theme_gamedevacademy'),
            $default
        );
        $setting->set_updatedcallback('theme_reset_all_caches');
        $settings->add($setting);
    }

    $settings->add(new admin_setting_heading(
        'theme_gamedevacademy/frontpageheading',
        get_string('frontpageheading', 'theme_gamedevacademy'),
        ''
    ));

    foreach (['herotitle', 'herosubtitle'] as $name) {
        $settings->add(new admin_setting_configtext(
            'theme_gamedevacademy/' . $name,
            get_string($name, 'theme_gamedevacademy'),
            get_string($name . '_desc', 'theme_gamedevacademy'),
            '',
            PARAM_TEXT
        ));
    }

    $setting = new admin_setting_scsscode(
        'theme_gamedevacademy/scss',
        get_string('rawscss', 'theme_gamedevacademy'),
        get_string('rawscss_desc', 'theme_gamedevacademy'),
        '',
        PARAM_RAW
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $settings->add($setting);
}
