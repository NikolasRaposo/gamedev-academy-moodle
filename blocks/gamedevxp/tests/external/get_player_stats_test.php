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

use core_external\external_api;

/**
 * Tests for the player stats web service: permissions per role.
 *
 * @package    block_gamedevxp
 * @category   test
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_player_stats::class)]
final class get_player_stats_test extends \advanced_testcase {
    /**
     * A student reads their own stats, cannot read a classmate's; a teacher can.
     */
    public function test_permissions(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $student = $gen->create_and_enrol($course, 'student');
        $classmate = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $result = external_api::clean_returnvalue(
            get_player_stats::execute_returns(),
            get_player_stats::execute($course->id)
        );
        $this->assertEquals($student->id, $result['userid']);
        $this->assertSame(1, $result['level']);

        $this->setUser($teacher);
        $result = external_api::clean_returnvalue(
            get_player_stats::execute_returns(),
            get_player_stats::execute($course->id, $classmate->id)
        );
        $this->assertEquals($classmate->id, $result['userid']);

        $this->setUser($student);
        $this->expectException(\required_capability_exception::class);
        get_player_stats::execute($course->id, $classmate->id);
    }
}
