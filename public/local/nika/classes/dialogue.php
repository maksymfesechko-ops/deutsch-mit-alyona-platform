<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The dialogues of the lessons as role plays with the artificial partner.
 *
 * Nothing is written twice: the text is the dialogue on the page of the lesson, a list with the class dma-dialog.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dialogue {
    /**
     * The lines of the first dialogue in a text. A lesson holds it once for each language of the explanations, in the same German.
     *
     * @param string $html
     * @return string[][] name of the speaker and what they say
     */
    public static function lines(string $html): array {
        if (!preg_match('~<ul class="dma-dialog"[^>]*>(.*?)</ul>~s', $html, $list)) {
            return [];
        }
        preg_match_all('~<li>\s*<strong>(.*?)</strong>(.*?)</li>~s', $list[1], $items, PREG_SET_ORDER);
        $plain = fn(string $part): string => trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($part), ENT_QUOTES | ENT_HTML5)), ' :');
        return array_map(fn(array $item): array => [$plain($item[1]), trim(preg_replace('~\([^)]*\)\s*~u', '', $plain($item[2])))], $items);
    }

    /**
     * The two people who speak first. The student can be either of them.
     *
     * @param string[][] $lines
     * @return string[]
     */
    private static function roles(array $lines): array {
        return array_slice(array_values(array_unique(array_column($lines, 0))), 0, 2);
    }

    /**
     * Dialogues a person may play: of the lessons that are open to them. A teacher gets all.
     *
     * @param int $userid
     * @param int $id only this lesson
     * @return \stdClass[] by id of the lesson: name, roles, lines
     */
    public static function all(int $userid, int $id = 0): array {
        global $DB;
        $found = [];
        foreach (talk::courses($userid) as $courseid => $teacher) {
            $context = \context_course::instance($courseid);
            $texts = $DB->get_recordset_sql(
                "SELECT l.*, p.content
                   FROM {local_nika_material} l
                   JOIN {course_modules} cm ON cm.section = l.sectionid
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'page'
                   JOIN {page} p ON p.id = cm.instance
                  WHERE l.courseid = :course AND p.content LIKE '%dma-dialog%'" . ($id ? ' AND l.id = :id' : '') . '
               ORDER BY l.number, l.id, cm.id',
                ['course' => $courseid, 'id' => $id],
            );
            foreach ($texts as $text) {
                $lines = self::lines($text->content);
                $roles = self::roles($lines);
                if (isset($found[$text->id]) || count($roles) < 2 || !$teacher && !material::is_shown($text)) {
                    continue;
                }
                $found[$text->id] = (object) ['name' => format_string($text->name, true, ['context' => $context]), 'roles' => $roles, 'lines' => $lines];
            }
            $texts->close();
        }
        return $found;
    }
}
