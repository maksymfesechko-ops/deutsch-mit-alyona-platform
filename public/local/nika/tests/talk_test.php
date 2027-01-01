<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * The speaking partner: who may talk, how long, and for how much.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(talk::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(dialogue::class)]
final class talk_test extends \advanced_testcase {
    /** @var string */
    private const SECRET = 'a secret that is long enough for the test';

    /** @var \stdClass */
    private \stdClass $student;

    /** @var \stdClass */
    private \stdClass $course;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // A refused talk rolls its own transaction back.
        $this->preventResetByRollback();
        $settings = [
            'videourl' => 'ws://localhost:1', 'videokey' => 'school', 'videosecret' => self::SECRET,
            'talkopen' => 1, 'talkfree' => 1, 'talkminutes' => 10, 'talkweekly' => 20, 'talkbudget' => 10,
        ];
        foreach ($settings as $name => $value) {
            set_config($name, $value, 'local_nika');
        }
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE]);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
    }

    /**
     * What the program sends to the school.
     *
     * @param array $claims
     * @param string $secret
     * @return array|null
     */
    private function report(array $claims, string $secret = self::SECRET): ?array {
        return talk::report(JWT::encode($claims + ['iss' => 'school', 'aud' => 'nika-talk', 'exp' => time() + 60], $secret, 'HS256'));
    }

    /**
     * The newest talk.
     *
     * @return \stdClass
     */
    private function talk(): \stdClass {
        global $DB;
        return current($DB->get_records('local_nika_talk', null, 'id DESC', '*', 0, 1));
    }

    /**
     * A talk that took place.
     *
     * @param int $seconds
     * @param int $cost
     * @param int $ago
     */
    private function past(int $seconds, int $cost = 0, int $ago = HOURSECS): void {
        global $DB;
        $DB->insert_record('local_nika_talk', (object) [
            'userid' => $this->student->id, 'topic' => 'cafe', 'lang' => 'ru', 'status' => 'ended',
            'seconds' => $seconds, 'cost' => $cost, 'timecreated' => time() - $ago, 'timestart' => time() - $ago,
        ]);
    }

    /**
     * Assert that no talk begins.
     *
     * @param string $code
     * @param string $topic
     */
    private function assert_refused(string $code, string $topic = 'cafe'): void {
        try {
            talk::start($topic);
            $this->fail("Began, expected $code");
        } catch (moodle_exception $problem) {
            $this->assertSame($code, $problem->errorcode);
        }
    }

    public function test_consent(): void {
        $id = (int) $this->student->id;
        $this->assert_refused('talk_needconsent');
        foreach ([[true, false], [false, true]] as [$adult, $agrees]) {
            try {
                talk::agree($id, $adult, $agrees);
                $this->fail('Half a consent was taken');
            } catch (moodle_exception $problem) {
                $this->assertSame('talk_needconsent', $problem->errorcode);
            }
        }
        talk::agree($id, true, true);
        $this->assertTrue(talk::has_consent($id));
        talk::withdraw($id);
        $this->assertFalse(talk::has_consent($id));
        $this->assert_refused('talk_needconsent');
    }

    /**
     * The pass opens only the own room, with the microphone and nothing else, and calls the program.
     */
    public function test_pass(): void {
        talk::agree((int) $this->student->id, true, true);
        $begun = talk::start('cafe');
        $this->assertSame(600, $begun['seconds']);
        $pass = JWT::decode($begun['pass'], new Key(self::SECRET, 'HS256'));
        $id = (int) $this->talk()->id;
        $this->assertSame("talk-$id", $pass->video->room);
        $this->assertSame(['microphone'], $pass->video->canPublishSources);
        $this->assertFalse($pass->video->canPublishData);
        $this->assertSame('', $pass->name);
        $this->assertSame('nika-talk', $pass->roomConfig->agents[0]->agentName);
        $this->assertSame(['talk' => $id], json_decode($pass->roomConfig->agents[0]->metadata, true));
        // The pass of a student is no message of the program, though the same secret signs both.
        $this->assertNull(talk::report($begun['pass']));
        $this->assert_refused('talk_running');
    }

    public function test_report(): void {
        talk::agree((int) $this->student->id, true, true);
        talk::start('cafe');
        $id = (int) $this->talk()->id;
        $this->assertNull($this->report(['event' => 'start', 'talk' => $id], 'another secret, just as long as the right one'));
        $this->assertNull($this->report(['event' => 'end', 'talk' => $id, 'seconds' => 1, 'cost' => 1]));
        $order = $this->report(['event' => 'start', 'talk' => $id]);
        $this->assertSame([600, 100000], [$order['seconds'], $order['maxcost']]);
        $this->assertSame(talk::TOPICS['cafe'], $order['task']);
        // A pass used twice does not begin a second talk.
        $this->assertNull($this->report(['event' => 'start', 'talk' => $id]));
        $this->assertSame([], $this->report(['event' => 'end', 'talk' => $id, 'seconds' => 125, 'cost' => 90000]));
        $this->assertSame([], $this->report(['event' => 'end', 'talk' => $id, 'seconds' => 5, 'cost' => 1]));
        $this->assertSame(['ended', 125, 90000], [$this->talk()->status, (int) $this->talk()->seconds, (int) $this->talk()->cost]);
        $this->assertSame(1200 - 125, talk::left((int) $this->student->id));
    }

    /**
     * What a talk reserves stays counted until the program has reported, unless it never came.
     */
    public function test_reserve(): void {
        global $DB;
        $id = (int) $this->student->id;
        talk::agree($id, true, true);
        talk::start('cafe');
        $this->assertSame(600, talk::left($id));
        $this->assertSame(100000, talk::spent());
        $DB->set_field('local_nika_talk', 'timecreated', time() - 5 * MINSECS, ['userid' => $id]);
        $this->assertSame(1200, talk::left($id));
        $this->assertSame(0, talk::spent());
        // Too late to begin: these minutes may already be spent in another talk.
        $this->assertNull($this->report(['event' => 'start', 'talk' => (int) $this->talk()->id]));
        $DB->set_field('local_nika_talk', 'status', 'running', ['userid' => $id]);
        $this->assertSame(600, talk::left($id));
        $this->assertSame(100000, talk::spent());
    }

    public function test_limits(): void {
        $id = (int) $this->student->id;
        talk::agree($id, true, true);
        $this->past(1200, 0, 8 * DAYSECS);
        $this->assertSame(1200, talk::left($id));
        $this->past(900);
        $this->assertSame(300, talk::length($id));
        $this->past(250);
        $this->assert_refused('talk_nominutes');
        set_config('talkweekly', 60, 'local_nika');
        $this->past(0, 9950000, 0);
        $this->assert_refused('talk_nobudget');
        set_config('talkopen', 0, 'local_nika');
        $this->assert_refused('talk_closed');
    }

    /**
     * A lesson with a dialogue.
     *
     * @param string $status
     * @return int id of the lesson
     */
    private function lesson(string $status = 'published'): int {
        global $DB;
        $german = '<ul class="dma-dialog" lang="de"><li><strong>Frau Weber</strong>Guten Tag! Wie hei&szlig;en Sie?</li>'
            . '<li><strong>Oksana:</strong> (leise) Ich hei&szlig;e <em>Oksana</em>.</li><li><strong>Herr Roth</strong>Willkommen!</li></ul>';
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id, 'content' => "<p>RU</p>$german<p>UK</p>$german"], ['section' => 1]);
        return $DB->insert_record('local_nika_material', [
            'courseid' => $this->course->id, 'code' => 'lesson1', 'kind' => 'lesson', 'number' => 1, 'name' => 'Im Haus', 'plan' => '',
            'sectionid' => $DB->get_field('course_modules', 'section', ['id' => $page->cmid]), 'status' => $status, 'version' => 1, 'timemodified' => time(),
        ]);
    }

    /**
     * A dialogue needs no consent, costs nothing, takes no minutes of the week and works without free conversations.
     */
    public function test_dialogue(): void {
        set_config('talkfree', 0, 'local_nika');
        set_config('talkweekly', 0, 'local_nika');
        set_config('talkbudget', 0, 'local_nika');
        $id = $this->lesson();
        $this->assertSame(['Frau Weber', 'Oksana'], dialogue::all((int) $this->student->id)[$id]->roles);
        $this->assert_refused('talk_closed');
        talk::start("lesson-$id-1");
        $talk = $this->talk();
        $order = $this->report(['event' => 'start', 'talk' => (int) $talk->id]);
        $this->assertSame([
            'seconds' => 600, 'pace' => 1.25, 'tries' => 1, 'silence' => 60,
            'lines' => [
                ['own' => false, 'text' => 'Guten Tag! Wie heißen Sie?'],
                ['own' => true, 'text' => 'Ich heiße Oksana.'],
                ['own' => false, 'text' => 'Willkommen!'],
            ],
        ], $order);
        $this->assertSame([], $this->report(['event' => 'end', 'talk' => (int) $talk->id, 'seconds' => 100, 'cost' => 0]));
        $this->assertSame(0, talk::spent());
        set_config('talkweekly', 20, 'local_nika');
        $this->assertSame(1200, talk::left((int) $this->student->id));
        set_config('talkopen', 0, 'local_nika');
        $this->assert_refused('talk_closed', "lesson-$id-0");
    }

    /**
     * Only lessons that the student may see.
     */
    public function test_closed_lesson(): void {
        $id = $this->lesson('draft');
        $this->assertSame([], dialogue::all((int) $this->student->id));
        $this->assert_refused('invalidrecord', "lesson-$id-0");
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->assertArrayHasKey($id, dialogue::all((int) $teacher->id));
    }

    public function test_strangers(): void {
        $stranger = $this->getDataGenerator()->create_user();
        $this->setUser($stranger);
        talk::agree((int) $stranger->id, true, true);
        $this->assert_refused('talk_closed');
    }
}
