<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The sound of a lesson is as closed as the lesson.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(audio::class)]
final class audio_test extends \advanced_testcase {
    /**
     * A student hears a lesson when it is published, and nobody gets another file of the server.
     */
    public function test_may_hear(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['numsections' => 1]);
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 1]);
        $DB->insert_record('local_nika_material', ['courseid' => $course->id, 'code' => 'lesson1', 'kind' => 'lesson', 'number' => 1,
            'name' => 'A', 'sectionid' => $section->id, 'deckid' => 0, 'plan' => '', 'listening' => '', 'status' => 'draft', 'contenthash' => '']);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $stranger = $this->getDataGenerator()->create_user();

        course_update_section($course, $section, ['visible' => 0]);
        $this->setUser($student);
        $this->assertFalse(audio::may_hear('start/lesson1_dialog.mp3'));
        course_update_section($course, $section, ['visible' => 1]);
        $this->assertTrue(audio::may_hear('start/lesson1_dialog.mp3'));
        $this->assertTrue(audio::may_hear(audio::word('der', 'Name')));
        $this->setUser($stranger);
        $this->assertFalse(audio::may_hear('start/lesson1_dialog.mp3'));

        foreach (['../config.php', 'start/../../config_dialog.mp3', 'start/lesson1_plan.html', 'start/lesson9_hoeren.mp3', ''] as $name) {
            $this->assertFalse(audio::may_hear($name));
        }
        $this->assertSame('', audio::player('start/lesson99999_dialog.mp3', 'ru'));
    }

    /**
     * The name follows the word, so that a corrected word does not keep the old sound.
     */
    public function test_word(): void {
        $this->assertSame('words/' . substr(sha1('der Name'), 0, 16) . '.mp3', audio::word('der', 'Name'));
        $this->assertSame('words/' . substr(sha1('kommen'), 0, 16) . '.mp3', audio::word('', 'kommen'));
        $this->assertNotSame(audio::word('der', 'Name'), audio::word('der', 'Namen'));
    }

    /**
     * A phrase without a sound stays as it was written.
     */
    public function test_phrases(): void {
        $html = '<dl><dt lang="de">Das gibt es <strong>nicht</strong> &amp; nie.</dt><dd>Нет</dd></dl>';
        $this->assertSame($html, audio::phrases($html, 'ru'));
    }
}
