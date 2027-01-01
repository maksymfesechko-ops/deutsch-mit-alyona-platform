<?php
// Demonstration data only: the first lesson of the next module has already begun, so that it can be recorded.
define('CLI_SCRIPT', true);
require(getenv('MOODLE') . '/config.php');

$lesson = $DB->get_record_sql(
    "SELECT l.* FROM {local_nika_lesson} l JOIN {course} c ON c.id = l.courseid WHERE c.shortname = ? AND l.status = 'planned' ORDER BY l.timestart",
    [local_nika\course_pack::COURSE . ' 2'],
    IGNORE_MULTIPLE,
);
$DB->set_field('local_nika_lesson', 'timestart', time() - HOURSECS, ['id' => $lesson->id]);
echo 'LESSON=' . $lesson->id . PHP_EOL;
