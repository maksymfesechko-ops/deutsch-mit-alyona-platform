<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Orders and the journal: the twelve control examples of the finance model and what must never happen.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(orders::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(ledger::class)]
final class orders_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var int */
    private int $groupid;

    /** @var \stdClass[] */
    private array $students = [];

    /** @var \stdClass */
    private \stdClass $teacher;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE, 'numsections' => 10]);
        $this->groupid = cohort::create($this->course->id, 'START 1', 4);
        // A price that divides evenly keeps the examples readable.
        product::save(product::START, ['price' => 11200]);
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        for ($i = 0; $i < 5; $i++) {
            $this->students[] = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        }
    }

    /**
     * A lesson of the group that has begun.
     *
     * @param int $number
     * @return \stdClass
     */
    private function lesson(int $number): \stdClass {
        global $DB;
        $id = $DB->insert_record('local_nika_lesson', (object) [
            'courseid' => $this->course->id, 'studentid' => 0, 'groupid' => $this->groupid, 'number' => $number, 'timestart' => time() - HOURSECS,
        ]);
        return $DB->get_record('local_nika_lesson', ['id' => $id]);
    }

    /**
     * The control examples, in cents. Steps, then income, advance, debt, overpaid, money received less refunds.
     *
     * @return array[]
     */
    public static function examples(): array {
        return [
            '1 paid, nothing given' => [[['pay', 11200]], [0, 11200, 0, 0, 11200]],
            '2 one lesson given' => [[['pay', 11200], ['give', 1]], [1400, 9800, 0, 0, 11200]],
            '3 rest refunded' => [[['pay', 11200], ['give', 1], ['cancel', 7], ['refund', 9800]], [1400, 0, 0, 0, 1400]],
            '4 paid in two parts' => [[['pay', 5600], ['pay', 5600], ['give', 1]], [1400, 9800, 0, 0, 11200]],
            '5 half paid, two lessons' => [[['pay', 5600], ['give', 2]], [2800, 2800, 5600, 0, 5600]],
            '6 overpaid' => [[['pay', 12000], ['give', 1]], [1400, 9800, 0, 800, 12000]],
            '7 overpaid and refunded' => [[['pay', 12000], ['give', 1], ['cancel', 7], ['refund', 10600]], [1400, 0, 0, 0, 1400]],
            '8 two lessons cancelled' => [[['pay', 11200], ['give', 6], ['cancel', 2], ['refund', 2800]], [8400, 0, 0, 0, 8400]],
            '9 reported twice by the bank' => [[['pay', 11200, 'A'], ['pay', 11200, 'A']], [0, 11200, 0, 0, 11200]],
            '10 unpaid' => [[], [0, 0, 11200, 0, 0]],
            '11 discount' => [[['pay', 10000], ['give', 1]], [1250, 8750, 0, 0, 10000], 1200],
            '12 payment taken back' => [[['pay', 11200], ['give', 1], ['cancel', 7], ['chargeback']], [1400, 0, 1400, 0, 0]],
        ];
    }

    /**
     * Every example gives exactly the figures of the model.
     *
     * @param array[] $steps
     * @param int[] $expected
     * @param int $discount
     */
    #[DataProvider('examples')]
    public function test_examples(array $steps, array $expected, int $discount = 0): void {
        global $DB;
        $terms = $discount ? ['discount' => $discount, 'discountreason' => 'Agreed'] : [];
        $order = orders::place($this->groupid, ['userid' => $this->students[0]->id], $terms);
        $number = 0;
        foreach ($steps as $i => $step) {
            switch ($step[0]) {
                case 'pay':
                    orders::pay($order, $step[1], $step[2] ?? "REF$i");
                    break;
                case 'give':
                    for ($n = 0; $n < $step[1]; $n++) {
                        orders::deliver($order, $this->lesson(++$number)->id);
                    }
                    break;
                case 'cancel':
                    orders::cancel($order, $step[1], 'Asked by the student');
                    break;
                case 'refund':
                    $this->setUser($this->teacher);
                    $refund = orders::request_refund($order, $step[1], 'Lessons not given');
                    $this->setAdminUser();
                    orders::decide_refund($refund, true);
                    orders::pay_refund($refund);
                    break;
                case 'chargeback':
                    orders::chargeback($order, $DB->get_field('local_nika_entry', 'id', ['type' => 'payment']));
                    break;
            }
        }
        $money = orders::summary($order);
        $this->assertSame($expected, [$money['income'], $money['advance'], $money['debt'], $money['extra'], $money['net']]);
        $this->assertSame(0, ledger::unbalanced());
    }

    /**
     * The fifth person waits, and gets in only when a seat is free.
     */
    public function test_seats(): void {
        foreach ($this->students as $student) {
            $orders[] = orders::place($this->groupid, ['userid' => $student->id]);
        }
        $this->assertSame(['accepted', 'accepted', 'accepted', 'accepted', 'waiting'], array_column($orders, 'status'));
        $this->assertSame($orders[0]->id, orders::place($this->groupid, ['userid' => $this->students[0]->id])->id);
        try {
            orders::admit($orders[4]);
            $this->fail('A full group took a fifth person');
        } catch (moodle_exception $problem) {
            $this->assertSame('order_full', $problem->errorcode);
        }
        orders::cancel($orders[1], 8, 'Moved away');
        orders::admit(orders::get($orders[4]->id));
        $this->assertSame('accepted', orders::get($orders[4]->id)->status);
        $this->assertSame(4, orders::taken($this->groupid));
    }

    /**
     * A renewal keeps the seat in a full group and can be made only once.
     */
    public function test_renewal(): void {
        foreach (array_slice($this->students, 0, 4) as $student) {
            $orders[] = orders::place($this->groupid, ['userid' => $student->id]);
        }
        $renew = fn() => orders::place($this->groupid, ['userid' => $this->students[0]->id], ['previousid' => $orders[0]->id]);
        try {
            $renew();
            $this->fail('Nobody goes on without the decision of the teacher');
        } catch (moodle_exception $problem) {
            $this->assertSame('order_noadmission', $problem->errorcode);
        }
        admission::decide((int) $this->course->id, (int) $this->students[0]->id, 'yes', '');
        $new = $renew();
        $this->assertSame('accepted', $new->status);
        $this->assertSame(4, orders::taken($this->groupid));
        $this->expectExceptionMessage(get_string('order_renewed', 'local_nika'));
        orders::place($this->groupid, ['userid' => $this->students[0]->id], ['previousid' => $orders[0]->id]);
    }

    /**
     * Nobody approves their own refund, and nobody gets back more than is there.
     */
    public function test_refund_needs_two_people(): void {
        $order = orders::place($this->groupid, ['userid' => $this->students[0]->id]);
        orders::pay($order, 11200, 'REF');
        orders::cancel($order, 2, 'Illness');
        $refund = orders::request_refund($order, 2800, 'Illness');
        try {
            orders::request_refund($order, 1, 'Once more');
            $this->fail('More was promised than can be refunded');
        } catch (moodle_exception $problem) {
            $this->assertSame('money_refundlimit', $problem->errorcode);
        }
        $this->expectExceptionMessage(get_string('money_twopeople', 'local_nika'));
        orders::decide_refund($refund, true);
    }

    /**
     * One payment cannot pay two orders.
     */
    public function test_reference_belongs_to_one_order(): void {
        orders::pay(orders::place($this->groupid, ['userid' => $this->students[0]->id]), 11200, 'REF');
        $this->expectExceptionMessage(get_string('money_reference', 'local_nika'));
        orders::pay(orders::place($this->groupid, ['userid' => $this->students[1]->id]), 11200, 'REF');
    }

    /**
     * Nothing is booked in a closed period.
     */
    public function test_closed_period(): void {
        set_config('closeduntil', time() - DAYSECS, 'local_nika');
        ledger::book('today', 'expense', ['expense' => 100, 'bank' => -100]);
        $this->expectExceptionMessage(get_string('money_closed', 'local_nika'));
        ledger::book('old', 'expense', ['expense' => 100, 'bank' => -100], ['timeeffective' => time() - 2 * DAYSECS]);
    }

    /**
     * Test money never appears among real money.
     */
    public function test_test_money_stays_apart(): void {
        $order = orders::place($this->groupid, ['userid' => $this->students[0]->id]);
        orders::pay($order, 11200, 'REF');
        set_config('realmoney', 1, 'local_nika');
        $this->assertSame(0, ledger::balances()['bank']);
        $this->assertSame(11200, orders::summary($order)['net']);
    }

    /**
     * With the rule switched on, a student comes to the lessons that are paid.
     */
    public function test_may_attend(): void {
        $userid = $this->students[0]->id;
        $order = orders::place($this->groupid, ['userid' => $userid]);
        $this->assertTrue(orders::may_attend($userid, $this->groupid));
        set_config('requirepayment', 1, 'local_nika');
        $this->assertFalse(orders::may_attend($userid, $this->groupid));
        orders::pay($order, 1400, 'REF');
        $this->assertTrue(orders::may_attend($userid, $this->groupid));
        orders::deliver($order, $this->lesson(1)->id);
        $this->assertFalse(orders::may_attend($userid, $this->groupid));
    }
}
