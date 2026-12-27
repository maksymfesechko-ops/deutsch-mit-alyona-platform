<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Material of one lesson for the live classroom.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Material of one lesson for the live classroom.
 */
class get_lesson extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course'),
            'number' => new external_value(PARAM_INT, 'Lesson number'),
            'visit' => new external_value(PARAM_ALPHANUM, 'Key of a trial lesson, for guests without a login', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Read the phrases, the dialogue and the role play of a lesson.
     *
     * @param int $courseid
     * @param int $number
     * @param string $visit
     * @return array
     */
    public static function execute(int $courseid, int $number, string $visit = ''): array {
        global $PAGE;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['courseid' => $courseid, 'number' => $number, 'visit' => $visit],
        );
        $teacher = false;
        if ($params['visit'] !== '') {
            // No validate_context() here: it asks for a login, and the guest has only the key.
            if (\local_nika\request::by_key($params['visit'])?->status !== 'scheduled') {
                throw new \core\exception\moodle_exception('visit_invalid', 'local_nika');
            }
            $PAGE->set_context(\context_system::instance());
        } else {
            $context = \context_course::instance($params['courseid']);
            self::validate_context($context);
            $teacher = has_capability('local/nika:teach', $context);
        }
        $courseid = $params['courseid'] ?: \local_nika\request::courseid();
        return ['html' => \local_nika\material::for_class($courseid, $params['number'], $teacher)];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW, 'Lesson material'),
        ]);
    }
}
