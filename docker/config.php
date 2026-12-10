<?php
// Configuração do Moodle para o ambiente Docker local (valores vêm das variáveis do docker-compose).
// phpcs:ignoreFile

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost    = getenv('MOODLE_DB_HOST') ?: 'db';
$CFG->dbname    = getenv('MOODLE_DB_NAME') ?: 'moodle';
$CFG->dbuser    = getenv('MOODLE_DB_USER') ?: 'moodle';
$CFG->dbpass    = getenv('MOODLE_DB_PASSWORD') ?: 'moodle';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = ['dbpersist' => 0, 'dbport' => 5432];

$CFG->wwwroot  = getenv('MOODLE_WWWROOT') ?: 'http://localhost:8090';
$CFG->dataroot = '/var/www/moodledata';
$CFG->admin    = 'admin';
$CFG->directorypermissions = 02777;

// Ambiente de demonstração: mostra erros e libera o cache de tema enquanto o tema é desenvolvido.
if (getenv('MOODLE_DEBUG') === '1') {
    $CFG->debug = E_ALL;
    $CFG->debugdisplay = 1;
    $CFG->themedesignermode = true;
}

// Banco e dataroot separados para os testes PHPUnit (seed/run-tests.sh).
$CFG->phpunit_prefix = 'phpu_';
$CFG->phpunit_dataroot = '/var/www/phpunitdata';

// O Moodle por padrão bloqueia requisições a hosts locais; o ambiente é só local.
$CFG->curlsecurityblockedhosts = '';

require_once(__DIR__ . '/lib/setup.php');
