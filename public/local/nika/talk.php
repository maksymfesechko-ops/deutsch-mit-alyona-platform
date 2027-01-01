<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Speaking practice with an artificial partner.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\output_page;
use local_nika\talk;

require(__DIR__ . '/../../config.php');

output_page::start('talk');
$userid = (int) $USER->id;
if (!talk::is_open() || isguestuser() || !talk::may_use($userid)) {
    throw new core\exception\moodle_exception('talk_closed', 'local_nika', new core\url('/my/courses.php'));
}
if (data_submitted()) {
    output_page::act(function () use ($userid) {
        if (optional_param('withdraw', 0, PARAM_BOOL)) {
            talk::withdraw($userid);
            return get_string('talk_withdrawn', 'local_nika');
        }
        talk::agree($userid, optional_param('adult', 0, PARAM_BOOL), optional_param('agree', 0, PARAM_BOOL));
        return '';
    });
}

$consent = talk::has_consent($userid);
$seconds = talk::length($userid);
if ($consent && $seconds) {
    $PAGE->requires->js_call_amd('local_nika/talk', 'init');
}
$strings = [];
foreach (['connecting', 'listening', 'thinking', 'speaking', 'you', 'partner', 'nomic', 'failed', 'nobody', 'end_time', 'end_silence', 'end_error', 'end_left'] as $key) {
    $strings[$key] = get_string("talk_$key", 'local_nika');
}
output_page::show('talk', [
    'consent' => $consent,
    'ready' => $seconds > 0,
    'left' => get_string('talk_left', 'local_nika', talk::minutes(talk::left($userid))),
    'length' => get_string('talk_length', 'local_nika', talk::minutes($seconds)),
    'topics' => array_map(fn($key, $i) => [
        'key' => $key, 'name' => get_string("talk_topic_$key", 'local_nika'), 'checked' => !$i,
    ], array_keys(talk::TOPICS), array_keys(array_keys(talk::TOPICS))),
    'config' => json_encode([
        'server' => get_config('local_nika', 'videourl'),
        'library' => (new core\url('/local/nika/vendor/livekit/livekit-client.umd.js', ['v' => '2.26.3']))->out(false),
        'strings' => $strings,
    ], JSON_UNESCAPED_UNICODE),
]);
