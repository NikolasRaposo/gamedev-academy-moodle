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
 * Demo content for GameDev Academy: site settings, users and roles, courses, activities,
 * simulated progress and a web service token. Runs once from the container entrypoint.
 *
 * All passwords are TEST values for a local environment (see .env.example).
 *
 * @package    theme_gamedevacademy
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once(__DIR__ . '/lib.php');

if ($DB->record_exists('course', ['shortname' => 'INTROGAMES'])) {
    cli_writeln('Conteúdo de demonstração já existe; nada a fazer.');
    exit(0);
}

\core\session\manager::set_user(get_admin());
$gen = \core\test\phpunit\phpunit_util::get_data_generator();
$password = getenv('MOODLE_DEMO_PASSWORD') ?: 'Demo#2026';
$now = time();
$day = DAYSECS;
$syscontext = context_system::instance();

// 1. Site settings: theme, language, completion, front page and web services.
set_config('theme', 'gamedevacademy');
set_config('lang', 'pt_br');
set_config('timezone', 'America/Sao_Paulo');
set_config('enablecompletion', 1);
set_config('enablebadges', 1);
set_config('frontpage', '6');          // Not logged in: all courses.
set_config('frontpageloggedin', '5,6'); // Logged in: my courses, then all courses.
set_config('enablewebservices', 1);
set_config('webserviceprotocols', 'rest');
set_config('doclang', 'pt_br');
set_config('forcelogin', 0);         // Front page visible without logging in.
set_config('enablemyhome', 1);       // Moodle 5.3: keep the site home page (with the theme hero) enabled.
set_config('defaulthomepage', HOMEPAGE_SITE);
cli_writeln('Configurações do site aplicadas.');

// 2. Users. Same TEST password for everyone; usernames tell the role.
$people = [
    'aluno' => ['Ana', 'Souza'],
    'bruno' => ['Bruno', 'Lima'],
    'carla' => ['Carla', 'Mendes'],
    'diego' => ['Diego', 'Rocha'],
    'elisa' => ['Elisa', 'Prado'],
    'professor' => ['Paulo', 'Teixeira'],
    'gestor' => ['Gabriela', 'Nunes'],
    'integracao' => ['Integração', 'API'],
];
$users = [];
foreach ($people as $username => [$firstname, $lastname]) {
    $users[$username] = $gen->create_user([
        'username' => $username,
        'password' => $password,
        'firstname' => $firstname,
        'lastname' => $lastname,
        'email' => $username . '@gamedev.example',
        'lang' => 'pt_br',
        'city' => 'São Paulo',
        'country' => 'BR',
        'timezone' => '99',
    ]);
    // Open the block drawer on course pages so the player panel is visible at once.
    set_user_preference('drawer-open-block', true, $users[$username]->id);
}
cli_writeln('Usuários criados: ' . implode(', ', array_keys($users)));

// 3. Category and courses.
$category = $gen->create_category([
    'name' => 'Jogos Digitais',
    'idnumber' => 'JOGOS',
    'description' => 'Cursos da trilha de desenvolvimento de jogos digitais.',
]);

$course = $gen->create_course([
    'fullname' => 'Introdução ao Desenvolvimento de Jogos',
    'shortname' => 'INTROGAMES',
    'category' => $category->id,
    'format' => 'topics',
    'numsections' => 4,
    'enablecompletion' => 1,
    'showcompletionconditions' => 1,
    'summary' => '<p>Do conceito ao jogo publicado: game design, programação de gameplay em C# com Unity, '
        . 'arte e áudio, e publicação. Cada atividade concluída vale XP.</p>',
    'summaryformat' => FORMAT_HTML,
]);
$extracourses = [
    ['Pixel Art para Jogos 2D', 'PIXELART', '#0e7490', 'Paletas limitadas, sprites, tilesets e animação quadro a quadro.'],
    ['Game Design: Mecânicas e Balanceamento', 'GAMEDESIGN', '#b45309', 'Loops de jogo, curvas de dificuldade e playtests.'],
];
gamedev_course_image($course, '#6d28d9');
foreach ($extracourses as [$fullname, $shortname, $colour, $summary]) {
    $extra = $gen->create_course([
        'fullname' => $fullname,
        'shortname' => $shortname,
        'category' => $category->id,
        'enablecompletion' => 1,
        'numsections' => 3,
        'summary' => '<p>' . $summary . '</p>',
        'summaryformat' => FORMAT_HTML,
    ]);
    gamedev_course_image($extra, $colour);
    $gen->create_module('page', [
        'course' => $extra->id,
        'section' => 1,
        'name' => 'Apresentação do curso',
        'content' => '<p>' . $summary . '</p>',
        'completion' => COMPLETION_TRACKING_AUTOMATIC,
        'completionview' => 1,
    ]);
}
cli_writeln('Cursos criados.');

// 4. Sections ("levels") and activities.
$sections = [
    1 => ['Fase 1 · Fundamentos de Game Design', 'O que faz um jogo ser divertido: mecânicas, loops e objetivos.'],
    2 => ['Fase 2 · Programação de Gameplay (C# + Unity)', 'Scripts, física e o game loop na prática.'],
    3 => ['Fase 3 · Arte e Áudio', 'Pixel art, animação e efeitos sonoros que dão vida ao jogo.'],
    4 => ['Fase 4 · Publicação e Portfólio', 'Builds, publicação no itch.io e um portfólio que mostra o seu trabalho.'],
];
foreach ($sections as $num => [$name, $summary]) {
    $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $num], '*', MUST_EXIST);
    course_update_section($course, $section, ['name' => $name, 'summary' => '<p>' . $summary . '</p>',
        'summaryformat' => FORMAT_HTML]);
}

$viewcompletion = ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1];
$cms = [];
$cms['welcome'] = $gen->create_module('page', [
    'course' => $course->id, 'section' => 0, 'name' => 'Boas-vindas: como funciona o XP',
    'intro' => 'Leia antes de começar.',
    'content' => '<p>Neste curso cada atividade concluída vale <strong>100 XP</strong>, e atividades com nota dão até '
        . '<strong>50 XP</strong> de bônus. A cada 300 XP você sobe de nível. Acompanhe tudo no bloco '
        . '<em>GameDev XP</em>, na lateral.</p>',
] + $viewcompletion);
$cms['loops'] = $gen->create_module('page', [
    'course' => $course->id, 'section' => 1, 'name' => 'O que é um jogo? Mecânicas, loops e objetivos',
    'content' => '<p>Um jogo é um sistema de regras com objetivo, desafio e feedback. O <em>core loop</em> é a ação '
        . 'que o jogador repete: em um jogo de plataforma, correr → pular → coletar.</p>',
] + $viewcompletion);
$cms['quiz'] = $gen->create_module('quiz', [
    'course' => $course->id, 'section' => 1, 'name' => 'Quiz: conceitos de game design',
    'intro' => 'Três perguntas rápidas. Nota mínima 6.',
    'grade' => 10, 'gradepass' => 6, 'attempts' => 0,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1, 'completionpassgrade' => 1,
]);
$cms['csharp'] = $gen->create_module('page', [
    'course' => $course->id, 'section' => 2, 'name' => 'Seu primeiro script em C#: mover o jogador',
    'content' => '<p>No Unity, cada comportamento é um <code>MonoBehaviour</code>:</p><pre><code>'
        . "public class PlayerMovement : MonoBehaviour\n{\n    [SerializeField] float speed = 5f;\n\n"
        . "    void Update()\n    {\n        var input = new Vector2(Input.GetAxis(\"Horizontal\"), Input.GetAxis(\"Vertical\"));\n"
        . "        transform.Translate(input * speed * Time.deltaTime);\n    }\n}</code></pre>",
] + $viewcompletion);
$cms['h5p'] = $gen->create_module('h5pactivity', [
    'course' => $course->id, 'section' => 2, 'name' => 'Interativo: teste rápido de gameplay',
    'intro' => 'Atividade interativa em H5P.',
    'packagefilepath' => $CFG->dirroot . '/h5p/tests/fixtures/multiple-choice-2-6.h5p',
] + $viewcompletion);
$assigndefaults = [
    'course' => $course->id, 'grade' => 100, 'allowsubmissionsfromdate' => 0,
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 1,
    'assignsubmission_file_maxfiles' => 3, 'submissiondrafts' => 0,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1,
];
$cms['pong'] = $gen->create_module('assign', [
    'section' => 2, 'name' => 'Entrega: clone de Pong',
    'intro' => 'Envie o link do repositório e um GIF do seu Pong funcionando (duas raquetes, placar e bola).',
    'duedate' => $now + 5 * $day,
] + $assigndefaults);
$cms['pixelart'] = $gen->create_module('page', [
    'course' => $course->id, 'section' => 3, 'name' => 'Pixel art: paleta limitada e leitura de silhueta',
    'content' => '<p>Comece com no máximo 8 cores e teste a silhueta do personagem em preto: se ela for '
        . 'reconhecível, o sprite funciona em movimento.</p>',
] + $viewcompletion);
$cms['sprite'] = $gen->create_module('assign', [
    'section' => 3, 'name' => 'Entrega: sprite animado do personagem',
    'intro' => 'Envie um spritesheet com o ciclo de corrida (4 a 8 quadros) do seu personagem.',
    'duedate' => $now - 2 * $day,
] + $assigndefaults);
$cms['build'] = $gen->create_module('page', [
    'course' => $course->id, 'section' => 4, 'name' => 'Build para Web (WebGL) e publicação no itch.io',
    'content' => '<p>Gere a build WebGL, compacte a pasta e publique como projeto HTML no itch.io.</p>',
] + $viewcompletion);
$cms['final'] = $gen->create_module('assign', [
    'section' => 4, 'name' => 'Projeto final: jogo completo publicado',
    'intro' => 'Publique seu jogo e envie o link, um trailer curto e um post-mortem de uma página.',
    'duedate' => $now + 20 * $day,
] + $assigndefaults);
$gen->create_module('forum', [
    'course' => $course->id, 'section' => 4, 'name' => 'Fórum: mostre seu protótipo',
    'intro' => 'Poste prints e peça feedback dos colegas.',
]);
gamedev_quiz_questions($gen, $cms['quiz']);
cli_writeln('Atividades criadas.');

// 5. Enrolments and role assignments (profiles and permissions demo).
foreach (['aluno', 'bruno', 'carla', 'diego', 'elisa'] as $username) {
    $gen->enrol_user($users[$username]->id, $course->id, 'student');
}
$gen->enrol_user($users['professor']->id, $course->id, 'editingteacher');
foreach ($extracourses as [, $shortname]) {
    $extraid = $DB->get_field('course', 'id', ['shortname' => $shortname]);
    $gen->enrol_user($users['aluno']->id, $extraid, 'student');
    $gen->enrol_user($users['professor']->id, $extraid, 'editingteacher');
}

// The manager ("gestor") only manages the "Jogos Digitais" category, not the whole site.
$managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
role_assign($managerrole, $users['gestor']->id, context_coursecat::instance($category->id));

// A custom role for the integration account, allowed only to read the XP API.
$apirole = create_role(
    'Integração (API GameDev XP)',
    'gamedevapi',
    'Conta de sistema que lê os indicadores do GameDev XP pela API REST.',
    ''
);
set_role_contextlevels($apirole, [CONTEXT_SYSTEM]);
foreach (
    ['webservice/rest:use', 'block/gamedevxp:viewreport', 'moodle/course:view',
        'moodle/course:viewparticipants', 'moodle/user:viewdetails'] as $capability
) {
    assign_capability($capability, CAP_ALLOW, $apirole, $syscontext->id);
}
role_assign($apirole, $users['integracao']->id, $syscontext);
cli_writeln('Inscrições e papéis atribuídos.');

// 6. Block on the course page.
$page = new moodle_page();
$page->set_course($course);
$page->set_pagelayout('course');
$page->set_pagetype('course-view-' . $course->format);
$page->blocks->add_region('side-pre');
$page->blocks->add_block('gamedevxp', 'side-pre', -10, false, 'course-view-*');

// 7. Simulated progress, so the panel and the report have something to show.
$teacherid = $users['professor']->id;
$progress = [
    'aluno' => ['welcome', 'loops', 'quiz' => 9, 'csharp', 'h5p', 'pong' => 100, 'pixelart'],
    'bruno' => ['welcome', 'loops', 'quiz' => 10, 'csharp'],
    'carla' => ['welcome', 'loops', 'quiz' => 8, 'csharp', 'h5p', 'pong' => 85, 'pixelart', 'sprite' => 90, 'build'],
    'diego' => ['welcome'],
    'elisa' => [],
];
$completion = new completion_info($course);
foreach ($progress as $username => $items) {
    $userid = $users[$username]->id;
    foreach ($items as $key => $value) {
        [$key, $grade] = is_int($key) ? [$value, null] : [$key, $value];
        $cm = get_coursemodule_from_id('', $cms[$key]->cmid, $course->id, false, MUST_EXIST);
        if ($cm->modname === 'quiz') {
            grade_update('mod/quiz', $course->id, 'mod', 'quiz', $cm->instance, 0, ['userid' => $userid, 'rawgrade' => $grade]);
            $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
        } else if ($cm->modname === 'assign') {
            gamedev_submit_assignment($cm, $course, $userid, $grade, $teacherid);
            $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
        } else {
            $completion->set_module_viewed($cm, $userid);
        }
    }
}
cli_writeln('Progresso simulado registrado.');

// 8. A course badge, awarded to whoever finished level 1.
try {
    $badge = $gen->get_plugin_generator('core_badges')->create_badge([
        'name' => 'Game Designer Iniciante',
        'description' => 'Concluiu a Fase 1: Fundamentos de Game Design.',
        'type' => BADGE_TYPE_COURSE,
        'courseid' => $course->id,
        'issuername' => 'GameDev Academy',
        'issuercontact' => 'contato@gamedev.example',
        'issuerurl' => $CFG->wwwroot,
        'language' => 'pt_br',
        'status' => BADGE_STATUS_ACTIVE,
    ]);
    $image = make_request_directory() . '/badge.png';
    gamedev_pixel_png($image, 256, 256, '#6d28d9');
    badges_process_badge_image($badge, $image);
    foreach (['aluno', 'bruno', 'carla'] as $username) {
        $badge->issue($users[$username]->id, true);
    }
    cli_writeln('Emblema criado e concedido.');
} catch (Throwable $e) {
    cli_problem('Emblema não criado: ' . $e->getMessage());
}

// 9. Web service token for the integration account (REST demo).
$service = $DB->get_record('external_services', ['shortname' => 'gamedevxp_api'], '*', MUST_EXIST);
$DB->insert_record('external_services_users', [
    'externalserviceid' => $service->id,
    'userid' => $users['integracao']->id,
    'timecreated' => $now,
]);
$token = \core_external\util::generate_token(
    EXTERNAL_TOKEN_PERMANENT,
    $service,
    $users['integracao']->id,
    $syscontext,
    0,
    '',
    'Demo GameDev XP'
);
file_put_contents($CFG->dataroot . '/gamedevxp_ws_token.txt', $token . PHP_EOL);
cli_writeln('Token da API salvo em moodledata/gamedevxp_ws_token.txt');

purge_all_caches();
cli_writeln('Seed concluído. Curso id=' . $course->id);
