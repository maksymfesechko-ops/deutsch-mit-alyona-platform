<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use local_nika\external\save_desk;

/**
 * The teacher's desk and the decision who goes on.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(desk::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(admission::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(save_desk::class)]
final class desk_test extends \advanced_testcase {
    /** @var string A plan as the lessons have it. */
    private const PLAN = '<h3>План урока</h3><ol><li><strong>8 мин.</strong> Hallo &amp; <i lang="de">Tschüs</i></li><li><strong>12 мин.</strong> Диалог</li></ol>'
        . '<h4>Если трудно</h4><p>Опора</p><h4>Критерии</h4><ul><li>Называет имя.</li><li>Задаёт вопрос.</li></ul>';

    /** @var \stdClass */
    private \stdClass $course;

    /** @var int */
    private int $groupid;

    /** @var \stdClass[] */
    private array $students = [];

    /** @var \stdClass */
    private \stdClass $teacher;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE, 'numsections' => 2]);
        $this->groupid = cohort::create($this->course->id, 'START 1', 4);
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        foreach ([1, 2] as $number) {
            $DB->insert_record('local_nika_material', (object) [
                'courseid' => $this->course->id, 'code' => "lesson$number", 'kind' => 'lesson', 'number' => $number, 'name' => "Lesson $number", 'plan' => self::PLAN,
                'sectionid' => $DB->get_field('course_sections', 'id', ['course' => $this->course->id, 'section' => $number]),
            ]);
            $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
            groups_add_member($this->groupid, $student);
            $this->students[] = $student;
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
            'courseid' => $this->course->id, 'groupid' => $this->groupid, 'number' => $number, 'timestart' => time() - (4 - $number) * HOURSECS,
        ]);
        return $DB->get_record('local_nika_lesson', ['id' => $id]);
    }

    public function test_plan(): void {
        $plan = desk::plan(self::PLAN);
        $this->assertSame([[0, 8], [8, 20]], array_map(fn($step) => [$step['from'], $step['to']], $plan['steps']));
        $this->assertSame('Hallo &amp; <i lang="de">Tschüs</i>', $plan['steps'][0]['text']);
        $this->assertSame(['Называет имя.', 'Задаёт вопрос.'], $plan['criteria']);
        $this->assertSame(['Если трудно'], array_column($plan['hints'], 'title'));
        $free = '<p>Just talk.</p>';
        $this->assertSame($free, desk::plan($free)['raw'], 'A plan without minutes is shown as it is');
        $this->assertSame([], desk::plan(null)['steps']);
    }

    public function test_pairs(): void {
        $seen = array_merge(...array_map(fn($number) => desk::pairs(['A', 'B', 'C', 'D'], $number), [1, 2, 3]));
        $this->assertCount(6, array_unique(array_map(function ($pair) {
            $names = explode(' + ', $pair);
            sort($names);
            return implode($names);
        }, $seen)), 'In three lessons everybody speaks with everybody');
        $this->assertCount(2, desk::pairs(['A', 'B', 'C'], 1));
        $this->assertSame([], desk::pairs(['A'], 1));
    }

    public function test_percent(): void {
        $this->assertSame([100, 50, 0, 75, null, null], array_map(desk::percent(...), ['22', '1-', '0', '21-', '--', '']));
    }

    public function test_save(): void {
        global $DB;
        $lesson = $this->lesson(1);
        $id = (int) $this->students[0]->id;
        $this->setUser($this->teacher);
        $this->assertGreaterThan(0, save_desk::execute($lesson->id, 0, 'step', '1')['begun']);
        save_desk::execute($lesson->id, $id, 'points', '20');
        save_desk::execute($lesson->id, $id, 'note', 'Quiet');
        save_desk::execute($lesson->id, $id, 'present', '1');
        $mark = desk::marks($lesson->id)[$id];
        $this->assertSame(['20', 'Quiet', '1'], [$mark->points, $mark->note, (string) $mark->present]);
        $this->assertSame(1, $DB->count_records('local_nika_mark'));
        $this->assertSame(0, save_desk::execute($lesson->id, 0, 'step', '0')['begun'], 'A start by mistake is taken back');
        $stranger = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        foreach ([[$stranger->id, 'points', '2'], [$id, 'points', '9'], [$id, 'step', '1']] as [$userid, $field, $value]) {
            try {
                desk::save($lesson, (int) $userid, $field, $value);
                $this->fail("$field $value");
            } catch (moodle_exception $problem) {
                $this->assertNotEmpty($problem->getMessage());
            }
        }
        $this->setUser($this->students[0]);
        $this->expectException(\core\exception\required_capability_exception::class);
        save_desk::execute($lesson->id, $id, 'points', '22');
    }

    public function test_next_step(): void {
        $lesson = $this->lesson(1);
        $id = (int) $this->students[0]->id;
        $this->assertSame(get_string('desk_next_absent', 'local_nika', '1. Lesson 1'), desk::suggest($lesson, $id, false, ''));
        $this->assertSame(get_string('desk_next_dialogue', 'local_nika', '1. Lesson 1'), desk::suggest($lesson, $id, true, '20'));
        $this->assertSame(get_string('desk_next_go', 'local_nika', '1. Lesson 1'), desk::suggest($lesson, $id, true, '22'));
        desk::save_next($lesson, [$id => 'Read aloud', $this->teacher->id => 'Nothing']);
        $this->assertNull(desk::next_step($this->course->id, $id), 'Not before the lesson is recorded');
        lesson::record($lesson, 'delivered', [$id => 'present'], '');
        $this->assertSame('Read aloud', desk::next_step($this->course->id, $id)->nextstep);
        $this->assertNull(desk::next_step($this->course->id, (int) $this->students[1]->id));
    }

    public function test_journal(): void {
        [$first, $second] = array_map(fn($user) => (int) $user->id, $this->students);
        foreach ([1, 2] as $number) {
            $lesson = $this->lesson($number);
            desk::save($lesson, $first, 'points', "2$number");
            lesson::record($lesson, 'delivered', [$first => 'present', $second => 'absent'], '');
        }
        $journal = admission::journal($this->course->id, $this->groupid);
        $this->assertCount(2, $journal['lessons']);
        $this->assertSame([75, 100], array_column($journal['students'][$first]['cells'], 'points'));
        $this->assertSame([true, null, true, null], array_column($journal['students'][$first]['checks'], 'good'));
        $this->assertSame('early', $journal['students'][$first]['proposal'], 'The final test is missing');
        $this->assertFalse($journal['students'][$second]['checks'][0]['good']);
    }

    public function test_proposal(): void {
        $cell = ['known' => true, 'here' => true, 'points' => 80, 'homework' => ['state' => 'checked']];
        $propose = fn(array $cells, ?array $final) => admission::judge($cells, $final)['proposal'];
        $this->assertSame('yes', $propose([$cell, $cell], [4, 4]));
        $this->assertSame('repeat', $propose([$cell, $cell], [3, 4]));
        $this->assertSame('no', $propose([$cell, $cell], [2, 4]));
        $this->assertSame('repeat', $propose([$cell, ['points' => 20] + $cell], [4, 4]));
        $this->assertSame('early', $propose([$cell], null));
        $this->assertSame('early', $propose([], [4, 4]));
    }

    public function test_decision(): void {
        $courseid = (int) $this->course->id;
        $id = (int) $this->students[0]->id;
        $this->assertFalse(admission::allows($courseid, $id));
        foreach ([['no', ''], ['repeat', ' '], ['maybe', 'x']] as [$decision, $word]) {
            try {
                admission::decide($courseid, $id, $decision, $word);
                $this->fail($decision);
            } catch (moodle_exception $problem) {
                $this->assertStringStartsWith('admission_', $problem->errorcode);
            }
        }
        admission::decide($courseid, $id, 'yes', '');
        $this->assertTrue(admission::allows($courseid, $id));
        admission::decide($courseid, $id, 'no', 'First the numbers');
        $this->assertFalse(admission::allows($courseid, $id), 'The last decision counts');
    }
}
