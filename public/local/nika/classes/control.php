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
 * Commercial rules of the school. A broken rule stops a new offer until the owner decides; it never touches what students have already bought.
 */
class control {
    /** @var string[] Rules in the order of the page. The first six come from the calculator, the others from what has happened. */
    public const RULES = [
        'margin_new', 'margin_renewal', 'cac_norm', 'cac_budget', 'seats', 'load', 'cac_fact', 'critical_errors', 'refund_cover', 'second_group',
    ];

    /** @var array[] Rules a step has to keep. */
    public const STEPS = [
        'group' => self::RULES,
        'price' => ['margin_new', 'margin_renewal', 'cac_norm', 'cac_budget', 'seats', 'load'],
        'open' => ['margin_new', 'margin_renewal', 'cac_norm', 'cac_budget', 'seats', 'load', 'cac_fact', 'critical_errors', 'refund_cover'],
        'renewal' => ['margin_renewal'],
    ];

    /** @var int The health check counts as missing after this time, in seconds. */
    private const HEALTH_AGE = HOURSECS;

    /**
     * Check all rules.
     *
     * @return array[] by rule: broken, actual and norm for people, reason, decision (the owner's decision that covers it, or null)
     */
    public static function check(): array {
        $params = economy::params();
        $blocks = economy::calculate($params)['blocks'];
        $rules = [];
        foreach (self::RULES as $rule) {
            [$actual, $broken] = self::measure($rule, $params, $blocks);
            $rules[$rule] = [
                'broken' => $broken,
                'actual' => $actual,
                'norm' => self::norm($rule, $params),
                'reason' => self::reason($rule, $params),
                'decision' => $broken ? self::decision($rule, $actual) : null,
            ];
        }
        return $rules;
    }

    /**
     * Reasons that stop a step now.
     *
     * @param string $step key of STEPS
     * @return string[]
     */
    public static function reasons(string $step): array {
        $open = array_filter(
            array_intersect_key(self::check(), array_flip(self::STEPS[$step])),
            fn($rule) => $rule['broken'] && !$rule['decision'],
        );
        return array_map(fn($rule) => $rule['actual'] === '' ? $rule['reason'] : "$rule[reason] ($rule[actual])", array_values($open));
    }

    /**
     * Refuse a step while a rule is broken and the owner has not decided.
     *
     * @param string $step key of STEPS
     */
    public static function require_free(string $step): void {
        if ($reasons = self::reasons($step)) {
            throw new moodle_exception('control_blocked', 'local_nika', '', implode('; ', $reasons));
        }
    }

    /**
     * The owner takes responsibility for a broken rule as it is now. When the figure changes, the decision is over.
     *
     * @param string $rule
     * @param string $reason
     */
    public static function decide(string $rule, string $reason): void {
        global $USER;
        require_capability('local/nika:manageschool', \context_system::instance());
        if (trim($reason) === '') {
            throw new moodle_exception('money_reason', 'local_nika');
        }
        $state = self::check()[$rule] ?? null;
        if (!$state || !$state['broken']) {
            throw new moodle_exception('control_nothing', 'local_nika');
        }
        $decisions = self::decisions();
        $decisions[$rule] = ['actual' => $state['actual'], 'reason' => trim($reason), 'userid' => (int) $USER->id, 'time' => time()];
        set_config('decisions', json_encode($decisions), 'local_nika');
        audit::log('control', 0, $state['reason'], $state['actual'], $reason);
    }

    /**
     * What a rule says when it is broken.
     *
     * @param string $rule
     * @param float[] $params
     * @return string
     */
    public static function reason(string $rule, array $params): string {
        return get_string("control_$rule", 'local_nika', self::norm($rule, $params));
    }

    /**
     * Measure one rule.
     *
     * @param string $rule
     * @param float[] $params
     * @param string[] $blocks rules the calculator finds broken
     * @return array the figure for people and whether the rule is broken
     */
    private static function measure(string $rule, array $params, array $blocks): array {
        $result = economy::calculate($params);
        $euros = fn(float $value) => offer::money((int) round($value * 100));
        $none = get_string('control_nodata', 'local_nika');
        $broken = in_array($rule, $blocks, true);
        switch ($rule) {
            case 'margin_new':
            case 'margin_renewal':
                return [$result[$rule] === null ? $none : self::percent($result[$rule]), $broken];
            case 'cac_norm':
                return [$euros($params['cac']), $broken];
            case 'cac_budget':
                return [$euros($result['cac_budget']), $broken];
            case 'seats':
                return [(string) (int) $params['seats'], $broken];
            case 'load':
                return [self::percent($result['load_with_demos']), $broken];
            case 'cac_fact':
                // Before the first sale there is nothing to compare.
                $cac = plan::facts()['cac'];
                return [$cac === null ? $none : offer::money($cac), $cac !== null && $cac > round($params['max_cac'] * 100)];
            case 'critical_errors':
                $errors = self::errors();
                return [$errors === null ? $none : (string) $errors, $errors !== 0];
            case 'refund_cover':
                $free = ledger::cover();
                return [offer::money($free['bank']) . ' / ' . offer::money($free['reserve']), $free['reserve'] > max(0, $free['bank'])];
            case 'second_group':
                $open = self::unproven($params);
                return [implode(', ', array_map(fn($key) => get_string("proof_$key", 'local_nika'), $open)), (bool) $open];
        }
    }

    /**
     * The norm of a rule for people.
     *
     * @param string $rule
     * @param float[] $params
     * @return string
     */
    private static function norm(string $rule, array $params): string {
        return match ($rule) {
            'margin_new', 'margin_renewal' => self::percent($params["min_$rule"]),
            'cac_norm', 'cac_budget', 'cac_fact' => offer::money((int) round($params['max_cac'] * 100)),
            'seats' => (string) (int) $params['min_seats'],
            'load' => self::percent(1 - $params['load_reserve']),
            'critical_errors' => '0',
            default => '',
        };
    }

    /**
     * Open critical errors: failed gates and problems the health check has found.
     *
     * @return int|null null when the health check has not run
     */
    private static function errors(): ?int {
        $config = get_config('local_nika');
        if (empty($config->healthtime) || $config->healthtime < time() - self::HEALTH_AGE) {
            return null;
        }
        $failed = array_filter(gates::latest(), fn($gate) => $gate->status === 'fail');
        return count($failed) + count(array_filter(explode("\n", $config->health ?? '')));
    }

    /**
     * What the first group has not proven yet. The first group itself needs no proof.
     *
     * @param float[] $params
     * @return string[]
     */
    private static function unproven(array $params): array {
        global $DB;
        $groups = $DB->count_records('local_nika_cohort', ['test' => (int) ledger::is_test()]);
        if (!$groups) {
            return [];
        }
        $facts = plan::facts();
        return array_keys(array_filter([
            'cycle' => !$facts['cycles'],
            'profit' => $facts['margin'] === null || $facts['margin'] < $params['min_margin_new'],
            'cac' => $facts['cac'] === null || $facts['cac'] > round($params['max_cac'] * 100),
            'renewals' => $facts['retention'] === null || $facts['retention'] < $params['renew'],
            'teacher' => !launch::is_confirmed('schedule'),
            'hours' => economy::calculate($params)['groups_max'] * count(teacher::all()) <= $facts['running'],
        ]));
    }

    /**
     * The decision that covers a rule with this figure.
     *
     * @param string $rule
     * @param string $actual
     * @return array|null actual, reason, userid and time
     */
    private static function decision(string $rule, string $actual): ?array {
        $decision = self::decisions()[$rule] ?? null;
        return $decision && $decision['actual'] === $actual ? $decision : null;
    }

    /**
     * All decisions of the owner that were made last.
     *
     * @return array[]
     */
    private static function decisions(): array {
        return json_decode((string) get_config('local_nika', 'decisions'), true) ?: [];
    }

    /**
     * A share for people.
     *
     * @param float $value
     * @return string
     */
    private static function percent(float $value): string {
        return format_float($value * 100, 1, true, true) . ' %';
    }
}
