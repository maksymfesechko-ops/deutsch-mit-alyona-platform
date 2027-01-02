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
    /**
     * The teacher beside the login form.
     *
     * @return array|null name and photo, null when there is nothing the public may see
     */
    public function teacher_face(): ?array {
        return class_exists(\local_nika\teacher::class) ? \local_nika\teacher::face() : null;
    }

    /**
     * Address of the page where people tell the team what does not work. It stands in the bar at the top of every page.
     *
     * @return string empty when reports are switched off
     */
    public function report_url(): string {
        return class_exists(\local_nika\ticket::class) && \local_nika\ticket::is_open() ? (new \core\url('/local/nika/ticket.php'))->out(false) : '';
    }

    #[\Override]
    public function full_header() {
        $note = '';
        if (class_exists(\local_nika\material::class) && isloggedin() && !isguestuser() && \local_nika\material::is_preview()) {
            $note = \html_writer::tag('p', get_string('preview_note', 'local_nika'), ['class' => 'nk-preview']);
        }
        if ($this->page->pagelayout === 'mycourses' && class_exists(\local_nika\today::class)) {
            $today = \local_nika\today::export();
            if ($today) {
                return $note . $this->render_from_template('local_nika/today', $today);
            }
        }
        return $note . parent::full_header();
    }
}
