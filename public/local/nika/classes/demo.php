<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Group demonstrations: a free half an hour for people who think about joining.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * Group demonstrations: a free half an hour for people who think about joining.
 */
class demo {
    /**
     * One demonstration.
     *
     * @param int $id
     * @return stdClass
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record('local_nika_demo', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Planned demonstrations with the people who take part.
     *
     * @return stdClass[] people and free are added
     */
    public static function planned(): array {
        global $DB;
        $demos = $DB->get_records('local_nika_demo', ['status' => 'planned'], 'timestart');
        foreach ($demos as $demo) {
            $demo->people = self::people((int) $demo->id);
            $demo->free = max(0, $demo->seats - count($demo->people));
        }
        return $demos;
    }

    /**
     * Requests of the people who take part.
     *
     * @param int $id
     * @return stdClass[]
     */
    public static function people(int $id): array {
        global $DB;
        return $DB->get_records('local_nika_request', ['demoid' => $id], 'id');
    }

    /**
     * Plan a demonstration.
     *
     * @param int $time
     * @param int|null $seats as many as the school allows when left out
     * @param bool $force although it does not fit the hours of the teacher
     * @return int
     */
    public static function add(int $time, ?int $seats = null, bool $force = false): int {
        global $DB;
        $seats ??= setting::get('demo_seats');
        if ($time <= time() || $seats < 1 || $seats > setting::get('demo_seats')) {
            throw new moodle_exception('time_wrong', 'local_nika');
        }
        $teacherid = (int) teacher::get(0)->id;
        $problem = availability::is_busy($teacherid, $time) ? 'busy' : ($force ? '' : availability::problem($teacherid, $time, 0, true));
        if ($problem) {
            throw new moodle_exception("schedule_$problem", 'local_nika', '', schedule::when($time));
        }
        $id = $DB->insert_record('local_nika_demo', (object) ['timestart' => $time, 'seats' => $seats, 'teacherid' => $teacherid, 'test' => (int) ledger::is_test(), 'timecreated' => time()]);
        audit::log('demo', $id, '', output_page::time($time));
        return $id;
    }

    /**
     * Call a demonstration off. Its people wait for another one.
     *
     * @param int $id
     * @param string $reason
     */
    public static function cancel(int $id, string $reason): void {
        if (trim($reason) === '') {
            throw new moodle_exception('money_reason', 'local_nika');
        }
        self::close($id, 'cancelled', [], $reason);
    }

    /**
     * A demonstration has taken place. Who did not come waits for another one.
     *
     * @param int $id
     * @param int[] $came ids of requests
     */
    public static function hold(int $id, array $came): void {
        if (self::get($id)->timestart > time()) {
            throw new moodle_exception('lesson_future', 'local_nika');
        }
        self::close($id, 'held', $came);
    }

    /**
     * The room on the video server.
     *
     * @param int $id
     * @return string
     */
    public static function room(int $id): string {
        return "demo-$id";
    }

    /**
     * End a planned demonstration.
     *
     * @param int $id
     * @param string $status
     * @param int[] $came
     * @param string $reason
     */
    private static function close(int $id, string $status, array $came, string $reason = ''): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $DB->get_record('local_nika_demo', ['id' => $id, 'status' => 'planned'], '*', MUST_EXIST);
        $DB->set_field('local_nika_demo', 'status', $status, ['id' => $id]);
        audit::log('demo', $id, 'planned', $status, $reason);
        foreach (self::people($id) as $request) {
            if ($request->status !== 'scheduled') {
                continue;
            }
            $there = in_array($request->id, $came);
            $new = $there ? 'attended' : 'inprogress';
            $DB->update_record('local_nika_request', (object) (['id' => $request->id, 'status' => $new, 'timemodified' => time()]
                + ($there ? [] : ['demoid' => 0, 'trialtime' => 0])));
            audit::log('request', $request->id, $request->status, $new, $reason);
        }
        $transaction->allow_commit();
    }
}
