<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Spaced repetition.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

/**
 * Leitner boxes: a known word moves one box up, a forgotten one goes back to the start.
 */
class trainer {
    /**
     * Decks a student may practise: those of the lessons that are open to them. A teacher sees all.
     *
     * @param int $userid
     * @return string[] names by id
     */
    public static function decks(int $userid): array {
        global $DB;
        $decks = $DB->get_records_menu('local_nika_deck', null, 'sortorder, id', 'id, name');
        $open = [];
        foreach (array_keys(enrol_get_users_courses($userid, true)) as $courseid) {
            $teacher = has_capability('local/nika:teach', \context_course::instance($courseid), $userid);
            foreach (material::all($courseid) as $material) {
                if ($teacher || $material->visible) {
                    $open[$material->deckid] = true;
                }
            }
        }
        return array_intersect_key($decks, $open);
    }

    /**
     * Words to practise now: overdue ones first, then new ones.
     *
     * @param int $userid
     * @param int $deckid
     * @return \stdClass[]
     */
    public static function get_round(int $userid, int $deckid): array {
        global $DB;
        $most = setting::get('trainer_round');
        $words = $DB->get_records_sql(
            'SELECT w.*, p.timedue FROM {local_nika_word} w JOIN {local_nika_progress} p ON p.wordid = w.id AND p.userid = ?
              WHERE w.deckid = ? AND p.timedue <= ? ORDER BY p.timedue, w.id',
            [$userid, $deckid, time()],
            0,
            $most,
        );
        // A limit of 0 means "all" to the database.
        if ($new = min(setting::get('trainer_new'), $most - count($words))) {
            $words += $DB->get_records_sql(
                'SELECT w.*, NULL AS timedue FROM {local_nika_word} w
                  WHERE w.deckid = ? AND NOT EXISTS (SELECT 1 FROM {local_nika_progress} p WHERE p.wordid = w.id AND p.userid = ?) ORDER BY w.id',
                [$deckid, $userid],
                0,
                $new,
            );
        }
        return array_values($words);
    }

    /**
     * Store an answer.
     *
     * @param int $userid
     * @param int $wordid
     * @param bool $known
     * @return \stdClass The progress record.
     */
    public static function answer(int $userid, int $wordid, bool $known): \stdClass {
        global $DB;
        $word = $DB->get_record('local_nika_word', ['id' => $wordid], 'id, deckid', MUST_EXIST);
        if (!isset(self::decks($userid)[$word->deckid])) {
            throw new \core\exception\moodle_exception('invalidrecord', 'error');
        }
        $record = $DB->get_record('local_nika_progress', ['userid' => $userid, 'wordid' => $wordid])
            ?: (object) ['userid' => $userid, 'wordid' => $wordid, 'box' => 0];
        // Days until the next repetition, by box. A forgotten word comes back at once.
        $days = [0, ...setting::list('trainer_days')];
        $record->box = $known ? min($record->box + 1, count($days) - 1) : 0;
        $record->timemodified = time();
        $record->timedue = $record->timemodified + $days[$record->box] * DAYSECS;
        if (empty($record->id)) {
            $record->id = $DB->insert_record('local_nika_progress', $record);
        } else {
            $DB->update_record('local_nika_progress', $record);
        }
        return $record;
    }
}
