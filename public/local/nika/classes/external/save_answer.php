<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Store one trainer answer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_nika\trainer;

/**
 * Store one trainer answer.
 */
class save_answer extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'wordid' => new external_value(PARAM_INT, 'Word'),
            'known' => new external_value(PARAM_BOOL, 'Whether the user knew it'),
        ]);
    }

    /**
     * Store the answer for the current user.
     *
     * @param int $wordid
     * @param bool $known
     * @return array
     */
    public static function execute(int $wordid, bool $known): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['wordid' => $wordid, 'known' => $known]);
        self::validate_context(\context_system::instance());
        if (isguestuser()) {
            throw new \moodle_exception('noguest');
        }
        $record = trainer::answer($USER->id, $params['wordid'], $params['known']);
        return ['box' => $record->box, 'timedue' => $record->timedue];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'box' => new external_value(PARAM_INT, 'New box'),
            'timedue' => new external_value(PARAM_INT, 'Next repetition'),
        ]);
    }
}
