<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_nika\desk;

/**
 * Save what the teacher notes at the desk during a live lesson.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_desk extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'lessonid' => new external_value(PARAM_INT, 'Live lesson'),
            'userid' => new external_value(PARAM_INT, 'Student, 0 for the lesson itself'),
            'field' => new external_value(PARAM_ALPHA, 'step, note, points or present'),
            'value' => new external_value(PARAM_TEXT, 'New value'),
        ]);
    }

    /**
     * Save.
     *
     * @param int $lessonid
     * @param int $userid
     * @param string $field
     * @param string $value
     * @return array
     */
    public static function execute(int $lessonid, int $userid, string $field, string $value): array {
        global $DB;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['lessonid' => $lessonid, 'userid' => $userid, 'field' => $field, 'value' => $value],
        );
        $lesson = $DB->get_record('local_nika_lesson', ['id' => $params['lessonid']], '*', MUST_EXIST);
        $context = \context_course::instance($lesson->courseid);
        self::validate_context($context);
        require_capability('local/nika:teach', $context);
        desk::save($lesson, $params['userid'], $params['field'], $params['value']);
        return ['begun' => (int) $DB->get_field('local_nika_lesson', 'timebegun', ['id' => $lesson->id])];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['begun' => new external_value(PARAM_INT, 'When the lesson began, 0 before')]);
    }
}
