<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Cards from the student's own mistakes.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use block_spacedeck\local\deck;

/**
 * Connects the block SpaceDeck to the school: it builds and schedules the cards, the school decides what they look like.
 */
class cards {
    /** @var string[] Name of the tests about a recording that is played in the lesson. */
    public const LISTENING = ['Слушаем на уроке', 'Слухаємо на уроці'];

    /**
     * Give a course its deck. The block stands on the page with the cards only, so the course page stays as it is.
     *
     * @param int $courseid
     */
    public static function add(int $courseid): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/blocklib.php');
        if (deck::course_config($courseid)) {
            return;
        }
        $page = new \moodle_page();
        $page->set_course(get_course($courseid));
        $page->blocks->add_region('side-pre', false);
        $page->blocks->add_block('spacedeck', 'side-pre', 0, false, 'local-nika-cards');
        $id = $DB->get_field('block_instances', 'id', [
            'blockname' => 'spacedeck',
            'parentcontextid' => \context_course::instance($courseid)->id,
        ], MUST_EXIST);
        deck::save_instance_config($id, $courseid, (object) ['deckmode' => deck::MODE_AUTO]);
    }

    /**
     * Cards a student can repeat now: due ones and the new ones still allowed today.
     *
     * @param int $courseid
     * @param int $userid
     * @return int
     */
    public static function waiting(int $courseid, int $userid): int {
        $config = deck::course_config($courseid);
        if (!$config || !get_config('block_spacedeck', 'enabled') || deck::is_frozen($config, time())) {
            return 0;
        }
        return (deck::due_by_course($userid, [$courseid], time())[$courseid] ?? 0)
            + min(deck::new_remaining_today($userid, $courseid, $config, time()), deck::count_unseen($userid, $courseid, $config->deckmode));
    }

    /**
     * Whether the questions of a test can stand alone. Those about a text or a recording cannot.
     *
     * @param \stdClass $quiz
     * @param \question_usage_by_activity $quba
     * @return bool
     */
    public static function suits(\stdClass $quiz, \question_usage_by_activity $quba): bool {
        if ($quiz->name === course_pack::both(...self::LISTENING)) {
            return false;
        }
        foreach ($quba->get_slots() as $slot) {
            if ($quba->get_question($slot, false)->get_type_name() === 'description') {
                return false;
            }
        }
        return true;
    }

    /**
     * What the student chooses from, in the order of the test.
     *
     * @param \question_attempt $qa
     * @param \question_definition $question
     * @return string HTML with all languages, empty for other kinds of questions
     */
    public static function choices(\question_attempt $qa, \question_definition $question): string {
        $items = [];
        if ($question instanceof \qtype_multichoice_base) {
            foreach ($question->get_order($qa) as $id) {
                $items[] = self::html($qa, $question, $question->answers[$id]);
            }
        } else if ($question instanceof \qtype_match_question) {
            // Only the question of the attempt knows its order.
            $question = $qa->get_question();
            foreach ($question->get_stem_order() as $id) {
                $items[] = self::stem($qa, $question, $id);
            }
            $choices = array_map(fn($id) => $question->choices[$id], array_unique($question->get_choice_order()));
            return self::items($items) . '<p>' . implode(' / ', $choices) . '</p>';
        }
        return self::items($items);
    }

    /**
     * The right answer as it stands in the question. The summary of Moodle would run the two languages together.
     *
     * @param \question_attempt $qa
     * @param \question_definition $question
     * @return string HTML with all languages, empty for other kinds of questions
     */
    public static function answer(\question_attempt $qa, \question_definition $question): string {
        $items = [];
        if ($question instanceof \qtype_multichoice_base) {
            foreach ($question->get_order($qa) as $id) {
                if ($question->answers[$id]->fraction > 0) {
                    $items[] = self::html($qa, $question, $question->answers[$id]);
                }
            }
        } else if ($question instanceof \qtype_match_question) {
            // Only the question of the attempt knows its order.
            $question = $qa->get_question();
            foreach ($question->get_stem_order() as $id) {
                $items[] = self::stem($qa, $question, $id) . ' → ' . $question->choices[$question->right[$id]];
            }
        }
        return count($items) === 1 ? $items[0] : self::items($items);
    }

    /**
     * Moodle cleans a card before it picks the language, and a paragraph inside a span does not survive that:
     * both languages would be shown. Lines do.
     *
     * @param string $html
     * @return string
     */
    public static function keep_languages(string $html): string {
        return preg_replace_callback(
            '~(<span lang="\w+" class="multilang">)(.*?)(</span>)~s',
            fn($part) => $part[1] . preg_replace(['~</(p|div)>\s*<(p|div)\b[^>]*>~', '~</?(p|div)\b[^>]*>~'], ['<br>', ''], $part[2]) . $part[3],
            $html,
        );
    }

    /**
     * The student's own answer and why it was wrong.
     *
     * @param \question_attempt $qa
     * @param \question_definition $question
     * @return string HTML with all languages, empty when the question does not explain it
     */
    public static function hint(\question_attempt $qa, \question_definition $question): string {
        if (!$question instanceof \qtype_multichoice_single_question) {
            return '';
        }
        $chosen = $question->get_order($qa)[$qa->get_last_qt_var('answer', -1)] ?? 0;
        $why = $chosen ? self::html($qa, $question, $question->answers[$chosen], 'feedback') : '';
        if ($why === '') {
            return '';
        }
        $own = implode('', array_map(
            fn($lang) => "<span lang=\"$lang\" class=\"multilang\">" . get_string_manager()->get_string('progress_was', 'local_nika', null, $lang) . '</span>',
            array_keys(site::languages()),
        ));
        return "<p>$own: " . self::html($qa, $question, $question->answers[$chosen]) . "</p><p>$why</p>";
    }

    /**
     * One text of an answer.
     *
     * @param \question_attempt $qa
     * @param \question_definition $question
     * @param \question_answer $answer
     * @param string $field answer or feedback
     * @return string
     */
    private static function html(\question_attempt $qa, \question_definition $question, \question_answer $answer, string $field = 'answer'): string {
        $area = $field === 'answer' ? 'answer' : 'answerfeedback';
        return self::text($qa->rewrite_pluginfile_urls($answer->$field, 'question', $area, $answer->id), $answer->{$field . 'format'});
    }

    /**
     * The left side of a pair.
     *
     * @param \question_attempt $qa
     * @param \qtype_match_question $question
     * @param int $id
     * @return string
     */
    private static function stem(\question_attempt $qa, \qtype_match_question $question, int $id): string {
        return self::text($qa->rewrite_pluginfile_urls($question->stems[$id], 'qtype_match', 'subquestion', $id), $question->stemformat[$id]);
    }

    /**
     * A text as HTML. The languages stay in it until somebody opens the card.
     *
     * @param string $text
     * @param int $format
     * @return string
     */
    private static function text(string $text, int $format): string {
        return trim(format_text($text, $format, ['filter' => false, 'para' => false, 'noclean' => true, 'context' => \context_system::instance()]));
    }

    /**
     * A list, or nothing when there is nothing to list.
     *
     * @param string[] $items
     * @return string
     */
    private static function items(array $items): string {
        return $items ? '<ul><li>' . implode('</li><li>', $items) . '</li></ul>' : '';
    }
}
