<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Privacy provider.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_nika\duty;
use local_nika\ticket;

/**
 * Privacy provider: trainer progress, the schedule, attendance, orders, and the trial request a user came from.
 *
 * Orders and their journal are business records that the law tells the school to keep. When a user is deleted they stay
 * with the number of the former account only, free texts about the person are removed.
 * What the staff approved, booked or decided stays for the same reason.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_nika_progress', [
            'userid' => 'privacy:userid',
            'wordid' => 'privacy:wordid',
            'box' => 'privacy:box',
            'timedue' => 'privacy:timedue',
        ], 'privacy:progress');
        $collection->add_database_table('local_nika_request', [
            'name' => 'privacy:name',
            'contact' => 'privacy:contact',
            'level' => 'level_short',
            'goal' => 'goal_short',
            'source' => 'source',
            'answers' => 'diagnose',
            'trialtime' => 'trialtime',
            'userid' => 'privacy:userid',
        ], 'privacy:request');
        $collection->add_database_table('local_nika_lesson', [
            'studentid' => 'privacy:userid',
            'timestart' => 'schedule_start',
        ], 'schedule');
        $collection->add_database_table('local_nika_attendance', [
            'userid' => 'privacy:userid',
            'status' => 'students_attendance',
        ], 'privacy:attendance');
        $collection->add_database_table('local_nika_mark', [
            'userid' => 'privacy:userid', 'points' => 'desk_points', 'note' => 'desk_note', 'nextstep' => 'today_nextstep', 'present' => 'students_attendance',
        ], 'privacy:mark');
        $collection->add_database_table('local_nika_admission', ['userid' => 'privacy:userid', 'decision' => 'admission', 'word' => 'admission_word'], 'admission');
        $collection->add_database_table('local_nika_order', [
            'userid' => 'privacy:userid',
            'number' => 'money_number',
            'amount' => 'money_price',
            'discountreason' => 'money_reasonfield',
            'answernote' => 'renewal_note',
            'teacherword' => 'report',
        ], 'privacy:order');
        $collection->add_database_table('local_nika_goal', ['userid' => 'privacy:userid', 'goal' => 'goal'], 'goal');
        $collection->add_database_table('local_nika_training', ['userid' => 'privacy:userid', 'topic' => 'training', 'timedue' => 'privacy:timedue'], 'trainings');
        $collection->add_database_table('local_nika_consent', [
            'userid' => 'privacy:userid', 'item' => 'privacy:consent', 'timecreated' => 'privacy:when', 'timewithdrawn' => 'talk_withdraw',
        ], 'privacy:consent');
        $collection->add_database_table('local_nika_talk', [
            'userid' => 'privacy:userid', 'topic' => 'talk_topic', 'seconds' => 'privacy:talkseconds', 'timecreated' => 'privacy:when',
        ], 'privacy:talk');
        $collection->add_database_table('local_nika_refund', [
            'amount' => 'money_amount',
            'reason' => 'money_reasonfield',
        ], 'privacy:order');
        $collection->add_database_table('local_nika_teacher', ['userid' => 'privacy:userid', 'data' => 'privacy:teacher', 'hours' => 'time_hours'], 'privacy:teacher');
        $collection->add_database_table('local_nika_ticket', [
            'userid' => 'privacy:userid', 'text' => 'ticket_text', 'page' => 'privacy:ticketpage', 'device' => 'privacy:ticketdevice', 'answer' => 'ticket_answer',
            'points' => 'awards_points',
        ], 'privacy:ticket');
        $collection->add_subsystem_link('core_files', [], 'privacy:ticketfiles');
        $collection->add_external_location_link('claudeteam', ['text' => 'ticket_text', 'files' => 'ticket_files'], 'privacy:claudeteam');
        foreach (['material', 'entry', 'gate', 'change'] as $table) {
            $collection->add_database_table("local_nika_$table", ['userid' => 'privacy:staff'], 'privacy:records');
        }
        $collection->add_user_preference(duty::PREFERENCE, 'privacy:duties');
        $collection->add_external_location_link('livekit', [
            'userid' => 'privacy:userid',
            'firstname' => 'privacy:name',
        ], 'privacy:livekit');
        $collection->add_external_location_link('pronunciation', ['voice' => 'privacy:voice'], 'privacy:pronunciation');
        $collection->add_external_location_link('claude', ['words' => 'privacy:words'], 'privacy:claude');
        return $collection;
    }

    #[\Override]
    public static function export_user_preferences(int $userid): void {
        $ticks = get_user_preferences(duty::PREFERENCE, null, $userid);
        if ($ticks !== null) {
            writer::export_user_preference('local_nika', duty::PREFERENCE, $ticks, get_string('privacy:duties', 'local_nika'));
        }
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql(
            "SELECT ctx.id FROM {context} ctx
              WHERE ctx.contextlevel = :level AND (
                       EXISTS (SELECT 1 FROM {local_nika_progress} p WHERE p.userid = :userid1)
                    OR EXISTS (SELECT 1 FROM {local_nika_request} r WHERE r.userid = :userid2)
                    OR EXISTS (SELECT 1 FROM {local_nika_lesson} l WHERE l.studentid = :userid3)
                    OR EXISTS (SELECT 1 FROM {local_nika_attendance} a WHERE a.userid = :userid4)
                    OR EXISTS (SELECT 1 FROM {local_nika_order} o WHERE o.userid = :userid5)
                    OR EXISTS (SELECT 1 FROM {local_nika_teacher} t WHERE t.userid = :userid6)
                    OR EXISTS (SELECT 1 FROM {local_nika_goal} g WHERE g.userid = :userid7)
                    OR EXISTS (SELECT 1 FROM {local_nika_training} x WHERE x.userid = :userid8)
                    OR EXISTS (SELECT 1 FROM {local_nika_consent} c WHERE c.userid = :userid9)
                    OR EXISTS (SELECT 1 FROM {local_nika_talk} k WHERE k.userid = :userid10)
                    OR EXISTS (SELECT 1 FROM {local_nika_mark} m WHERE m.userid = :userid11)
                    OR EXISTS (SELECT 1 FROM {local_nika_admission} d WHERE d.userid = :userid12)
                    OR EXISTS (SELECT 1 FROM {local_nika_ticket} v WHERE v.userid = :userid13))",
            ['level' => CONTEXT_SYSTEM] + array_fill_keys(['userid1', 'userid2', 'userid3', 'userid4', 'userid5', 'userid6', 'userid7', 'userid8', 'userid9', 'userid10', 'userid11', 'userid12', 'userid13'], $userid),
        );
        return $list;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context() instanceof \context_system) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_progress}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_request} WHERE userid > 0', []);
            $userlist->add_from_sql('studentid', 'SELECT studentid FROM {local_nika_lesson} WHERE studentid > 0', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_attendance}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_goal}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_mark}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_admission}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_training}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_consent}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_talk}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_ticket} WHERE userid > 0', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_order} WHERE userid > 0', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_nika_teacher} WHERE userid > 0', []);
        }
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $sql = 'SELECT p.id, w.word, p.box, p.timedue
                      FROM {local_nika_progress} p JOIN {local_nika_word} w ON w.id = p.wordid
                     WHERE p.userid = ?';
            $userid = $contextlist->get_user()->id;
            $fields = 'id, name, contact, level, format, goal, status, trialtime, timecreated';
            writer::with_context($context)->export_data([get_string('pluginname', 'local_nika')], (object) [
                'words' => array_values($DB->get_records_sql($sql, [$userid])),
                'requests' => array_values($DB->get_records('local_nika_request', ['userid' => $userid], '', $fields)),
                'lessons' => array_values($DB->get_records('local_nika_lesson', ['studentid' => $userid], '', 'id, number, timestart')),
                'attendance' => array_values($DB->get_records_sql(
                    'SELECT a.id, l.number, l.timestart, a.status FROM {local_nika_attendance} a JOIN {local_nika_lesson} l ON l.id = a.lessonid
                      WHERE a.userid = ?',
                    [$userid],
                )),
                'orders' => array_values($DB->get_records('local_nika_order', ['userid' => $userid], '', 'id, number, lessons, amount, discount, discountreason, status, answer, answerreason, answernote, teacherword, timecreated')),
                'marks' => array_values($DB->get_records_sql(
                    'SELECT m.id, l.number, l.timestart, m.points, m.note, m.nextstep FROM {local_nika_mark} m JOIN {local_nika_lesson} l ON l.id = m.lessonid
                      WHERE m.userid = ?',
                    [$userid],
                )),
                'admissions' => array_values($DB->get_records('local_nika_admission', ['userid' => $userid], '', 'id, decision, word, timecreated')),
                'goal' => array_values($DB->get_records('local_nika_goal', ['userid' => $userid], '', 'id, goal')),
                'trainings' => array_values($DB->get_records('local_nika_training', ['userid' => $userid], '', 'id, topic, step, timedue')),
                'consents' => array_values($DB->get_records('local_nika_consent', ['userid' => $userid], '', 'id, item, version, timecreated, timewithdrawn')),
                'talks' => array_values($DB->get_records('local_nika_talk', ['userid' => $userid], '', 'id, topic, seconds, timecreated')),
                'tickets' => array_values($DB->get_records('local_nika_ticket', ['userid' => $userid], '', 'id, kind, text, page, device, status, answer, points, timecreated')),
                'journal' => array_values($DB->get_records_sql(
                    'SELECT p.id, o.number, e.type, e.timeeffective, p.account, p.amount
                       FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid JOIN {local_nika_order} o ON o.id = e.orderid
                      WHERE o.userid = ?',
                    [$userid],
                )),
                'teacher' => array_values($DB->get_records('local_nika_teacher', ['userid' => $userid], '', 'id, data, hours, reserve')),
                'refunds' => array_values($DB->get_records_sql(
                    'SELECT r.id, o.number, r.amount, r.reason, r.status FROM {local_nika_refund} r JOIN {local_nika_order} o ON o.id = r.orderid WHERE o.userid = ?',
                    [$userid],
                )),
            ]);
            foreach ($DB->get_fieldset_select('local_nika_ticket', 'id', 'userid = ?', [$userid]) as $id) {
                writer::with_context($context)->export_area_files([get_string('tickets', 'local_nika')], 'local_nika', 'ticket', $id);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_system) {
            $DB->delete_records('local_nika_progress');
            $DB->delete_records('local_nika_request');
            $DB->delete_records('local_nika_goal');
            $DB->delete_records('local_nika_mark');
            $DB->delete_records('local_nika_admission');
            $DB->delete_records('local_nika_training');
            $DB->delete_records('local_nika_consent');
            $DB->delete_records('local_nika_talk');
            $DB->delete_records_select('local_nika_lesson', 'studentid > 0');
            $DB->delete_records('local_nika_attendance');
            ticket::forget($DB->get_fieldset_select('local_nika_ticket', 'DISTINCT userid', ''));
            self::forget_teachers($DB->get_fieldset_select('local_nika_teacher', 'userid', 'userid > 0'));
            self::forget_reasons($DB->get_fieldset_select('local_nika_order', 'id', ''));
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                self::delete_users([$contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context() instanceof \context_system) {
            self::delete_users($userlist->get_userids());
        }
    }

    /**
     * Delete everything the plugin knows about some users.
     *
     * @param int[] $userids
     */
    private static function delete_users(array $userids): void {
        global $DB;
        $DB->delete_records_list('local_nika_progress', 'userid', $userids);
        $DB->delete_records_list('local_nika_request', 'userid', $userids);
        $DB->delete_records_list('local_nika_goal', 'userid', $userids);
        $DB->delete_records_list('local_nika_mark', 'userid', $userids);
        $DB->delete_records_list('local_nika_admission', 'userid', $userids);
        $DB->delete_records_list('local_nika_training', 'userid', $userids);
        $DB->delete_records_list('local_nika_consent', 'userid', $userids);
        $DB->delete_records_list('local_nika_talk', 'userid', $userids);
        $DB->delete_records_list('local_nika_lesson', 'studentid', $userids);
        $DB->delete_records_list('local_nika_attendance', 'userid', $userids);
        ticket::forget($userids);
        self::forget_teachers($userids);
        self::forget_reasons(array_keys($DB->get_records_list('local_nika_order', 'userid', $userids, '', 'id')));
    }

    /**
     * Empty the profile of teachers. The working hours stay with the lessons and name nobody.
     *
     * @param int[] $userids
     */
    private static function forget_teachers(array $userids): void {
        global $DB;
        foreach ($DB->get_records_list('local_nika_teacher', 'userid', $userids) as $teacher) {
            get_file_storage()->delete_area_files(\context_system::instance()->id, 'local_nika', 'teacher', $teacher->id);
            $DB->update_record('local_nika_teacher', (object) ['id' => $teacher->id, 'userid' => 0, 'data' => '{}']);
        }
    }

    /**
     * Remove what people wrote about orders. The amounts stay.
     *
     * @param int[] $orderids
     */
    private static function forget_reasons(array $orderids): void {
        global $DB;
        foreach ($orderids as $id) {
            $DB->update_record('local_nika_order', (object) ['id' => $id, 'discountreason' => '', 'answernote' => '', 'teacherword' => '']);
            $DB->set_field('local_nika_refund', 'reason', '', ['orderid' => $id]);
            // The number of cancelled lessons at the start of the note belongs to the accounts.
            $DB->execute("UPDATE {local_nika_entry} SET note = split_part(note, ':', 1) WHERE orderid = ? AND type = 'cancel'", [$id]);
            $DB->set_field_select('local_nika_entry', 'note', '', "orderid = ? AND type <> 'cancel'", [$id]);
            $DB->set_field('local_nika_change', 'reason', '', ['item' => 'order', 'itemid' => $id]);
        }
    }
}
