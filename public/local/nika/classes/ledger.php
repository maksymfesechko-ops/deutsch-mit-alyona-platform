<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;

/**
 * The journal of the school's money: double entry, in cents, only ever added to.
 *
 * What a student owes is the account "owed", what the school still has to teach is "lessons".
 * Money for lessons not yet given is therefore never shown as income.
 */
class ledger {
    /** @var string[] Accounts. Debit is positive. */
    public const ACCOUNTS = ['bank', 'owed', 'lessons', 'extra', 'refunds', 'income', 'expense', 'fees', 'capital'];

    /**
     * Book an event once. Booking it again returns the first entry and changes nothing.
     *
     * @param string $eventkey names the event in the outside world, for example bank:REF123
     * @param string $type
     * @param int[] $lines cents by account; they add up to zero
     * @param array $details orderid, lessonid, reversesid, note, category, product, test, timeeffective
     * @return int id of the entry
     */
    public static function book(string $eventkey, string $type, array $lines, array $details = []): int {
        global $DB, $USER;
        $lines = array_filter($lines);
        if (!$lines || array_sum($lines) !== 0 || array_diff(array_keys($lines), self::ACCOUNTS)) {
            throw new \coding_exception("Entry $eventkey does not balance");
        }
        $time = $details['timeeffective'] ?? time();
        $transaction = $DB->start_delegated_transaction();
        // One writer at a time: the check and the entry belong together.
        $DB->execute('LOCK TABLE {local_nika_entry} IN SHARE ROW EXCLUSIVE MODE');
        $known = $DB->get_field('local_nika_entry', 'id', ['eventkey' => $eventkey]);
        if ($known) {
            $transaction->allow_commit();
            return (int) $known;
        }
        if ($time <= self::closed_until()) {
            throw new moodle_exception('money_closed', 'local_nika');
        }
        $id = $DB->insert_record('local_nika_entry', (object) ($details + [
            'eventkey' => $eventkey,
            'type' => $type,
            'orderid' => 0,
            'lessonid' => 0,
            'reversesid' => 0,
            'note' => '',
            'category' => '',
            'product' => '',
            'userid' => (int) $USER->id,
            'test' => (int) self::is_test(),
            'timeeffective' => $time,
            'timecreated' => time(),
        ]));
        foreach ($lines as $account => $amount) {
            $DB->insert_record('local_nika_posting', (object) ['entryid' => $id, 'account' => $account, 'amount' => $amount]);
        }
        $transaction->allow_commit();
        return (int) $id;
    }

    /**
     * Undo an entry with an opposite one. The first entry stays as it is.
     *
     * @param int $entryid
     * @param string $reason
     * @return int id of the new entry
     */
    public static function reverse(int $entryid, string $reason): int {
        global $DB;
        $entry = $DB->get_record('local_nika_entry', ['id' => $entryid], '*', MUST_EXIST);
        if ($entry->reversesid) {
            throw new moodle_exception('money_reversed', 'local_nika');
        }
        $lines = $DB->get_records_menu('local_nika_posting', ['entryid' => $entryid], '', 'account, amount');
        return self::book("reversal:$entryid", 'reversal', array_map(fn($amount) => -(int) $amount, $lines), [
            'orderid' => $entry->orderid,
            'lessonid' => $entry->lessonid,
            'reversesid' => $entryid,
            'note' => $reason,
            'category' => $entry->category,
            'product' => $entry->product,
            'test' => $entry->test,
        ]);
    }

    /**
     * Balances by account, in cents.
     *
     * @param int $orderid 0 for the whole school
     * @param bool $test test money or real money, never both
     * @param int $from only entries effective at or after this time
     * @param int $until only entries effective before this time, 0 for no limit
     * @return int[]
     */
    public static function balances(int $orderid = 0, ?bool $test = null, int $from = 0, int $until = 0): array {
        global $DB;
        $where = 'e.test = :test AND e.timeeffective >= :start' . ($orderid ? ' AND e.orderid = :orderid' : '') . ($until ? ' AND e.timeeffective < :until' : '');
        $sums = $DB->get_records_sql_menu(
            "SELECT p.account, SUM(p.amount) FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid WHERE $where GROUP BY p.account",
            ['test' => (int) ($test ?? self::is_test()), 'start' => $from, 'orderid' => $orderid, 'until' => $until],
        );
        return array_map(intval(...), $sums) + array_fill_keys(self::ACCOUNTS, 0);
    }

    /**
     * Money in the bank and what of it belongs to students: paid lessons that were not given, overpayments and open refunds.
     *
     * @return int[] bank, reserve and free
     */
    public static function cover(): array {
        global $DB;
        $test = (int) self::is_test();
        // Counted order by order: what one student owes does not cover the lessons another one has paid for.
        $reserve = (int) $DB->get_field_sql(
            "SELECT COALESCE(SUM(b.advance + b.back), 0) FROM (
                 SELECT GREATEST(0, SUM(CASE WHEN p.account = 'lessons' THEN -p.amount WHEN p.account = 'owed' THEN -p.amount ELSE 0 END)) AS advance,
                        GREATEST(0, SUM(CASE WHEN p.account IN ('extra', 'refunds') THEN -p.amount ELSE 0 END)) AS back
                   FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid
                  WHERE e.orderid > 0 AND e.test = ? GROUP BY e.orderid) b",
            [$test],
        );
        $bank = self::balances()['bank'];
        return ['bank' => $bank, 'reserve' => $reserve, 'free' => $bank - $reserve];
    }

    /**
     * Whether the school still works with test money.
     *
     * @return bool
     */
    public static function is_test(): bool {
        return !get_config('local_nika', 'realmoney');
    }

    /**
     * The end of the last closed period. Nothing is booked before it.
     *
     * @return int
     */
    public static function closed_until(): int {
        return (int) get_config('local_nika', 'closeduntil');
    }

    /**
     * Entries that do not add up to zero. There must never be any.
     *
     * @return int
     */
    public static function unbalanced(): int {
        global $DB;
        return $DB->count_records_sql(
            'SELECT COUNT(*) FROM (SELECT entryid FROM {local_nika_posting} GROUP BY entryid HAVING SUM(amount) <> 0) b',
        );
    }
}
