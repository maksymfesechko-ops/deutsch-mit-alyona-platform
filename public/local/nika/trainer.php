<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The nut trainer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nika\audio;
use local_nika\trainer;

require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}

$deckid = optional_param('deck', 0, PARAM_INT);
$decks = trainer::decks($USER->id);
if (!isset($decks[$deckid])) {
    $deckid = (int) array_key_first($decks);
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/nika/trainer.php', ['deck' => $deckid]);
$PAGE->set_title(get_string('trainer', 'local_nika'));
$PAGE->set_heading(get_string('trainer', 'local_nika'));
$PAGE->set_primary_active_tab('local_nika_trainer');

$words = $deckid ? trainer::get_round($USER->id, $deckid) : [];
$cards = array_map(fn($word) => [
    'id' => (int) $word->id,
    'article' => $word->article,
    'word' => $word->word,
    'forms' => $word->forms,
    'translation' => format_string($word->translation),
    'example' => $word->example,
    'exampletranslation' => format_string($word->exampletranslation),
    'sound' => audio::url(audio::word($word->article, $word->word)),
], $words);

$PAGE->requires->js_call_amd('local_nika/trainer', 'init');

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/trainer', [
    'deckname' => $deckid ? format_string($decks[$deckid]) : '',
    'decks' => array_map(
        fn($id, $name) => ['id' => $id, 'name' => format_string($name), 'selected' => $id === $deckid],
        array_keys($decks),
        $decks,
    ),
    'severaldecks' => count($decks) > 1,
    'hascards' => (bool) $cards,
    'cards' => json_encode($cards, JSON_UNESCAPED_UNICODE),
    'dots' => array_fill(0, count($cards), []),
    'pageurl' => (new core\url('/local/nika/trainer.php'))->out(false),
    'coursesurl' => (new core\url('/my/courses.php'))->out(false),
    'nikaurl' => $OUTPUT->image_url('nika-artikel', 'theme')->out(false),
    'doneurl' => $OUTPUT->image_url('nika-jump', 'theme')->out(false),
]);
echo $OUTPUT->footer();
