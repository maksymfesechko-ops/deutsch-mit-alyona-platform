<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * Orders of a package: a seat, a price that no longer changes, payments, lessons given, cancellations and refunds.
 *
 * The order, the money, the lessons and the learning results are kept apart: cancelling an order deletes none of the others.
 */
class orders {
    /** @var string[] States of an order. Money and lessons have their own. */
    public const STATUSES = ['waiting', 'accepted', 'cancelled', 'finished'];

    /**
     * Take a seat, or a place on the waiting list when the group is full.
     *
     * A renewal leads into the next module: the order belongs to the group there, and the student joins the course.
     *
     * @param int $groupid for a renewal the group of the package that ends
     * @param array $person userid or requestid
     * @param array $terms optional discount in cents, discountreason, previousid
     * @return stdClass the order
     */
    public static function place(int $groupid, array $person, array $terms = []): stdClass {
        global $DB;
        $product = product::get();
        $renews = (int) ($terms['previousid'] ?? 0);
        $price = (int) ($renews ? $product->renewalprice : $product->price);
        $discount = (int) ($terms['discount'] ?? 0);
        if ($price <= 0 || $discount < 0 || $discount >= $price || ($discount && empty($terms['discountreason']))) {
            throw new moodle_exception('order_noprice', 'local_nika');
        }
        if ($renews) {
            control::require_free('renewal');
        }
        $transaction = $DB->start_delegated_transaction();
        $cohort = self::lock($groupid);
        $where = array_filter(['userid' => $person['userid'] ?? 0, 'requestid' => $person['requestid'] ?? 0]);
        if (!$where) {
            throw new \coding_exception('An order needs a person');
        }
        if (!$renews) {
            // The same button pressed twice makes one order.
            foreach ($where as $field => $value) {
                $known = $DB->get_record_select('local_nika_order', "$field = ? AND groupid = ? AND status IN ('waiting', 'accepted')", [$value, $groupid], '*', IGNORE_MULTIPLE);
                if ($known) {
                    $transaction->allow_commit();
                    return $known;
                }
            }
        } else if ($DB->record_exists_select('local_nika_order', "previousid = ? AND status <> 'cancelled'", [$renews])) {
            throw new moodle_exception('order_renewed', 'local_nika');
        } else {
            $previous = self::get($renews);
            if ($previous->groupid != $groupid || !$previous->userid || $previous->userid != ($person['userid'] ?? 0)) {
                throw new \coding_exception('The renewal belongs to somebody else');
            }
            $courseid = (int) $DB->get_field('groups', 'courseid', ['id' => $groupid], MUST_EXIST);
            if (!admission::allows($courseid, (int) $previous->userid)) {
                throw new moodle_exception('order_noadmission', 'local_nika');
            }
            $nextid = course_pack::next($courseid) ?: throw new moodle_exception('order_nonext', 'local_nika');
            $groupid = cohort::following($cohort, $nextid);
            $cohort = self::lock($groupid);
        }
        $order = (object) ($where + [
            'number' => 'tmp' . random_string(12),
            'groupid' => $groupid,
            'previousid' => $renews,
            'lessons' => (int) $product->lessons,
            'amount' => $price - $discount,
            'discount' => $discount,
            'discountreason' => $terms['discountreason'] ?? '',
            'status' => self::taken($groupid) < $cohort->seats ? 'accepted' : 'waiting',
            'test' => (int) ledger::is_test(),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $order->id = $DB->insert_record('local_nika_order', $order);
        $order->number = (ledger::is_test() ? 'TEST-' : 'DMA-') . userdate(time(), '%Y', \core_date::get_server_timezone()) . sprintf('-%04d', $order->id);
        $DB->set_field('local_nika_order', 'number', $order->number, ['id' => $order->id]);
        audit::log('order', $order->id, '', $order->status);
        if ($order->status === 'accepted') {
            self::book_order($order);
            self::join($order);
        }
        $transaction->allow_commit();
        return self::get($order->id);
    }

    /**
     * One order.
     *
     * @param int $id
     * @return stdClass
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record('local_nika_order', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Seats taken in a group: one per person, however often they renewed.
     *
     * @param int $groupid
     * @return int
     */
    public static function taken(int $groupid): int {
        global $DB;
        $people = $DB->get_records_select('local_nika_order', "groupid = ? AND status = 'accepted'", [$groupid], '', 'id, userid, requestid');
        return count(array_unique(array_map(fn($order) => $order->userid ? "u$order->userid" : "r$order->requestid", $people)));
    }

    /**
     * Money received. The bank may report the same payment twice, it is booked once.
     *
     * @param stdClass $order
     * @param int $amount cents
     * @param string $reference unique reference of the payment at the bank
     * @return int id of the journal entry
     */
    public static function pay(stdClass $order, int $amount, string $reference): int {
        global $DB;
        if ($amount <= 0 || trim($reference) === '' || $order->status === 'waiting') {
            throw new moodle_exception('money_wrong', 'local_nika');
        }
        return self::in_order($order, function () use ($order, $amount, $reference, $DB) {
            $eventkey = 'bank:' . \core_text::substr(trim($reference), 0, 90);
            $known = $DB->get_record('local_nika_entry', ['eventkey' => $eventkey]);
            if ($known) {
                $bank = (int) $DB->get_field('local_nika_posting', 'amount', ['entryid' => $known->id, 'account' => 'bank']);
                if ($known->orderid != $order->id || $bank !== $amount) {
                    throw new moodle_exception('money_reference', 'local_nika');
                }
                return (int) $known->id;
            }
            $owed = max(0, ledger::balances($order->id, (bool) $order->test)['owed']);
            $paid = min($owed, $amount);
            return ledger::book($eventkey, 'payment', ['bank' => $amount, 'owed' => -$paid, 'extra' => $paid - $amount], self::details($order));
        });
    }

    /**
     * The bank took a payment back.
     *
     * @param stdClass $order
     * @param int $paymentid journal entry of the payment
     */
    public static function chargeback(stdClass $order, int $paymentid): void {
        global $DB;
        $payment = $DB->get_record('local_nika_entry', ['id' => $paymentid, 'orderid' => $order->id, 'type' => 'payment'], '*', MUST_EXIST);
        self::in_order($order, function () use ($order, $payment, $DB) {
            $lines = $DB->get_records_menu('local_nika_posting', ['entryid' => $payment->id], '', 'account, amount');
            $lines = array_map(fn($amount) => -(int) $amount, $lines) + ['owed' => 0, 'refunds' => 0];
            // Money that is gone can no longer be refunded.
            $balance = ledger::balances($order->id, (bool) $order->test);
            $offset = max(0, min(-$balance['refunds'], $balance['owed'] + $lines['owed']));
            $lines['refunds'] += $offset;
            $lines['owed'] -= $offset;
            ledger::book("chargeback:$payment->id", 'chargeback', $lines, self::details($order) + ['reversesid' => $payment->id]);
        });
    }

    /**
     * A lesson of the package was given: its share of the price is income now.
     *
     * @param stdClass $order
     * @param int $lessonid
     */
    public static function deliver(stdClass $order, int $lessonid): void {
        self::in_order($order, function () use ($order, $lessonid) {
            $given = self::given($order);
            if (isset($given[$lessonid]) || count($given) >= $order->lessons) {
                return;
            }
            $value = self::share($order, count($given) + 1) - self::share($order, count($given));
            $left = -ledger::balances($order->id, (bool) $order->test)['lessons'];
            $value = min($value, $left);
            if ($value > 0) {
                $round = self::rounds($order, $lessonid);
                ledger::book("lesson:$order->id:$lessonid:$round", 'lesson', ['lessons' => $value, 'income' => -$value], self::details($order) + ['lessonid' => $lessonid]);
            }
        });
    }

    /**
     * The teacher corrected the record: the lesson was not given after all.
     *
     * @param stdClass $order
     * @param int $lessonid
     */
    public static function undeliver(stdClass $order, int $lessonid): void {
        self::in_order($order, function () use ($order, $lessonid) {
            $entryid = self::given($order)[$lessonid] ?? 0;
            if ($entryid) {
                ledger::reverse($entryid, get_string('money_lessonundone', 'local_nika'));
                if ($order->status === 'finished') {
                    self::set_status($order, 'accepted');
                }
            }
        });
    }

    /**
     * Lessons of an order that were given and paid for with the package.
     *
     * @param stdClass $order
     * @return int[] ids of the journal entries by lesson
     */
    public static function given(stdClass $order): array {
        global $DB;
        $entries = $DB->get_records_sql_menu(
            "SELECT e.lessonid, e.id FROM {local_nika_entry} e
              WHERE e.orderid = ? AND e.type = 'lesson'
                    AND NOT EXISTS (SELECT 1 FROM {local_nika_entry} r WHERE r.reversesid = e.id)",
            [$order->id],
        );
        return array_map(intval(...), $entries);
    }

    /**
     * Take lessons that were not given out of an order. Money already paid for them waits for a refund.
     *
     * @param stdClass $order
     * @param int $lessons how many, counted from the end
     * @param string $reason
     * @return int cents that can be refunded
     */
    public static function cancel(stdClass $order, int $lessons, string $reason): int {
        global $DB;
        if (trim($reason) === '') {
            throw new moodle_exception('money_reason', 'local_nika');
        }
        return self::in_order($order, function () use ($order, $lessons, $reason, $DB) {
            $order = self::get($order->id);
            if ($order->status === 'waiting') {
                self::set_status($order, 'cancelled', $reason);
                return 0;
            }
            $cancelled = self::cancelled($order);
            $open = $order->lessons - count(self::given($order)) - $cancelled;
            if ($order->status !== 'accepted' || $lessons < 1 || $lessons > $open) {
                throw new moodle_exception('order_lessons', 'local_nika', '', max(0, $open));
            }
            $keep = $order->lessons - $cancelled;
            $value = self::share($order, $keep) - self::share($order, $keep - $lessons);
            $balance = ledger::balances($order->id, (bool) $order->test);
            $unpaid = min($value, max(0, $balance['owed']));
            ledger::book("cancel:$order->id:$keep", 'cancel', ['lessons' => $value, 'owed' => -$unpaid, 'refunds' => $unpaid - $value], self::details($order) + ['note' => "$lessons: $reason"]);
            audit::log('order', $order->id, (string) $keep, (string) ($keep - $lessons), $reason);
            if ($lessons === $open) {
                self::set_status($order, 'cancelled', $reason);
                self::leave($order);
            }
            return $value - $unpaid;
        });
    }

    /**
     * Lessons already taken out of an order.
     *
     * @param stdClass $order
     * @return int
     */
    public static function cancelled(stdClass $order): int {
        global $DB;
        $notes = $DB->get_fieldset_select('local_nika_entry', 'note', "orderid = ? AND type = 'cancel'", [$order->id]);
        return array_sum(array_map(intval(...), $notes));
    }

    /**
     * What an order looks like in money, in cents.
     *
     * @param stdClass $order
     * @return int[] price, paid, income, advance, debt, extra, refundable, net
     */
    public static function summary(stdClass $order): array {
        $balance = ledger::balances($order->id, (bool) $order->test);
        $debt = max(0, $balance['owed']);
        return [
            'price' => (int) $order->amount,
            'net' => $balance['bank'],
            'income' => -$balance['income'],
            'advance' => max(0, -$balance['lessons'] - $debt),
            'debt' => $debt,
            'extra' => -$balance['extra'],
            'refundable' => -$balance['refunds'] - $balance['extra'],
        ];
    }

    /**
     * Whether a student may come to the next lesson. Who has no lessons left in the package stays out.
     * That the lessons are paid is asked only after the owners have switched this rule on.
     *
     * @param int $userid
     * @param int $groupid
     * @return bool
     */
    public static function may_attend(int $userid, int $groupid): bool {
        global $DB;
        $orders = $DB->get_records('local_nika_order', ['userid' => $userid, 'groupid' => $groupid]);
        $open = array_filter($orders, fn($order) => $order->status === 'accepted');
        if (!get_config('local_nika', 'requirepayment')) {
            return $open || !$orders;
        }
        $orders = $open;
        foreach ($orders as $order) {
            $given = count(self::given($order));
            $balance = ledger::balances($order->id, (bool) $order->test);
            $paid = $order->amount - $balance['owed'];
            if ($given < $order->lessons - self::cancelled($order) && $paid >= self::share($order, $given + 1)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Ask for a refund. Somebody else has to approve it.
     *
     * @param stdClass $order
     * @param int $amount cents
     * @param string $reason
     * @return int id of the refund
     */
    public static function request_refund(stdClass $order, int $amount, string $reason): int {
        global $DB, $USER;
        if (trim($reason) === '') {
            throw new moodle_exception('money_reason', 'local_nika');
        }
        return self::in_order($order, function () use ($order, $amount, $reason, $DB, $USER) {
            $asked = (int) $DB->get_field_select('local_nika_refund', 'SUM(amount)', "orderid = ? AND status IN ('requested', 'approved')", [$order->id]);
            if ($amount <= 0 || $amount > self::summary($order)['refundable'] - $asked) {
                throw new moodle_exception('money_refundlimit', 'local_nika');
            }
            return (int) $DB->insert_record('local_nika_refund', (object) [
                'orderid' => $order->id,
                'amount' => $amount,
                'reason' => \core_text::substr($reason, 0, 255),
                'requestedby' => $USER->id,
                'timecreated' => time(),
            ]);
        });
    }

    /**
     * Approve or reject a refund that somebody else asked for.
     *
     * @param int $refundid
     * @param bool $approve
     */
    public static function decide_refund(int $refundid, bool $approve): void {
        global $DB, $USER;
        $refund = $DB->get_record('local_nika_refund', ['id' => $refundid], '*', MUST_EXIST);
        if ($refund->requestedby == $USER->id) {
            throw new moodle_exception('money_twopeople', 'local_nika');
        }
        self::in_order(self::get($refund->orderid), function () use ($refundid, $approve, $DB, $USER) {
            $refund = $DB->get_record('local_nika_refund', ['id' => $refundid, 'status' => 'requested'], '*', MUST_EXIST);
            $status = $approve ? 'approved' : 'rejected';
            $DB->update_record('local_nika_refund', (object) ['id' => $refund->id, 'status' => $status, 'decidedby' => $USER->id, 'timedecided' => time()]);
            audit::log('refund', $refund->id, 'requested', $status);
        });
    }

    /**
     * The approved refund left the bank account.
     *
     * @param int $refundid
     */
    public static function pay_refund(int $refundid): void {
        global $DB;
        $order = self::get((int) $DB->get_field('local_nika_refund', 'orderid', ['id' => $refundid], MUST_EXIST));
        self::in_order($order, function () use ($order, $refundid, $DB) {
            $refund = $DB->get_record('local_nika_refund', ['id' => $refundid, 'status' => 'approved'], '*', MUST_EXIST);
            $refunds = min((int) $refund->amount, max(0, -ledger::balances($order->id, (bool) $order->test)['refunds']));
            ledger::book("refund:$refund->id", 'refund', ['refunds' => $refunds, 'extra' => $refund->amount - $refunds, 'bank' => -$refund->amount], self::details($order) + ['note' => $refund->reason]);
            $DB->update_record('local_nika_refund', (object) ['id' => $refund->id, 'status' => 'paid', 'timepaid' => time()]);
            audit::log('refund', $refund->id, 'approved', 'paid');
        });
    }

    /**
     * Give a free seat to the next person on the waiting list.
     *
     * @param stdClass $order
     */
    public static function admit(stdClass $order): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $cohort = self::lock($order->groupid);
        $order = self::get($order->id);
        if ($order->status !== 'waiting' || self::taken($order->groupid) >= $cohort->seats) {
            throw new moodle_exception('order_full', 'local_nika');
        }
        self::set_status($order, 'accepted');
        self::book_order($order);
        self::join($order);
        // The invitation starts to count now.
        $DB->set_field('local_nika_request', 'timeinvited', time(), ['id' => $order->requestid]);
        $transaction->allow_commit();
    }

    /**
     * Close an order when all of its lessons were given or cancelled.
     *
     * @param stdClass $order
     */
    public static function finish(stdClass $order): void {
        if ($order->status === 'accepted' && count(self::given($order)) + self::cancelled($order) >= $order->lessons) {
            self::set_status($order, 'finished');
        }
    }

    /**
     * The part of the price that belongs to the first lessons. Rounding never loses a cent.
     *
     * @param stdClass $order
     * @param int $lessons
     * @return int cents
     */
    private static function share(stdClass $order, int $lessons): int {
        return intdiv(2 * $order->amount * $lessons + $order->lessons, 2 * $order->lessons);
    }

    /**
     * How often a lesson was already booked for an order, so that a corrected record can be booked again.
     *
     * @param stdClass $order
     * @param int $lessonid
     * @return int
     */
    private static function rounds(stdClass $order, int $lessonid): int {
        global $DB;
        return $DB->count_records('local_nika_entry', ['orderid' => $order->id, 'type' => 'lesson', 'lessonid' => $lessonid]);
    }

    /**
     * Put the student into the course and the group of an order. Somebody without a login joins when they make one.
     *
     * @param stdClass $order
     */
    private static function join(stdClass $order): void {
        global $CFG, $DB;
        if (empty($order->userid)) {
            return;
        }
        require_once("$CFG->dirroot/group/lib.php");
        $courseid = (int) $DB->get_field('groups', 'courseid', ['id' => $order->groupid], MUST_EXIST);
        if (!is_enrolled(\context_course::instance($courseid), $order->userid, '', true)) {
            $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], '*', MUST_EXIST);
            $role = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
            enrol_get_plugin('manual')->enrol_user($instance, $order->userid, $role, 0, 0, ENROL_USER_ACTIVE);
        }
        groups_add_member($order->groupid, $order->userid);
    }

    /**
     * Take the person out of the group when nothing keeps them there. The course stays open, with the results of the person.
     *
     * @param stdClass $order
     */
    private static function leave(stdClass $order): void {
        global $CFG, $DB;
        $select = "userid = ? AND groupid = ? AND status IN ('accepted', 'finished')";
        if (empty($order->userid) || $DB->record_exists_select('local_nika_order', $select, [$order->userid, $order->groupid])) {
            return;
        }
        require_once("$CFG->dirroot/group/lib.php");
        groups_remove_member($order->groupid, $order->userid);
    }

    /**
     * Book what the student owes and what the school has to teach.
     *
     * @param stdClass $order
     */
    private static function book_order(stdClass $order): void {
        if ($order->amount > 0) {
            ledger::book("order:$order->id", 'order', ['owed' => (int) $order->amount, 'lessons' => -$order->amount], self::details($order));
        }
    }

    /**
     * Details every entry of an order shares.
     *
     * @param stdClass $order
     * @return array
     */
    private static function details(stdClass $order): array {
        return ['orderid' => $order->id, 'test' => (int) $order->test];
    }

    /**
     * Change the state of an order.
     *
     * @param stdClass $order
     * @param string $status
     * @param string $reason
     */
    private static function set_status(stdClass $order, string $status, string $reason = ''): void {
        global $DB;
        $DB->update_record('local_nika_order', (object) ['id' => $order->id, 'status' => $status, 'timemodified' => time()]);
        audit::log('order', $order->id, $order->status, $status, $reason);
    }

    /**
     * Keep everybody else away from the seats of a group until the transaction ends.
     *
     * @param int $groupid
     * @return stdClass the cohort
     */
    private static function lock(int $groupid): stdClass {
        global $DB;
        return $DB->get_record_sql('SELECT * FROM {local_nika_cohort} WHERE groupid = ? FOR UPDATE', [$groupid], MUST_EXIST);
    }

    /**
     * Run a change of one order alone, all of it or nothing.
     *
     * @param stdClass $order
     * @param callable $change
     * @return mixed
     */
    private static function in_order(stdClass $order, callable $change): mixed {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $DB->get_record_sql('SELECT id FROM {local_nika_order} WHERE id = ? FOR UPDATE', [$order->id], MUST_EXIST);
        $result = $change();
        $transaction->allow_commit();
        return $result;
    }
}
