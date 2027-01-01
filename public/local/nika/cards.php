<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Cards from the student's own mistakes, shown by the player of SpaceDeck.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\cards;
use local_nika\output_page;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$courseid = local_nika\classroom::courseid(0);
output_page::start('cards');
$PAGE->set_primary_active_tab('local_nika_progress');
output_page::show('cards', [
    'hascards' => cards::waiting($courseid, (int) $USER->id) > 0,
    'rootid' => html_writer::random_id('nk-cards'),
    'player' => ['courseid' => $courseid, 'limit' => block_spacedeck\local\queue::MAX_LIMIT, 'keyboard' => false, 'showcourse' => false, 'idprefix' => 'nk'],
    'backurl' => (new core\url('/local/nika/progress.php'))->out(false),
]);
