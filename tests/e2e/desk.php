<?php
// Demonstration data only: gives the next lesson of the group and the one still to be recorded
// a plan by minutes with goals, the plans of the sample course have none.
define('CLI_SCRIPT', true);
require(getenv('MOODLE') . '/config.php');

$lessons = $DB->get_records('local_nika_lesson', ['status' => 'planned', 'studentid' => 0], 'timestart');
$next = current(array_filter($lessons, fn($lesson) => $lesson->timestart > time()));
$past = array_filter($lessons, fn($lesson) => $lesson->timestart < time());
$plan = '<ol><li><strong>5 мин.</strong> Разогрев</li><li><strong>10 мин.</strong> Диалог</li><li><strong>45 мин.</strong> Роли</li></ol>'
    . '<h4>Критерии</h4><ul><li>Называет имя.</li><li>Задаёт вопрос.</li></ul>';
foreach ([$next, ...$past] as $lesson) {
    $DB->set_field('local_nika_material', 'plan', $plan, ['courseid' => $lesson->courseid, 'number' => $lesson->number]);
}
echo 'LESSON=' . $next->id . PHP_EOL;
