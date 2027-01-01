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
    /** @var string[] Reasons for not going on. */
    public const REASONS = ['zeit', 'preis', 'zu_schwer', 'zu_leicht', 'methode', 'technik', 'ziel', 'pause', 'keine_angabe'];

    /**
     * Whether the next package can be offered: the teacher has approved its lessons, or the school is being tested.
     *
     * @param int $groupid group of the package that ends
     * @return bool
     */
    public static function next_ready(int $groupid): bool {
        global $DB;
        $next = course_pack::next((int) $DB->get_field('groups', 'courseid', ['id' => $groupid]));
        $materials = $next ? $DB->get_records('local_nika_material', ['courseid' => $next, 'kind' => 'lesson']) : [];
        return $materials && !array_filter($materials, fn($material) => !material::is_shown($material));
    }

    /**
     * Whether enough lessons were given to speak about the next package. A short package is never left out.
     *
     * @param stdClass $order
     * @return bool
     */
    public static function is_near_end(stdClass $order): bool {
        return count(orders::given($order)) >= min(setting::get('renewal_after'), (int) $order->lessons);
    }

    /**
     * Whether the student is asked about this package now.
     *
     * @param stdClass $order
     * @return bool
     */
    public static function is_asked(stdClass $order): bool {
        return in_array($order->status, ['accepted', 'finished'], true) && self::is_near_end($order)
            && self::next_ready((int) $order->groupid) && !self::is_renewed($order);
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
     * Packages that end soon or have ended, without a next order, where somebody has to do something.
     *
     * @return array[] decide: the teacher has not decided yet; order: the student said yes and may go on. Orders with courseid
     */
    public static function waiting(): array {
        global $DB;
        $orders = $DB->get_records_sql(
            "SELECT o.*, g.courseid FROM {local_nika_order} o JOIN {groups} g ON g.id = o.groupid
              WHERE o.userid > 0 AND o.status IN ('accepted', 'finished') AND o.answer <> 'no' AND o.test = ?
                    AND NOT EXISTS (SELECT 1 FROM {local_nika_order} n WHERE n.previousid = o.id AND n.status <> 'cancelled')
           ORDER BY o.id",
            [(int) ledger::is_test()],
        );
        $found = ['decide' => [], 'order' => []];
        foreach ($orders as $order) {
            if (!self::is_near_end($order) || !course_pack::next((int) $order->courseid)) {
                continue;
            }
            if (!admission::latest((int) $order->courseid, (int) $order->userid)) {
                $found['decide'][] = $order;
            } else if ($order->answer === 'yes' && admission::allows((int) $order->courseid, (int) $order->userid)) {
                $found['order'][] = $order;
            }
        }
        return $found;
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
