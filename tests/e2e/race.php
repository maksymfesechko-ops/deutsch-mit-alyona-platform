<?php
// Many people take the last seats at the same moment, and the bank reports one payment many times.
define('CLI_SCRIPT', true); require(getenv('MOODLE') . '/config.php');
\core\session\manager::set_user(get_admin());
use local_nika\{cohort,orders,ledger};
if (($argv[1] ?? '') === 'place') { while (microtime(true) < (float)$argv[4]) {} orders::place((int)$argv[2], ['requestid' => (int)$argv[3]]); exit; }
if (($argv[1] ?? '') === 'pay') { while (microtime(true) < (float)$argv[3]) {} orders::pay(orders::get((int)$argv[2]), 11200, 'RACE-'.$argv[2]); exit; }
$g = cohort::create(local_nika\request::courseid(), 'RACE'); $at = microtime(true) + 4;
for ($i = 1; $i <= 12; $i++) $p[] = proc_open(['php', __FILE__, 'place', $g, 900000 + $i, $at], [], $x);
array_map('proc_close', $p); $p = [];
echo 'taken ', orders::taken($g), ', waiting ', $DB->count_records('local_nika_order', ['groupid' => $g, 'status' => 'waiting']), "\n";
$o = $DB->get_records('local_nika_order', ['groupid' => $g, 'status' => 'accepted'], 'id', 'id', 0, 1); $id = key($o); $at = microtime(true) + 4;
for ($i = 1; $i <= 10; $i++) $p[] = proc_open(['php', __FILE__, 'pay', $id, $at], [], $x);
array_map('proc_close', $p);
echo 'received ', orders::summary(orders::get($id))['net'], ', unbalanced ', ledger::unbalanced(), "\n";
// Four seats, eight people on the waiting list, one payment, a balanced ledger.
$fine = orders::taken($g) === 4 && $DB->count_records('local_nika_order', ['groupid' => $g, 'status' => 'waiting']) === 8
    && orders::summary(orders::get($id))['net'] === 11200 && !ledger::unbalanced();
exit($fine ? 0 : 1);
