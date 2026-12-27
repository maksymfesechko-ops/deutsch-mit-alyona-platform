<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;

/**
 * Economy of one package for one group. The formulas and the control examples belong to the financial model of the school,
 * see tests/fixtures/economy_cases.json. Every value is an assumption until the owners confirm it.
 */
class economy {
    /** @var array[] Parameters: usual value, least, most, kind. */
    public const PARAMS = [
        'price' => [112, 1, 5000, 'eur'],
        'discount' => [0, 0, 0.9, 'part'],
        'seats' => [4, 1, 8, 'number'],
        'lessons' => [8, 1, 100, 'number'],
        'lesson_min' => [60, 15, 180, 'minutes'],
        'rate' => [25, 1, 300, 'eur'],
        'prep_min' => [120, 0, 3000, 'minutes'],
        'check_min' => [120, 0, 3000, 'minutes'],
        'admin_min' => [60, 0, 3000, 'minutes'],
        'admin_rate' => [20, 0, 300, 'eur'],
        'admin_by_teacher' => [0, 0, 1, 'flag'],
        'materials' => [3, 0, 500, 'eur'],
        'infra' => [15.7, 0, 5000, 'eur'],
        'marketing' => [0, 0, 50000, 'eur'],
        'fee' => [0, 0, 0.2, 'part'],
        'vat' => [0, 0, 0.19, 'part'],
        'refund' => [0.04, 0, 0.9, 'part'],
        'reserve' => [0.05, 0, 1, 'part'],
        'profit_tax' => [0, 0, 0.6, 'part'],
        'trial_min' => [30, 10, 90, 'minutes'],
        'trial_people' => [1, 1, 8, 'number'],
        'lead_min' => [5, 0, 120, 'minutes'],
        'lead_to_trial' => [0.5, 0.01, 1, 'part'],
        'trial_to_paid' => [0.4, 0.01, 1, 'part'],
        'renew' => [0.6, 0, 1, 'part'],
        'target_margin' => [0.15, 0, 0.8, 'part'],
        'price_step' => [4, 1, 50, 'eur'],
        'hours_week' => [4, 1, 60, 'number'],
        'weeks' => [4, 1, 26, 'number'],
        'load_reserve' => [0.2, 0, 0.8, 'part'],
    ];

    /** @var array[] Parameters as they stand in the form. */
    public const GROUPS = [
        'offer' => ['price', 'discount', 'seats', 'lessons', 'lesson_min', 'trial_people'],
        'work' => ['rate', 'prep_min', 'check_min', 'admin_min', 'admin_rate', 'admin_by_teacher'],
        'cost' => ['materials', 'infra', 'marketing', 'fee', 'vat', 'refund', 'reserve', 'profit_tax'],
        'people' => ['trial_min', 'lead_min', 'lead_to_trial', 'trial_to_paid', 'renew'],
        'goal' => ['target_margin', 'price_step', 'hours_week', 'load_reserve', 'weeks'],
    ];

    /** @var int[] Full cost of an hour of the teacher in the three scenarios. */
    public const RATES = [20, 25, 30];

    /**
     * Saved parameters. The hours come from the working hours of the first teacher.
     *
     * @return float[]
     */
    public static function params(): array {
        global $DB;
        $saved = json_decode((string) get_config('local_nika', 'economy'), true) ?: [];
        $teachers = $DB->get_records('local_nika_teacher', null, 'id', 'id, hours, reserve', 0, 1);
        if ($teachers) {
            $teacher = reset($teachers);
            $saved = ['hours_week' => (float) $teacher->hours, 'load_reserve' => $teacher->reserve / 100] + $saved;
        }
        return array_intersect_key($saved, self::PARAMS) + array_map(fn($param) => (float) $param[0], self::PARAMS);
    }

    /**
     * Check values and fill in what is missing.
     *
     * @param array $values
     * @return float[]
     */
    public static function clean(array $values): array {
        $params = self::params();
        foreach (self::PARAMS as $name => [, $least, $most, $kind]) {
            if (!isset($values[$name])) {
                continue;
            }
            $value = $values[$name];
            if (!is_numeric($value) || $value < $least || $value > $most || $kind === 'number' && $value != (int) $value) {
                throw new moodle_exception('economy_wrong', 'local_nika', '', get_string("economy_$name", 'local_nika'));
            }
            $params[$name] = (float) $value;
        }
        return $params;
    }

    /**
     * Read what people type: shares are percents in the form.
     *
     * @param string[] $values
     * @return array
     */
    public static function from_form(array $values): array {
        $read = [];
        foreach (array_intersect_key($values, self::PARAMS) as $name => $value) {
            $value = str_replace([',', ' '], ['.', ''], trim($value));
            $read[$name] = self::PARAMS[$name][3] === 'part' && is_numeric($value) ? $value / 100 : $value;
        }
        return $read;
    }

    /**
     * Save the parameters.
     *
     * @param array $values
     */
    public static function save(array $values): void {
        global $DB;
        $params = self::clean($values);
        $old = self::params();
        $changed = array_filter($params, fn($value, $name) => abs($value - $old[$name]) > 1e-9, ARRAY_FILTER_USE_BOTH);
        $teacher = teacher::get();
        $DB->update_record('local_nika_teacher', (object) [
            'id' => $teacher->id, 'hours' => (int) $params['hours_week'], 'reserve' => (int) round($params['load_reserve'] * 100),
        ]);
        set_config('economy', json_encode($params), 'local_nika');
        foreach ($changed as $name => $value) {
            audit::log('economy', 0, "$name $old[$name]", "$name $value");
        }
    }

    /**
     * Hours of work one lesson costs the teacher, with preparing and checking.
     *
     * @return float
     */
    public static function lesson_hours(): float {
        $params = self::params();
        return self::package_hours($params) / $params['lessons'];
    }

    /**
     * Calculate. Amounts are rounded only for the result.
     *
     * @param array $params all parameters
     * @return array null where a value cannot be reached
     */
    public static function calculate(array $params): array {
        [
            'price' => $price, 'discount' => $discount, 'seats' => $seats, 'rate' => $rate, 'fee' => $fee, 'materials' => $materials,
            'marketing' => $marketing, 'renew' => $renew, 'price_step' => $step,
        ] = $params;
        $byteacher = (bool) $params['admin_by_teacher'];
        $adminrate = $byteacher ? $rate : $params['admin_rate'];
        $pay = $price * (1 - $discount);
        $keep = (1 - $params['refund']) / (1 + $params['vat']);
        $spare = 1 + $params['reserve'];

        // The group costs this much, however many people are in it.
        $fixed = ($params['lessons'] * $params['lesson_min'] + $params['prep_min'] + $params['check_min']) / 60 * $rate
            + $params['admin_min'] / 60 * $adminrate + $params['infra'];
        // Winning one new student.
        $trials = 1 / $params['trial_to_paid'];
        $trialhours = $trials * $params['trial_min'] / 60 / $params['trial_people'];
        $leadhours = $trials / $params['lead_to_trial'] * $params['lead_min'] / 60;
        $winning = $trialhours * $rate + $leadhours * $adminrate;

        $revenue = $seats * $pay * $keep;
        $package = ($fixed + $seats * ($materials + $pay * $fee)) * $spare;
        $acquisition = ($seats * $winning + $marketing) * $spare;
        $aftertax = fn($profit) => $profit - max(0, $profit) * $params['profit_tax'];
        $first = $aftertax($revenue - $package - $acquisition);
        $renewal = $aftertax($revenue - $package);

        $share = $seats * (1 - $discount);
        $needed = fn($cost, $part) => $part > 0 ? $cost * $spare / ($share * $part) : null;
        $sale = $keep - $fee * $spare;
        $leastfirst = $needed($fixed + $seats * ($materials + $winning) + $marketing, $sale);
        $leastrenewal = $needed($fixed + $seats * $materials, $sale);
        $goal = $needed(
            $fixed + $seats * $materials + ($seats * $winning + $marketing) / (1 + $renew),
            $keep * (1 - $params['target_margin']) - $fee * $spare,
        );
        $people = fn($cost, $each) => $each > 0 ? (int) ceil($cost * $spare / $each - 1e-9) : null;
        $each = $pay * $keep - ($materials + $pay * $fee) * $spare;

        $hours = self::package_hours($params);
        $recruiting = $seats * ($trialhours + ($byteacher ? $leadhours : 0));
        $available = $params['hours_week'] * $params['weeks'];
        $limit = $available * (1 - $params['load_reserve']);
        $cents = fn(?float $value) => $value === null ? null : round(round($value, 8), 2) + 0.0;
        $up = fn(?float $value) => $value === null ? null : ceil($value * 100 - 1e-6) / 100;
        return [
            'net_revenue' => $cents($revenue),
            'package_cost' => $cents($package),
            'package_cost_per_pupil' => $cents($package / $seats),
            'acquisition_total' => $cents($acquisition),
            'cac_per_pupil' => $cents($acquisition / $seats),
            'full_cost' => $cents($package + $acquisition),
            'profit_first' => $cents($first),
            'margin_first' => $revenue > 0 ? round($first / $revenue, 4) : null,
            'profit_renewal' => $cents($renewal),
            'margin_renewal' => $revenue > 0 ? round($renewal / $revenue, 4) : null,
            'min_price_first' => $up($leastfirst),
            'min_price_renewal' => $up($leastrenewal),
            'recommended_price' => $goal === null || $leastfirst === null ? null : (int) (ceil(max($leastfirst, $goal) / $step - 1e-9) * $step),
            'min_seats_first' => $people($fixed + $marketing, $each - $winning * $spare),
            'min_seats_renewal' => $people($fixed, $each),
            'teacher_hours_package' => $cents($hours),
            'teacher_hours_recruiting' => $cents($recruiting),
            'hours_limit_cycle' => $cents($limit),
            'load_package' => round($hours / $available, 4),
            'load_with_recruiting' => round(($hours + $recruiting) / $available, 4),
            'groups_max' => (int) floor($limit / $hours + 1e-9),
            'hours_week_needed_with_recruiting' => $cents(($hours + $recruiting) / $params['weeks'] / (1 - $params['load_reserve'])),
        ];
    }

    /**
     * The result for the template local_nika/economy_result: the figures, the three scenarios and groups of one to eight.
     *
     * @param float[] $params
     * @return array
     */
    public static function export(array $params): array {
        $result = self::calculate($params);
        $none = get_string('economy_never', 'local_nika');
        $money = fn($value) => $value === null ? $none : offer::money((int) round($value * 100));
        $percent = fn($value) => $value === null ? $none : format_float($value * 100, 1, true, true) . ' %';
        $hours = fn($value) => get_string('economy_hours', 'local_nika', format_float($value, 2, true, true));
        $figure = fn(string $name, string $value, bool $bad = false) => ['name' => get_string("economy_$name", 'local_nika'), 'value' => $value, 'bad' => $bad];
        $most = 1 - $params['load_reserve'];
        $people = fn($value) => $value === null ? $none : $value . ($value > $params['seats'] ? ' (' . get_string('economy_toomany', 'local_nika') . ')' : '');
        $short = $result['min_price_first'] === null || $params['price'] * (1 - $params['discount']) < $result['min_price_first'] * (1 - $params['discount']) - 0.001;
        return [
            'figures' => [
                $figure('min_price_first', $money($result['min_price_first']), $short),
                $figure('recommended_price', $money($result['recommended_price'])),
                $figure('profit_first', $money($result['profit_first']), $result['profit_first'] < 0),
                $figure('profit_renewal', $money($result['profit_renewal']), $result['profit_renewal'] < 0),
                $figure('package_cost', $money($result['package_cost'])),
                $figure('full_cost', $money($result['full_cost'])),
                $figure('margin_first', $percent($result['margin_first']), $result['margin_first'] < 0),
                $figure('margin_renewal', $percent($result['margin_renewal']), $result['margin_renewal'] < 0),
                $figure('min_seats_first', $people($result['min_seats_first']), $result['min_seats_first'] === null || $result['min_seats_first'] > $params['seats']),
                $figure('min_seats_renewal', $people($result['min_seats_renewal'])),
                $figure('cac_per_pupil', $money($result['cac_per_pupil'])),
                $figure('min_price_renewal', $money($result['min_price_renewal'])),
                $figure('load_package', $percent($result['load_package']) . ', ' . $hours($result['teacher_hours_package']), $result['load_package'] > $most),
                $figure('load_with_recruiting', $percent($result['load_with_recruiting']), $result['load_with_recruiting'] > $most),
                $figure('groups_max', (string) $result['groups_max'], !$result['groups_max']),
                $figure('hours_week_needed', $hours($result['hours_week_needed_with_recruiting'])),
            ],
            'rates' => array_map(fn($rate) => $money($rate), self::RATES),
            'rows' => array_map(fn($seats) => [
                'seats' => $seats,
                'current' => $seats == $params['seats'],
                'cells' => array_map(function ($rate) use ($params, $seats, $money) {
                    $cell = self::calculate(['rate' => $rate, 'seats' => $seats] + $params);
                    return ['profit' => $money($cell['profit_first']), 'price' => $money($cell['min_price_first']), 'bad' => $cell['profit_first'] < 0];
                }, self::RATES),
            ], range(1, 8)),
            'growth' => array_map(fn($groups) => [
                'groups' => $groups,
                'teachers' => $result['groups_max'] ? (string) (int) ceil($groups / $result['groups_max']) : $none,
                'hours' => $hours($groups * $result['teacher_hours_package'] / $params['weeks']),
            ], range(1, 4)),
        ];
    }

    /**
     * Hours of the teacher for one package.
     *
     * @param float[] $params
     * @return float
     */
    private static function package_hours(array $params): float {
        return ($params['lessons'] * $params['lesson_min'] + $params['prep_min'] + $params['check_min']
            + ($params['admin_by_teacher'] ? $params['admin_min'] : 0)) / 60;
    }
}
