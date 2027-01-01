<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Check one reading aloud.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_nika\pronunciation;

/**
 * Check one reading aloud.
 */
class check_reading extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'wordid' => new external_value(PARAM_INT, 'Word whose example was read'),
            'recording' => new external_value(PARAM_RAW, 'WAV, 16 kHz, mono, 16 bit, in base64'),
        ]);
    }

    /**
     * Check the reading of the current user. Stores nothing.
     *
     * @param int $wordid
     * @param string $recording
     * @return array[]
     */
    public static function execute(int $wordid, string $recording): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['wordid' => $wordid, 'recording' => $recording]);
        self::validate_context(\context_system::instance());
        if (isguestuser()) {
            throw new \moodle_exception('noguest');
        }
        return pronunciation::check((int) $USER->id, $params['wordid'], (string) base64_decode($params['recording'], true));
    }

    /**
     * Return value.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'text' => new external_value(PARAM_TEXT, 'Word of the sentence'),
            'status' => new external_value(PARAM_ALPHA, 'good, fair, again or missed'),
            'start' => new external_value(PARAM_FLOAT, 'Where the word begins in the recording, seconds'),
            'end' => new external_value(PARAM_FLOAT, 'Where it ends'),
            'hint' => new external_value(PARAM_TEXT, 'How to say it, may be empty'),
        ]));
    }
}
