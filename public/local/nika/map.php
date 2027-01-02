<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The map of the system: how the processes of the school hang together. Only for the owner and the responsible teacher.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\output_page;
use local_nika\system_map;

require(__DIR__ . '/../../config.php');

require_login(null, false);
system_map::require_see();
output_page::start('map');
$PAGE->add_body_class('nika-map');
$PAGE->set_primary_active_tab(has_capability('local/nika:manageschool', context_system::instance()) ? 'local_nika_panel' : 'local_nika_students');

$installed = system_map::is_installed();
output_page::show('map', [
    'installed' => $installed,
    'style' => system_map::url('map.css'),
    'scripts' => array_map(system_map::url(...), ['shema.js', 'zoom.js', 'map.js']),
    'video' => system_map::url('video.mp4'),
    'poster' => system_map::url('video.jpg'),
    'subtitles' => system_map::url('video.vtt'),
    'data' => $installed ? json_encode(system_map::export(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) : '',
]);
