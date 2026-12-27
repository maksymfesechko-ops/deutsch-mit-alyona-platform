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
 * Records of live lessons and the lessons they use up.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(lesson::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(schedule::class)]
final class lesson_test extends \advanced_testcase {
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
     * Present and absent use a lesson up, called off in time does not. A corrected record is booked again.
     */
    public function test_record(): void {
        foreach (array_slice($this->students, 0, 3) as $student) {
            groups_add_member($this->groupid, $student->id);
            $orders[] = orders::place($this->groupid, ['userid' => $student->id]);
        }
        [$a, $b, $c] = array_column($this->students, 'id');
        $lesson = $this->lesson(1);
        lesson::record($lesson, 'delivered', [$a => 'present', $b => 'absent', $c => 'excused'], 'Greetings');
        $this->assertSame([1, 1, 0], array_map(fn($order) => count(orders::given($order)), $orders));
        lesson::record($lesson, 'delivered', [$a => 'present', $b => 'excused', $c => 'present'], '');
        $this->assertSame([1, 0, 1], array_map(fn($order) => count(orders::given($order)), $orders));
        lesson::record($lesson, 'failure', [], '', 'Power cut');
        $this->assertSame([0, 0, 0], array_map(fn($order) => count(orders::given($order)), $orders));
        lesson::record($lesson, 'delivered', [$a => 'present', $b => 'present', $c => 'present'], '');
        $this->assertSame([1, 1, 1], array_map(fn($order) => count(orders::given($order)), $orders));
        $this->assertSame(-3 * 1400, ledger::balances()['income']);
        $this->assertSame(0, ledger::unbalanced());
    }

    /**
     * After eight lessons the package is finished; correcting one opens it again.
     */
    public function test_package_ends(): void {
        $userid = $this->students[0]->id;
        groups_add_member($this->groupid, $userid);
        $order = orders::place($this->groupid, ['userid' => $userid]);
        for ($number = 1; $number <= 9; $number++) {
            $lesson = $this->lesson($number);
            lesson::record($lesson, 'delivered', [$userid => 'present'], '');
            $last = $number === 8 ? $lesson : ($last ?? null);
        }
        $this->assertCount(8, orders::given($order));
        $this->assertSame('finished', orders::get($order->id)->status);
        $this->assertSame(-11200, ledger::balances()['income']);
        lesson::record($last, 'delivered', [$userid => 'excused'], '');
        $this->assertSame('accepted', orders::get($order->id)->status);
    }

    /**
     * A lesson that has not begun cannot have been given.
     */
    public function test_future(): void {
        $lesson = $this->lesson(1);
        $lesson->timestart = time() + HOURSECS;
        $this->expectExceptionMessage(get_string('lesson_future', 'local_nika'));
        lesson::record($lesson, 'delivered', [], '');
    }

    /**
     * The teacher has one lesson at a time. A series with a conflict is not added in part.
     */
    public function test_schedule_conflict(): void {
        global $DB;
        foreach (range(1, 8) as $number) {
            $DB->insert_record('local_nika_material', (object) [
                'courseid' => $this->course->id, 'code' => "l$number", 'kind' => 'lesson', 'number' => $number, 'name' => "L$number",
                'sectionid' => $number, 'plan' => '', 'listening' => '', 'status' => 'draft', 'contenthash' => '',
            ]);
        }
        $this->setTimezone('Europe/Berlin');
        teacher::create(0);
        $start = (new \DateTimeImmutable('next tuesday 19:00', new \DateTimeZone('Europe/Berlin')))->modify('+1 week');
        $this->assertSame(1, schedule::add($this->course->id, $this->groupid, 0, 1, 1, $start, []));
        try {
            schedule::add($this->course->id, 0, $this->students[0]->id, 1, 4, $start->modify('-5 days -30 minutes'), [2, 4]);
            $this->fail('Two lessons at the same time');
        } catch (moodle_exception $problem) {
            $this->assertSame('schedule_busy', $problem->errorcode);
        }
    }
}
