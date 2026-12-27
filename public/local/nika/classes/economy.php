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
        'price_new' => [129, 1, 5000, 'eur'],
        'price_renewal' => [139, 1, 5000, 'eur'],
        'discount' => [0, 0, 0.9, 'part'],
        'vat' => [0, 0, 0.19, 'part'],
        'withhold' => [0.04, 0, 0.9, 'part'],
        'seats' => [4, 1, 8, 'number'],
        'seats_renewal' => [4, 1, 8, 'number'],
        'lessons' => [8, 1, 100, 'number'],
        'lesson_min' => [60, 15, 180, 'minutes'],
        'rate' => [25, 1, 300, 'eur'],
        'prep_min' => [75, 0, 3000, 'minutes'],
        'check_min' => [75, 0, 3000, 'minutes'],
        'admin_min' => [30, 0, 3000, 'minutes'],
        'admin_rate' => [20, 0, 300, 'eur'],
        'admin_by_teacher' => [0, 0, 1, 'flag'],
        'infra' => [15.7, 0, 5000, 'eur'],
        'materials' => [3, 0, 500, 'eur'],
        'reserve_eur' => [17.39, 0, 5000, 'eur'],
        'cac' => [15, 0, 5000, 'eur'],
        'profit_tax' => [0, 0, 0.6, 'part'],
        'demo_min' => [30, 10, 90, 'minutes'],
        'demo_people' => [4, 1, 8, 'number'],
        'lead_to_demo' => [0.4, 0.01, 1, 'part'],
        'demo_to_paid' => [0.5, 0.01, 1, 'part'],
        'lead_min' => [5, 0, 120, 'minutes'],
        'acq_cash' => [1.66, 0, 50000, 'eur'],
        'renew' => [0.75, 0, 1, 'part'],
        'programme' => [4, 1, 20, 'number'],
        'hours_week' => [4, 1, 60, 'number'],
        'weeks' => [4, 1, 26, 'number'],
        'load_reserve' => [0.2, 0, 0.8, 'part'],
        'min_margin_new' => [0.2, 0, 0.8, 'part'],
        'min_margin_renewal' => [0.3, 0, 0.8, 'part'],
        'max_cac' => [15, 0, 5000, 'eur'],
        'min_seats' => [4, 1, 8, 'number'],
    ];

    /** @var array[] Parameters as they stand in the form. */
    public const GROUPS = [
        'offer' => ['price_new', 'price_renewal', 'discount', 'seats', 'seats_renewal', 'lessons', 'lesson_min'],
        'work' => ['rate', 'prep_min', 'check_min', 'admin_min', 'admin_rate', 'admin_by_teacher'],
        'cost' => ['infra', 'materials', 'reserve_eur', 'withhold', 'vat', 'profit_tax'],
        'people' => ['cac', 'acq_cash', 'demo_min', 'demo_people', 'lead_to_demo', 'demo_to_paid', 'lead_min', 'renew', 'programme'],
        'goal' => ['min_margin_new', 'min_margin_renewal', 'max_cac', 'min_seats', 'hours_week', 'load_reserve', 'weeks'],
    ];

    /** @var int[] Full cost of an hour of the teacher: the plan and the two stress tests. */
    public const RATES = [20, 25, 30];

    /** @var string[] Parameters that belong to the product, by its fields. */
    private const PRODUCT = [
        'price_new' => 'price', 'price_renewal' => 'renewalprice', 'seats' => 'seats', 'lessons' => 'lessons', 'lesson_min' => 'minutes', 'weeks' => 'weeks',
    ];

    /**
     * Saved parameters. Prices and sizes come from the register of products, the hours from the first teacher.
     *
     * @return float[]
     */
    public static function params(): array {
        global $DB;
        $saved = json_decode((string) get_config('local_nika', 'economy'), true) ?: [];
        $product = product::get();
        foreach (self::PRODUCT as $name => $field) {
            $saved[$name] = str_contains($field, 'price') ? $product->$field / 100 : (float) $product->$field;
        }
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
        product::save(product::START, array_map(
            fn($name) => (int) round($params[$name] * (str_contains($name, 'price') ? 100 : 1)),
            array_flip(self::PRODUCT),
        ));
        set_config('economy', json_encode($params), 'local_nika');
        foreach (array_diff_key($changed, self::PRODUCT) as $name => $value) {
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
        ['seats' => $seats, 'seats_renewal' => $stay, 'rate' => $rate, 'materials' => $materials, 'cac' => $cac, 'renew' => $renew] = $params;
        $byteacher = (bool) $params['admin_by_teacher'];
        $adminrate = $byteacher ? $rate : $params['admin_rate'];
        // What the school keeps of a price.
        $keep = (1 - $params['withhold']) / (1 + $params['vat']) * (1 - $params['discount']);

        $labour = ($params['lessons'] * $params['lesson_min'] + $params['prep_min'] + $params['check_min']) / 60 * $rate
            + $params['admin_min'] / 60 * $adminrate;
        // The group costs this much, however many people are in it.
        $fixed = $labour + $params['infra'] + $params['reserve_eur'];
        $aftertax = fn($profit) => $profit - max(0, $profit) * $params['profit_tax'];

        $revenue = $seats * $params['price_new'] * $keep;
        $package = $fixed + $seats * $materials;
        $acquisition = $seats * $cac;
        $profit = $aftertax($revenue - $package - $acquisition);
        $revenuestay = $stay * $params['price_renewal'] * $keep;
        $packagestay = $fixed + $stay * $materials;
        $profitstay = $aftertax($revenuestay - $packagestay);

        // Winning the group, counted from the work: this only checks the norm.
        $people = $seats / $params['demo_to_paid'];
        $demos = (int) ceil($people / $params['demo_people'] - 1e-9);
        $leads = $people / $params['lead_to_demo'];
        $demohours = $demos * $params['demo_min'] / 60;
        $leadhours = $leads * $params['lead_min'] / 60;
        $budget = $demohours * $rate + $leadhours * $adminrate + $params['acq_cash'];

        $hours = self::package_hours($params);
        $hoursdemos = $demohours + ($byteacher ? $leadhours : 0);
        $available = $params['hours_week'] * $params['weeks'];
        $limit = $available * (1 - $params['load_reserve']);

        $packages = array_sum(array_map(fn($i) => $renew ** $i, range(0, (int) $params['programme'] - 1)));
        $ltv = ($revenue - $package) / $seats + ($packages - 1) * ($revenuestay - $packagestay) / $stay;

        $cents = fn(float $value) => round(round($value, 8), 2) + 0.0;
        $up = fn(float $value) => ceil($value * 100 - 1e-6) / 100;
        $enough = fn(float $each) => $each > 0 ? (int) ceil($fixed / $each - 1e-9) : null;
        $margin = $revenue > 0 ? $profit / $revenue : null;
        $marginstay = $revenuestay > 0 ? $profitstay / $revenuestay : null;
        $result = [
            'gross_new' => $cents($seats * $params['price_new']),
            'revenue_new' => $cents($revenue),
            'cost_labour' => $cents($labour),
            'cost_other' => $cents($package - $labour),
            'package_cost' => $cents($package),
            'acquisition' => $cents($acquisition),
            'full_cost' => $cents($package + $acquisition),
            'profit_new' => $cents($profit),
            'margin_new' => $margin === null ? null : round($margin, 4),
            'revenue_renewal' => $cents($revenuestay),
            'package_cost_renewal' => $cents($packagestay),
            'profit_renewal' => $cents($profitstay),
            'margin_renewal' => $marginstay === null ? null : round($marginstay, 4),
            'breakeven_price_new' => $up(($package + $acquisition) / ($seats * $keep)),
            'price_for_margin_new' => $up(($package + $acquisition) / ($seats * $keep * (1 - $params['min_margin_new']))),
            'breakeven_price_renewal' => $up($packagestay / ($stay * $keep)),
            'price_for_margin_renewal' => $up($packagestay / ($stay * $keep * (1 - $params['min_margin_renewal']))),
            'breakeven_seats_new' => $enough($params['price_new'] * $keep - $materials - $cac),
            'breakeven_seats_renewal' => $enough($params['price_renewal'] * $keep - $materials),
            'demos' => $demos,
            'leads' => $cents($leads),
            'acquisition_budget' => $cents($budget),
            'cac_budget' => $cents($budget / $seats),
            'teacher_hours_package' => $cents($hours),
            'teacher_hours_demos' => $cents($hoursdemos),
            'load_package' => round($hours / $available, 4),
            'load_with_demos' => round(($hours + $hoursdemos) / $available, 4),
            'groups_max' => (int) floor($limit / $hours + 1e-9),
            'ltv_contribution' => $cents($ltv),
            'ltv_to_cac' => $cac > 0 ? round($ltv / $cac, 2) : null,
            'expected_packages' => round($packages, 4),
        ];
        $result['blocks'] = array_keys(array_filter([
            'margin_new' => $margin === null || $margin < $params['min_margin_new'] - 1e-9,
            'margin_renewal' => $marginstay === null || $marginstay < $params['min_margin_renewal'] - 1e-9,
            'cac_norm' => $cac > $params['max_cac'] + 1e-9,
            'cac_budget' => $result['cac_budget'] > $params['max_cac'] + 1e-9,
            'seats' => $seats < $params['min_seats'],
            'load' => $hours + $hoursdemos > $limit + 1e-9,
        ]));
        return $result;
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
        $blocked = fn(string $rule) => in_array($rule, $result['blocks'], true);
        $figure = fn(string $name, string $value, bool $bad = false, string $note = '') => [
            'name' => get_string("economy_$name", 'local_nika'), 'value' => $value, 'bad' => $bad, 'note' => $note,
        ];
        $column = fn(string $kind, bool $bad) => [
            'name' => get_string("economy_group_$kind", 'local_nika'),
            'bad' => $bad,
            'figures' => [
                $figure('profit', $money($result["profit_$kind"]), $result["profit_$kind"] < 0),
                $figure('margin', $percent($result["margin_$kind"]), $blocked("margin_$kind")),
                $figure('revenue', $money($result["revenue_$kind"])),
                $figure('fullcost', $money($result[$kind === 'new' ? 'full_cost' : 'package_cost_renewal'])),
                $figure('breakeven', $money($result["breakeven_price_$kind"])),
                $figure('pricegoal', $money($result["price_for_margin_$kind"])),
                $figure('enough', $result["breakeven_seats_$kind"] === null ? $none : (string) $result["breakeven_seats_$kind"]),
            ],
        ];
        return [
            'blocks' => array_map(fn($rule) => control::reason($rule, $params), $result['blocks']),
            'columns' => [$column('new', $blocked('margin_new')), $column('renewal', $blocked('margin_renewal'))],
            'figures' => [
                $figure('labour', $money($result['cost_labour'])),
                $figure('other', $money($result['cost_other'])),
                $figure('acquisition', $money($result['acquisition'])),
                $figure(
                    'cacbudget',
                    $money($result['cac_budget']),
                    $blocked('cac_budget'),
                    get_string('economy_leads', 'local_nika', ['leads' => ceil($result['leads']), 'demos' => $result['demos']]),
                ),
                $figure('load', $percent($result['load_with_demos']), $blocked('load'), $hours($result['teacher_hours_package'] + $result['teacher_hours_demos'])),
                $figure('groupsmax', (string) $result['groups_max'], !$result['groups_max']),
                $figure('ltv', $money($result['ltv_contribution'])),
                $figure('ltvcac', $result['ltv_to_cac'] === null ? $none : format_float($result['ltv_to_cac'], 1)),
            ],
            'rates' => array_map(fn($rate) => $money($rate), self::RATES),
            'rows' => array_map(fn($seats) => [
                'seats' => $seats,
                'current' => $seats == $params['seats'],
                'cells' => array_map(function ($rate) use ($params, $seats, $money, $percent) {
                    $cell = self::calculate(['rate' => $rate, 'seats' => $seats] + $params);
                    return ['profit' => $money($cell['profit_new']), 'margin' => $percent($cell['margin_new']), 'bad' => in_array('margin_new', $cell['blocks'], true)];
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
