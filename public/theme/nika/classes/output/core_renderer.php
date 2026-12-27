<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Page elements the theme changes.
 *
 * @package    theme_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_nika\output;

/**
 * The page "My courses" opens with today's lesson instead of a bare title.
 */
class core_renderer extends \theme_boost\output\core_renderer {
    #[\Override]
    public function full_header() {
        if ($this->page->pagelayout === 'mycourses' && class_exists(\local_nika\today::class)) {
            $today = \local_nika\today::export();
            if ($today) {
                return $this->render_from_template('local_nika/today', $today);
            }
        }
        return parent::full_header();
    }
}
