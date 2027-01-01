<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Orders and money of the school. Test money and real money are never shown together.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_nika\cohort;
use local_nika\ledger;
use local_nika\offer;
use local_nika\orders;
use local_nika\output_page;
use local_nika\plan;
use local_nika\product;
use local_nika\schedule;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');

require_login(null, false);
require_capability('local/nika:managemoney', context_system::instance());
$id = optional_param('order', 0, PARAM_INT);
output_page::start('money', array_filter(['order' => $id]));

if (optional_param('export', false, PARAM_BOOL)) {
    require_sesskey();
    $csv = new csv_export_writer('semicolon');
    $csv->set_filename('journal');
    $csv->add_data(['entry', 'time', 'type', 'order', 'account', 'cents', 'note', 'test']);
    $rows = $DB->get_recordset_sql(
        'SELECT p.id, e.id AS entry, e.timeeffective, e.type, o.number, p.account, p.amount, e.note, e.test
           FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid LEFT JOIN {local_nika_order} o ON o.id = e.orderid ORDER BY p.id',
    );
    foreach ($rows as $row) {
        // A note that starts like a formula must stay text in a spreadsheet.
        $note = preg_match('/^[=+\-@]/', $row->note) ? "'$row->note" : $row->note;
        $csv->add_data([$row->entry, date('c', $row->timeeffective), $row->type, $row->number, $row->account, $row->amount, $note, $row->test]);
    }
    $rows->close();
    $csv->download_file();
}

// Amounts are typed in euros and kept in cents.
$cents = function (string $field): int {
    $value = str_replace([' ', ','], ['', '.'], required_param($field, PARAM_RAW_TRIMMED));
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value)) {
        throw new core\exception\moodle_exception('money_wrong', 'local_nika');
    }
    [$euros, $rest] = explode('.', $value) + [1 => ''];
    return (int) $euros * 100 + (int) str_pad($rest, 2, '0');
};

if (data_submitted()) {
    output_page::act(function () use ($id, $cents) {
        $order = $id ? orders::get($id) : null;
        $reason = optional_param('reason', '', PARAM_TEXT);
        switch (required_param('do', PARAM_ALPHA)) {
            case 'pay':
                orders::pay($order, $cents('amount'), required_param('reference', PARAM_TEXT));
                break;
            case 'chargeback':
                orders::chargeback($order, required_param('entry', PARAM_INT));
                break;
            case 'cancel':
                orders::cancel($order, required_param('lessons', PARAM_INT), $reason);
                break;
            case 'refund':
                orders::request_refund($order, $cents('amount'), $reason);
                break;
            case 'approve':
            case 'reject':
                orders::decide_refund(required_param('refund', PARAM_INT), required_param('do', PARAM_ALPHA) === 'approve');
                break;
            case 'payrefund':
                orders::pay_refund(required_param('refund', PARAM_INT));
                break;
            case 'admit':
                orders::admit($order);
                break;
            case 'renew':
                if (!local_nika\setting::get('renewalopen')) {
                    throw new core\exception\moodle_exception('order_norenewal', 'local_nika');
                }
                orders::place((int) $order->groupid, ['userid' => (int) $order->userid], ['previousid' => (int) $order->id]);
                break;
            case 'expense':
                $amount = $cents('amount');
                $key = 'expense:' . required_param('reference', PARAM_TEXT);
                $category = required_param('category', PARAM_ALPHA);
                if ($category === 'capital') {
                    // Money the owners put in is neither income nor an expense.
                    ledger::book($key, 'capital', ['bank' => $amount, 'capital' => -$amount], ['note' => $reason]);
                    break;
                }
                $product = required_param('product', PARAM_ALPHA);
                if (!in_array($category, plan::CATEGORIES, true) || ($product && !isset(array_column(product::all(), null, 'code')[$product]))) {
                    throw new core\exception\moodle_exception('money_wrong', 'local_nika');
                }
                ledger::book($key, 'expense', ['expense' => $amount, 'bank' => -$amount], ['note' => $reason, 'category' => $category, 'product' => $product]);
                break;
            case 'close':
                $time = schedule::parse_time(required_param('until', PARAM_RAW_TRIMMED) . 'T23:59');
                if (!$time || $time->getTimestamp() > time() || $time->getTimestamp() < ledger::closed_until()) {
                    throw new core\exception\moodle_exception('money_closewrong', 'local_nika');
                }
                local_nika\audit::log('price', 0, (string) ledger::closed_until(), (string) $time->getTimestamp(), 'closeduntil');
                set_config('closeduntil', $time->getTimestamp(), 'local_nika');
                break;
        }
    });
}

$money = offer::money(...);
$test = ledger::is_test();
$person = function (stdClass $order) use ($DB): string {
    return $order->userid ? fullname(core_user::get_user($order->userid))
        : (string) $DB->get_field('local_nika_request', 'name', ['id' => $order->requestid]);
};

if ($id) {
    $order = orders::get($id);
    $summary = orders::summary($order);
    $entries = $DB->get_records('local_nika_entry', ['orderid' => $id], 'id DESC');
    $reversed = array_filter(array_column($entries, 'reversesid'));
    $lines = [];
    foreach ($entries as $entry) {
        $bank = (int) $DB->get_field('local_nika_posting', 'amount', ['entryid' => $entry->id, 'account' => 'bank']);
        $sum = (int) $DB->get_field_sql('SELECT SUM(amount) FROM {local_nika_posting} WHERE entryid = ? AND amount > 0', [$entry->id]);
        $lines[] = [
            'time' => output_page::time($entry->timeeffective),
            'type' => get_string("entry_$entry->type", 'local_nika'),
            'amount' => $money($bank ?: $sum),
            'note' => $entry->type === 'payment' ? substr($entry->eventkey, 5) : $entry->note,
            'chargeback' => $entry->type === 'payment' && !in_array($entry->id, $reversed) ? $entry->id : 0,
        ];
    }
    $open = $order->lessons - count(orders::given($order)) - orders::cancelled($order);
    $euros = fn(int $cents): string => sprintf('%d,%02d', intdiv($cents, 100), $cents % 100);
    output_page::show('order', [
        'test' => (bool) $order->test,
        'number' => $order->number,
        'person' => $person($order),
        'status' => get_string("order_$order->status", 'local_nika'),
        'lessons' => get_string('order_given', 'local_nika', ['given' => count(orders::given($order)), 'all' => $order->lessons - orders::cancelled($order)]),
        'figures' => array_map(
            fn($key) => ['name' => get_string("money_$key", 'local_nika'), 'value' => $money($summary[$key])],
            ['price', 'net', 'income', 'advance', 'debt', 'extra', 'refundable'],
        ),
        'waiting' => $order->status === 'waiting',
        'maypay' => $order->status !== 'waiting',
        'debtvalue' => $euros($summary['debt']),
        'maycancel' => $order->status === 'waiting' || ($order->status === 'accepted' && $open > 0),
        'open' => max(1, $open),
        'mayrefund' => $summary['refundable'] > 0,
        'refundvalue' => $euros(max(0, $summary['refundable'])),
        'mayrenew' => local_nika\setting::get('renewalopen') && $order->userid && local_nika\renewal::is_near_end($order)
            && !$DB->record_exists_select('local_nika_order', "previousid = ? AND status <> 'cancelled'", [$id]),
        'refunds' => array_values(array_map(fn($refund) => [
            'id' => $refund->id,
            'amount' => $money((int) $refund->amount),
            'reason' => $refund->reason,
            'status' => get_string("refund_$refund->status", 'local_nika'),
            'asked' => fullname(core_user::get_user($refund->requestedby)),
            'maydecide' => $refund->status === 'requested' && $refund->requestedby != $USER->id,
            'needsother' => $refund->status === 'requested' && $refund->requestedby == $USER->id,
            'maypay' => $refund->status === 'approved',
        ], $DB->get_records('local_nika_refund', ['orderid' => $id], 'id DESC'))),
        'entries' => $lines,
        'backurl' => (new core\url('/local/nika/money.php'))->out(false),
    ]);
    exit;
}

$balance = ledger::balances();
$rows = [];
foreach ($DB->get_records('local_nika_order', ['test' => (int) $test], 'id DESC') as $order) {
    $summary = orders::summary($order);
    $rows[] = [
        'url' => (new core\url('/local/nika/money.php', ['order' => $order->id]))->out(false),
        'number' => $order->number,
        'person' => $person($order),
        'group' => format_string((string) $DB->get_field('groups', 'name', ['id' => $order->groupid])),
        'status' => get_string("order_$order->status", 'local_nika'),
        'price' => $money($summary['price']),
        'net' => $money($summary['net']),
        'debt' => $summary['debt'] ? $money($summary['debt']) : '',
    ];
}
$refunds = $DB->get_records_select('local_nika_refund', "status IN ('requested', 'approved')", null, 'id');
output_page::show('money', [
    'test' => $test,
    'figures' => array_map(fn($name, $value) => ['name' => get_string("money_$name", 'local_nika'), 'value' => $money($value)], ['cash', 'debt', 'advance', 'income', 'expense', 'result', 'extra', 'refunds'], [
        $balance['bank'], $balance['owed'], max(0, -$balance['lessons'] - $balance['owed']), -$balance['income'], $balance['expense'],
        -$balance['income'] - $balance['expense'], -$balance['extra'], -$balance['refunds'],
    ]),
    'orders' => $rows,
    'refunds' => array_values(array_map(fn($refund) => [
        'url' => (new core\url('/local/nika/money.php', ['order' => $refund->orderid]))->out(false),
        'text' => $money((int) $refund->amount) . ': ' . get_string("refund_$refund->status", 'local_nika') . ". $refund->reason",
    ], $refunds)),
    'categories' => output_page::options('category', [...plan::CATEGORIES, 'capital'], ''),
    'products' => array_values(array_map(fn($product) => ['code' => $product->code, 'name' => $product->name], product::all())),
    'unbalanced' => ledger::unbalanced(),
    'closed' => ledger::closed_until() ? get_string('money_closeduntil', 'local_nika', userdate(ledger::closed_until(), get_string('strftimedate', 'langconfig'))) : '',
    'exporturl' => (new core\url('/local/nika/money.php', ['export' => 1, 'sesskey' => sesskey()]))->out(false),
]);
