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
 * Settings of the modules: who changes them, what is refused and what they do.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(setting::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(duty::class)]
final class setting_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var int */
    private int $groupid;

    /** @var \stdClass */
    private \stdClass $student;

    /** @var \stdClass */
    private \stdClass $teacher;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE, 'numsections' => 10]);
        $this->groupid = cohort::create($this->course->id, 'START 1', 4);
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        groups_add_member($this->groupid, $this->student);
    }

    /**
     * Change some settings of a module and leave the others as they are.
     *
     * @param string $module
     * @param array $values
     */
    private function change(string $module, array $values): void {
        foreach (setting::MODULES[$module] as $name => [$kind]) {
            $values[$name] ??= $kind === 'set' ? setting::list($name) : setting::get($name);
        }
        setting::save($module, $values);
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
     * A planned lesson of the group.
     *
     * @param int $time
     * @return int
     */
    private function lesson(int $time): int {
        global $DB;
        return $DB->insert_record('local_nika_lesson', (object) [
            'courseid' => $this->course->id, 'studentid' => 0, 'groupid' => $this->groupid, 'number' => 1, 'timestart' => $time,
        ]);
    }

    public function test_every_setting_is_complete(): void {
        $strings = get_string_manager();
        foreach (setting::MODULES as $module => $settings) {
            $this->assertTrue($strings->string_exists("configure_$module", 'local_nika'), $module);
            $fields = array_column(setting::export($module)['fields'], null, 'key');
            foreach (array_keys($settings) as $name) {
                $this->assertTrue($strings->string_exists("set_$name", 'local_nika') && $strings->string_exists("set_{$name}_desc", 'local_nika'), $name);
                $this->assertFalse($fields[$name]['changed'], "$name starts with its usual value");
            }
            // The page sends back what it has shown.
            $this->change($module, []);
            $this->assertSame('', setting::export($module)['changed'], $module);
        }
    }

    public function test_wrong_values(): void {
        $wrong = [
            'trainer' => [['trainer_round' => 2], ['trainer_round' => '10.5'], ['trainer_round' => ''], ['trainer_days' => '3,1'], ['trainer_days' => '0,1'], ['trainer_days' => '1,x'], ['trainer_days' => ['1']]],
            'talk' => [['talk_pace' => 'fast'], ['talk_topics' => []], ['talk_topics' => ['nothing']]],
            'money' => [['pay_text' => str_repeat('я', 1001)]],
            'duties' => [['duties_day' => str_repeat('x', 1001)]],
            'site' => [['site_phone' => 'call me'], ['site_email' => 'nobody'], ['site_email' => 'a"b@example.com']],
        ];
        foreach ($wrong as $module => $cases) {
            foreach ($cases as $case) {
                $this->assertSame('product_wrong', $this->refusal(fn() => $this->change($module, $case)), json_encode($case));
            }
        }
        $this->assertSame('product_wrong', $this->refusal(fn() => $this->change('trainer', ['trainer_new' => 1, 'trainer_solid' => 99])));
        $this->assertSame(10, setting::get('trainer_new'), 'One wrong value keeps all others');
        set_config('trainer_round', 'rubbish', 'local_nika');
        $this->assertSame(10, setting::get('trainer_round'), 'A damaged value does not stop the school');
    }

    public function test_who_may_change(): void {
        $this->setUser($this->student);
        $this->assertSame([], setting::editable());
        $this->assertSame('nopermissions', $this->refusal(fn() => setting::save('trainer', [])));
        $this->setUser($this->teacher);
        foreach (['money', 'site', 'talk', 'requests'] as $module) {
            $this->assertSame('nopermissions', $this->refusal(fn() => setting::reset($module)), $module);
        }
        assign_capability('local/nika:approve', CAP_ALLOW, $this->getDataGenerator()->create_role(['shortname' => 'lead']), \context_system::instance());
        role_assign($this->get_role('lead'), $this->teacher->id, \context_course::instance($this->course->id));
        $this->assertSame(['duties', 'service', 'trainer', 'cards', 'homework', 'admission'], setting::editable());
        $this->change('trainer', ['trainer_round' => 5]);
        $this->assertSame(5, setting::get('trainer_round'));
        $this->assertSame('nopermissions', $this->refusal(fn() => setting::reset('money')));
    }

    /**
     * Id of a role.
     *
     * @param string $name
     * @return int
     */
    private function get_role(string $name): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $name], MUST_EXIST);
    }

    public function test_journal_and_reset(): void {
        global $DB;
        $this->change('trainer', ['trainer_round' => 5, 'trainer_days' => ' 2, 5 ,9']);
        $this->assertSame([2, 5, 9], setting::list('trainer_days'));
        $this->assertSame(2, $DB->count_records('local_nika_change', ['item' => 'setting']), 'Only what has changed is written down');
        $this->assertNotSame('', setting::export('trainer')['changed']);
        setting::reset('trainer');
        $this->assertSame([10, [1, 3, 7, 14, 30]], [setting::get('trainer_round'), setting::list('trainer_days')]);
        $this->assertSame('', setting::export('trainer')['changed']);
        $this->change('cards', ['cards_new' => 3]);
        $this->assertEquals(3, get_config('block_spacedeck', 'defaultnewperday'), 'The cards read the same value');
    }

    public function test_trainer(): void {
        global $DB;
        $deck = $DB->insert_record('local_nika_deck', (object) ['courseid' => $this->course->id, 'name' => 'Words', 'sortorder' => 1]);
        $DB->insert_record('local_nika_material', (object) [
            'courseid' => $this->course->id, 'code' => 'l1', 'kind' => 'lesson', 'number' => 1, 'name' => 'L1', 'deckid' => $deck,
            'sectionid' => $DB->get_field('course_sections', 'id', ['course' => $this->course->id, 'section' => 1]),
        ]);
        for ($i = 0; $i < 8; $i++) {
            $words[] = $DB->insert_record('local_nika_word', (object) ['deckid' => $deck, 'word' => "Wort$i", 'translation' => "w$i"]);
        }
        $id = (int) $this->student->id;
        $this->change('trainer', ['trainer_round' => 5, 'trainer_new' => 2, 'trainer_days' => '4,9']);
        $this->assertCount(2, trainer::get_round($id, $deck));
        $first = trainer::answer($id, $words[0], true);
        $this->assertSame(4 * DAYSECS, $first->timedue - $first->timemodified);
        foreach ([1, 2, 3] as $i) {
            trainer::answer($id, $words[$i], false);
        }
        $DB->set_field('local_nika_progress', 'timedue', time() - 1, ['userid' => $id]);
        $this->assertCount(5, trainer::get_round($id, $deck), 'Repetition comes first, new words fill the rest');
        $this->change('trainer', ['trainer_new' => 0]);
        $this->assertCount(4, trainer::get_round($id, $deck));
    }

    public function test_reminders(): void {
        $this->change('schedule', ['remind_first' => 24, 'remind_second' => 2, 'remind_teacher' => 0]);
        $this->preventResetByRollback();
        $lesson = $this->lesson(time() + 20 * HOURSECS);
        $send = function (): int {
            $sink = $this->redirectMessages();
            ob_start();
            (new task\remind())->execute();
            ob_end_clean();
            $count = $sink->count();
            $sink->close();
            return $count;
        };
        global $DB;
        $this->assertSame([1, 0], [$send(), $send()], 'The first reminder goes out once');
        $DB->update_record('local_nika_lesson', (object) ['id' => $lesson, 'timestart' => time() + HOURSECS, 'timereminded' => time() - 19 * HOURSECS]);
        $this->assertSame([1, 0], [$send(), $send()], 'So does the second');
        $this->lesson(time() + HOURSECS);
        $this->assertSame([1, 0], [$send(), $send()], 'A lesson at short notice gets only one');
        $this->lesson(time() + HOURSECS);
        $this->change('schedule', ['remind_first' => 0, 'remind_second' => 0]);
        $this->assertSame(0, $send());
    }

    public function test_classroom_door_and_screen(): void {
        foreach (['videourl' => 'wss://video.example.invalid', 'videokey' => 'key', 'videosecret' => str_repeat('s', 40)] as $name => $value) {
            set_config($name, $value, 'local_nika');
        }
        $enter = function (\stdClass $user): string {
            $this->setUser($user);
            try {
                return $this->refusal(fn() => external\get_pass::execute($this->course->id, $this->groupid, 0));
            } finally {
                $this->setAdminUser();
            }
        };
        $this->assertSame('', $enter($this->student), 'Usually the room is open');
        $this->change('classroom', ['class_opens' => 15]);
        $this->assertSame('classroom_early', $enter($this->student));
        $this->assertSame('', $enter($this->teacher), 'The teacher is never locked out');
        $this->lesson(time() + 10 * MINSECS);
        $this->assertSame('', $enter($this->student));
        $this->assertSame([], classroom::rights());
        $this->change('classroom', ['class_screen' => 0]);
        $this->assertSame(['camera', 'microphone'], classroom::rights()['video']['canPublishSources']);
    }

    public function test_renewal_follows_a_short_package(): void {
        product::save(product::START, ['lessons' => 4]);
        $order = orders::place($this->groupid, ['userid' => $this->student->id]);
        $give = fn(int $number) => orders::deliver($order, $this->lesson(time() - $number * HOURSECS * 3));
        array_map($give, [1, 2, 3]);
        $this->assertFalse(renewal::is_near_end($order));
        $this->change('renewal', ['renewal_after' => 3]);
        $this->assertTrue(renewal::is_near_end($order));
        $this->change('renewal', ['renewal_after' => 6]);
        $give(4);
        $this->assertTrue(renewal::is_near_end($order), 'The question is not lost when the package is short');
    }

    public function test_today_names_late_requests_and_debts(): void {
        global $DB;
        $seen = fn() => json_encode(today::export(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        request::create((object) ['name' => 'Person', 'contact' => 'p@example.invalid', 'level' => 'a1', 'goal' => '', 'source' => 'friend']);
        $order = orders::place($this->groupid, ['userid' => $this->student->id]);
        $late = get_string('today_late', 'local_nika', ['count' => 1, 'hours' => 24]);
        $this->assertStringNotContainsString($late, $seen());
        $this->assertStringNotContainsString($order->number, $seen());
        $DB->set_field('local_nika_request', 'timecreated', time() - 30 * HOURSECS);
        $DB->set_field('local_nika_order', 'timecreated', time() - 8 * DAYSECS);
        $this->assertStringContainsString($late, $seen());
        $this->assertStringContainsString($order->number, $seen());
        $this->change('requests', ['request_answerhours' => 0]);
        $this->change('money', ['pay_days' => 0]);
        $this->assertStringNotContainsString($late, $seen());
        $this->assertStringNotContainsString($order->number, $seen());
    }

    public function test_requests(): void {
        $send = fn(int $i) => request::create((object) ['name' => "P$i", 'contact' => "p$i@example.invalid", 'level' => 'a1', 'goal' => '', 'source' => 'friend']);
        $sink = $this->redirectMessages();
        $this->change('requests', ['request_hourly' => 5, 'request_mail' => 0]);
        array_map($send, range(1, 5));
        $this->assertSame(0, $sink->count());
        $this->assertFalse($send(6));
    }

    public function test_duties(): void {
        $row = fn(string $text) => array_values(array_filter(duty::export(duty::modules()), fn($duty) => $duty['text'] === $text))[0] ?? null;
        $ready = get_string('duty_hours', 'local_nika');
        $this->change('duties', ['duties_day' => "Call\n\nCall\nRead"]);
        $this->setUser($this->student);
        $this->assertSame([], duty::modules());
        $this->setUser($this->teacher);
        $this->assertSame(['duties'], duty::modules());
        $this->assertTrue($row($ready)['proposal'], 'A proposal is not passed off as a rule');
        $this->assertCount(7, duty::export(['duties']));
        $key = $row('Call')['key'];
        duty::tick($key, true);
        $this->assertTrue($row('Call')['done']);
        $this->assertFalse($row('Read')['done']);
        duty::tick($key, false);
        $this->assertFalse($row('Call')['done']);
        duty::tick('hours', true);
        set_user_preference(duty::PREFERENCE, json_encode(['hours' => duty::start('week', time()) - 1, $key => time() - DAYSECS]));
        $this->assertFalse($row($ready)['done'], 'A new week brings the duty back');
        $this->assertFalse($row('Call')['done']);
        $this->assertSame('invalidrecord', $this->refusal(fn() => duty::tick('bank', true)), 'The duties of the owner are not theirs');
        $this->setAdminUser();
        $this->assertSame(['ownduties'], duty::modules());
        $this->change('duties', ['duties_ready' => [], 'duties_agreed' => 1, 'duties_day' => '']);
        $this->assertSame([], duty::export(['duties']), 'Everything can be taken out');
    }

    public function test_duty_periods(): void {
        $this->setTimezone('Europe/Berlin');
        $time = strtotime('2027-05-20 01:30 Europe/Berlin');
        $start = fn(string $period) => date('d.m H:i', duty::start($period, $time));
        $this->assertSame(
            ['20.05 00:00', '17.05 00:00', '01.05 00:00', '01.04 00:00', '01.01 00:00'],
            array_map($start, duty::PERIODS),
        );
    }
}
