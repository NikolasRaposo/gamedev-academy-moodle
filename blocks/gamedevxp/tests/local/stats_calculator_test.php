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

/**
 * Tests for the XP calculator.
 *
 * @package    block_gamedevxp
 * @category   test
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(stats_calculator::class)]
final class stats_calculator_test extends \advanced_testcase {
    /**
     * Level boundaries.
     */
    public function test_level_for_xp(): void {
        $this->assertSame(1, stats_calculator::level_for_xp(0)['level']);
        $this->assertSame(1, stats_calculator::level_for_xp(299)['level']);
        $this->assertSame(2, stats_calculator::level_for_xp(300)['level']);
        $this->assertSame(1, stats_calculator::level_for_xp(-50)['level']);

        $level = stats_calculator::level_for_xp(420);
        $this->assertSame(2, $level['level']);
        $this->assertSame(120, $level['xpinlevel']);
        $this->assertSame(180, $level['xptonext']);
        $this->assertSame(40, $level['levelpercent']);
    }

    /**
     * XP, progress, pending deliverables and ranking for completed and graded activities.
     */
    public function test_user_stats_and_ranking(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');

        $this->resetAfterTest();
        $CFG->enablecompletion = 1;
        $gen = $this->getDataGenerator();

        $course = $gen->create_course(['enablecompletion' => 1, 'numsections' => 2]);
        $completionview = ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1];
        $page = $gen->create_module('page', ['course' => $course->id, 'section' => 1] + $completionview);
        $assign = $gen->create_module('assign', [
            'course' => $course->id,
            'section' => 2,
            'duedate' => time() - DAYSECS,
            'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
        $student = $gen->create_and_enrol($course, 'student');
        $other = $gen->create_and_enrol($course, 'student');
        $gen->create_and_enrol($course, 'editingteacher');

        // Nothing done: no XP and the overdue assignment is pending.
        $calculator = new stats_calculator($course);
        $stats = $calculator->get_user_stats((int) $student->id);
        $this->assertSame(0, $stats['xp']);
        $this->assertSame(0, $stats['progress']);
        $this->assertSame(2, $stats['total']);
        $this->assertCount(1, $stats['pending']);
        $this->assertTrue($stats['pending'][0]['overdue']);

        // View the page (100 XP) and complete the assignment with full marks (100 + 50 XP).
        $completion = new completion_info($course);
        $completion->set_module_viewed(get_coursemodule_from_id('page', $page->cmid), $student->id);
        $assigncm = get_coursemodule_from_id('assign', $assign->cmid);
        grade_update(
            'mod/assign',
            $course->id,
            'mod',
            'assign',
            $assign->id,
            0,
            ['userid' => $student->id, 'rawgrade' => 100]
        );
        $completion->update_state($assigncm, COMPLETION_COMPLETE, $student->id);

        $stats = (new stats_calculator($course))->get_user_stats((int) $student->id);
        $this->assertSame(250, $stats['xp']);
        $this->assertSame(100, $stats['progress']);
        $this->assertEmpty($stats['pending']);
        $unlocked = array_column($stats['achievements'], 'unlocked', 'key');
        $this->assertTrue($unlocked['perfectscore']);
        $this->assertTrue($unlocked['gamecomplete']);

        // The teacher is not a player; the student with XP comes first.
        $ranking = (new stats_calculator($course))->get_ranking();
        $this->assertCount(2, $ranking);
        $this->assertEquals($student->id, $ranking[0]['userid']);
        $this->assertSame(1, $ranking[0]['position']);
        $this->assertEquals($other->id, $ranking[1]['userid']);
    }
}
