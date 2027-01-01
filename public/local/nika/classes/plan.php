<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * Plan and fact: what the calculator promises and what has happened. Amounts are in cents.
 *
 * The work of people is counted by the norm of the calculator for lessons and demonstrations that took place. What the school has paid
 * them is a movement of money and appears only in the forecast, otherwise the same work would be counted twice.
 */
class plan {
    /** @var string[] Kinds of expenses. */
    public const CATEGORIES = ['acquisition', 'infra', 'materials', 'other', 'teacher', 'admin'];

    /** @var string[] Payments for work that is already counted by the norm. */
    private const WORK = ['teacher', 'admin'];

    /** @var float A deviation from the plan that deserves a warning. */
    private const WARNING = 0.1;

    /** @var int Weeks of the forecast. */
    private const WEEKS = 8;

    /**
     * What has happened so far. A value is null while there is nothing to divide by.
     *
     * @return array
     */
    public static function facts(): array {
        global $DB;
        $test = (int) ledger::is_test();
        $params = economy::params();
        $products = self::products($params);
        $income = array_sum(array_column($products, 'income'));
        $labour = array_sum(array_column($products, 'labour'));
        $other = array_sum(array_column($products, 'other'));
        $new = $DB->count_records_sql(
            "SELECT COUNT(DISTINCT CASE WHEN o.userid > 0 THEN o.userid ELSE -o.requestid END) FROM {local_nika_order} o
              WHERE o.previousid = 0 AND o.test = ? AND EXISTS (SELECT 1 FROM {local_nika_entry} e WHERE e.orderid = o.id AND e.type = 'payment'
                    AND NOT EXISTS (SELECT 1 FROM {local_nika_entry} r WHERE r.reversesid = e.id))",
            [$test],
        );
        $adminrate = $params['admin_by_teacher'] ? $params['rate'] : $params['admin_rate'];
        $demos = $DB->count_records('local_nika_demo', ['status' => 'held', 'test' => $test]);
        $requests = $DB->count_records('local_nika_request', ['test' => $test]);
        $acquisition = self::spent('acquisition') + (int) round(100 * (
            $demos * $params['demo_min'] / 60 * $params['rate'] + $requests * $params['lead_min'] / 60 * $adminrate
        ));
        [$finished, $renewed] = [
            $DB->count_records('local_nika_order', ['status' => 'finished', 'test' => $test]),
            $DB->count_records_sql(
                "SELECT COUNT(*) FROM {local_nika_order} o WHERE o.status = 'finished' AND o.test = ?
                        AND EXISTS (SELECT 1 FROM {local_nika_order} n WHERE n.previousid = o.id AND n.status IN ('accepted', 'finished'))",
                [$test],
            ),
        ];
        $groups = $DB->get_records_sql(
            "SELECT o.groupid, SUM(CASE WHEN o.status = 'accepted' THEN 1 ELSE 0 END) AS running, SUM(CASE WHEN o.status = 'finished' THEN 1 ELSE 0 END) AS finished
               FROM {local_nika_order} o WHERE o.test = ? GROUP BY o.groupid",
            [$test],
        );
        $result = $income - $labour - $other - $acquisition;
        return [
            'income' => $income,
            'labour' => $labour,
            'other' => $other,
            'acquisition' => $acquisition,
            'result' => $result,
            'margin' => $income > 0 ? $result / $income : null,
            'newstudents' => $new,
            'cac' => $new ? (int) round($acquisition / $new) : null,
            'finished' => $finished,
            'retention' => $finished ? $renewed / $finished : null,
            'perstudent' => $new ? (int) round($income / $new) : null,
            'cycles' => count(array_filter($groups, fn($group) => $group->finished && !$group->running)),
            'running' => count(array_filter($groups, fn($group) => $group->running)),
        ];
    }

    /**
     * How many people have come how far, from the first contact to the next package.
     *
     * @return int[] by name of the step
     */
    public static function funnel(): array {
        global $DB;
        $test = (int) ledger::is_test();
        $orders = fn(string $where) => $DB->count_records_sql(
            "SELECT COUNT(DISTINCT CASE WHEN o.userid > 0 THEN o.userid ELSE -o.requestid END) FROM {local_nika_order} o WHERE o.test = ? AND $where",
            [$test],
        );
        $has = fn(string $type) => "EXISTS (SELECT 1 FROM {local_nika_entry} e WHERE e.orderid = o.id AND e.type = '$type')";
        $requests = fn(string $where) => $DB->count_records_select('local_nika_request', "test = ? AND $where", [$test]);
        $steps = [
            'contact' => $requests('1 = 1'),
            'diagnostic' => $requests('score >= 0'),
            'demo' => $requests("demoid > 0 AND status IN ('attended', 'offered', 'student')"),
            'offer' => $requests("status IN ('offered', 'student')"),
            'purchase' => $orders('o.previousid = 0 AND ' . $has('payment')),
            'learning' => $orders('o.previousid = 0 AND ' . $has('lesson')),
            'renewal' => $orders("o.previousid > 0 AND o.status <> 'cancelled'"),
        ];
        return array_combine(array_map(fn($step) => get_string("funnel_$step", 'local_nika'), array_keys($steps)), $steps);
    }

    /**
     * Plan, fact and deviation, line by line. The plan is for the lessons that were given, not for the whole package.
     *
     * @return array[] name, plan and fact for people, difference, warn
     */
    public static function compare(): array {
        global $DB;
        $params = economy::params();
        $plan = economy::calculate($params);
        $facts = self::facts();
        $first = $later = 0;
        $groups = $DB->get_fieldset_sql(
            "SELECT COUNT(DISTINCT e.lessonid) FROM {local_nika_entry} e JOIN {local_nika_lesson} l ON l.id = e.lessonid
              WHERE e.type = 'lesson' AND e.test = ? AND l.status = 'delivered' GROUP BY l.groupid",
            [(int) ledger::is_test()],
        );
        foreach ($groups as $given) {
            $first += min($given, $params['lessons']) / $params['lessons'];
            $later += max(0, $given - $params['lessons']) / $params['lessons'];
        }
        $cents = fn(float $euros) => (int) round($euros * 100);
        $income = $cents($first * $plan['revenue_new'] + $later * $plan['revenue_renewal']);
        $labour = $cents(($first + $later) * $plan['cost_labour']);
        $other = $cents($first * $plan['cost_other'] + $later * ($plan['package_cost_renewal'] - $plan['cost_labour']));
        $acquisition = $cents(count($groups) * $plan['acquisition']);
        $money = offer::money(...);
        $percent = fn(float $share) => format_float($share * 100, 1, true, true) . ' %';
        $planned = $income - $labour - $other - $acquisition;
        $week = array_sum(array_map(fn($teacher) => availability::weeks($teacher, 1)[0]['hours'], teacher::all()));
        $hours = array_sum(array_column(teacher::all(), 'hours'));
        $none = $groups ? null : false;
        // The first lessons carry the whole cost of winning the group, so a margin before the end of the package says nothing.
        $whole = $first >= 1;
        return [
            self::line('income', $none ?? $income, $facts['income'], $money, 1),
            self::line('labour', $none ?? $labour, $facts['labour'], $money, -1),
            self::line('other', $none ?? $other, $facts['other'], $money, -1),
            self::line('acquisition', $none ?? $acquisition, $facts['acquisition'], $money, -1),
            self::line('result', $none ?? $planned, $facts['result'], $money, 1),
            self::line('margin', $whole ? $planned / $income : null, $whole ? $facts['margin'] : null, $percent, 1),
            self::line('cac', $cents($params['cac']), $facts['cac'], $money, -1),
            self::line('retention', $params['renew'], $facts['retention'], $percent, 1),
            self::line('perstudent', $cents($plan['revenue_new'] / $params['seats'] + ($plan['expected_packages'] - 1) * $plan['revenue_renewal'] / $params['seats_renewal']), $facts['finished'] ? $facts['perstudent'] : null, $money, 1),
            self::line('load', 1 - $params['load_reserve'], $hours ? $week / $hours : null, $percent, -1),
        ];
    }

    /**
     * Income and direct costs of each product. Expenses without a product stand in a line of their own.
     *
     * @param float[]|null $params
     * @return array[] by code: income, labour, other, result
     */
    public static function products(?array $params = null): array {
        global $DB;
        $params ??= economy::params();
        $test = (int) ledger::is_test();
        $income = $DB->get_records_sql_menu(
            "SELECT c.product, -SUM(p.amount) FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid
               JOIN {local_nika_order} o ON o.id = e.orderid JOIN {local_nika_cohort} c ON c.groupid = o.groupid
              WHERE p.account = 'income' AND e.test = ? GROUP BY c.product",
            [$test],
        );
        // Work for a lesson is the same however many students came.
        $lessons = $DB->get_records_sql_menu(
            "SELECT c.product, COUNT(DISTINCT e.lessonid) FROM {local_nika_entry} e JOIN {local_nika_lesson} l ON l.id = e.lessonid
               JOIN {local_nika_cohort} c ON c.groupid = l.groupid
              WHERE e.type = 'lesson' AND e.test = ? AND l.status = 'delivered' GROUP BY c.product",
            [$test],
        );
        [$out, $values] = $DB->get_in_or_equal([...self::WORK, 'acquisition'], SQL_PARAMS_QM, '', false);
        $other = $DB->get_records_sql_menu(
            "SELECT e.product, SUM(p.amount) FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid
              WHERE p.account IN ('expense', 'fees') AND e.test = ? AND e.category $out GROUP BY e.product",
            [$test, ...$values],
        );
        $perlesson = economy::calculate($params)['cost_labour'] / $params['lessons'] * 100;
        $products = [];
        foreach (array_keys($income + $lessons + $other) as $code) {
            $row = [
                'income' => (int) ($income[$code] ?? 0),
                'labour' => (int) round(($lessons[$code] ?? 0) * $perlesson),
                'other' => (int) ($other[$code] ?? 0),
            ];
            $products[$code] = $row + ['result' => $row['income'] - $row['labour'] - $row['other']];
        }
        return $products;
    }

    /**
     * Money in the bank in the next weeks: debts of students, refunds, work for planned lessons and the server. New sales are not counted.
     *
     * @return array[] start, in, out, balance
     */
    public static function forecast(): array {
        global $DB;
        $test = (int) ledger::is_test();
        $params = economy::params();
        $plan = economy::calculate($params);
        $lesson = $plan['cost_labour'] / $params['lessons'] * 100;
        $demo = $params['demo_min'] / 60 * $params['rate'] * 100;
        $server = $params['infra'] / $params['weeks'] * 100;
        $balance = ledger::cover()['bank'];
        $debt = max(0, ledger::balances()['owed']);
        $refunds = (int) $DB->get_field_sql(
            "SELECT COALESCE(SUM(r.amount), 0) FROM {local_nika_refund} r JOIN {local_nika_order} o ON o.id = r.orderid
              WHERE r.status IN ('requested', 'approved') AND o.test = ?",
            [$test],
        );
        $monday = (new \DateTimeImmutable('now', availability::zone()))->modify('monday this week')->setTime(0, 0);
        $weeks = [];
        for ($i = 0; $i < self::WEEKS; $i++, $monday = $monday->modify('+7 days')) {
            $span = [max(time(), $monday->getTimestamp()), $monday->modify('+7 days')->getTimestamp()];
            $lessons = $DB->count_records_select('local_nika_lesson', "status = 'planned' AND timestart >= ? AND timestart < ?", $span);
            $demos = $DB->count_records_select('local_nika_demo', "status = 'planned' AND timestart >= ? AND timestart < ?", $span);
            $in = $i ? 0 : $debt;
            $out = (int) round($lessons * $lesson + $demos * $demo + $server) + ($i ? 0 : $refunds);
            $balance += $in - $out;
            $weeks[] = ['start' => $monday->getTimestamp(), 'in' => $in, 'out' => $out, 'balance' => $balance];
        }
        return $weeks;
    }

    /**
     * Booked expenses of one kind.
     *
     * @param string $category
     * @return int
     */
    private static function spent(string $category): int {
        global $DB;
        return (int) $DB->get_field_sql(
            "SELECT COALESCE(SUM(p.amount), 0) FROM {local_nika_posting} p JOIN {local_nika_entry} e ON e.id = p.entryid
              WHERE p.account = 'expense' AND e.category = ? AND e.test = ?",
            [$category, (int) ledger::is_test()],
        );
    }

    /**
     * One line of the comparison.
     *
     * @param string $name
     * @param int|float|false|null $plan
     * @param int|float|null $fact
     * @param callable $show
     * @param int $good 1 when more is better, -1 when less is better
     * @return array
     */
    private static function line(string $name, int|float|false|null $plan, int|float|null $fact, callable $show, int $good): array {
        $none = get_string('control_nodata', 'local_nika');
        $known = $plan !== null && $plan !== false && $fact !== null;
        $difference = $known ? $fact - $plan : 0;
        return [
            'name' => get_string("plan_$name", 'local_nika'),
            'plan' => $plan === null || $plan === false ? $none : $show($plan),
            'fact' => $fact === null ? $none : $show($fact),
            'difference' => $known ? ($difference > 0 ? '+' : '') . $show($difference) : '',
            'warn' => $known && $difference * $good < -abs($plan) * self::WARNING - 1e-9,
        ];
    }
}
