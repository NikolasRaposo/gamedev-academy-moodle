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
 * Block instance settings.
 *
 * @package    block_gamedevxp
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_gamedevxp_edit_form extends block_edit_form {
    /**
     * Adds the block specific fields.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        $mform->addElement('text', 'config_title', get_string('configtitle', 'block_gamedevxp'));
        $mform->setType('config_title', PARAM_TEXT);

        $mform->addElement('advcheckbox', 'config_showranking', get_string('configshowranking', 'block_gamedevxp'));
        $mform->addHelpButton('config_showranking', 'configshowranking', 'block_gamedevxp');
        $mform->setDefault('config_showranking', 1);
    }
}
