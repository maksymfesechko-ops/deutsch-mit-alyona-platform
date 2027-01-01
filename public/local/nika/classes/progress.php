<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use stdClass;

/**
 * How a student is doing: lessons, homework, words, tests, mistakes and what to do next.
 */
class progress {
    /** @var int Mistakes shown at once. */
    private const MISTAKES = 20;

    /**
     * Figures of a student in a course.
     *
     * @param int $courseid
     * @param int $userid
     * @return stdClass
     */
    public static function of(int $courseid, int $userid): stdClass {
        global $DB;
        $modinfo = get_fast_modinfo($courseid, $userid);
        $completion = new \completion_info($modinfo->get_course());
        $steps = array_filter($modinfo->get_cms(), fn($cm) => $cm->uservisible && $completion->is_enabled($cm));
        $done = array_filter($steps, fn($cm) => $completion->get_data($cm, true, $userid)->completionstate != COMPLETION_INCOMPLETE);
        $attendance = $DB->get_records_sql_menu(
            "SELECT a.status, COUNT(*) FROM {local_nika_attendance} a JOIN {local_nika_lesson} l ON l.id = a.lessonid
              WHERE l.courseid = ? AND a.userid = ? GROUP BY a.status",
            [$courseid, $userid],
        );
        $words = $DB->get_record_sql(
            'SELECT COUNT(*) AS seen, SUM(CASE WHEN box >= ? THEN 1 ELSE 0 END) AS solid, SUM(CASE WHEN timedue <= ? THEN 1 ELSE 0 END) AS due
               FROM {local_nika_progress} WHERE userid = ?',
            [min(setting::get('trainer_solid'), count(setting::list('trainer_days'))), time(), $userid],
        );
        return (object) [
            'steps' => count($steps),
            'stepsdone' => count($done),
            'present' => (int) ($attendance['present'] ?? 0),
            'lessons' => (int) array_sum($attendance),
            'wordsseen' => (int) $words->seen,
            'wordssolid' => (int) $words->solid,
            'wordsdue' => (int) $words->due,
            'tests' => self::tests($modinfo, $userid),
            'homework' => (int) $DB->count_records_sql(
                "SELECT COUNT(*) FROM {assign_submission} s JOIN {assign} a ON a.id = s.assignment
                  WHERE a.course = ? AND s.userid = ? AND s.latest = 1 AND s.status = 'submitted'",
                [$courseid, $userid],
            ),
        ];
    }

    /**
     * Best results of the tests, in percent. A test without an attempt has no result, which is not the same as zero.
     *
     * @param \course_modinfo $modinfo
     * @param int $userid
     * @return array[] name, url, percent or null
     */
    private static function tests(\course_modinfo $modinfo, int $userid): array {
        global $DB;
        $grades = $DB->get_records_sql_menu(
            'SELECT q.id, g.grade / NULLIF(q.grade, 0) * 100 FROM {quiz} q JOIN {quiz_grades} g ON g.quiz = q.id AND g.userid = ? WHERE q.course = ?',
            [$userid, $modinfo->courseid],
        );
        $tests = [];
        foreach ($modinfo->get_instances_of('quiz') as $cm) {
            if ($cm->uservisible) {
                $tests[] = [
                    'name' => get_section_name($modinfo->courseid, $cm->get_section_info()) . ': ' . $cm->get_formatted_name(),
                    'url' => $cm->url->out(false),
                    'percent' => isset($grades[$cm->instance]) ? (int) round($grades[$cm->instance]) : null,
                ];
            }
        }
        return $tests;
    }

    /**
     * Questions of the practice tests the student got wrong last time. Tests with a hidden key are left out.
     *
     * @param int $courseid
     * @param int $userid
     * @return array[] question, answer, right, url
     */
    public static function mistakes(int $courseid, int $userid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT qa.id, qa.questionid, qa.responsesummary, qa.rightanswer, q.questiontext, z.id AS quizid
               FROM {quiz_attempts} t
               JOIN {quiz} z ON z.id = t.quiz AND z.course = :courseid AND z.preferredbehaviour = 'immediatefeedback'
               JOIN {question_attempts} qa ON qa.questionusageid = t.uniqueid
               JOIN {question} q ON q.id = qa.questionid
               JOIN {question_attempt_steps} s ON s.questionattemptid = qa.id
                    AND s.sequencenumber = (SELECT MAX(x.sequencenumber) FROM {question_attempt_steps} x WHERE x.questionattemptid = qa.id)
              WHERE t.userid = :userid AND t.preview = 0 AND s.state IN ('gradedwrong', 'gradedpartial', 'mangrwrong', 'mangrpartial')
                    AND NOT EXISTS (SELECT 1 FROM {quiz_attempts} t2 JOIN {question_attempts} qa2 ON qa2.questionusageid = t2.uniqueid
                                      JOIN {question_attempt_steps} s2 ON s2.questionattemptid = qa2.id AND s2.state = 'gradedright'
                                     WHERE t2.userid = t.userid AND qa2.questionid = qa.questionid AND qa2.id > qa.id)
           ORDER BY qa.id DESC",
            ['courseid' => $courseid, 'userid' => $userid],
            0,
            self::MISTAKES * 3,
        );
        $quizzes = get_fast_modinfo($courseid, $userid)->get_instances_of('quiz');
        $context = \context_course::instance($courseid);
        $mistakes = [];
        foreach ($rows as $row) {
            $cm = $quizzes[$row->quizid] ?? null;
            if (!isset($mistakes[$row->questionid]) && $cm?->uservisible && count($mistakes) < self::MISTAKES) {
                $plain = fn($text) => trim(html_to_text(format_text($text, FORMAT_HTML, ['context' => $context, 'para' => false]), 0, false));
                $mistakes[$row->questionid] = [
                    'question' => $plain($row->questiontext),
                    'answer' => $plain((string) $row->responsesummary),
                    'right' => $plain((string) $row->rightanswer),
                    'url' => $cm->url->out(false),
                ];
            }
        }
        return array_values($mistakes);
    }

    /**
     * What a student wants to reach, in their own words.
     *
     * @param int $userid
     * @return string
     */
    public static function goal(int $userid): string {
        global $DB;
        return (string) $DB->get_field('local_nika_goal', 'goal', ['userid' => $userid]);
    }

    /**
     * Save the goal of a student.
     *
     * @param int $userid
     * @param string $goal
     */
    public static function set_goal(int $userid, string $goal): void {
        global $DB;
        $new = ['userid' => $userid, 'goal' => \core_text::substr(trim($goal), 0, 255), 'timemodified' => time()];
        $id = $DB->get_field('local_nika_goal', 'id', ['userid' => $userid]);
        $id ? $DB->update_record('local_nika_goal', (object) ($new + ['id' => $id])) : $DB->insert_record('local_nika_goal', (object) $new);
    }

    /**
     * One thing to do next, chosen by plain rules: weak test first, then words, then mistakes.
     *
     * @param stdClass $progress
     * @param array[] $mistakes
     * @return array|null text and url
     */
    public static function advice(stdClass $progress, array $mistakes): ?array {
        $weak = array_filter($progress->tests, fn($test) => $test['percent'] !== null && $test['percent'] < 60);
        usort($weak, fn($a, $b) => $a['percent'] <=> $b['percent']);
        if ($weak) {
            return ['text' => get_string('advice_test', 'local_nika', $weak[0]['name']), 'url' => $weak[0]['url']];
        }
        if ($progress->wordsdue) {
            return ['text' => get_string('advice_words', 'local_nika', $progress->wordsdue), 'url' => (new \core\url('/local/nika/trainer.php'))->out(false)];
        }
        if ($mistakes) {
            return ['text' => get_string('advice_mistakes', 'local_nika', count($mistakes)), 'url' => $mistakes[0]['url']];
        }
        return null;
    }
}
