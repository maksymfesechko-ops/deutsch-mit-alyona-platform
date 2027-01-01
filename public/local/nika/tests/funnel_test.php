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
 * From the first contact to the next package, and the rules that guard new offers.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(product::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(control::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(demo::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(request::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(renewal::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(plan::class)]
final class funnel_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var int */
    private int $groupid;

    protected function setUp(): void {
        global $USER;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE, 'numsections' => 10]);
        teacher::create($USER->id);
        $this->groupid = cohort::create($this->course->id, 'START 1', 4);
    }

    /**
     * The code of the refusal, empty when the step works.
     *
     * @param callable $step
     * @return string
     */
    private function refusal(callable $step): string {
        try {
            $step();
        } catch (moodle_exception $problem) {
            return $problem->errorcode;
        }
        return '';
    }

    /**
     * Requests of invented people.
     *
     * @param int $count
     * @return \stdClass[]
     */
    private function requests(int $count): array {
        global $DB;
        for ($i = 0; $i < $count; $i++) {
            request::create((object) ['name' => "Person $i", 'contact' => "p$i@example.invalid", 'level' => 'a1', 'goal' => '', 'source' => 'friend']);
        }
        return array_values($DB->get_records('local_nika_request', null, 'id'));
    }

    /**
     * Give lessons of the group.
     *
     * @param \stdClass[] $orders
     * @param int $from
     * @param int $to
     */
    private function give(array $orders, int $from, int $to): void {
        global $DB;
        for ($number = $from; $number <= $to; $number++) {
            $lessonid = $DB->insert_record('local_nika_lesson', (object) [
                'courseid' => $this->course->id, 'studentid' => 0, 'groupid' => $this->groupid, 'number' => $number,
                'timestart' => time() - HOURSECS, 'status' => 'delivered',
            ]);
            array_walk($orders, fn($order) => orders::deliver($order, $lessonid));
        }
    }

    public function test_one_place_for_prices(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course);
        $order = orders::place($this->groupid, ['userid' => $student->id]);
        $this->assertEquals(12900, $order->amount);
        $this->assertEquals([129, 139], [economy::params()['price_new'], economy::params()['price_renewal']]);
        $this->assertFalse(offer::is_approved());
        set_config('offerapproved', 1, 'local_nika');
        product::save(product::START, ['price' => 13500]);
        $this->assertFalse(offer::is_approved(), 'A new price waits for a new confirmation');
        $this->assertEquals(135, economy::params()['price_new']);
        $this->assertEquals(12900, orders::get($order->id)->amount, 'An order keeps its price');
        $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE . ' 2']);
        admission::decide((int) $this->course->id, (int) $student->id, 'yes', '');
        $this->assertEquals(13900, orders::place($this->groupid, ['userid' => $student->id], ['previousid' => $order->id])->amount);
        $this->assertSame('product_wrong', $this->refusal(fn() => product::save(product::START, ['price' => -1])));
        $this->assertSame('product_wrong', $this->refusal(fn() => product::save(product::START, ['startdate' => '2027-02-31'])));
    }

    public function test_second_group_waits_for_the_first(): void {
        set_config('healthtime', time(), 'local_nika');
        set_config('health', '', 'local_nika');
        $second = fn() => control::require_free('group');
        $this->assertSame('control_blocked', $this->refusal($second));
        $this->assertCount(1, control::reasons('group'));
        $this->assertSame('money_reason', $this->refusal(fn() => control::decide('second_group', ' ')));
        $this->assertSame('control_nothing', $this->refusal(fn() => control::decide('margin_new', 'Not needed')));
        control::decide('second_group', 'Test of the rule');
        $this->assertSame('', $this->refusal($second));
        // The decision is about the figure of that day.
        product::save(product::START, ['price' => 11200]);
        $this->assertSame('control_blocked', $this->refusal($second));
        $this->assertSame(11200, (int) product::get()->price, 'The school never raises a price by itself');
    }

    public function test_health_check_is_needed(): void {
        $this->assertTrue(control::check()['critical_errors']['broken']);
        set_config('healthtime', time(), 'local_nika');
        set_config('health', '', 'local_nika');
        $this->assertFalse(control::check()['critical_errors']['broken']);
        set_config('health', 'The backup is old', 'local_nika');
        $this->assertTrue(control::check()['critical_errors']['broken']);
    }

    public function test_demonstration(): void {
        global $DB;
        $people = $this->requests(5);
        $time = time() + DAYSECS;
        $id = demo::add($time, 4, true);
        $this->assertNotSame('', $this->refusal(fn() => demo::add($time + 10 * MINSECS, 4, true)), 'Two demonstrations at once');
        $this->assertSame('demo_choose', $this->refusal(fn() => request::update($people[0], 'scheduled', 0)));
        foreach (array_slice($people, 0, 4) as $person) {
            request::update($person, 'new', $id);
        }
        $first = $DB->get_record('local_nika_request', ['id' => $people[0]->id]);
        $this->assertEquals(['scheduled', $time], [$first->status, $first->trialtime]);
        $this->assertSame('demo_full', $this->refusal(fn() => request::update($people[4], 'new', $id)));
        $this->assertSame('lesson_future', $this->refusal(fn() => demo::hold($id, [])));
        $DB->set_field('local_nika_demo', 'timestart', time() - HOURSECS, ['id' => $id]);
        demo::hold($id, [$people[0]->id, $people[1]->id]);
        $this->assertEqualsCanonicalizing(['attended', 'attended', 'inprogress', 'inprogress', 'new'], $DB->get_fieldset('local_nika_request', 'status'));
        $this->assertSame([5, 0, 2, 0, 0, 0, 0], array_values(plan::funnel()));
        // Half an hour of the teacher and five requests, without a buyer.
        $params = economy::params();
        $expected = (int) round(100 * ($params['demo_min'] / 60 * $params['rate'] + 5 * $params['lead_min'] / 60 * $params['admin_rate']));
        $this->assertSame($expected, plan::facts()['acquisition']);
        $this->assertNull(plan::facts()['cac']);
    }

    public function test_answers_in_four_languages(): void {
        $person = $this->requests(1)[0];
        $texts = array_map(fn($lang) => request::message($person, $lang), array_combine(request::LANGS, request::LANGS));
        foreach ($texts as $lang => $text) {
            $this->assertStringContainsString('Person 0', $text, $lang);
            $this->assertStringNotContainsString('[[', $text, $lang);
        }
        $this->assertStringStartsWith('mailto:', request::reply_url($person->contact, $texts['en']));
    }

    public function test_renewal(): void {
        global $DB;
        $student = $this->getDataGenerator()->create_and_enrol($this->course);
        $order = orders::place($this->groupid, ['userid' => $student->id]);
        orders::pay($order, 12900, 'REF');
        $next = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE . ' 2', 'numsections' => 1]);
        $DB->insert_record('local_nika_material', (object) [
            'courseid' => $next->id, 'code' => 'lesson9', 'kind' => 'lesson', 'number' => 9, 'name' => 'Nine', 'status' => 'published',
            'sectionid' => $DB->get_field('course_sections', 'id', ['course' => $next->id, 'section' => 1]),
        ]);
        $this->give([$order], 1, 5);
        $this->assertFalse(renewal::is_asked($order));
        $this->give([$order], 6, 6);
        $this->assertTrue(renewal::is_asked($order), 'Before the package ends');
        $this->assertSame('renewal_closed', $this->refusal(fn() => renewal::answer($order, 'yes')), 'Only the student answers');
        $this->setUser($student);
        $this->assertSame('renewal_choose', $this->refusal(fn() => renewal::answer($order, 'no')));
        renewal::answer($order, 'no', 'zeit', 'Mornings are better');
        $this->assertSame(1, $DB->count_records('local_nika_order'), 'An answer orders nothing');
        $this->setAdminUser();
        $this->assertCount(1, renewal::reasons());
        $this->give([$order], 7, 8);
        orders::finish(orders::get($order->id));
        $this->assertSame('finished', orders::get($order->id)->status);
        $facts = plan::facts();
        $this->assertEquals([12900, 1, 0, 1], [$facts['income'], $facts['finished'], $facts['retention'], $facts['cycles']]);
        admission::decide((int) $this->course->id, (int) $student->id, 'repeat', 'Numbers');
        orders::place($this->groupid, ['userid' => $student->id], ['previousid' => $order->id]);
        $this->assertFalse(renewal::is_asked(orders::get($order->id)));
        $this->assertEquals(1, plan::facts()['retention']);
    }
}
