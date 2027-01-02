<?php
/**
 * After reset.php and the new filling: gives the reports back to the accounts with the same names. Nobody is left over, then nobody.
 *
 *   MOODLE=/var/www/moodle php authors.php
 */

define('CLI_SCRIPT', true);
require(getenv('MOODLE') . '/config.php');

$authors = (array) json_decode((string) get_config('local_nika', 'ticketauthors'), true);
foreach ($DB->get_fieldset_sql('SELECT DISTINCT userid FROM {local_nika_ticket} WHERE userid > 0') as $old) {
    if (isset($authors[$old])) {
        $new = (int) $DB->get_field('user', 'id', ['username' => $authors[$old], 'deleted' => 0]);
        $DB->set_field('local_nika_ticket', 'userid', $new, ['userid' => $old]);
    }
}
unset_config('ticketauthors', 'local_nika');
echo $DB->count_records('local_nika_ticket') . " reports kept.\n";
