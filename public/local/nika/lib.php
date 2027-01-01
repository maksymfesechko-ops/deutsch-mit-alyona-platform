<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Functions the platform calls by their name.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Send the photo of a teacher: to everybody when it is public, otherwise only to the staff.
 *
 * @param stdClass $course
 * @param stdClass|null $cm
 * @param context $context
 * @param string $filearea
 * @param string[] $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool false when there is no such file
 */
function local_nika_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;
    $id = (int) array_shift($args);
    if ($context->contextlevel != CONTEXT_SYSTEM || !in_array($filearea, ['teacher', 'teacherplace'], true) || !$DB->record_exists('local_nika_teacher', ['id' => $id])) {
        return false;
    }
    $teacher = local_nika\teacher::get($id);
    $photo = $filearea === 'teacher' ? local_nika\teacher::photo($id)
        : (get_file_storage()->get_file($context->id, 'local_nika', $filearea, $id, '/', end($args)) ?: null);
    $public = in_array('photo', $teacher->data['public'] ?? []);
    if (!$photo || $photo->get_filename() !== end($args) || !$public && !(isloggedin() && local_nika\teacher::may_edit($teacher))) {
        return false;
    }
    send_stored_file($photo, $public ? DAYSECS : 0, 0, false, ['cacheability' => $public ? 'public' : 'private'] + $options);
}
