<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Profile of a teacher: texts, photo, and what of it is public.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\output_page;
use local_nika\request;
use local_nika\site;
use local_nika\teacher;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$teacher = teacher::of_page();
$owner = has_capability('local/nika:manageschool', context_system::instance());
output_page::start('teacher', ['teacher' => $teacher->id]);
$PAGE->set_primary_active_tab($owner ? 'local_nika_panel' : 'local_nika_schedule');

if (data_submitted()) {
    if ($owner && optional_param('new', false, PARAM_BOOL)) {
        require_sesskey();
        redirect(new core\url($PAGE->url, ['teacher' => teacher::create(0)]));
    }
    output_page::act(function () use ($teacher, $owner) {
        $file = $_FILES['photo'] ?? null;
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                throw new core\exception\moodle_exception('teacher_wrongphoto', 'local_nika');
            }
            teacher::set_photo($teacher->id, $file['tmp_name']);
        }
        if ($owner) {
            teacher::set_user($teacher, required_param('userid', PARAM_INT));
        }
        $texts = [];
        foreach (teacher::TEXTS as $text) {
            $texts[$text] = required_param_array($text, PARAM_TEXT);
        }
        teacher::save(
            $teacher,
            $texts,
            optional_param_array('public', [], PARAM_ALPHA),
            required_param('consent', PARAM_TEXT),
            required_param('proof', PARAM_TEXT),
        );
    });
}

$public = $teacher->data['public'] ?? [];
$people = get_users_by_capability(context_course::instance(request::courseid()), 'local/nika:teach', 'u.*', 'u.lastname');
output_page::show('teacher', [
    'name' => teacher::name($teacher),
    'teachers' => teacher::links('teacher', $teacher->id),
    'owner' => $owner,
    'people' => array_values(array_map(fn($user) => ['id' => $user->id, 'name' => fullname($user), 'selected' => $user->id == $teacher->userid], $people)),
    'ispublic' => in_array('name', $public),
    'texts' => array_map(fn($text) => [
        'name' => get_string("teacher_$text", 'local_nika'),
        'long' => $text !== 'name',
        'languages' => array_map(fn($code, $language) => [
            'field' => "{$text}[$code]", 'code' => $code, 'language' => $language, 'value' => $teacher->data[$text][$code] ?? '',
        ], array_keys(teacher::LANGUAGES), teacher::LANGUAGES),
    ], teacher::TEXTS),
    'switches' => array_map(fn($key) => [
        'key' => $key, 'name' => get_string("teacher_$key", 'local_nika'), 'checked' => in_array($key, $public),
    ], teacher::PUBLIC),
    'photo' => teacher::photo_url($teacher->id),
    'consent' => $teacher->data['consent'] ?? '',
    'proof' => $teacher->data['proof'] ?? '',
    'siteurl' => site::url('about')->out(false),
    'timeurl' => (new core\url('/local/nika/availability.php', ['teacher' => $teacher->id]))->out(false),
]);
