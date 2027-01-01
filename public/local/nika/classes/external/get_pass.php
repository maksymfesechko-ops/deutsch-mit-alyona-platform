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
use local_nika\classroom;
use local_nika\demo;
use local_nika\request;

/**
 * A fresh pass for the live classroom, made at the moment somebody enters.
 */
class get_pass extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course, 0 for a trial lesson'),
            'groupid' => new external_value(PARAM_INT, 'Group'),
            'studentid' => new external_value(PARAM_INT, 'Student, 0 for the room of the group'),
            'visit' => new external_value(PARAM_ALPHANUM, 'Key of a guest, or demo and its number for the teacher', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Check the right to enter again and sign a pass.
     *
     * @param int $courseid
     * @param int $groupid
     * @param int $studentid
     * @param string $visit
     * @return array
     */
    public static function execute(int $courseid, int $groupid, int $studentid, string $visit = ''): array {
        global $PAGE, $USER;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['courseid' => $courseid, 'groupid' => $groupid, 'studentid' => $studentid, 'visit' => $visit],
        );
        if ($params['visit'] === '') {
            self::validate_context(\context_course::instance($params['courseid']));
            return ['pass' => classroom::own_pass($params['courseid'], $params['groupid'], $params['studentid'])];
        }
        // No validate_context() here: it asks for a login, and the guest has only the key.
        $PAGE->set_context(\context_system::instance());
        $host = isloggedin() && has_capability('local/nika:managerequests', \context_system::instance());
        if ($host && preg_match('/^demo(\d+)$/', $params['visit'], $found)) {
            return ['pass' => classroom::pass(demo::room((int) demo::get((int) $found[1])->id), "user-$USER->id", $USER->firstname, true)];
        }
        $request = request::by_key($params['visit']);
        if (!$request || !request::is_open($request)) {
            throw new \core\exception\moodle_exception('visit_invalid', 'local_nika');
        }
        return ['pass' => classroom::pass(request::room($request), "guest-$request->id", $request->name, false, classroom::rights())];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['pass' => new external_value(PARAM_RAW, 'Pass for the video server')]);
    }
}
