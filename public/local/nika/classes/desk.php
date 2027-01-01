<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * The teacher's desk for one live lesson: the plan by minutes, what each student could do, notes, and the next step.
 *
 * The plan comes from the lesson itself. Moodle keeps tests, homework and their marks, they are only read here.
 */
class desk {
    /** @var int Points for one criterion: 2 alone, 1 with help, 0 not yet. */
    public const POINTS = 2;

    /** @var string[] What the page saves while the lesson goes on. */
    public const FIELDS = ['step', 'note', 'points', 'present'];

    /**
     * Take the plan of a lesson apart: steps with minutes, criteria, hints.
     *
     * @param string|null $html
     * @return array steps (minutes, from, to, text), criteria (texts), hints (title, text), raw when there are no minutes
     */
    public static function plan(?string $html): array {
        $plan = ['steps' => [], 'criteria' => [], 'hints' => [], 'raw' => ''];
        if (trim((string) $html) === '') {
            return $plan;
        }
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        $inner = fn($node) => trim(implode('', array_map($document->saveHTML(...), iterator_to_array($node->childNodes))));
        $minutes = 0;
        $title = '';
        foreach (iterator_to_array($document->getElementsByTagName('body')->item(0)->childNodes) as $node) {
            if ($node->nodeName === 'h4') {
                $title = trim($node->textContent);
            } else if ($title === '' && $node->nodeName === 'ol') {
                foreach ($node->getElementsByTagName('li') as $item) {
                    $time = $item->getElementsByTagName('strong')->item(0);
                    if ($time && preg_match('/^\s*(\d+)\s*(мин|хв|min)/iu', $time->textContent, $found)) {
                        $time->parentNode->removeChild($time);
                        $plan['steps'][] = [
                            'number' => count($plan['steps']) + 1,
                            'minutes' => (int) $found[1],
                            'from' => $minutes,
                            'to' => $minutes += (int) $found[1],
                            'text' => $inner($item),
                        ];
                    }
                }
            } else if (preg_match('/^(критер|kriteri|criteri)/iu', $title)) {
                foreach ($node instanceof \DOMElement ? $node->getElementsByTagName('li') : [] as $item) {
                    $plan['criteria'][] = trim($item->textContent);
                }
            } else if ($title !== '' && trim($node->textContent) !== '') {
                $last = array_key_last($plan['hints']);
                if ($last === null || $plan['hints'][$last]['title'] !== $title) {
                    $plan['hints'][] = ['title' => $title, 'text' => ''];
                    $last = array_key_last($plan['hints']);
                }
                $plan['hints'][$last]['text'] .= $document->saveHTML($node);
            }
        }
        if (!$plan['steps']) {
            $plan['raw'] = $html;
        }
        return $plan;
    }

    /**
     * Everything the desk shows.
     *
     * @param stdClass $lesson
     * @return array for the template local_nika/desk
     */
    public static function export(stdClass $lesson): array {
        global $DB;
        $material = $DB->get_record('local_nika_material', ['courseid' => $lesson->courseid, 'number' => $lesson->number]);
        $plan = self::plan($material->plan ?? '');
        return $plan + [
            'id' => (int) $lesson->id,
            'number' => (int) $lesson->number,
            'begun' => (int) $lesson->timebegun,
            'step' => (int) $lesson->step,
            'now' => time(),
            'total' => array_sum(array_column($plan['steps'], 'minutes')),
            'note' => (string) $lesson->note,
            'numbered' => array_map(fn($i, $text) => ['number' => $i + 1, 'text' => $text], array_keys($plan['criteria']), $plan['criteria']),
            'students' => self::rows($lesson, $plan['criteria']),
            'pairs' => self::pairs(array_values(lesson::students($lesson)), (int) $lesson->number),
            'recordurl' => (new \core\url('/local/nika/lesson.php', ['id' => $lesson->id], 'record'))->out(false),
        ];
    }

    /**
     * Students of a lesson with what has been noted about them.
     *
     * @param stdClass $lesson
     * @param string[] $criteria
     * @return array[]
     */
    public static function rows(stdClass $lesson, array $criteria): array {
        $marks = self::marks((int) $lesson->id);
        $rows = [];
        foreach (lesson::students($lesson) as $userid => $name) {
            $points = str_pad($marks[$userid]->points ?? '', count($criteria), '-');
            $rows[] = [
                'id' => $userid,
                'name' => $name,
                'note' => $marks[$userid]->note ?? '',
                'marks' => array_map(fn($i, $text) => [
                    'number' => $i + 1,
                    'value' => $points[$i],
                    'text' => $text,
                    'name' => $name,
                ], array_keys($criteria), $criteria),
            ];
        }
        return $rows;
    }

    /**
     * Notes about the students of a lesson.
     *
     * @param int $lessonid
     * @return stdClass[] by user id
     */
    public static function marks(int $lessonid): array {
        global $DB;
        return $DB->get_records('local_nika_mark', ['lessonid' => $lessonid], '', 'userid, points, note, nextstep, present');
    }

    /**
     * Save one thing from the desk.
     *
     * @param stdClass $lesson
     * @param int $userid 0 for the lesson itself
     * @param string $field one of FIELDS
     * @param string $value
     */
    public static function save(stdClass $lesson, int $userid, string $field, string $value): void {
        global $DB;
        if (!$userid) {
            if ($field === 'note') {
                $DB->set_field('local_nika_lesson', 'note', $value, ['id' => $lesson->id]);
                return;
            }
            if ($field !== 'step' || $lesson->status !== 'planned') {
                throw new \invalid_parameter_exception('Nothing to save');
            }
            $step = max(0, (int) $value);
            $DB->update_record('local_nika_lesson', (object) [
                'id' => $lesson->id,
                'step' => $step,
                // Step 0 takes back a start by mistake.
                'timebegun' => $step ? ((int) $lesson->timebegun ?: time()) : 0,
            ]);
            return;
        }
        if (!isset(lesson::students($lesson)[$userid])) {
            throw new moodle_exception('invaliduserid', 'error');
        }
        if ($field === 'points' && preg_match('/^[012-]{1,10}$/', $value)) {
            self::write((int) $lesson->id, $userid, ['points' => $value]);
        } else if ($field === 'note') {
            self::write((int) $lesson->id, $userid, ['note' => \core_text::substr($value, 0, 1000)]);
        } else if ($field === 'present') {
            self::write((int) $lesson->id, $userid, ['present' => 1]);
        } else {
            throw new \invalid_parameter_exception('Nothing to save');
        }
    }

    /**
     * Save the next steps of the students together with the record of the lesson.
     *
     * @param stdClass $lesson
     * @param string[] $steps by user id
     */
    public static function save_next(stdClass $lesson, array $steps): void {
        foreach (array_intersect_key($steps, lesson::students($lesson)) as $userid => $text) {
            self::write((int) $lesson->id, (int) $userid, ['nextstep' => \core_text::substr(trim($text), 0, 255)]);
        }
    }

    /**
     * Add or change the note about a student.
     *
     * @param int $lessonid
     * @param int $userid
     * @param array $new
     */
    private static function write(int $lessonid, int $userid, array $new): void {
        global $DB, $USER;
        $key = ['lessonid' => $lessonid, 'userid' => $userid];
        $new += ['usermodified' => (int) $USER->id, 'timemodified' => time()];
        if ($id = $DB->get_field('local_nika_mark', 'id', $key)) {
            $DB->update_record('local_nika_mark', (object) ($new + ['id' => $id]));
        } else {
            $DB->insert_record('local_nika_mark', (object) ($new + $key + ['points' => '', 'nextstep' => '']));
        }
    }

    /**
     * Points in percent. What was not looked at does not count.
     *
     * @param string $points
     * @return int|null null when nothing was noted
     */
    public static function percent(string $points): ?int {
        $given = str_replace('-', '', $points);
        return $given === '' ? null : (int) round(array_sum(str_split($given)) / strlen($given) / self::POINTS * 100);
    }

    /**
     * Pairs for the role play. They change from lesson to lesson, so that everybody speaks with everybody.
     *
     * @param string[] $names
     * @param int $number of the lesson
     * @return string[] an odd student speaks with the teacher
     */
    public static function pairs(array $names, int $number): array {
        if (count($names) < 2) {
            return [];
        }
        if (count($names) % 2) {
            $names[] = get_string('desk_you', 'local_nika');
        }
        $first = array_shift($names);
        $turn = $number % count($names);
        $circle = [$first, ...array_slice($names, $turn), ...array_slice($names, 0, $turn)];
        $half = count($circle) / 2;
        return array_map(fn($i) => $circle[$i] . ' + ' . $circle[count($circle) - 1 - $i], range(0, $half - 1));
    }

    /**
     * The lesson the same people had before this one.
     *
     * @param stdClass $lesson
     * @return stdClass|null
     */
    public static function previous(stdClass $lesson): ?stdClass {
        global $DB;
        $found = $DB->get_records_select(
            'local_nika_lesson',
            "courseid = ? AND groupid = ? AND studentid = ? AND status = 'delivered' AND timestart < ?",
            [$lesson->courseid, $lesson->groupid, $lesson->studentid, $lesson->timestart],
            'timestart DESC',
            '*',
            0,
            1,
        );
        return reset($found) ?: null;
    }

    /**
     * What to know before a lesson: what was difficult last time, who has done the homework, which topics are weak.
     *
     * @param stdClass $lesson
     * @return array note of the last lesson and a row for each student
     */
    public static function before(stdClass $lesson): array {
        $previous = self::previous($lesson);
        $marks = $previous ? self::marks((int) $previous->id) : [];
        $criteria = $previous ? self::criteria((int) $previous->courseid, (int) $previous->number) : [];
        $rows = [];
        foreach (lesson::students($lesson) as $userid => $name) {
            $points = $marks[$userid]->points ?? '';
            $hard = array_filter($criteria, fn($i) => in_array($points[$i] ?? '-', ['0', '1']), ARRAY_FILTER_USE_KEY);
            $topics = service::data() ? service::recommend(service::attempts((int) $lesson->courseid, $userid), intdiv(time(), DAYSECS)) : [];
            $rows[] = [
                'name' => $name,
                'url' => (new \core\url('/local/nika/progress.php', ['user' => $userid, 'course' => $lesson->courseid]))->out(false),
                'hard' => array_values($hard),
                'note' => $marks[$userid]->note ?? '',
                'homework' => $previous ? self::homework((int) $lesson->courseid, (int) $previous->number, $userid) : null,
                'topics' => array_map(fn($topic) => [
                    'name' => service::text(service::data()['topics'][$topic]),
                    'tip' => service::data()['topics'][$topic]['lehrer'] ?? '',
                ], $topics),
            ];
        }
        return ['lastnote' => $previous->note ?? '', 'rows' => $rows];
    }

    /**
     * Criteria of a lesson.
     *
     * @param int $courseid
     * @param int $number
     * @return string[]
     */
    public static function criteria(int $courseid, int $number): array {
        global $DB;
        return self::plan((string) $DB->get_field('local_nika_material', 'plan', ['courseid' => $courseid, 'number' => $number]))['criteria'];
    }

    /**
     * Homework of a student for one lesson.
     *
     * @param int $courseid
     * @param int $number
     * @param int $userid
     * @return array|null state (none, waiting or checked), text and url; null when the lesson has no homework
     */
    public static function homework(int $courseid, int $number, int $userid): ?array {
        global $DB;
        $modinfo = get_fast_modinfo($courseid);
        $sectionid = $DB->get_field('local_nika_material', 'sectionid', ['courseid' => $courseid, 'number' => $number]);
        $cms = array_filter($modinfo->get_instances_of('assign'), fn($cm) => $cm->section == $sectionid);
        if (!$cm = reset($cms)) {
            return null;
        }
        $submission = $DB->get_record('assign_submission', ['assignment' => $cm->instance, 'userid' => $userid, 'latest' => 1]);
        $grade = $DB->get_record_sql(
            'SELECT g.grade, g.timemodified, g.grader, a.grade AS max FROM {assign_grades} g JOIN {assign} a ON a.id = g.assignment
              WHERE g.assignment = ? AND g.userid = ? ORDER BY g.attemptnumber DESC',
            [$cm->instance, $userid],
            IGNORE_MULTIPLE,
        );
        $percent = $grade && $grade->grade >= 0 && $grade->max > 0 ? (int) round($grade->grade / $grade->max * 100) : null;
        $state = match (true) {
            !$submission || $submission->status !== 'submitted' => $percent === null ? 'none' : 'checked',
            $grade && $grade->grader > 0 && $grade->timemodified >= $submission->timemodified => 'checked',
            default => 'waiting',
        };
        return [
            'state' => $state,
            $state => true,
            'percent' => $percent,
            'text' => get_string("desk_homework_$state", 'local_nika'),
            'url' => $state === 'none' ? '' : (new \core\url($cm->url, ['action' => 'grader', 'userid' => $userid]))->out(false),
        ];
    }

    /**
     * What the student should do next, chosen by plain rules, in the language of the student. The teacher can change it.
     *
     * @param stdClass $lesson
     * @param int $userid
     * @param bool $present
     * @param string $points
     * @return string
     */
    public static function suggest(stdClass $lesson, int $userid, bool $present, string $points): string {
        $old = force_current_language(\core_user::get_user($userid)->lang);
        $name = fn($number) => "$number. " . (material::lesson_names((int) $lesson->courseid)[$number] ?? '');
        $previous = self::previous($lesson);
        $homework = $previous ? self::homework((int) $lesson->courseid, (int) $previous->number, $userid) : null;
        $topics = service::data() ? service::recommend(service::attempts((int) $lesson->courseid, $userid), intdiv(time(), DAYSECS)) : [];
        $text = match (true) {
            !$present => get_string('desk_next_absent', 'local_nika', $name($lesson->number)),
            ($homework['state'] ?? '') === 'none' => get_string('desk_next_homework', 'local_nika', $name($previous->number)),
            str_contains($points, '0') => get_string('desk_next_dialogue', 'local_nika', $name($lesson->number)),
            (bool) $topics => get_string('desk_next_topic', 'local_nika', service::text(service::data()['topics'][$topics[0]])),
            default => get_string('desk_next_go', 'local_nika', $name($lesson->number)),
        };
        force_current_language($old);
        return $text;
    }

    /**
     * The latest next step the teacher has given to a student.
     *
     * @param int $courseid
     * @param int $userid
     * @return stdClass|null nextstep and timestart
     */
    public static function next_step(int $courseid, int $userid): ?stdClass {
        global $DB;
        return $DB->get_record_sql(
            "SELECT m.nextstep, l.timestart FROM {local_nika_mark} m JOIN {local_nika_lesson} l ON l.id = m.lessonid
              WHERE m.userid = ? AND l.courseid = ? AND l.status = 'delivered' AND m.nextstep <> '' ORDER BY l.timestart DESC",
            [$userid, $courseid],
            IGNORE_MULTIPLE,
        ) ?: null;
    }
}
