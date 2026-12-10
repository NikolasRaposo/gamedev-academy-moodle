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

namespace theme_gamedevacademy\output;

use moodle_url;

/**
 * Core renderer overrides: web fonts, default logo and the front page hero.
 *
 * @package    theme_gamedevacademy
 * @copyright  2026 Nikolas Raposo
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Adds the theme web fonts to the page head.
     *
     * @return string
     */
    public function standard_head_html() {
        $fonts = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700'
            . '&family=Space+Grotesk:wght@500;700&display=swap';
        $html = '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
        $html .= '<link rel="stylesheet" href="' . s($fonts) . '">' . "\n";
        return $html . parent::standard_head_html();
    }

    /**
     * Uses the theme logo when the site has no compact logo uploaded.
     *
     * @param int $maxwidth Maximum width.
     * @param int $maxheight Maximum height.
     * @return moodle_url|false
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        $url = parent::get_compact_logo_url($maxwidth, $maxheight);
        return $url ?: $this->image_url('logo', 'theme_gamedevacademy');
    }

    /**
     * Prepends the "start your quest" hero to the front page header.
     *
     * @return string
     */
    public function full_header() {
        $header = parent::full_header();
        if ($this->page->pagelayout !== 'frontpage') {
            return $header;
        }
        return $this->render_from_template('theme_gamedevacademy/hero', $this->hero_context()) . $header;
    }

    /**
     * Builds the template context for the front page hero.
     *
     * @return array
     */
    protected function hero_context(): array {
        $theme = \theme_config::load('gamedevacademy');
        $title = trim($theme->settings->herotitle ?? '');
        $subtitle = trim($theme->settings->herosubtitle ?? '');

        $tracks = [];
        $icons = ['design' => 'fa-chess-knight', 'code' => 'fa-code', 'art' => 'fa-palette', 'ship' => 'fa-rocket'];
        foreach ($icons as $key => $icon) {
            $tracks[] = [
                'icon' => $icon,
                'title' => get_string('track_' . $key, 'theme_gamedevacademy'),
                'text' => get_string('track_' . $key . '_desc', 'theme_gamedevacademy'),
            ];
        }

        return [
            'kicker' => get_string('herokicker', 'theme_gamedevacademy'),
            'title' => format_string($title !== '' ? $title : get_string('herotitle_default', 'theme_gamedevacademy')),
            'subtitle' => format_string($subtitle !== '' ? $subtitle : get_string('herosubtitle_default', 'theme_gamedevacademy')),
            'courseurl' => (new moodle_url('/course/index.php'))->out(false),
            'loginurl' => isloggedin() && !isguestuser() ? null : (new moodle_url('/login/index.php'))->out(false),
            'tracks' => $tracks,
        ];
    }
}
