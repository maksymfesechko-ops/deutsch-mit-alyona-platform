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
     * A renewal leads into the next module: the group there, the course, the lessons of the new package.
     */
    public function test_renewal(): void {
        global $DB;
        set_config('requirepayment', 1, 'local_nika');
        foreach (array_slice($this->students, 0, 4) as $student) {
            $orders[] = orders::place($this->groupid, ['userid' => $student->id]);
        }
        $renew = fn(int $i) => orders::place($this->groupid, ['userid' => $this->students[$i]->id], ['previousid' => $orders[$i]->id]);
        $refusal = function (int $i) use ($renew): string {
            try {
                $renew($i);
            } catch (moodle_exception $problem) {
                return $problem->errorcode;
            }
            return '';
        };
        $this->assertSame('order_noadmission', $refusal(0), 'Nobody goes on without the decision of the teacher');
        foreach ([0, 1] as $i) {
            admission::decide((int) $this->course->id, (int) $this->students[$i]->id, 'yes', '');
        }
        $this->assertSame('order_nonext', $refusal(0), 'No package without lessons is sold');
        $next = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE . ' 2']);
        $new = $renew(0);
        $this->assertSame('accepted', $new->status);
        $this->assertSame('order_renewed', $refusal(0));
        $this->assertSame($new->groupid, $renew(1)->groupid, 'Classmates stay together');
        $group = cohort::all($next->id)[$new->groupid];
        $this->assertSame('START 2 (START 1)', $group->name);
        $this->assertEquals([4, 2], [$group->seats, $group->taken]);
        $this->assertSame(4, orders::taken($this->groupid), 'The old package goes on to its end');
        $student = (int) $this->students[0]->id;
        $context = \context_course::instance($next->id);
        $this->assertTrue(classroom::can_enter($context, (int) $new->groupid, 0, $student));
        $this->assertFalse(orders::may_attend($student, (int) $new->groupid));
        orders::pay($new, (int) $new->amount, 'NEXT');
        $this->assertTrue(orders::may_attend($student, (int) $new->groupid));
        $lesson = (object) ['courseid' => $next->id, 'studentid' => 0, 'groupid' => $new->groupid, 'number' => 9, 'timestart' => time() - HOURSECS, 'status' => 'planned'];
        $lesson->id = $DB->insert_record('local_nika_lesson', $lesson);
        lesson::record($lesson, 'delivered', [$student => 'present'], '');
        $this->assertCount(1, orders::given($new));
        $this->assertCount(0, orders::given($orders[0]));
        $this->assertSame((int) round($new->amount / 8), orders::summary($new)['income']);
    }

    /**
     * A group the teacher has prepared is used before a new one is made, and a later module keeps the first name.
     */
    public function test_following(): void {
        global $DB;
        $second = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE . ' 2']);
        $third = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE . ' 3']);
        $this->assertSame([(int) $second->id, (int) $third->id, 0], array_map(course_pack::next(...), [(int) $this->course->id, (int) $second->id, (int) $third->id]));
        $old = fn(int $id) => $DB->get_record('local_nika_cohort', ['groupid' => $id]);
        $made = cohort::following($old($this->groupid), $second->id);
        $this->assertSame($made, cohort::following($old($this->groupid), $second->id));
        $this->assertSame('START 3 (START 1)', groups_get_group_name(cohort::following($old($made), $third->id)));
    }

    /**
     * Where the teacher and the student are after a renewal.
     */
    public function test_two_courses(): void {
        global $DB;
        $next = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE . ' 2']);
        $this->getDataGenerator()->enrol_user($this->teacher->id, $next->id, 'editingteacher');
        $student = $this->students[0];
        $order = orders::place($this->groupid, ['userid' => $student->id]);
        for ($number = 1; $number <= setting::get('renewal_after'); $number++) {
            lesson::record($this->lesson($number), 'delivered', [$student->id => 'present'], '');
        }
        $this->assertCount(1, renewal::waiting()['decide']);
        $DB->set_field('local_nika_order', 'answer', 'yes', ['id' => $order->id]);
        admission::decide((int) $this->course->id, (int) $student->id, 'repeat', 'Numbers');
        $this->assertSame([[], [$order->id]], array_map(fn($orders) => array_column($orders, 'id'), array_values(renewal::waiting())));
        $new = orders::place($this->groupid, ['userid' => $student->id], ['previousid' => $order->id]);
        $this->assertSame([[], []], array_values(renewal::waiting()));
        $plan = fn(int $courseid, int $groupid, int $days) => $DB->insert_record('local_nika_lesson', (object) [
            'courseid' => $courseid, 'groupid' => $groupid, 'number' => 7, 'timestart' => time() + $days * DAYSECS,
        ]);
        $this->setUser($student);
        $this->assertSame((int) $next->id, classroom::my_course());
        $last = $plan($this->course->id, $this->groupid, 1);
        $this->setUser($this->teacher);
        $texts = array_column(today::export()['items'], 'text');
        $this->assertContains('START 2: START 2 (START 1)', $texts, 'The new group has no lessons yet');
        $plan($next->id, (int) $new->groupid, 3);
        foreach ([$this->teacher, $student] as $user) {
            $this->setUser($user);
            $this->assertSame((int) $this->course->id, classroom::my_course(), 'The old package ends first');
        }
        $DB->delete_records('local_nika_lesson', ['id' => $last]);
        foreach ([$this->teacher, $student] as $user) {
            $this->setUser($user);
            $this->assertSame((int) $next->id, classroom::my_course());
        }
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

    /**
     * Who has given the whole package back, or has used it up, no longer enters the classroom.
     */
    public function test_end_of_package_closes_classroom(): void {
        $userid = (int) $this->students[0]->id;
        groups_add_member($this->groupid, $userid);
        $this->assertTrue(orders::may_attend($userid, $this->groupid), 'Without any order the teacher decides');
        $order = orders::place($this->groupid, ['userid' => $userid]);
        orders::cancel($order, $order->lessons, 'Moved away');
        $this->assertFalse(groups_is_member($this->groupid, $userid));
        $this->assertFalse(orders::may_attend($userid, $this->groupid));

        $order = orders::place($this->groupid, ['userid' => $userid]);
        $this->assertTrue(groups_is_member($this->groupid, $userid));
        $this->assertTrue(orders::may_attend($userid, $this->groupid));
        for ($number = 1; $number <= $order->lessons; $number++) {
            orders::deliver($order, $this->lesson($number)->id);
        }
        orders::finish($order);
        $this->assertSame('finished', orders::get($order->id)->status);
        $this->assertFalse(orders::may_attend($userid, $this->groupid));
        $this->assertTrue(groups_is_member($this->groupid, $userid), 'The journal and the decision of the teacher need the person');
    }
}
