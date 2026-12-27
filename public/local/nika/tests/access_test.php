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
 * Who may see and enter what.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(classroom::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(material::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(gates::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(second_step::class)]
final class access_test extends \advanced_testcase {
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
     * A student enters the room of their own group and their own room, no other.
     */
    public function test_rooms(): void {
        $other = cohort::create($this->course->id, 'START 2');
        [$a, $b] = array_column($this->students, 'id');
        groups_add_member($this->groupid, $a);
        $context = \context_course::instance($this->course->id);
        $this->assertTrue(classroom::can_enter($context, $this->groupid, 0, $a));
        $this->assertFalse(classroom::can_enter($context, $other, 0, $a));
        $this->assertTrue(classroom::can_enter($context, 0, $a, $a));
        $this->assertFalse(classroom::can_enter($context, 0, $b, $a));
        $this->assertFalse(classroom::can_enter($context, $this->groupid, 0, $b));
        $this->assertTrue(classroom::can_enter($context, $other, 0, $this->teacher->id));
        $stranger = $this->getDataGenerator()->create_user();
        $this->assertFalse(classroom::can_enter($context, 0, (int) $stranger->id, (int) $stranger->id));
        groups_remove_member($this->groupid, $a);
        $this->assertFalse(classroom::can_enter($context, $this->groupid, 0, $a));
    }

    /**
     * Only an approved lesson can be opened, and withdrawing the approval hides it.
     */
    public function test_material(): void {
        global $DB;
        $section = $DB->get_record('course_sections', ['course' => $this->course->id, 'section' => 1]);
        $id = $DB->insert_record('local_nika_material', (object) [
            'courseid' => $this->course->id, 'code' => 'l1', 'kind' => 'lesson', 'number' => 1, 'name' => 'L1',
            'sectionid' => $section->id, 'plan' => '', 'listening' => '', 'status' => 'draft', 'contenthash' => '',
        ]);
        $DB->set_field('course_sections', 'visible', 0, ['id' => $section->id]);
        try {
            material::set_status($id, 'published');
            $this->fail('A draft was opened');
        } catch (moodle_exception $problem) {
            $this->assertSame('material_notapproved', $problem->errorcode);
        }
        // A machine says what it has checked, and that is no approval.
        material::set_status($id, 'aichecked', 'Grammar, answers');
        $this->assertNotContains('approved', material::next(material::get($id), false));
        $this->assertSame(0, (int) material::get($id)->userid);
        material::save_texts($id, '<p>New plan</p>', '', true);
        $this->assertSame('draft', material::get($id)->status);
        material::set_status($id, 'approved');
        material::set_status($id, 'published');
        $this->assertEquals(1, $DB->get_field('course_sections', 'visible', ['id' => $section->id]));
        // The teacher may correct a lesson, somebody else ends the approval by that.
        material::save_texts($id, '<p>Corrected</p>', '', true);
        $this->assertSame('published', material::get($id)->status);
        material::save_texts($id, '<p>Changed</p>', '', false);
        $this->assertSame('outdated', material::get($id)->status);
        $this->assertEquals(0, $DB->get_field('course_sections', 'visible', ['id' => $section->id]));
        $this->assertCount(6, material::history($id));
    }

    /**
     * Volunteers see drafts only while the website is closed and no money is real. Nothing becomes approved by that.
     */
    public function test_preview(): void {
        global $DB;
        $section = $DB->get_record('course_sections', ['course' => $this->course->id, 'section' => 1]);
        $id = $DB->insert_record('local_nika_material', (object) [
            'courseid' => $this->course->id, 'code' => 'l1', 'kind' => 'lesson', 'number' => 1, 'name' => 'L1',
            'sectionid' => $section->id, 'plan' => '', 'listening' => '', 'status' => 'draft', 'contenthash' => '',
        ]);
        $visible = fn() => (int) $DB->get_field('course_sections', 'visible', ['id' => $section->id]);
        set_config('preview', 1, 'local_nika');
        material::apply_preview();
        $this->assertSame(0, $visible());
        material::set_status($id, 'testing');
        $this->assertSame(1, $visible());
        foreach (['open', 'realmoney'] as $name) {
            set_config($name, 1, 'local_nika');
            material::apply_preview();
            $this->assertFalse(material::is_preview());
            $this->assertSame(0, $visible());
            set_config($name, 0, 'local_nika');
        }
        material::apply_preview();
        $this->assertSame(1, $visible());
        $this->assertSame('testing', material::get($id)->status);
        set_config('preview', 0, 'local_nika');
        material::apply_preview();
        $this->assertSame(0, $visible());
    }

    /**
     * A gate nobody has checked is not passed, and passing needs evidence.
     */
    public function test_gates(): void {
        $this->assertCount(15, gates::latest());
        // Every gate belongs to exactly one direction.
        $this->assertEqualsCanonicalizing(array_keys(gates::GATES), array_merge(...array_values(gates::DIRECTIONS)));
        $this->assertSame([], gates::missing('tests'));
        $this->assertFalse(gates::is_go());
        foreach (array_keys(gates::GATES) as $code) {
            gates::record($code, 'pass', '1.0.0', 'Works', 'Report');
        }
        $this->assertTrue(gates::is_go());
        gates::record('BR04', 'blocked', '1.0.0', 'Hours not confirmed', '');
        $this->assertFalse(gates::is_go());
        $this->assertSame('blocked', gates::directions()['teacher']);
        $this->assertSame('pass', gates::directions()['technology']);
        $this->assertSame(['teacher'], gates::missing('publish'));
        $this->expectExceptionMessage(get_string('gate_evidence', 'local_nika'));
        gates::record('BR05', 'pass', '1.0.0', 'Trust me', '');
    }

    /**
     * Deleting a person removes what was written about them. The accounts still balance.
     */
    public function test_privacy(): void {
        global $DB;
        $this->setAdminUser();
        $user = $this->students[0];
        groups_add_member($this->groupid, $user->id);
        $order = orders::place($this->groupid, ['userid' => $user->id], ['discount' => 1200, 'discountreason' => 'Lost her job']);
        orders::pay($order, 10000, 'REF');
        lesson::record($this->lesson(1), 'delivered', [$user->id => 'present'], '');
        orders::cancel($order, 2, 'Illness');
        orders::request_refund($order, 2500, 'Illness');

        $list = new \core_privacy\local\request\approved_contextlist($user, 'local_nika', [\context_system::instance()->id]);
        $this->assertCount(1, privacy\provider::get_contexts_for_userid($user->id));
        privacy\provider::export_user_data($list);
        $data = \core_privacy\local\request\writer::with_context(\context_system::instance())->get_data([get_string('pluginname', 'local_nika')]);
        $this->assertCount(1, $data->orders);
        $this->assertCount(1, $data->attendance);

        $money = orders::summary($order);
        privacy\provider::delete_data_for_user($list);
        $this->assertSame($money, orders::summary($order));
        $this->assertSame(2, orders::cancelled($order));
        $this->assertSame(0, $DB->count_records('local_nika_attendance'));
        foreach (['order' => 'discountreason', 'refund' => 'reason', 'entry' => 'note', 'change' => 'reason'] as $table => $field) {
            $this->assertStringNotContainsStringIgnoringCase('illness', implode($DB->get_fieldset_select("local_nika_$table", $field, '')));
            $this->assertStringNotContainsString('job', implode($DB->get_fieldset_select("local_nika_$table", $field, '')));
        }
    }

    public function test_second_step_is_for_those_who_see_others(): void {
        second_step::enable();
        $state = function (\stdClass $user): string {
            $this->setUser($user);
            return \tool_mfa\plugininfo\factor::get_factor('role')->get_state();
        };
        $this->assertSame(\tool_mfa\plugininfo\factor::STATE_PASS, $state($this->students[0]));
        $manager = $this->getDataGenerator()->create_user();
        role_assign(create_role('Owner', 'schoolowner', ''), $manager->id, \context_system::instance()->id);
        second_step::enable();
        $this->assertSame(\tool_mfa\plugininfo\factor::STATE_NEUTRAL, $state($manager));
        $names = array_column(\tool_mfa\plugininfo\factor::get_enabled_factors(), 'name');
        $this->assertEqualsCanonicalizing(['role', 'totp', 'grace'], $names);
    }
}
