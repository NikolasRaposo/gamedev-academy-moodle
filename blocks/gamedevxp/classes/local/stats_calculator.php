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

namespace block_gamedevxp\local;

use completion_info;
use context_course;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * Builds the "player stats" of a user in a course from core APIs (completion, gradebook, badges).
 *
 * The block and the web service both use this class, so the numbers on screen and in the API are the same.
 *
 * @package    block_gamedevxp
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stats_calculator {
    /** XP earned for each completed activity. */
    const XP_PER_COMPLETION = 100;

    /** Maximum extra XP for a graded activity, scaled by the grade obtained. */
    const XP_GRADE_BONUS = 50;

    /** XP needed to go up one level. */
    const XP_PER_LEVEL = 300;

    /** Highest level that has its own title string. */
    const MAX_TITLED_LEVEL = 5;

    /** @var stdClass The course. */
    protected $course;

    /** @var completion_info Completion info for the course. */
    protected $completion;

    /**
     * Constructor.
     *
     * @param stdClass $course The course record.
     */
    public function __construct(stdClass $course) {
        $this->course = $course;
        $this->completion = new completion_info($course);
    }

    /**
     * Returns the level reached with a given amount of XP.
     *
     * @param int $xp Total XP.
     * @return array level, title, xp inside the level, xp to the next level and percentage of the level done.
     */
    public static function level_for_xp(int $xp): array {
        $xp = max(0, $xp);
        $level = intdiv($xp, self::XP_PER_LEVEL) + 1;
        $inlevel = $xp % self::XP_PER_LEVEL;
        return [
            'level' => $level,
            'title' => get_string('level_' . min($level, self::MAX_TITLED_LEVEL), 'block_gamedevxp'),
            'xpinlevel' => $inlevel,
            'xptonext' => self::XP_PER_LEVEL - $inlevel,
            'levelpercent' => (int) round($inlevel * 100 / self::XP_PER_LEVEL),
        ];
    }

    /**
     * Returns the full stats of one user.
     *
     * @param int $userid The user id.
     * @return array
     */
    public function get_user_stats(int $userid): array {
        global $CFG;

        $modinfo = get_fast_modinfo($this->course, $userid);
        $now = time();

        $sections = [];
        $pending = [];
        $completed = 0;
        $total = 0;
        $xp = 0;
        $perfect = false;
        $sectioncleared = false;

        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->uservisible || empty($modinfo->sections[$section->section])) {
                continue;
            }
            $sectiondone = 0;
            $sectiontotal = 0;
            foreach ($modinfo->sections[$section->section] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (!$cm->uservisible || $cm->deletioninprogress || !$this->completion->is_enabled($cm)) {
                    continue;
                }
                $sectiontotal++;
                $state = $this->completion->get_data($cm, false, $userid)->completionstate;
                if (in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS])) {
                    $sectiondone++;
                    $bonus = $this->grade_ratio($cm, $userid);
                    $xp += self::XP_PER_COMPLETION + (int) round(self::XP_GRADE_BONUS * ($bonus ?? 0));
                    $perfect = $perfect || ($bonus !== null && $bonus >= 1.0);
                    continue;
                }
                $deadline = $this->deadline($cm);
                if ($deadline) {
                    $pending[] = [
                        'name' => $cm->get_formatted_name(),
                        'modname' => $cm->modname,
                        'url' => $cm->url ? $cm->url->out(false) : '',
                        'duedate' => $deadline,
                        'overdue' => $deadline < $now,
                    ];
                }
            }
            if ($sectiontotal === 0) {
                continue;
            }
            $completed += $sectiondone;
            $total += $sectiontotal;
            $sectioncleared = $sectioncleared || $sectiondone === $sectiontotal;
            $sections[] = [
                'name' => get_section_name($this->course, $section),
                'completed' => $sectiondone,
                'total' => $sectiontotal,
                'percent' => (int) round($sectiondone * 100 / $sectiontotal),
            ];
        }

        usort($pending, fn($a, $b) => $a['duedate'] <=> $b['duedate']);
        $progress = $total ? (int) round($completed * 100 / $total) : 0;

        $badges = 0;
        if (!empty($CFG->enablebadges)) {
            require_once($CFG->libdir . '/badgeslib.php');
            $badges = count(badges_get_user_badges($userid, $this->course->id));
        }

        $unlocked = [
            'firstquest' => $completed >= 1,
            'sectionclear' => $sectioncleared,
            'halfway' => $progress >= 50,
            'perfectscore' => $perfect,
            'gamecomplete' => $total > 0 && $completed === $total,
        ];
        $achievements = [];
        foreach ($unlocked as $key => $isunlocked) {
            $achievements[] = [
                'key' => $key,
                'name' => get_string('achievement_' . $key, 'block_gamedevxp'),
                'description' => get_string('achievement_' . $key . '_desc', 'block_gamedevxp'),
                'unlocked' => $isunlocked,
            ];
        }

        return [
            'courseid' => (int) $this->course->id,
            'userid' => $userid,
            'xp' => $xp,
            'completed' => $completed,
            'total' => $total,
            'progress' => $progress,
            'sections' => $sections,
            'pending' => $pending,
            'achievements' => $achievements,
            'badges' => $badges,
        ] + self::level_for_xp($xp);
    }

    /**
     * Returns the stats of every "player" (users with block/gamedevxp:earnxp) of the course, highest XP first.
     *
     * @return array
     */
    public function get_ranking(): array {
        $context = context_course::instance($this->course->id);
        $users = get_enrolled_users($context, 'block/gamedevxp:earnxp', 0, 'u.*', null, 0, 0, true);

        $ranking = [];
        foreach ($users as $user) {
            $stats = $this->get_user_stats((int) $user->id);
            $ranking[] = [
                'userid' => (int) $user->id,
                'fullname' => fullname($user),
                'xp' => $stats['xp'],
                'level' => $stats['level'],
                'progress' => $stats['progress'],
                'pending' => count($stats['pending']),
                'overdue' => count(array_filter($stats['pending'], fn($p) => $p['overdue'])),
            ];
        }
        usort($ranking, fn($a, $b) => [$b['xp'], $a['fullname']] <=> [$a['xp'], $b['fullname']]);
        foreach ($ranking as $i => $row) {
            $ranking[$i]['position'] = $i + 1;
        }
        return $ranking;
    }

    /**
     * Returns the grade obtained as a ratio between 0 and 1, or null when the activity has no grade.
     *
     * @param \cm_info $cm The course module.
     * @param int $userid The user id.
     * @return float|null
     */
    protected function grade_ratio(\cm_info $cm, int $userid): ?float {
        $grades = grade_get_grades($this->course->id, 'mod', $cm->modname, $cm->instance, $userid);
        if (empty($grades->items)) {
            return null;
        }
        $item = reset($grades->items);
        $grade = $item->grades[$userid]->grade ?? null;
        $range = (float) $item->grademax - (float) $item->grademin;
        if ($grade === null || $range <= 0) {
            return null;
        }
        return max(0.0, min(1.0, ((float) $grade - (float) $item->grademin) / $range));
    }

    /**
     * Returns the deadline of an activity (assignment due date or quiz close date), or 0.
     *
     * @param \cm_info $cm The course module.
     * @return int
     */
    protected function deadline(\cm_info $cm): int {
        $data = $cm->customdata;
        if (!is_array($data)) {
            return 0;
        }
        return (int) ($data['duedate'] ?? $data['timeclose'] ?? 0);
    }
}
