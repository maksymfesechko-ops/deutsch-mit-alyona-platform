<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * Who changed what and why. Rows are only added.
 */
class audit {
    /**
     * Record a change.
     *
     * @param string $item request, material, order, lesson, price, gate or ticket
     * @param int $itemid
     * @param string $old
     * @param string $new
     * @param string $reason
     */
    public static function log(string $item, int $itemid, string $old, string $new, string $reason = ''): void {
        global $DB, $USER;
        if ($old === $new && $reason === '') {
            return;
        }
        $DB->insert_record('local_nika_change', (object) [
            'item' => $item,
            'itemid' => $itemid,
            'oldvalue' => \core_text::substr($old, 0, 255),
            'newvalue' => \core_text::substr($new, 0, 255),
            'reason' => \core_text::substr($reason, 0, 255),
            'userid' => (int) $USER->id,
            'timecreated' => time(),
        ]);
    }

    /**
     * A change in words: states are stored as codes.
     *
     * @param \stdClass $change
     * @return string
     */
    public static function describe(\stdClass $change): string {
        $strings = get_string_manager();
        $prefix = ['request' => 'status'][$change->item] ?? $change->item;
        $say = fn(string $value) => preg_match('/^[a-z]+$/', $value) && $strings->string_exists("{$prefix}_$value", 'local_nika')
            ? get_string("{$prefix}_$value", 'local_nika') : $value;
        [$old, $new] = [$say($change->oldvalue), $say($change->newvalue)];
        $text = $old === $new ? $new : trim("$old → $new", ' →');
        return $change->reason === '' ? $text : "$text. $change->reason";
    }
}
