<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use block_spacedeck\external\get_queue;
use block_spacedeck\ingestion\quiz_extractor;
use block_spacedeck\local\queue;
use block_spacedeck\local\deck;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;

/**
 * Cards come from mistakes in practice, never from texts, recordings or tests with a hidden key.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(cards::class)]
final class cards_test extends \advanced_testcase {
    /**
     * Finish a test with wrong answers only, or with right ones.
     *
     * @param \stdClass $quiz
     * @param \stdClass $user
     * @param bool $right
     * @return int the attempt
     */
    private function attempt(\stdClass $quiz, \stdClass $user, bool $right = false): int {
        global $DB;
        $this->setUser($user);
        $settings = quiz_settings::create($quiz->id, $user->id);
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $settings->get_context());
        $quba->set_preferred_behaviour($quiz->preferredbehaviour);
        $number = 1 + $DB->count_records('quiz_attempts', ['quiz' => $quiz->id, 'userid' => $user->id]);
        $attempt = quiz_create_attempt($settings, $number, null, time(), false, $user->id);
        quiz_start_new_attempt($settings, $quba, $attempt, $number, time());
        quiz_attempt_save_started($settings, $quba, $attempt);
        $object = quiz_attempt::create($attempt->id);
        $answers = [];
        foreach ($object->get_slots() as $slot) {
            $question = $object->get_question_attempt($slot)->get_question();
            if ($question instanceof \qtype_truefalse_question) {
                $answers[$slot] = ['answer' => (int) ($right ? $question->rightanswer : !$question->rightanswer), '-submit' => 1];
            } else if ($question instanceof \qtype_multichoice_base) {
                $fit = array_filter($question->answers, fn($answer) => $right === ($answer->fraction > 0));
                $answers[$slot] = ['answer' => clean_param(reset($fit)->answer, PARAM_NOTAGS), '-submit' => 1];
            }
        }
        $object->process_submitted_actions(time(), false, $answers);
        quiz_attempt::create($attempt->id)->process_submit(time(), false);
        quiz_attempt::create($attempt->id)->process_grade_submission(time());
        return (int) $attempt->id;
    }

    /**
     * The sample course with its first lesson, and a student.
     *
     * @return array the course, the student and a function that finds a test of the course by its name
     */
    private function course(): array {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = (new course_pack("{$GLOBALS['CFG']->root}/sample/start"))->load();
        // Nothing is approved in a new course. The questions matter here, not the approval.
        $DB->set_field('course_sections', 'visible', 1, ['course' => $course->id]);
        $DB->set_field('course_modules', 'visible', 1, ['course' => $course->id]);
        rebuild_course_cache($course->id, true);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $quiz = fn(array $name): \stdClass => current($DB->get_records('quiz', ['course' => $course->id, 'name' => course_pack::both(...$name)], 'id'));
        return [$course, $student, $quiz];
    }

    /**
     * A mistake becomes a card of this student with the choices, the answer and the explanation in both languages.
     */
    public function test_practice(): void {
        global $DB;
        [$course, $student, $quiz] = $this->course();
        $this->assertSame(0, cards::waiting($course->id, $student->id));
        $cards = quiz_extractor::process_attempt($this->attempt($quiz(['Практика', 'Практика']), $student));
        $this->assertGreaterThan(0, $cards);
        $this->assertSame($cards, cards::waiting($course->id, $student->id));

        $config = deck::course_config($course->id);
        $card = queue::build($student->id, [$course->id => $config], time(), 1)->cards[0];
        $this->assertStringContainsString('Baum', $card->fronthtml);
        foreach (['der', 'die', 'das'] as $article) {
            $this->assertStringContainsString("<li>$article</li>", $card->fronthtml);
        }
        $this->assertStringContainsString('>der</div>', $card->backhtml);
        $this->assertStringContainsString('<span lang="ru" class="multilang">Слово выучите вместе с артиклем.</span>', $card->backhtml);
        $this->assertStringContainsString('<span lang="uk" class="multilang">', $card->backhtml);

        $this->assertStringContainsString('<span lang="de" class="multilang">' . get_string('progress_was', 'local_nika') . '</span>', $card->backhtml);

        // The student reads one language only. Moodle cleans the card first, so this is checked on what it sends.
        $this->setUser($student);
        \core_external\external_settings::get_instance()->set_filter(true);
        $sent = get_queue::execute($course->id)['cards'][0];
        $this->assertStringContainsString('Выберите артикль', $sent['fronthtml']);
        $this->assertStringNotContainsString('Виберіть', $sent['fronthtml']);
        $this->assertStringNotContainsString('Слово вивчіть', $sent['backhtml']);

        $other = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->assertSame(0, cards::waiting($course->id, $other->id));
        $this->assertSame(0, quiz_extractor::process_attempt($this->attempt($quiz(['Практика', 'Практика']), $other, true)));
        $this->assertSame($cards, $DB->count_records('block_spacedeck_cards'));
    }

    /**
     * Questions about a text or a recording, and the key of a final test, stay out of the cards.
     */
    public function test_left_out(): void {
        global $DB;
        [$course, $student, $quiz] = $this->course();
        foreach ([['Чтение', 'Читання'], cards::LISTENING] as $name) {
            $this->assertSame(0, quiz_extractor::process_attempt($this->attempt($quiz($name), $student)));
        }
        $this->assertSame(0, $DB->count_records('block_spacedeck_cards'));
        quiz_extractor::process_attempt($this->attempt($quiz(['Слова и грамматика', 'Слова та граматика']), $student));
        quiz_extractor::release_pending_cards();
        $this->assertSame(0, $DB->count_records('block_spacedeck_cards', ['status' => deck::STATUS_ACTIVE]));
        $this->assertSame(0, cards::waiting($course->id, $student->id));
    }

    /**
     * A course gets one deck, and the block does not appear on the course page.
     */
    public function test_add(): void {
        global $DB;
        [$course] = $this->course();
        cards::add($course->id);
        $block = $DB->get_record('block_instances', ['blockname' => 'spacedeck'], '*', MUST_EXIST);
        $this->assertSame('local-nika-cards', $block->pagetypepattern);
        $this->assertSame(deck::MODE_AUTO, deck::course_config($course->id)->deckmode);
    }
}
