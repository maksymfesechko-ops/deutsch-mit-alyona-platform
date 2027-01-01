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
use local_nika\talk;

/**
 * Begin a talk with the artificial partner.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class start_talk extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(['topic' => new external_value(PARAM_ALPHANUMEXT, 'Situation, or lesson and role')]);
    }

    /**
     * Check consent, minutes and money, and sign a pass.
     *
     * @param string $topic
     * @return array
     */
    public static function execute(string $topic): array {
        $params = self::validate_parameters(self::execute_parameters(), ['topic' => $topic]);
        self::validate_context(\context_system::instance());
        return talk::start($params['topic']);
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'pass' => new external_value(PARAM_RAW, 'Pass for the video server'),
            'seconds' => new external_value(PARAM_INT, 'The longest the talk may take'),
        ]);
    }
}
