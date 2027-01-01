<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hook callbacks.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

/**
 * Hook callbacks.
 */
class hook_callbacks {
    /**
     * Keep the website out of search engines until the school opens it. Personal pages always stay out.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function add_robots(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE;
        if (!site::is_open() || $PAGE->has_set_url() && str_ends_with($PAGE->url->get_path(), '/visit.php')) {
            $hook->add_html('<meta name="robots" content="noindex, nofollow">');
        }
    }

    /**
     * Let the phrases of a lesson speak on a click. Without the script the link opens the sound itself.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function add_sound(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE;
        if (in_array($PAGE->pagetype, ['mod-page-view', 'mod-quiz-attempt'])) {
            $PAGE->requires->js_call_amd('local_nika/sound', 'init');
        }
    }

    /**
     * The photograph above the situation of a lesson, chosen by the theme.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function add_photo(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE;
        if ($PAGE->pagetype !== 'mod-page-view' || !$PAGE->cm) {
            return;
        }
        $section = $PAGE->cm->get_section_info();
        $name = photo::of((string) $section->name, (int) $section->sectionnum);
        $hook->add_html('<style>:root { --lesson-photo-box: block; --lesson-photo: url("' . photo::url($name) . '"); }'
            . ' @media (max-width: 600px) { :root { --lesson-photo: url("' . photo::url($name, true) . '"); } }</style>');
    }

    /**
     * Add the pages of the school to the main menu, for each role only its own.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function extend_primary_navigation(\core\hook\navigation\primary_extend $hook): void {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return;
        }
        // The first page after logging in is the plan for today. The website is one click on the logo away.
        $view = $hook->get_primaryview();
        $view->find('home', null)?->remove();
        if ($today = $view->find('mycourses', null)) {
            $today->text = get_string('today', 'local_nika');
        }
        $system = \context_system::instance();
        $courseid = classroom::my_course();
        $teacher = $courseid && has_capability('local/nika:teach', \context_course::instance($courseid));
        $pages = [
            'classroom' => (bool) $courseid,
            'schedule' => (bool) $courseid,
            'trainer' => $courseid && !$teacher,
            'pronunciation' => $courseid && pronunciation::is_open((int) $USER->id),
            'talk' => $courseid && talk::is_open(),
            'progress' => $courseid && !$teacher,
            'students' => $teacher,
            'materials' => $teacher,
            'requests' => has_capability('local/nika:managerequests', $system),
            'panel' => has_capability('local/nika:manageschool', $system),
            'money' => has_capability('local/nika:managemoney', $system),
        ];
        foreach (array_keys(array_filter($pages)) as $page) {
            $view->add(
                get_string($page, 'local_nika'),
                new \core\url("/local/nika/$page.php"),
                \navigation_node::TYPE_CUSTOM,
                null,
                "local_nika_$page",
            );
        }
    }
}
