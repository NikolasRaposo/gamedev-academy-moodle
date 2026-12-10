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

use block_gamedevxp\local\stats_calculator;

/**
 * Player panel block: course progress, XP, level, pending deliverables and achievements.
 *
 * Students see their own "player card"; teachers and managers (block/gamedevxp:viewreport) see the class overview.
 *
 * @package    block_gamedevxp
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_gamedevxp extends block_base {
    /** Number of players listed in the ranking. */
    const RANKING_SIZE = 5;

    /** Font Awesome icon of each achievement. */
    const ACHIEVEMENT_ICONS = [
        'firstquest' => 'fa-flag-checkered',
        'sectionclear' => 'fa-star',
        'halfway' => 'fa-bolt',
        'perfectscore' => 'fa-bullseye',
        'gamecomplete' => 'fa-trophy',
    ];

    /**
     * Initialises the block title.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_gamedevxp');
    }

    /**
     * The block only makes sense inside a course.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['course-view' => true, 'site' => false, 'mod' => false, 'my' => false];
    }

    /**
     * Allows the block settings form (edit_form.php).
     *
     * @return bool
     */
    public function instance_allow_config() {
        return true;
    }

    /**
     * Uses the custom title from the block settings, when there is one.
     */
    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = format_string($this->config->title, true, ['context' => $this->context]);
        }
    }

    /**
     * Builds the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object) ['text' => '', 'footer' => ''];

        $course = $this->page->course;
        $context = context_course::instance($course->id);
        if (!completion_info::is_enabled_for_site() || !(new completion_info($course))->is_enabled()) {
            $this->content->text = $this->notice(get_string('completiondisabled', 'block_gamedevxp'));
            return $this->content;
        }

        $calculator = new stats_calculator($course);
        $showranking = !isset($this->config->showranking) || !empty($this->config->showranking);

        if (has_capability('block/gamedevxp:viewreport', $context)) {
            $this->content->text = $this->render_teacher_view($calculator, $course);
        } else if (has_capability('block/gamedevxp:earnxp', $context)) {
            $this->content->text = $this->render_player_view($calculator, (int) $USER->id, $showranking);
        }
        return $this->content;
    }

    /**
     * Renders the student "player card".
     *
     * @param stats_calculator $calculator The calculator.
     * @param int $userid Current user id.
     * @param bool $showranking Whether the top players are listed.
     * @return string
     */
    protected function render_player_view(stats_calculator $calculator, int $userid, bool $showranking): string {
        global $OUTPUT;

        $stats = $calculator->get_user_stats($userid);
        $dateformat = get_string('strftimedatetimeshort', 'langconfig');
        foreach ($stats['pending'] as $i => $item) {
            $stats['pending'][$i]['duedateformatted'] = userdate($item['duedate'], $dateformat);
        }
        foreach ($stats['achievements'] as $i => $achievement) {
            $stats['achievements'][$i]['icon'] = self::ACHIEVEMENT_ICONS[$achievement['key']] ?? 'fa-star';
        }
        $stats['haspending'] = !empty($stats['pending']);
        $stats['unlockedcount'] = count(array_filter($stats['achievements'], fn($a) => $a['unlocked']));
        $stats['achievementcount'] = count($stats['achievements']);
        $stats['badgesurl'] = (new moodle_url('/badges/view.php', ['type' => 2, 'id' => $stats['courseid']]))->out(false);
        if ($showranking) {
            $ranking = array_slice($calculator->get_ranking(), 0, self::RANKING_SIZE);
            foreach ($ranking as $i => $row) {
                $ranking[$i]['isme'] = $row['userid'] === $userid;
            }
            $stats['ranking'] = $ranking;
            $stats['hasranking'] = !empty($ranking);
        }
        return $OUTPUT->render_from_template('block_gamedevxp/player', $stats);
    }

    /**
     * Renders the class overview for teachers and managers.
     *
     * @param stats_calculator $calculator The calculator.
     * @param stdClass $course The course.
     * @return string
     */
    protected function render_teacher_view(stats_calculator $calculator, stdClass $course): string {
        global $OUTPUT;

        $ranking = $calculator->get_ranking();
        $count = count($ranking);
        if (!$count) {
            return $this->notice(get_string('noplayers', 'block_gamedevxp'));
        }
        $atrisk = array_values(array_filter($ranking, fn($r) => $r['progress'] < 30 || $r['overdue'] > 0));

        $context = [
            'players' => $count,
            'averageprogress' => (int) round(array_sum(array_column($ranking, 'progress')) / $count),
            'averagexp' => (int) round(array_sum(array_column($ranking, 'xp')) / $count),
            'atriskcount' => count($atrisk),
            'atrisk' => array_slice($atrisk, 0, self::RANKING_SIZE),
            'hasatrisk' => !empty($atrisk),
            'ranking' => array_slice($ranking, 0, self::RANKING_SIZE),
            'reporturl' => (new moodle_url('/blocks/gamedevxp/report.php', ['courseid' => $course->id]))->out(false),
        ];
        return $OUTPUT->render_from_template('block_gamedevxp/teacher', $context);
    }

    /**
     * Returns a small informative message.
     *
     * @param string $message The message.
     * @return string
     */
    protected function notice(string $message): string {
        return html_writer::div($message, 'text-muted small');
    }
}
