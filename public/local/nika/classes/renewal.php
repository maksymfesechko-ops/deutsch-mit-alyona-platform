<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Going on after a package: the question, the answer and the report.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * Going on after a package: the question, the answer and the report.
 *
 * An answer is a wish. Nothing is ordered or paid by it, the school makes the next order together with the student.
 */
class renewal {
    /** @var int Lessons after which the student is asked. */
    public const AFTER = 6;

    /** @var string[] Reasons for not going on. */
    public const REASONS = ['zeit', 'preis', 'zu_schwer', 'zu_leicht', 'methode', 'technik', 'ziel', 'pause', 'keine_angabe'];

    /**
     * Whether the next package can be offered: the teacher has approved its lessons, or the school is being tested.
     *
     * @return bool
     */
    public static function next_ready(): bool {
        global $DB;
        $materials = $DB->get_records_sql(
            "SELECT m.* FROM {local_nika_material} m JOIN {course} c ON c.id = m.courseid WHERE c.shortname = ? AND m.kind = 'lesson'",
            [course_pack::COURSE . ' 2'],
        );
        return $materials && !array_filter($materials, fn($material) => !material::is_shown($material));
    }

    /**
     * Whether the student is asked about this package now.
     *
     * @param stdClass $order
     * @return bool
     */
    public static function is_asked(stdClass $order): bool {
        return in_array($order->status, ['accepted', 'finished'], true) && count(orders::given($order)) >= self::AFTER
            && self::next_ready() && !self::is_renewed($order);
    }

    /**
     * Whether there is a next order already.
     *
     * @param stdClass $order
     * @return bool
     */
    public static function is_renewed(stdClass $order): bool {
        global $DB;
        return $DB->record_exists_select('local_nika_order', "previousid = ? AND status <> 'cancelled'", [$order->id]);
    }

    /**
     * Save what the student has answered. It can be changed until the next order is made.
     *
     * @param stdClass $order
     * @param string $answer yes or no
     * @param string $reason key of REASONS, for no only
     * @param string $note
     */
    public static function answer(stdClass $order, string $answer, string $reason = '', string $note = ''): void {
        global $DB, $USER;
        if ($order->userid != $USER->id || !self::is_asked($order)) {
            throw new moodle_exception('renewal_closed', 'local_nika');
        }
        if (!in_array($answer, ['yes', 'no'], true) || ($answer === 'no' && !in_array($reason, self::REASONS, true))) {
            throw new moodle_exception('renewal_choose', 'local_nika');
        }
        $DB->update_record('local_nika_order', (object) [
            'id' => $order->id,
            'answer' => $answer,
            'answerreason' => $answer === 'no' ? $reason : '',
            'answernote' => $answer === 'no' ? \core_text::substr(trim($note), 0, 255) : '',
            'timemodified' => time(),
        ]);
        audit::log('order', $order->id, $order->answer, $answer);
    }

    /**
     * Send the report to the student. It needs words of the teacher and a complete final test.
     *
     * @param stdClass $order
     * @param string $word
     * @param bool $send false to keep a draft
     */
    public static function save_report(stdClass $order, string $word, bool $send): void {
        global $DB;
        $order->teacherword = trim($word);
        if ($send && !service::report(service::figures($order))['ready']) {
            throw new moodle_exception('report_notready', 'local_nika');
        }
        $DB->update_record('local_nika_order', (object) [
            'id' => $order->id,
            'teacherword' => $order->teacherword,
            'report' => $send ? time() : (int) $order->report,
        ]);
        if ($send) {
            audit::log('order', $order->id, '', 'report');
        }
    }

    /**
     * Why students did not go on, newest first.
     *
     * @return array[] name, note, time
     */
    public static function reasons(): array {
        global $DB;
        $orders = $DB->get_records('local_nika_order', ['answer' => 'no', 'test' => (int) ledger::is_test()], 'timemodified DESC');
        return array_values(array_map(fn($order) => [
            'name' => get_string("reason_$order->answerreason", 'local_nika'),
            'note' => $order->answernote,
            'time' => output_page::time((int) $order->timemodified),
        ], $orders));
    }
}
