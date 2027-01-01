<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * Who may read aloud, and what the learner is told.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(pronunciation::class)]
final class pronunciation_test extends \advanced_testcase {
    /**
     * Students wait until the owner opens the page, teachers do not.
     */
    public function test_open(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = (int) $this->getDataGenerator()->create_and_enrol($course, 'student')->id;
        $teacher = (int) $this->getDataGenerator()->create_and_enrol($course, 'editingteacher')->id;
        $this->assertFalse(pronunciation::is_open($teacher));
        set_config('pronunciationurl', 'http://127.0.0.1:8095', 'local_nika');
        $this->assertTrue(pronunciation::is_open($teacher));
        $this->assertFalse(pronunciation::is_open($student));
        set_config('pronunciationopen', 1, 'local_nika');
        $this->assertTrue(pronunciation::is_open($student));
    }

    /**
     * Nobody checks a sentence of a lesson that is closed to them.
     */
    public function test_closed_lesson(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('pronunciationurl', 'http://127.0.0.1:8095', 'local_nika');
        set_config('pronunciationopen', 1, 'local_nika');
        $deckid = $DB->insert_record('local_nika_deck', (object) ['name' => 'Lesson 1', 'sortorder' => 1]);
        $row = ['deckid' => $deckid, 'article' => 'der', 'word' => 'Baum', 'forms' => '', 'translation' => '', 'exampletranslation' => ''];
        $wordid = $DB->insert_record('local_nika_word', (object) ($row + ['example' => 'Hier ist der Baum.']));
        $DB->insert_record('local_nika_word', (object) ($row + ['example' => 'Hier ist der Baum.']));
        $DB->insert_record('local_nika_word', (object) ($row + ['example' => '']));
        $this->assertCount(1, pronunciation::sentences($deckid));
        $student = $this->getDataGenerator()->create_user();
        $this->expectException(\core\exception\moodle_exception::class);
        pronunciation::check((int) $student->id, $wordid, 'RIFF');
    }

    /**
     * Clear mistakes first, at most two hints, a missing word is named.
     */
    public function test_explain(): void {
        $sound = fn($expected, $length = null) => ['expected' => $expected, 'heard' => 'x', 'length' => $length];
        $word = fn($text, $status, ...$sounds) => ['text' => $text, 'status' => $status, 'start' => 0, 'end' => 1, 'sounds' => $sounds];
        $result = pronunciation::explain([
            $word('Staat', 'fair', $sound('aː', 'too_short')),
            $word('baut', 'fair', $sound('b')),
            $word('möchte', 'good'),
            $word('Hütte', 'again', $sound('ʏ'), $sound('ə')),
            $word('mieten', 'missed'),
        ]);
        $this->assertSame(['fair', 'fair', 'good', 'again', 'missed'], array_column($result, 'status'));
        $this->assertSame([
            get_string('pronunciation_hint_long', 'local_nika', 'aː'),
            '',
            '',
            get_string('pronunciation_hint_ue', 'local_nika', 'ʏ'),
            get_string('pronunciation_hint_missed', 'local_nika'),
        ], array_column($result, 'hint'));
    }
}
