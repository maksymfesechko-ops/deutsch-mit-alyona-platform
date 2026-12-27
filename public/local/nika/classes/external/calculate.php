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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_nika\economy;

/**
 * Calculate the economy of a package without saving anything.
 */
class calculate extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'values' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHAEXT, 'Parameter'),
                'value' => new external_value(PARAM_RAW_TRIMMED, 'As typed'),
            ])),
        ]);
    }

    /**
     * Calculate.
     *
     * @param array[] $values
     * @return array
     */
    public static function execute(array $values): array {
        global $OUTPUT;
        $params = self::validate_parameters(self::execute_parameters(), ['values' => $values]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/nika:manageschool', $context);
        $typed = array_column($params['values'], 'value', 'name');
        return ['html' => $OUTPUT->render_from_template('local_nika/economy_result', economy::export(economy::clean(economy::from_form($typed))))];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['html' => new external_value(PARAM_RAW, 'The result as a piece of the page')]);
    }
}
