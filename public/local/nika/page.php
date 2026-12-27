<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * A page of the public website. The texts are in the site folder.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$name = required_param('p', PARAM_ALPHA);
$page = local_nika\site::page($name);
if (!$page) {
    throw new core\exception\moodle_exception('pagenotexist', 'error', new core\url('/', ['redirect' => 0]));
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url(local_nika\site::url($name));
$PAGE->set_pagelayout('nikasite');
$PAGE->set_title(local_nika\site::about_page($name)['title']);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_nika/site_page', $page);
echo $OUTPUT->footer();
