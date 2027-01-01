<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Read a sentence aloud and see which sounds to repeat.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nika\audio;
use local_nika\pronunciation;
use local_nika\trainer;

require_login(null, false);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}
if (!pronunciation::is_open($USER->id)) {
    redirect(new core\url('/local/nika/trainer.php'));
}

$deckid = optional_param('deck', 0, PARAM_INT);
$decks = trainer::decks($USER->id);
if (!isset($decks[$deckid])) {
    $deckid = (int) array_key_first($decks);
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/nika/pronunciation.php', ['deck' => $deckid]);
$PAGE->set_title(get_string('pronunciation', 'local_nika'));
$PAGE->set_heading(get_string('pronunciation', 'local_nika'));
$PAGE->set_primary_active_tab('local_nika_pronunciation');

$sentences = array_map(fn($word) => [
    'id' => (int) $word->id,
    'text' => $word->example,
    'translation' => format_string($word->exampletranslation),
    // A recorded sentence is named after its text, like a word. Without one the browser reads.
    'sound' => audio::url(audio::word('', $word->example)),
], $deckid ? pronunciation::sentences($deckid) : []);

$PAGE->requires->js_call_amd('local_nika/pronunciation', 'init');

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/pronunciation', [
    'deckname' => $deckid ? format_string($decks[$deckid]) : '',
    'decks' => array_map(
        fn($id, $name) => ['id' => $id, 'name' => format_string($name), 'selected' => $id === $deckid],
        array_keys($decks),
        $decks,
    ),
    'severaldecks' => count($decks) > 1,
    'hassentences' => (bool) $sentences,
    'sentences' => json_encode($sentences, JSON_UNESCAPED_UNICODE),
    'pageurl' => (new core\url('/local/nika/pronunciation.php'))->out(false),
    'coursesurl' => (new core\url('/my/courses.php'))->out(false),
]);
echo $OUTPUT->footer();
