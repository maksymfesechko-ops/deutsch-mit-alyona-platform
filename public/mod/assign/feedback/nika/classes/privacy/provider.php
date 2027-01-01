<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace assignfeedback_nika\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;
use mod_assign\privacy\useridlist;

/**
 * What is stored about a person: the mistakes the teacher has chosen to show. The assignment knows whose they are.
 *
 * @package    assignfeedback_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \mod_assign\privacy\assignfeedback_provider,
    \mod_assign\privacy\assignfeedback_user_provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        return $collection->add_database_table('assignfeedback_nika', [
            'assignment' => 'privacy:metadata:assignment',
            'grade' => 'privacy:metadata:grade',
            'hints' => 'privacy:metadata:hints',
        ], 'privacy:metadata');
    }

    #[\Override]
    public static function get_context_for_userid_within_feedback(int $userid, contextlist $contextlist) {
    }

    #[\Override]
    public static function get_student_user_ids(useridlist $useridlist) {
    }

    #[\Override]
    public static function get_userids_from_context(userlist $userlist) {
    }

    #[\Override]
    public static function export_feedback_user_data(assign_plugin_request_data $exportdata) {
        global $DB;
        $hints = $DB->get_field('assignfeedback_nika', 'hints', ['grade' => $exportdata->get_pluginobject()->id]);
        if ($hints !== false) {
            writer::with_context($exportdata->get_context())->export_data(
                array_merge($exportdata->get_subcontext(), [get_string('pluginname', 'assignfeedback_nika')]),
                (object) ['hints' => json_decode($hints)],
            );
        }
    }

    #[\Override]
    public static function delete_feedback_for_context(assign_plugin_request_data $requestdata) {
        global $DB;
        $DB->delete_records('assignfeedback_nika', ['assignment' => $requestdata->get_assignid()]);
    }

    #[\Override]
    public static function delete_feedback_for_grade(assign_plugin_request_data $requestdata) {
        global $DB;
        $DB->delete_records('assignfeedback_nika', ['grade' => $requestdata->get_pluginobject()->id]);
    }

    #[\Override]
    public static function delete_feedback_for_grades(assign_plugin_request_data $deletedata) {
        global $DB;
        $DB->delete_records_list('assignfeedback_nika', 'grade', $deletedata->get_gradeids());
    }
}
