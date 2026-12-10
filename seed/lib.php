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
 * Helper functions for the GameDev Academy demo seed.
 *
 * @package    theme_gamedevacademy
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the questions to the demo quiz.
 *
 * @param testing_data_generator $gen The data generator.
 * @param stdClass $quiz The quiz record (with cmid).
 */
function gamedev_quiz_questions($gen, stdClass $quiz): void {
    $qgen = $gen->get_plugin_generator('core_question');
    $category = $qgen->create_question_category([
        'name' => 'Game design',
        'contextid' => context_module::instance($quiz->cmid)->id,
    ]);
    $html = fn($text) => ['text' => $text, 'format' => FORMAT_HTML];

    $questions = [];
    $questions[] = $qgen->create_question('truefalse', 'true', [
        'category' => $category->id,
        'name' => 'Core loop',
        'questiontext' => $html('<p>O <em>core loop</em> é a sequência de ações que o jogador repete durante o jogo.</p>'),
        'correctanswer' => 1,
    ]);
    $questions[] = $qgen->create_question('truefalse', 'true', [
        'category' => $category->id,
        'name' => 'Update e física',
        'questiontext' => $html('<p>No Unity, cálculos de física devem ficar no <code>Update()</code>, '
            . 'e não no <code>FixedUpdate()</code>.</p>'),
        'correctanswer' => 0,
    ]);
    $questions[] = $qgen->create_question('multichoice', 'one_of_four', [
        'category' => $category->id,
        'name' => 'Feedback',
        'questiontext' => $html('<p>Qual destes é um exemplo de <strong>feedback</strong> ao jogador?</p>'),
        'answer' => [
            $html('Um som e um brilho quando a moeda é coletada'),
            $html('O tamanho do arquivo do jogo'),
            $html('A licença do motor gráfico'),
            $html('O nome do estúdio na tela de créditos'),
        ],
        'fraction' => ['1.0', '0.0', '0.0', '0.0'],
        'feedback' => [$html('Isso!'), $html(''), $html(''), $html('')],
    ]);
    foreach ($questions as $question) {
        quiz_add_quiz_question($question->id, $quiz);
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
}

/**
 * Submits (and optionally grades) an assignment for a user.
 *
 * @param stdClass $cm Course module.
 * @param stdClass $course Course.
 * @param int $userid Student id.
 * @param int|null $grade Grade out of 100, or null to leave it ungraded.
 * @param int $graderid Teacher id.
 */
function gamedev_submit_assignment(stdClass $cm, stdClass $course, int $userid, ?int $grade, int $graderid): void {
    global $DB, $USER;

    $assign = new assign(context_module::instance($cm->id), $cm, $course);
    $submission = $assign->get_user_submission($userid, true);
    $DB->insert_record('assignsubmission_onlinetext', [
        'assignment' => $assign->get_instance()->id,
        'submission' => $submission->id,
        'onlinetext' => '<p>Repositório: https://github.com/exemplo/meu-jogo</p>',
        'onlineformat' => FORMAT_HTML,
    ]);
    $submission->status = ASSIGN_SUBMISSION_STATUS_SUBMITTED;
    $submission->timemodified = time();
    $DB->update_record('assign_submission', $submission);

    if ($grade !== null) {
        $previous = $USER;
        \core\session\manager::set_user(core_user::get_user($graderid));
        $usergrade = $assign->get_user_grade($userid, true);
        $usergrade->grade = $grade;
        $usergrade->grader = $graderid;
        $assign->update_grade($usergrade);
        \core\session\manager::set_user($previous);
    }
}

/**
 * Stores a generated "pixel art" image as the course card image.
 *
 * @param stdClass $course The course.
 * @param string $colour Main colour (hex).
 */
function gamedev_course_image(stdClass $course, string $colour): void {
    $path = make_request_directory() . '/course.png';
    gamedev_pixel_png($path, 960, 480, $colour);
    get_file_storage()->create_file_from_pathname([
        'contextid' => context_course::instance($course->id)->id,
        'component' => 'course',
        'filearea' => 'overviewfiles',
        'itemid' => 0,
        'filepath' => '/',
        'filename' => 'capa.png',
    ], $path);
}

/**
 * Draws a dark pixel-grid image with a pixel gamepad, used for course cards and the badge.
 *
 * @param string $path Destination PNG path.
 * @param int $width Width in pixels.
 * @param int $height Height in pixels.
 * @param string $colour Main colour (hex).
 */
function gamedev_pixel_png(string $path, int $width, int $height, string $colour): void {
    $image = imagecreatetruecolor($width, $height);
    $rgb = fn($hex) => array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    $alloc = fn($hex) => imagecolorallocate($image, ...$rgb($hex));

    imagefill($image, 0, 0, $alloc('#15132b'));
    $grid = $alloc('#232046');
    $cell = max(8, intdiv(min($width, $height), 20));
    for ($x = 0; $x < $width; $x += $cell) {
        imageline($image, $x, 0, $x, $height, $grid);
    }
    for ($y = 0; $y < $height; $y += $cell) {
        imageline($image, 0, $y, $width, $y, $grid);
    }

    // Gamepad drawn on a 16x10 pixel grid (same shape as the theme logo).
    $shape = [
        '..XXXXXXXXXXXX..',
        '.XXXXXXXXXXXXXX.',
        'XXXYXXXXXXXCXXXX',
        'XXYYYXXXXXGXPXXX',
        'XXXYXXXXXXXWXXXX',
        'XXXXXXXXXXXXXXXX',
        'XXXXXX....XXXXXX',
        'XXXXX......XXXXX',
        '.XXX........XXX.',
        '................',
    ];
    $colours = ['X' => $alloc($colour), 'Y' => $alloc('#f59e0b'), 'C' => $alloc('#22d3ee'), 'G' => $alloc('#4ade80'),
        'P' => $alloc('#f472b6'), 'W' => $alloc('#fde68a')];
    $px = intdiv(min($width, $height), 18);
    $ox = intdiv($width - 16 * $px, 2);
    $oy = intdiv($height - 10 * $px, 2) + $px;
    foreach ($shape as $row => $line) {
        foreach (str_split($line) as $col => $char) {
            if (isset($colours[$char])) {
                imagefilledrectangle(
                    $image,
                    $ox + $col * $px,
                    $oy + $row * $px,
                    $ox + ($col + 1) * $px - 1,
                    $oy + ($row + 1) * $px - 1,
                    $colours[$char]
                );
            }
        }
    }
    imagepng($image, $path);
    imagedestroy($image);
}
