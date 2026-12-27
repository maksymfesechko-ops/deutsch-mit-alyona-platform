<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
/**
 * Layout of the home page.
 *
 * @package    theme_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$context = theme_nika_site_context();
$home = local_nika\site::home() + $context + ['maincontent' => $OUTPUT->main_content()];
echo $OUTPUT->render_from_template('theme_nika/site', ['main' => $OUTPUT->render_from_template('theme_nika/frontpage', $home)] + $context);
