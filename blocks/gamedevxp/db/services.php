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
 * Web service functions and the pre-built "GameDev XP API" service.
 *
 * @package    block_gamedevxp
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'block_gamedevxp_get_player_stats' => [
        'classname' => 'block_gamedevxp\external\get_player_stats',
        'description' => 'Returns XP, level, progress by section, pending deliverables and achievements of a user in a course.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'block/gamedevxp:earnxp, block/gamedevxp:viewreport',
    ],
    'block_gamedevxp_get_course_ranking' => [
        'classname' => 'block_gamedevxp\external\get_course_ranking',
        'description' => 'Returns the XP ranking and progress of every player of a course.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'block/gamedevxp:viewreport',
    ],
];

$services = [
    'GameDev XP API' => [
        'functions' => [
            'block_gamedevxp_get_player_stats',
            'block_gamedevxp_get_course_ranking',
            'core_course_get_courses_by_field',
            'core_enrol_get_enrolled_users',
        ],
        'shortname' => 'gamedevxp_api',
        'restrictedusers' => 1,
        'enabled' => 1,
        'downloadfiles' => 0,
        'uploadfiles' => 0,
    ],
];
