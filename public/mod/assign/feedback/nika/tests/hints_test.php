<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace assignfeedback_nika;

use mod_assign_test_generator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Hints about mistakes: what is kept from the answer of the checker, and who sees what.
 *
 * @package    assignfeedback_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(checker::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hint::class)]
final class hints_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /**
     * One match as LanguageTool sends it.
     *
     * @param string $text
     * @param string $wrong
     * @param string $rule
     * @param string $category
     * @param string[] $offers
     * @return array
     */
    private static function match(string $text, string $wrong, string $rule, string $category, array $offers = []): array {
        $length = fn($part) => strlen(mb_convert_encoding($part, 'UTF-16LE', 'UTF-8')) / 2;
        return [
            'message' => 'Hinweis', 'offset' => $length(mb_strstr($text, $wrong, true)), 'length' => $length($wrong),
            'replacements' => array_map(fn($value) => ['value' => $value], $offers),
            'rule' => ['id' => $rule, 'category' => ['id' => $category]],
        ];
    }

    /**
     * Word order, the likely spelling, the usual form of the verb; an emoji before the mistake does not move it.
     */
    public function test_hints(): void {
        $text = "Hallo 😀! Heute ich gehe ins Kino. Er gehen mit.\n\nIch trinke Kaffe. ich habe ein auto.";
        $hints = array_values(checker::hints($text, [
            self::match($text, 'ich gehe', 'NIKA_V2_ADVERB', 'NIKA_WORTSTELLUNG'),
            self::match($text, 'Er gehen', 'DE_VERBAGREEMENT', 'GRAMMAR', ['Er gehe', 'Er geht']),
            self::match($text, 'Kaffe', 'GERMAN_SPELLER_RULE', 'TYPOS', ['Waffe', 'Kaffee']),
            self::match($text, 'auto', 'GERMAN_SPELLER_RULE', 'TYPOS', ['Auto']),
            self::match($text, 'ein auto', 'SOMETHING', 'GRAMMAR'),
            self::match($text, 'Kino', 'STYLE', 'REPETITIONS_STYLE', ['Theater']),
        ]));
        $this->assertSame(
            [['order', 'gehe ich'], ['verb', 'Er geht'], ['spelling', 'Kaffee'], ['capital', 'Auto']],
            array_map(fn($hint) => [$hint->kind, $hint->right], $hints),
        );
        $this->assertSame(['Heute ', 'ich gehe', ' ins Kino.'], [$hints[0]->before, $hints[0]->wrong, $hints[0]->after]);
        $this->assertSame(['ich habe ein ', '.'], [$hints[3]->before, $hints[3]->after]);
    }

    /**
     * The verb moves to the end of its clause, but not when the end is uncertain.
     */
    public function test_clause(): void {
        $right = function (string $text, string $wrong, string $rule): string {
            $match = self::match($text, $wrong, $rule, 'NIKA_WORTSTELLUNG');
            return current(checker::hints($text, [$match]))->right;
        };
        $this->assertSame('ich heute krank bin', $right('Ich bleibe, weil ich bin heute krank.', 'ich bin', 'NIKA_NEBENSATZ_KURZ'));
        $this->assertSame('ein Auto gekauft', $right('Ich habe gekauft ein Auto, es ist rot.', 'gekauft', 'NIKA_PARTIZIP_ENDE'));
        $this->assertSame('', $right('Ich bleibe, weil ich habe Hunger und Durst.', 'ich habe', 'NIKA_NEBENSATZ_KURZ'));
    }

    /**
     * Names and words in another alphabet are not mistakes.
     */
    public function test_names(): void {
        $text = 'Ich heiße Olena Kovalenko, по-русски Олена, und wohne in Hamburgg.';
        $speller = fn($word) => self::match($text, $word, 'GERMAN_SPELLER_RULE', 'TYPOS', ['X']);
        $hints = checker::hints($text, array_map($speller, ['Olena', 'Kovalenko', 'русски', 'Hamburgg']));
        $this->assertSame(['Hamburgg'], array_values(array_map(fn($hint) => $hint->wrong, $hints)));
    }

    /**
     * Paragraphs stay apart and markup disappears.
     */
    public function test_plain(): void {
        $this->assertSame("Guten Tag!\n\nIch & du\n\nEnde", checker::plain('<p>Guten&nbsp;<b>Tag!</b></p> <p>Ich &amp; du<br>Ende</p>'));
    }

    /**
     * Every kind has an explanation, and what is not a hint is thrown away.
     */
    public function test_decode(): void {
        foreach (array_diff(hint::KINDS, ['other']) as $kind) {
            $this->assertTrue(get_string_manager()->string_exists("kind_$kind", 'assignfeedback_nika'), $kind);
        }
        $hint = new hint('order', 'Heute ', 'ich gehe', '.', 'gehe ich');
        $this->assertEquals([$hint->key() => $hint], hint::decode(hint::encode([$hint])));
        $this->assertSame([], hint::decode('[{"kind":"<b>"},5,{"wrong":"x"}]'));
        $this->assertSame([], hint::decode('nonsense'));
    }

    /**
     * The student sees only what the teacher has ticked, with the teacher's correction. A later grading can take it back.
     */
    public function test_teacher_chooses(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($teacher);
        $assign = $this->create_instance($course, ['assignsubmission_onlinetext_enabled' => 1]);
        $this->assertFalse($assign->get_feedback_plugin_by_type('nika')->is_enabled());
        set_config('url', 'http://127.0.0.1:1', 'assignfeedback_nika');
        $assign = new \mod_assign_testable_assign($assign->get_context(), $assign->get_course_module(), $course);
        $plugin = $assign->get_feedback_plugin_by_type('nika');
        $this->assertTrue($plugin->is_enabled());

        $order = new hint('order', 'Heute ', 'ich gehe', '.', 'gehe ich');
        $word = new hint('spelling', 'Ich trinke ', '<Kaffe>', '.', 'Kaffee');
        $grade = $assign->get_user_grade($student->id, true);
        $data = (object) [
            'assignfeedbacknika_hints' => hint::encode([$order, $word]),
            "assignfeedbacknika_{$order->key()}_show" => 0, "assignfeedbacknika_{$word->key()}_show" => 1,
            "assignfeedbacknika_{$word->key()}_right" => 'einen Kaffee',
        ];
        $this->assertTrue($plugin->is_feedback_modified($grade, $data));
        $this->assertTrue($plugin->save($grade, $data));
        $this->assertFalse($plugin->is_feedback_modified($grade, $data));
        $html = $plugin->view($grade);
        $this->assertStringContainsString('einen Kaffee', $html);
        $this->assertStringContainsString('&lt;Kaffe&gt;', $html);
        $this->assertStringNotContainsString('gehe', $html);

        // A grade that comes without the form, for example from the table of grades, changes nothing.
        $this->assertFalse($plugin->is_feedback_modified($grade, new \stdClass()));
        $plugin->save($grade, new \stdClass());
        $this->assertFalse($plugin->is_empty($grade));

        $data->{"assignfeedbacknika_{$word->key()}_show"} = 0;
        $plugin->save($grade, $data);
        $this->assertTrue($plugin->is_empty($grade));
        $this->assertSame(0, $DB->count_records('assignfeedback_nika'));

        // Without the checker the teacher can still work.
        $this->assertNull(checker::check('<p>Guten Tag!</p>'));
        $this->assertDebuggingNotCalled();
    }
}
