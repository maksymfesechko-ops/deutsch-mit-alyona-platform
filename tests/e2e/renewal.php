<?php
// Demonstration data only: a student who has already had six lessons, so that the renewal can be tested without waiting for weeks.
define('CLI_SCRIPT', true);
require(getenv('MOODLE') . '/config.php');

use local_nika\course_pack;
use local_nika\lesson;

\core\session\manager::set_user(get_admin());
set_config('renewalopen', 1, 'local_nika');
// The sample has one course only. The same lessons once more stand for the next module.
if (!$DB->record_exists('course', ['shortname' => course_pack::COURSE . ' 2'])) {
    $course = (new course_pack(course_pack::folder()))->load(course_pack::COURSE . ' 2');
    $teacher = $DB->get_field('user', 'id', ['username' => 'lehrer'], MUST_EXIST);
    enrol_try_internal_enrol($course->id, $teacher, $DB->get_field('role', 'id', ['shortname' => 'editingteacher']));
}
$user = $DB->get_record('user', ['username' => 'schueler'], '*', MUST_EXIST);
$order = $DB->get_records('local_nika_order', ['userid' => $user->id, 'status' => 'accepted'], 'id DESC', '*', 0, 1);
$order = reset($order);
$lessons = $DB->get_records_select('local_nika_lesson', 'groupid = ? AND status = ?', [$order->groupid, 'planned'], 'timestart', '*', 0, 5);
$time = time() - 30 * DAYSECS;
foreach ($lessons as $lesson) {
    $lesson->timestart = $time += 2 * DAYSECS;
    $DB->update_record('local_nika_lesson', $lesson);
    lesson::record($lesson, 'delivered', [$user->id => 'present'], 'Test data');
}
echo 'ORDER=' . $order->id . PHP_EOL;
