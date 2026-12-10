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

namespace block_gamedevxp\external;

use block_gamedevxp\local\stats_calculator;
use context_course;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service: stats of one player in a course.
 *
 * Any enrolled player can read their own stats; reading someone else's needs block/gamedevxp:viewreport.
 *
 * @package    block_gamedevxp
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_player_stats extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'userid' => new external_value(PARAM_INT, 'User id; 0 means the current user', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Returns the stats.
     *
     * @param int $courseid Course id.
     * @param int $userid User id, 0 for the current user.
     * @return array
     */
    public static function execute(int $courseid, int $userid = 0): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid, 'userid' => $userid]);
        $course = get_course($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);

        $userid = $params['userid'] ?: (int) $USER->id;
        if ($userid !== (int) $USER->id) {
            require_capability('block/gamedevxp:viewreport', $context);
        }
        if (!is_enrolled($context, $userid, 'block/gamedevxp:earnxp', true)) {
            throw new \moodle_exception('notaplayer', 'block_gamedevxp');
        }

        $stats = (new stats_calculator($course))->get_user_stats($userid);
        return [
            'courseid' => $stats['courseid'],
            'userid' => $stats['userid'],
            'xp' => $stats['xp'],
            'level' => $stats['level'],
            'leveltitle' => $stats['title'],
            'levelpercent' => $stats['levelpercent'],
            'xptonextlevel' => $stats['xptonext'],
            'progress' => $stats['progress'],
            'completed' => $stats['completed'],
            'total' => $stats['total'],
            'badges' => $stats['badges'],
            'sections' => $stats['sections'],
            'pending' => $stats['pending'],
            'achievements' => array_map(fn($a) => [
                'key' => $a['key'],
                'name' => $a['name'],
                'unlocked' => $a['unlocked'],
            ], $stats['achievements']),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'userid' => new external_value(PARAM_INT, 'User id'),
            'xp' => new external_value(PARAM_INT, 'Total XP'),
            'level' => new external_value(PARAM_INT, 'Current level'),
            'leveltitle' => new external_value(PARAM_TEXT, 'Level title'),
            'levelpercent' => new external_value(PARAM_INT, 'Percentage of the current level done'),
            'xptonextlevel' => new external_value(PARAM_INT, 'XP missing to the next level'),
            'progress' => new external_value(PARAM_INT, 'Course progress (0-100)'),
            'completed' => new external_value(PARAM_INT, 'Completed activities'),
            'total' => new external_value(PARAM_INT, 'Activities with completion tracking'),
            'badges' => new external_value(PARAM_INT, 'Course badges earned'),
            'sections' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Section name'),
                'completed' => new external_value(PARAM_INT, 'Completed activities'),
                'total' => new external_value(PARAM_INT, 'Tracked activities'),
                'percent' => new external_value(PARAM_INT, 'Section progress (0-100)'),
            ])),
            'pending' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_TEXT, 'Activity name'),
                'modname' => new external_value(PARAM_PLUGIN, 'Module type'),
                'url' => new external_value(PARAM_URL, 'Activity URL'),
                'duedate' => new external_value(PARAM_INT, 'Deadline timestamp'),
                'overdue' => new external_value(PARAM_BOOL, 'Whether the deadline has passed'),
            ])),
            'achievements' => new external_multiple_structure(new external_single_structure([
                'key' => new external_value(PARAM_ALPHANUMEXT, 'Achievement key'),
                'name' => new external_value(PARAM_TEXT, 'Achievement name'),
                'unlocked' => new external_value(PARAM_BOOL, 'Whether it is unlocked'),
            ])),
        ]);
    }
}
