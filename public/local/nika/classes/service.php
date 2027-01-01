<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The free diagnostic, weak topics, short trainings and the report after a package.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use stdClass;

/**
 * The free diagnostic, weak topics, short trainings and the report after a package.
 *
 * Questions, results and texts come from start_service.json next to the lessons, the rules are here.
 */
class service {
    /** @var float[] Limits of the rules. A setting service_* replaces a value. No student has tested them yet. */
    public const LIMITS = [
        'min_answers' => 3, 'weak_diagnostic' => 50, 'strong_diagnostic' => 75, 'weak_course' => 60,
        'window' => 6, 'days' => 21, 'topics' => 2, 'training_pass' => 5,
    ];

    /** @var int[] Days until the next training after 0, 1, 2 and 3 good ones in a row. */
    private const STEPS = [1, 3, 7, 14];

    /** @var array|null Content of the file, by path. */
    private static ?array $data = null;

    /**
     * Texts and questions.
     *
     * @return array empty when the content has none
     */
    public static function data(): array {
        global $CFG;
        if (self::$data === null) {
            $file = course_pack::folder() . '/start_service.json';
            if (!is_readable($file)) {
                // Lessons from before the level check: the check of the sample course keeps the way to a request open.
                $file = "$CFG->root/sample/start/start_service.json";
            }
            self::$data = is_readable($file) ? json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR) : [];
        }
        return self::$data;
    }

    /**
     * One limit.
     *
     * @param string $name key of LIMITS
     * @return float
     */
    public static function limit(string $name): float {
        $value = get_config('local_nika', "service_$name");
        return (float) (is_numeric($value) ? $value : self::LIMITS[$name]);
    }

    /**
     * Whether visitors may take the diagnostic: its questions are published, or the school is being tested.
     *
     * @return bool
     */
    public static function is_ready(): bool {
        global $DB;
        $material = $DB->get_record('local_nika_material', ['code' => 'diagnostic'], '*', IGNORE_MULTIPLE);
        return self::data() && $material && material::is_shown($material);
    }

    /**
     * A text in the language of the person. The hints and reports for students exist in Russian and Ukrainian only,
     * the level check in every language of the website.
     *
     * @param array $texts by language
     * @param string|null $lang
     * @return string|array
     */
    public static function text(array $texts, ?string $lang = null): string|array {
        static $level = null;
        $lang ??= current_language();
        if (isset($texts[$lang])) {
            return $texts[$lang];
        }
        if (!isset($texts['en'])) {
            return $texts['ru'];
        }
        $level ??= require(__DIR__ . '/../site/level.php');
        $translate = fn($text) => $level[$text][$lang] ?? $text;
        return is_array($texts['en']) ? array_map($translate, $texts['en']) : $translate($texts['en']);
    }

    /**
     * Questions of the diagnostic or of a training. The order of the answers is mixed, but always the same.
     *
     * @param string $topic empty for the diagnostic
     * @return array[] number, stem, options, right (index of the right option), hint
     */
    public static function questions(string $topic = ''): array {
        $rows = $topic === ''
            ? array_map(fn($item) => [$item['stem'], $item['correct'], ...$item['wrong'], ''], self::data()['diag_items'] ?? [])
            : self::data()['train'][$topic] ?? [];
        $questions = [];
        foreach ($rows as $i => $row) {
            $hint = array_pop($row);
            $stem = array_shift($row);
            $options = $row;
            usort($options, fn($a, $b) => strcmp(md5($stem . $a), md5($stem . $b)));
            $hints = explode(' || ', $hint);
            $questions[] = [
                'number' => $i + 1,
                'stem' => preg_replace('/_+/', '…', $stem),
                'options' => $options,
                'right' => array_search($row[0], $options, true),
                'hint' => current_language() === 'uk' ? $hints[1] ?? $hints[0] : $hints[0],
            ];
        }
        return $questions;
    }

    /**
     * Compare the answers of a form with the key.
     *
     * @param array[] $questions
     * @param array $answers index of the chosen option by number of the question
     * @return string one digit a question, 1 is right
     */
    public static function mark(array $questions, array $answers): string {
        return implode('', array_map(fn($question) => (int) (($answers[$question['number']] ?? '') === (string) $question['right']), $questions));
    }

    /**
     * What the diagnostic says.
     *
     * @param string $answers digits from mark()
     * @return array score, band, next, weak, strong, topics (right and all by topic)
     */
    public static function diagnose(string $answers): array {
        $data = self::data();
        $score = substr_count($answers, '1');
        $band = current(array_filter($data['results'], fn($row) => $row['range'][0] <= $score && $score <= $row['range'][1]));
        $topics = [];
        foreach ($data['diag'] as $i => $topic) {
            if ($topic !== 'weiter') {
                $topics[$topic] ??= [0, 0];
                $topics[$topic][0] += (int) ($answers[$i] ?? 0);
                $topics[$topic][1]++;
            }
        }
        $shares = array_map(fn($count) => $count[0] / $count[1], array_filter($topics, fn($count) => $count[1] >= self::limit('min_answers')));
        $weak = array_filter($shares, fn($share) => $share <= self::limit('weak_diagnostic') / 100);
        asort($weak);
        $strong = array_filter($shares, fn($share) => $share >= self::limit('strong_diagnostic') / 100);
        $most = (int) self::limit('topics');
        return [
            'score' => $score,
            'band' => $band['id'],
            'next' => $band['next'],
            'weak' => array_slice(array_keys($weak), 0, $most),
            'strong' => array_slice(array_keys($strong), 0, $most),
            'topics' => $topics,
        ];
    }

    /**
     * The result of the diagnostic for people.
     *
     * @param string $answers
     * @param string|null $lang
     * @return array title, text, score, weak, strong, demo (whether a demonstration is the next step)
     */
    public static function result(string $answers, ?string $lang = null): array {
        $data = self::data();
        $found = self::diagnose($answers);
        [$title, $text] = self::text(array_column($data['results'], null, 'id')[$found['band']], $lang);
        $names = fn($topics) => array_map(fn($topic) => ['name' => self::text($data['topics'][$topic], $lang)], $topics);
        return [
            'title' => $title,
            'text' => $text,
            'score' => $found['score'] . ' / ' . strlen($answers),
            'weak' => $names($found['weak']),
            'strong' => $names($found['strong']),
            'demo' => $found['next'] === 'demo',
            'band' => $found['band'],
        ];
    }

    /**
     * Topics a student should repeat, the weakest first.
     *
     * @param array[] $attempts topic, correct (bool), day; only first attempts
     * @param int $today number of the day
     * @return string[]
     */
    public static function recommend(array $attempts, int $today): array {
        $shares = [];
        foreach (self::latest($attempts, $today) as $topic => [$right, $all]) {
            if ($all >= self::limit('min_answers') && $right / $all < self::limit('weak_course') / 100) {
                $shares[$topic] = $right / $all;
            }
        }
        asort($shares);
        return array_slice(array_keys($shares), 0, (int) self::limit('topics'));
    }

    /**
     * Right and all answers of each topic in the last attempts.
     *
     * @param array[] $attempts
     * @param int $today
     * @return array[] by topic
     */
    public static function latest(array $attempts, int $today): array {
        $found = [];
        foreach (array_keys(self::data()['topics'] ?? []) as $topic) {
            $rows = array_filter($attempts, fn($row) => $row['topic'] === $topic && $today - $row['day'] <= self::limit('days'));
            usort($rows, fn($a, $b) => $a['day'] <=> $b['day']);
            $rows = array_slice($rows, -(int) self::limit('window'));
            if ($rows) {
                $found[$topic] = [count(array_filter($rows, fn($row) => $row['correct'])), count($rows)];
            }
        }
        return $found;
    }

    /**
     * First answers of a student in the practice tests and in the grammar part of the final test.
     *
     * @param int $courseid
     * @param int $userid
     * @return array[] topic, correct, day
     */
    public static function attempts(int $courseid, int $userid): array {
        global $DB;
        $tags = self::data()['tags'] ?? [];
        $quizzes = [];
        foreach (material::all($courseid) as $material) {
            $sprache = $material->kind === 'test';
            if ($topics = $tags[$material->code . ($sprache ? '_sprache' : '')] ?? null) {
                $quizzes[self::quizzes($material)[$sprache ? 2 : 0] ?? 0] = $topics;
            }
        }
        unset($quizzes[0]);
        if (!$quizzes) {
            return [];
        }
        [$in, $values] = $DB->get_in_or_equal(array_keys($quizzes));
        $rows = $DB->get_records_sql(
            "SELECT qa.id, t.quiz, qa.slot, s.state, s.timecreated
               FROM {quiz_attempts} t
               JOIN {question_attempts} qa ON qa.questionusageid = t.uniqueid
               JOIN {question_attempt_steps} s ON s.questionattemptid = qa.id
                    AND s.sequencenumber = (SELECT MAX(x.sequencenumber) FROM {question_attempt_steps} x WHERE x.questionattemptid = qa.id)
              WHERE t.quiz $in AND t.userid = ? AND t.preview = 0 AND t.attempt = 1 AND s.state IN ('gradedright', 'gradedwrong', 'gradedpartial', 'gaveup')",
            [...$values, $userid],
        );
        $attempts = [];
        foreach ($rows as $row) {
            if ($topic = $quizzes[$row->quiz][$row->slot - 1] ?? null) {
                $attempts[] = ['topic' => $topic, 'correct' => $row->state === 'gradedright', 'day' => self::day((int) $row->timecreated)];
            }
        }
        return $attempts;
    }

    /**
     * Tests of a material in the order of the course.
     *
     * @param stdClass $material
     * @return int[]
     */
    private static function quizzes(stdClass $material): array {
        $modinfo = get_fast_modinfo($material->courseid);
        $tests = [];
        foreach ($modinfo->sections[$material->section] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            if ($cm->modname === 'quiz') {
                $tests[] = (int) $cm->instance;
            }
        }
        return $tests;
    }

    /**
     * The state of a training after six questions.
     *
     * @param int $step good trainings in a row so far
     * @param int $right
     * @param int $day
     * @return array the new step and the day of the next training, null when there is none
     */
    public static function next_training(int $step, int $right, int $day): array {
        if ($right < self::limit('training_pass')) {
            return [0, $day + self::STEPS[0]];
        }
        $step++;
        return [$step, isset(self::STEPS[$step]) ? $day + self::STEPS[$step] : null];
    }

    /**
     * Save the result of a training.
     *
     * @param int $userid
     * @param string $topic
     * @param int $right
     */
    public static function save_training(int $userid, string $topic, int $right): void {
        global $DB;
        $key = ['userid' => $userid, 'topic' => $topic];
        $row = $DB->get_record('local_nika_training', $key);
        [$step, $day] = self::next_training((int) ($row->step ?? 0), $right, self::day(time()));
        $new = (object) ['step' => $step, 'timedue' => $day === null ? 0 : $day * DAYSECS, 'timemodified' => time()];
        if (!$row) {
            $DB->insert_record('local_nika_training', (object) ($key + (array) $new));
        } else if ($row->timedue <= time() || $right < self::limit('training_pass')) {
            // Extra practice before the time is welcome, but only a due training counts as a step.
            $DB->update_record('local_nika_training', (object) (['id' => $row->id] + (array) $new));
        }
    }

    /**
     * Topics to train now: those that are due, and new weak ones.
     *
     * @param int $courseid
     * @param int $userid
     * @return array[] topic, name, look, due
     */
    public static function trainings(int $courseid, int $userid): array {
        global $DB;
        if (!self::data()) {
            return [];
        }
        $known = $DB->get_records('local_nika_training', ['userid' => $userid], 'timedue', 'topic, step, timedue, timemodified');
        $due = array_keys(array_filter($known, fn($row) => $row->timedue && $row->timedue <= time()));
        // A topic that was trained is judged by the training and not by the old answers.
        $new = array_diff(self::recommend(self::attempts($courseid, $userid), self::day(time())), array_keys($known));
        $topics = array_slice([...$due, ...$new], 0, (int) self::limit('topics'));
        return array_map(fn($topic) => [
            'topic' => $topic,
            'name' => self::text(self::data()['topics'][$topic]),
            'look' => self::text(self::data()['topics'][$topic]['look']),
            'url' => (new \core\url('/local/nika/training.php', ['topic' => $topic]))->out(false),
        ], $topics);
    }

    /**
     * Put the figures of a student into the texts of the report.
     *
     * @param array $x besucht, hausaufgaben, woerter, kann, teile, diag, jetzt, wort, naechstes_frei
     * @param string|null $lang
     * @return array done, kann, teile, themen, wort, note, state, next, weak, offer, ready
     */
    public static function report(array $x, ?string $lang = null): array {
        $data = self::data();
        $texts = $data['report'];
        $say = function (string $key, array $values = []) use ($texts, $lang): string {
            $keys = array_map(fn($name) => '{{' . $name . '}}', array_keys($values));
            return str_replace($keys, array_values($values), self::text($texts[$key], $lang));
        };
        $teile = [];
        $missing = false;
        $failed = [];
        foreach ($texts['parts'] as $key => $part) {
            $name = self::text($part, $lang);
            $points = $x['teile'][$key] ?? null;
            if ($points === null) {
                $missing = true;
                $teile[] = $say('missing', ['teil' => $name]);
                continue;
            }
            $good = $points >= $part['ziel'];
            if (!$good) {
                $failed[] = \core_text::strtolower($name);
            }
            $teile[] = $say($good ? 'pass' : 'fail', ['teil' => $name, 'punkte' => $points, 'max' => $part['max'], 'ziel' => $part['ziel']]);
        }
        $themen = $weak = [];
        foreach ($x['jetzt'] as $topic => [$c, $d]) {
            if ($d < self::limit('min_answers')) {
                continue;
            }
            $before = $x['diag'][$topic] ?? null;
            $values = ['thema' => self::text($data['topics'][$topic], $lang), 'c' => $c, 'd' => $d];
            $themen[] = $before && $before[1] >= self::limit('min_answers')
                ? $say('topic', $values + ['a' => $before[0], 'b' => $before[1]]) : $say('topic_now', $values);
            if ($c / $d < self::limit('weak_course') / 100) {
                $weak[$topic] = $c / $d;
            }
        }
        asort($weak);
        $weak = array_slice(array_keys($weak), 0, (int) self::limit('topics'));
        $state = $missing ? 'unvollstaendig' : ($failed ? 'wiederholen' : 'weiter');
        $next = match (true) {
            $missing => null,
            !$failed => $say('next_go'),
            (bool) $weak => $say('next_repeat', ['themen' => implode(', ', array_map(fn($topic) => self::text($data['topics'][$topic], $lang), $weak))]),
            default => $say('next_parts', ['teile' => implode(', ', $failed)]),
        };
        return [
            'done' => $say('done', ['besucht' => $x['besucht'], 'hausaufgaben' => $x['hausaufgaben'], 'woerter' => $x['woerter']]),
            'kann' => $x['kann'],
            'teile' => $teile,
            'themen' => $themen,
            'wort' => $x['wort'],
            'note' => $say('note'),
            'state' => $state,
            'next' => $next,
            'weak' => $weak,
            'offer' => !empty($x['naechstes_frei']) && !$missing,
            'ready' => trim($x['wort']) !== '' && !$missing,
        ];
    }

    /**
     * Collect the figures of a student for the report.
     *
     * @param stdClass $order the package
     * @return array see report()
     */
    public static function figures(stdClass $order): array {
        global $DB;
        $courseid = (int) $DB->get_field('groups', 'courseid', ['id' => $order->groupid], MUST_EXIST);
        $userid = (int) $order->userid;
        $progress = progress::of($courseid, $userid);
        $grades = $DB->get_records_sql_menu(
            'SELECT q.id, g.grade / NULLIF(q.grade, 0) FROM {quiz} q JOIN {quiz_grades} g ON g.quiz = q.id AND g.userid = ? WHERE q.course = ?',
            [$userid, $courseid],
        );
        $marks = $DB->get_records_sql_menu(
            'SELECT a.id, MAX(g.grade / NULLIF(a.grade, 0)) FROM {assign} a JOIN {assign_grades} g ON g.assignment = a.id AND g.userid = ? AND g.grade >= 0
              WHERE a.course = ? GROUP BY a.id',
            [$userid, $courseid],
        );
        $came = $DB->get_fieldset_sql(
            "SELECT DISTINCT l.number FROM {local_nika_attendance} a JOIN {local_nika_lesson} l ON l.id = a.lessonid
              WHERE a.userid = ? AND l.courseid = ? AND a.status = 'present'",
            [$userid, $courseid],
        );
        $modinfo = get_fast_modinfo($courseid);
        $kann = $teile = [];
        foreach (material::all($courseid) as $material) {
            $tests = self::quizzes($material);
            if ($material->kind !== 'test') {
                // The student was there and has done the practice well enough.
                if (in_array($material->number, $came) && ($grades[$tests[0] ?? 0] ?? 0) >= self::limit('weak_course') / 100) {
                    $kann[] = format_string($material->name);
                }
                continue;
            }
            $tasks = array_values(array_filter(
                array_map(fn($cmid) => $modinfo->get_cm($cmid), $modinfo->sections[$material->section] ?? []),
                fn($cm) => $cm->modname === 'assign',
            ));
            if (!str_starts_with($material->code, 'final') || count($tests) < 3 || count($tasks) < 2) {
                continue;
            }
            $points = self::data()['report']['parts'];
            $done = [
                'hoerenlesen' => isset($grades[$tests[0]], $grades[$tests[1]]) ? ($grades[$tests[0]] + $grades[$tests[1]]) / 2 : null,
                'sprache' => $grades[$tests[2]] ?? null,
                'schreiben' => $marks[$tasks[0]->instance] ?? null,
                'sprechen' => $marks[$tasks[1]->instance] ?? null,
            ];
            foreach (array_filter($done, fn($share) => $share !== null) as $key => $share) {
                $teile[$key] = max($teile[$key] ?? 0, (int) round($share * $points[$key]['max']));
            }
        }
        $answers = (string) $DB->get_field_select('local_nika_request', 'answers', "userid = ? AND answers <> ''", [$userid], IGNORE_MULTIPLE);
        return [
            'besucht' => $progress->present,
            'hausaufgaben' => $progress->homework,
            'woerter' => $progress->wordssolid,
            'kann' => $kann,
            'teile' => $teile,
            'diag' => $answers === '' ? [] : self::diagnose($answers)['topics'],
            'jetzt' => self::latest(self::attempts($courseid, $userid), self::day(time())),
            'wort' => (string) $order->teacherword,
            'naechstes_frei' => renewal::next_ready((int) $order->groupid),
        ];
    }

    /**
     * Number of the day in the time zone of the school.
     *
     * @param int $time
     * @return int
     */
    private static function day(int $time): int {
        return intdiv($time, DAYSECS);
    }
}
