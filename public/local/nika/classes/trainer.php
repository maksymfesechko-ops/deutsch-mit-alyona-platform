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
    /** @var int[] Days until the next repetition, by box. */
    public const INTERVALS = [0, 1, 3, 7, 14, 30];

    /** @var int Words per round. */
    public const ROUND = 10;

    /**
     * Decks a student may practise: those of the lessons that are open to them. A teacher sees all.
     *
     * @param int $userid
     * @return string[] names by id
     */
    public static function decks(int $userid): array {
        global $DB;
        $decks = $DB->get_records_menu('local_nika_deck', null, 'sortorder, id', 'id, name');
        $courseid = (int) array_key_first(enrol_get_users_courses($userid, true));
        if (!$courseid) {
            return [];
        }
        if (has_capability('local/nika:teach', \context_course::instance($courseid), $userid)) {
            return $decks;
        }
        $open = [];
        foreach (material::all($courseid) as $material) {
            if ($material->number && $material->visible) {
                $open[] = $material->number;
            }
        }
        $orders = $DB->get_records_menu('local_nika_deck', null, '', 'id, sortorder');
        return array_filter($decks, fn($id) => in_array($orders[$id], $open), ARRAY_FILTER_USE_KEY);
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
        $sql = "SELECT w.*, p.timedue
                  FROM {local_nika_word} w
             LEFT JOIN {local_nika_progress} p ON p.wordid = w.id AND p.userid = :userid
                 WHERE w.deckid = :deckid AND (p.id IS NULL OR p.timedue <= :now)
              ORDER BY CASE WHEN p.id IS NULL THEN 1 ELSE 0 END, p.timedue, w.id";
        $params = ['userid' => $userid, 'deckid' => $deckid, 'now' => time()];
        return array_values($DB->get_records_sql($sql, $params, 0, self::ROUND));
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
        $record->box = $known ? min($record->box + 1, count(self::INTERVALS) - 1) : 0;
        $record->timemodified = time();
        $record->timedue = $record->timemodified + self::INTERVALS[$record->box] * DAYSECS;
        if (empty($record->id)) {
            $record->id = $DB->insert_record('local_nika_progress', $record);
        } else {
            $DB->update_record('local_nika_progress', $record);
        }
        return $record;
    }
}
