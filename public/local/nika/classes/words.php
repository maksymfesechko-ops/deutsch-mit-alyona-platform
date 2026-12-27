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
 * Words of a lesson, as the teacher corrects them.
 */
class words {
    /** @var int[] Fields of a word and how long they may be. */
    private const FIELDS = ['article' => 3, 'word' => 255, 'forms' => 255, 'example' => 255];

    /** @var int[] Fields kept in Russian and Ukrainian. */
    private const BILINGUAL = ['translation' => 600, 'exampletranslation' => 600];

    /**
     * The words with one form field for every value.
     *
     * @param stdClass $material
     * @return array[]
     */
    public static function of(stdClass $material): array {
        $list = [];
        foreach (self::records($material) as $word) {
            $fields = [];
            foreach (self::FIELDS as $field => $most) {
                $fields[] = self::field("{$word->id}_$field", $field, $word->$field, $most, true);
            }
            foreach (self::BILINGUAL as $field => $most) {
                foreach (self::split($word->$field) as $language => $text) {
                    $fields[] = self::field("{$word->id}_{$field}_$language", "{$field}_$language", $text, $most, false);
                }
            }
            $list[] = ['article' => $word->article, 'word' => $word->word, 'fields' => $fields];
        }
        return $list;
    }

    /**
     * Save corrected words.
     *
     * @param stdClass $material
     * @param string[] $values by word id and field, as in the form
     * @param bool $mayapprove whether the teacher who approves has done it
     */
    public static function save(stdClass $material, array $values, bool $mayapprove): void {
        global $DB;
        $changed = false;
        foreach (self::records($material) as $word) {
            $new = ['id' => $word->id];
            foreach (self::FIELDS as $field => $most) {
                $new[$field] = \core_text::substr(trim($values["{$word->id}_$field"] ?? $word->$field), 0, $most);
            }
            if ($new['word'] === '' || !in_array($new['article'], ['', 'der', 'die', 'das'], true)) {
                throw new \core\exception\moodle_exception('material_wrongword', 'local_nika', '', $word->word);
            }
            foreach (array_keys(self::BILINGUAL) as $field) {
                $old = self::split($word->$field);
                $texts = array_map(fn($language) => trim($values["{$word->id}_{$field}_$language"] ?? $old[$language]), ['ru', 'uk']);
                $new[$field] = $texts === array_values($old) ? $word->$field : course_pack::both(s($texts[0]), s($texts[1]));
            }
            if (array_diff_assoc($new, (array) $word)) {
                $DB->update_record('local_nika_word', (object) $new);
                $changed = true;
            }
        }
        if ($changed) {
            material::edited($material, $mayapprove);
        }
    }

    /**
     * Words of the lesson. The deck of a lesson has the number of the lesson.
     *
     * @param stdClass $material
     * @return stdClass[]
     */
    private static function records(stdClass $material): array {
        global $DB;
        return $material->number ? $DB->get_records_sql(
            'SELECT w.* FROM {local_nika_word} w JOIN {local_nika_deck} d ON d.id = w.deckid WHERE d.sortorder = ? ORDER BY w.id',
            [$material->number],
        ) : [];
    }

    /**
     * The Russian and the Ukrainian part of a text made by course_pack::both().
     *
     * @param string $text
     * @return string[]
     */
    private static function split(string $text): array {
        $parts = [];
        foreach (['ru', 'uk'] as $language) {
            $found = preg_match('~<span lang="' . $language . '" class="multilang">(.*?)</span>~s', $text, $match);
            $parts[$language] = html_entity_decode(strip_tags($found ? $match[1] : $text), ENT_QUOTES | ENT_HTML5);
        }
        return $parts;
    }

    /**
     * One field of the form.
     *
     * @param string $key
     * @param string $label
     * @param string $value
     * @param int $most
     * @param bool $german
     * @return array
     */
    private static function field(string $key, string $label, string $value, int $most, bool $german): array {
        return ['key' => $key, 'label' => get_string("word_$label", 'local_nika'), 'value' => $value, 'most' => $most, 'german' => $german];
    }
}
