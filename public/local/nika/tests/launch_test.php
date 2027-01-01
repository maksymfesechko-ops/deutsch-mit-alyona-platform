<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use DateTimeImmutable;

/**
 * Working hours, moving lessons, teacher profiles and the first set-up.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(availability::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(schedule::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(teacher::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(launch::class)]
final class launch_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var int */
    private int $groupid;

    /** @var int */
    private int $teacherid;

    /** @var \stdClass */
    private \stdClass $person;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('Europe/Berlin');
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE, 'numsections' => 10]);
        foreach ($DB->get_records_select('course_sections', 'course = ? AND section > 0', [$this->course->id], 'section') as $section) {
            $DB->insert_record('local_nika_material', (object) [
                'courseid' => $this->course->id, 'code' => "l$section->section", 'kind' => 'lesson', 'number' => $section->section, 'name' => "L$section->section",
                'sectionid' => $section->id, 'plan' => '', 'listening' => '', 'status' => 'review', 'contenthash' => '',
            ]);
        }
        $this->groupid = cohort::create($this->course->id, 'START 1', 4);
        $this->person = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->teacherid = teacher::create((int) $this->person->id);
    }

    /**
     * A Tuesday some weeks ahead.
     *
     * @param string $time
     * @param int $weeks
     * @return DateTimeImmutable
     */
    private function tuesday(string $time = '19:00', int $weeks = 1): DateTimeImmutable {
        return (new DateTimeImmutable('next tuesday', availability::zone()))->modify("+$weeks weeks $time");
    }

    /**
     * Try something and return the code of the refusal.
     *
     * @param callable $action
     * @return string
     */
    private function refusal(callable $action): string {
        try {
            $action();
        } catch (moodle_exception $problem) {
            return $problem->errorcode;
        }
        return '';
    }

    public function test_series_leaves_out_days_off_and_respects_the_limit(): void {
        global $DB;
        $second = $this->tuesday()->modify('+7 days');
        availability::add_absence($this->teacherid, 'vacation', $second->format('Y-m-d'), $second->modify('+1 day')->format('Y-m-d'));
        schedule::add($this->course->id, $this->groupid, 0, 1, 4, $this->tuesday(), [2, 4]);
        $days = array_map(fn($time) => date('d H:i', $time), array_values($DB->get_fieldset_select('local_nika_lesson', 'timestart', '1 = 1 ORDER BY timestart')));
        $first = $this->tuesday();
        $this->assertSame([
            $first->format('d H:i'), $first->modify('+2 days')->format('d H:i'), $first->modify('+9 days')->format('d H:i'), $first->modify('+14 days')->format('d H:i'),
        ], $days);

        // Two lessons a week are 3 hours of work, a third one is above 80 % of 4 hours.
        $third = fn(bool $force) => fn() => schedule::add($this->course->id, $this->groupid, 0, 5, 1, $this->tuesday('10:00'), [], 0, $force);
        $this->assertSame('schedule_outside', $this->refusal($third(false)));
        $teacher = teacher::get();
        availability::save($teacher, [[2, '09:00', '12:00'], [2, '18:30', '20:30'], [4, '18:30', '20:30']], 4, 20);
        $this->assertSame('schedule_overload', $this->refusal($third(false)));
        $this->assertSame('', $this->refusal($third(true)));
        $this->assertSame('schedule_busy', $this->refusal($third(true)));
        // Another teacher is free at that time.
        $other = teacher::create(0);
        $this->assertSame('', $this->refusal(fn() => schedule::add($this->course->id, $this->groupid, 0, 5, 1, $this->tuesday('19:00'), [], $other)));
    }

    public function test_move_tells_the_students(): void {
        global $DB;
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        groups_add_member($this->groupid, $student->id);
        schedule::add($this->course->id, $this->groupid, 0, 1, 1, $this->tuesday(), []);
        $id = (int) $DB->get_field('local_nika_lesson', 'id', []);
        $DB->set_field('local_nika_lesson', 'timereminded', 1, []);
        $thursday = $this->tuesday()->modify('+2 days')->getTimestamp();
        $this->assertSame('money_reason', $this->refusal(fn() => schedule::move($this->course->id, $id, $thursday, ' ')));
        $sink = $this->redirectMessages();
        schedule::move($this->course->id, $id, $thursday, 'Illness');
        $this->assertCount(1, $sink->get_messages());
        $lesson = $DB->get_record('local_nika_lesson', ['id' => $id]);
        $this->assertEquals([$thursday, 0], [$lesson->timestart, $lesson->timereminded]);
        // A day off that comes later shows the lesson as one to move.
        $day = $this->tuesday()->modify('+2 days')->format('Y-m-d');
        $this->assertSame(1, availability::add_absence($this->teacherid, 'dayoff', $day, ''));
        $this->assertSame([$id => 'away'], availability::conflicts($this->teacherid));
        schedule::delete($this->course->id, $id);
        $this->assertCount(2, $sink->get_messages());
        $slots = availability::slots($this->teacherid);
        $this->assertNotEmpty($slots);
        $this->assertNotContains($thursday, $slots);
    }

    public function test_nothing_about_a_teacher_is_public_by_itself(): void {
        $texts = array_fill_keys(teacher::TEXTS, array_fill_keys(array_keys(teacher::LANGUAGES), 'Text'));
        $save = fn(array $public, array $change = [], string $consent = '', string $proof = '') => fn() => teacher::save(teacher::get(), $change + $texts, $public, $consent, $proof);
        $this->assertSame('', $this->refusal($save([])));
        $this->assertTrue(site::teachers()['brand']);
        $this->assertNull(teacher::face());
        // The name and the photo may come with the lessons. Without the note about the consent nothing is shown.
        $folder = make_request_directory();
        $this->assertFalse(teacher::load(teacher::get(), $folder));
        imagejpeg(imagecreatetruecolor(40, 40), "$folder/teacher.jpg");
        $about = ['name' => array_fill_keys(array_keys(teacher::LANGUAGES), 'Anna'), 'consent' => ''];
        file_put_contents("$folder/teacher.json", json_encode($about));
        $this->assertSame('teacher_noconsent', $this->refusal(fn() => teacher::load(teacher::get(), $folder)));
        $this->assertNull(teacher::face());
        file_put_contents("$folder/teacher.json", json_encode(['consent' => 'By letter'] + $about));
        imagejpeg(imagecreatetruecolor(40, 40), "$folder/teacher-city.jpg");
        $this->assertTrue(teacher::load(teacher::get(), $folder));
        $this->assertSame('Anna', teacher::face()['name']);
        $this->assertSame(['city'], array_keys(teacher::face()['places']));
        $this->assertSame('', $this->refusal($save([])));
        get_file_storage()->delete_area_files(\context_system::instance()->id, 'local_nika', 'teacher');
        $this->assertSame('teacher_noname', $this->refusal($save(['about'])));
        $this->assertSame('teacher_noproof', $this->refusal($save(['name', 'qualification'])));
        $this->assertSame('teacher_noconsent', $this->refusal($save(['name', 'photo'], [], 'Letter of today')));
        $this->assertSame('teacher_languages', $this->refusal($save(['name'], ['name' => ['de' => 'Text']])));
        $this->assertSame('', $this->refusal($save(['name'])));
        $this->assertEquals([['name' => 'Text', 'about' => '', 'qualification' => '', 'photo' => '']], site::teachers()['people']);
        $this->assertNull(teacher::face());
        $file = make_request_directory() . '/photo.png';
        imagepng(imagecreatetruecolor(1800, 1200), $file);
        teacher::set_photo($this->teacherid, $file);
        $this->assertSame(['image/webp', 900], [teacher::photo($this->teacherid)->get_mimetype(), teacher::photo($this->teacherid)->get_imageinfo()['width']]);
        $this->assertSame('', $this->refusal($save(['name', 'photo'], [], 'Letter of today')));
        $this->assertNotSame('', site::teachers()['people'][0]['photo']);
        $this->assertSame('Text', teacher::face([teacher::get()->userid])['name']);
        $this->assertNull(teacher::face([-1]));
        file_put_contents($file, 'no image');
        $this->assertSame('teacher_wrongphoto', $this->refusal(fn() => teacher::set_photo($this->teacherid, $file)));
    }

    public function test_school_opens_only_when_everything_is_done(): void {
        global $DB;
        $owner = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/nika:manageschool', CAP_ALLOW, $role, \context_system::instance());
        role_assign($role, $owner->id, \context_system::instance());

        $this->setUser($owner);
        $this->assertSame('launch_notyours', $this->refusal(fn() => launch::confirm('schedule')));
        product::save(product::START, ['price' => 11200]);
        $this->assertSame('control_blocked', $this->refusal(fn() => launch::confirm('price')));
        product::save(product::START, ['price' => 12900, 'startdate' => '']);
        $this->assertSame('launch_noprice', $this->refusal(fn() => launch::confirm('price')));
        product::save(product::START, ['startdate' => '2027-02-09']);
        launch::confirm('price');
        $this->assertTrue(offer::is_approved());
        product::save(product::START, ['price' => 14400]);
        $this->assertFalse(offer::is_approved());
        launch::confirm('price');
        launch::confirm('finance');

        $this->setUser($this->person);
        $this->assertSame('launch_notyours', $this->refusal(fn() => launch::confirm('finance')));
        launch::confirm('schedule');
        launch::confirm('teacher');
        foreach (material::all($this->course->id) as $material) {
            material::set_status($material->id, 'approved');
        }

        $this->setUser($owner);
        set_config('smtphosts', 'mail.school.test');
        set_config('supportemail', 'help@school.test');
        foreach (['videourl' => 'wss://school.test', 'videokey' => 'key', 'videosecret' => 'secret'] as $name => $value) {
            set_config($name, $value, 'local_nika');
        }
        // The gates of eight directions and the health check that has not run.
        $this->assertCount(9, launch::obstacles());
        set_config('healthtime', time(), 'local_nika');
        set_config('health', '', 'local_nika');
        $this->assertSame('launch_notready', $this->refusal(fn() => launch::set_open(true)));
        foreach (array_keys(gates::GATES) as $code) {
            gates::record($code, 'pass', '1.0.0', 'Works', 'Report');
        }
        $this->assertSame([], launch::obstacles());
        // Changed costs need a new confirmation.
        economy::save(['rate' => 24]);
        $this->assertSame('launch_notready', $this->refusal(fn() => launch::set_open(true)));
        launch::confirm('finance');
        $this->assertSame([], launch::obstacles());
        launch::set_open(true);
        $this->assertTrue(site::is_open());
        $this->assertEquals(1, get_config('local_nika', 'realmoney'));
    }
}
