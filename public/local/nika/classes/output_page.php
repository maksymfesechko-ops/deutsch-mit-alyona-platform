<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * Common start and answers of the school's own pages.
 */
class output_page {
    /**
     * Prepare a page of the school.
     *
     * @param string $name file name without php, also the name of the title string and of the menu item
     * @param array $params
     * @param string $title other title than the menu item
     */
    public static function start(string $name, array $params = [], string $title = ''): void {
        global $PAGE;
        require_login(null, false);
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url("/local/nika/$name.php", $params);
        $PAGE->set_pagelayout('standard');
        $PAGE->add_body_class('nika-page');
        $title = $title ?: get_string($name, 'local_nika');
        $PAGE->set_title($title);
        $PAGE->set_heading($title);
        $PAGE->set_primary_active_tab("local_nika_$name");
    }

    /**
     * The course a teacher works in.
     *
     * @return array the id and the context
     */
    public static function teacher_course(): array {
        $courseid = classroom::courseid(optional_param('course', 0, PARAM_INT));
        $context = \context_course::instance($courseid);
        require_capability('local/nika:teach', $context);
        return [$courseid, $context];
    }

    /**
     * Links to the same page for the other courses of a teacher: those with groups, and the ones that follow them.
     *
     * @param \core\url $page
     * @param string $field name of the parameter with the course
     * @param int $courseid the course that is shown
     * @return array[] empty when there is only one
     */
    public static function courses(\core\url $page, string $field, int $courseid): array {
        global $DB;
        $courses = classroom::teaching();
        foreach ([...array_keys($courses), $courseid] as $id) {
            foreach ([$id, course_pack::next($id)] as $one) {
                if ($one && !isset($courses[$one]) && has_capability('local/nika:teach', \context_course::instance($one))) {
                    $courses[$one] = $DB->get_field('course', 'shortname', ['id' => $one]);
                }
            }
        }
        ksort($courses);
        return count($courses) < 2 ? [] : array_map(fn($id, $name) => [
            'name' => format_string($name),
            'url' => (new \core\url($page, [$field => $id]))->out(false),
            'current' => $id === $courseid,
        ], array_keys($courses), $courses);
    }

    /**
     * Do what a form asks for and go back. A refusal is shown as a message, nothing has been changed then.
     *
     * @param callable $action
     * @param \core\url|null $back
     */
    public static function act(callable $action, ?\core\url $back = null): void {
        global $PAGE;
        require_sesskey();
        $back ??= $PAGE->url;
        try {
            $message = $action();
        } catch (\core\exception\moodle_exception $problem) {
            if ($problem instanceof \dml_exception || $problem instanceof \coding_exception) {
                throw $problem;
            }
            redirect($back, $problem->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
        }
        redirect($back, $message ?: get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    /**
     * Print a template inside the page.
     *
     * @param string $template
     * @param array $data
     */
    public static function show(string $template, array $data): void {
        global $OUTPUT, $PAGE;
        echo $OUTPUT->header();
        echo $OUTPUT->render_from_template("local_nika/$template", $data + ['action' => $PAGE->url->out(false), 'sesskey' => sesskey()]);
        echo $OUTPUT->footer();
    }

    /**
     * Choices of a select field.
     *
     * @param string $prefix strings are named prefix_key
     * @param string[] $keys
     * @param string $current
     * @return array[]
     */
    public static function options(string $prefix, array $keys, string $current): array {
        return array_map(fn($key) => [
            'key' => $key,
            'name' => get_string("{$prefix}_$key", 'local_nika'),
            'selected' => $key === $current,
        ], $keys);
    }

    /**
     * A date and time for people.
     *
     * @param int $time
     * @return string empty for 0
     */
    public static function time(int $time): string {
        return $time ? userdate($time, '%d.%m.%Y, %H:%M') : '';
    }
}
