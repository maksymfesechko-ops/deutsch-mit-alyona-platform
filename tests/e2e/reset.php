<?php
/**
 * Empties a test school: courses, people, orders and settings. Then cli/setup.php --demo and demo.php fill it again.
 *
 *   MOODLE=/var/www/moodle php reset.php
 *
 * Refuses to touch a school that is open or keeps real money.
 */

define('CLI_SCRIPT', true);
require(getenv('MOODLE') . '/config.php');
require_once("$CFG->dirroot/course/lib.php");
require_once("$CFG->dirroot/user/lib.php");

if (!get_config('local_nika', 'preview') || local_nika\site::is_open() || !local_nika\ledger::is_test()) {
    fwrite(STDERR, "This is not a test school.\n");
    exit(1);
}
core\cron::setup_user(get_admin());
foreach ($DB->get_fieldset_select('course', 'id', 'id <> ?', [SITEID]) as $id) {
    delete_course($id, false);
}
// Real reports were written here by people who try the school. They outlive the invented people and find the new account of the same name.
$authors = $DB->get_records_sql_menu('SELECT DISTINCT u.id, u.username FROM {user} u JOIN {local_nika_ticket} t ON t.userid = u.id');
set_config('ticketauthors', json_encode((object) $authors), 'local_nika');
foreach ($DB->get_records_select('user', "deleted = 0 AND username NOT IN ('admin', 'guest')") as $user) {
    delete_user($user);
}
foreach ($DB->get_tables(false) as $table) {
    if (str_starts_with($table, 'local_nika_') && !in_array($table, ['local_nika_ticket', 'local_nika_change'], true)) {
        $DB->delete_records($table);
    }
}
// What the installation has set stays: the video server and the test mode. So does what the school has set in its modules.
$DB->delete_records_select('local_nika_change', "item <> 'ticket'");
$keep = ['ticketauthors', 'version', 'preview', 'videourl', 'videokey', 'videosecret', 'lastbackup'];
$keep = array_merge($keep, ...array_map(array_keys(...), array_values(local_nika\setting::MODULES)));
foreach (array_keys((array) get_config('local_nika')) as $name) {
    if (!in_array($name, $keep, true)) {
        unset_config($name, 'local_nika');
    }
}
local_nika\product::seed();
purge_all_caches();
echo "The test school is empty.\n";
