<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Deletes old requests.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika\task;

/**
 * Deletes closed trial lesson requests and the files of finished reports when the school no longer needs them.
 */
class delete_old_requests extends \core\task\scheduled_task {
    #[\Override]
    public function get_name() {
        return get_string('task_deleteold', 'local_nika');
    }

    #[\Override]
    public function execute() {
        \local_nika\request::delete_old();
        \local_nika\ticket::clean();
    }
}
