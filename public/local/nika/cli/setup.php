<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Fills an empty website with the course START, the words, the settings and the teacher.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/group/lib.php');

[$options, $unknown] = cli_get_params(['email' => '', 'owner' => '', 'content' => local_nika\course_pack::folder(), 'demo' => false, 'help' => false]);
$password = getenv('NIKA_PASSWORD');
$ownerpassword = getenv('NIKA_OWNER_PASSWORD') ?: $password;
if (
    $unknown || $options['help'] || !$password || (!$options['demo'] && !validate_email($options['email']))
    || ($options['owner'] !== '' && !validate_email($options['owner']))
) {
    cli_error("Creates the course and the teacher's login \"alyona\". The password comes from the environment variable NIKA_PASSWORD.\n"
        . "NIKA_PASSWORD='...' php setup.php --email=teacher@example.com   for a real website\n"
        . "    --owner=owner@example.com adds the login \"maksym\" for the owner, with the password from NIKA_OWNER_PASSWORD\n"
        . "NIKA_PASSWORD='...' php setup.php --demo                        for a demonstration, with the test accounts \"leitung\", \"verwaltung\", \"lehrer\" and \"schueler\"\n"
        . 'The option --content=DIR names the folder with the lessons.');
}
if ($options['demo']) {
    $options['email'] = 'lehrer@example.invalid';
}
if ($DB->record_exists('course', ['shortname' => local_nika\course_pack::COURSE])) {
    cli_error('The course already exists.');
}
\core\session\manager::set_user(get_admin());

// Site settings.
set_config('theme', 'nika');
set_config('defaulthomepage', HOMEPAGE_MYCOURSES);
set_config('frontpage', '');
set_config('frontpageloggedin', '');
set_config('guestloginbutton', 0);
set_config('timezone', 'Europe/Berlin');
set_config('country', 'DE');
set_config('registerauth', '');
set_config('enabledashboard', 0);
set_config('enablemycourses', 1);
set_config('enablemyhome', 1);
set_config('forcelogin', 0);
if (get_string_manager()->translation_exists('ru')) {
    set_config('lang', 'ru');
}
// The button that shows the password replaces the field when it appears, a password typed before that is lost.
set_config('loginpasswordtoggle', 0);
// Students log in with their email.
set_config('authloginviaemail', 1);
// A long password is easier to remember than one with special characters.
set_config('minpasswordlength', 10);
foreach (['digits', 'lower', 'upper', 'nonalphanum'] as $kind) {
    set_config("minpassword$kind", 0);
}
// Ten wrong passwords within half an hour close the login for half an hour.
set_config('lockoutthreshold', 10);
set_config('lockoutwindow', 30 * MINSECS);
set_config('lockoutduration', 30 * MINSECS);
set_config('enabled', 0, 'core_competency');
local_nika\today::simplify();

// The teacher and, for a demonstration, one student.
$teacher = $options['demo'] ? 'lehrer' : 'alyona';
$people = [$teacher => [$options['demo'] ? 'Тестовый' : 'Алёна', 'Преподаватель', $options['email']]];
if ($options['demo']) {
    $people['verwaltung'] = ['Тестовый', 'Администратор', 'verwaltung@example.invalid'];
    $people['schueler'] = ['Оксана', 'Демо', 'schueler@example.invalid'];
    $people['leitung'] = ['Тестовый', 'Руководитель', 'leitung@example.invalid'];
} else if ($options['owner'] !== '') {
    $people['maksym'] = ['Максим', 'Руководитель', $options['owner']];
}
$users = [];
foreach ($people as $username => [$first, $last, $email]) {
    $users[$username] = user_create_user((object) [
        'username' => $username,
        'password' => $username === 'maksym' ? $ownerpassword : $password,
        'firstname' => $first,
        'lastname' => $last,
        'email' => $email,
        'confirmed' => 1,
        'auth' => 'manual',
        'mnethostid' => $CFG->mnet_localhost_id,
        'lang' => get_string_manager()->translation_exists('ru') ? 'ru' : 'en',
    ]);
}

// The course START, everything in it is a draft.
$pack = new local_nika\course_pack($options['content']);
$course = $pack->load();
$courses = [$course];
// The lessons that follow, one course for each folder. Nobody takes part in them yet.
if ($options['content'] === local_nika\course_pack::folder()) {
    foreach (glob("$options[content]-*", GLOB_ONLYDIR) as $folder) {
        $next = new local_nika\course_pack($folder);
        $courses[] = $next->load(strtoupper(str_replace('-', ' ', basename($folder))));
        $pack->questions += $next->questions;
    }
}
$enrol = enrol_get_plugin('manual');
$instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
$roles = $DB->get_records_menu('role', null, '', 'shortname, id');
// Students do not see the list of other students.
assign_capability('moodle/course:viewparticipants', CAP_PREVENT, $roles['student'], context_system::instance()->id, true);
foreach ($courses as $one) {
    $enrol->enrol_user($DB->get_record('enrol', ['courseid' => $one->id, 'enrol' => 'manual'], '*', MUST_EXIST), $users[$teacher], $roles['editingteacher']);
}

// Members of this group share the group room. Everybody else has private lessons only.
$groupid = local_nika\cohort::create($course->id, 'START 1');
if ($options['demo']) {
    $enrol->enrol_user($instance, $users['schueler'], $roles['student']);
    groups_add_member($groupid, $users['schueler']);
}

// Alyona sees the requests and the money without being a site administrator. A refund needs her or Maksym as the second person.
$roleid = $roles['schoolmanager'] ?? create_role('Заявки и заказы школы', 'schoolmanager', 'Обрабатывает заявки, ведёт заказы, подтверждает возвраты');
set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
foreach (['managerequests', 'managemoney'] as $capability) {
    assign_capability("local/nika:$capability", CAP_ALLOW, $roleid, context_system::instance()->id, true);
}
role_assign($roleid, $users[$teacher], context_system::instance()->id);

// The people who run the business side: money, gates, prices. The teacher decides about the lessons.
$ownerid = $roles['schoolowner'] ?? create_role('Руководитель школы', 'schoolowner', 'Панель школы, заказы, деньги и допуски');
set_role_contextlevels($ownerid, [CONTEXT_SYSTEM]);
foreach (['managerequests', 'manageschool', 'managemoney'] as $capability) {
    assign_capability("local/nika:$capability", CAP_ALLOW, $ownerid, context_system::instance()->id, true);
}
if ($owner = $users['maksym'] ?? $users['leitung'] ?? 0) {
    role_assign($ownerid, $owner, context_system::instance()->id);
}
$teacherid = local_nika\teacher::create($users[$teacher]);
local_nika\teacher::load(local_nika\teacher::get($teacherid), dirname($options['content']));
if ($options['demo']) {
    // Test accounts. Nobody approves lessons here, the preview shows them with a note.
    role_assign($roles['manager'], $users['verwaltung'], context_system::instance()->id);
    set_config('preview', 1, 'local_nika');
    local_nika\material::apply_preview();
    local_nika\orders::place($groupid, ['userid' => $users['schueler']]);
} else {
    local_nika\second_step::enable();
}

foreach ($users as $user) {
    local_nika\course_view::fold_lessons($course->id, $user);
}
purge_all_caches();
cli_writeln("Course {$course->id}: $pack->questions questions, " . $DB->count_records('local_nika_word') . ' words, '
    . $DB->count_records_select('local_nika_material', "status NOT IN ('approved', 'published')") . ' materials wait for approval.');
