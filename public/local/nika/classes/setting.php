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
 * What the school can change in its modules without touching the code. Every module reads its values from here, the page configure.php
 * shows them. Prices, working hours and the economy have pages of their own, addresses and keys of services belong to the administrator.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting {
    /**
     * @var array[] Settings by module: kind, usual value, then the limits.
     *
     * flag: 0 or 1. int: least, most, unit. days: increasing numbers of days. set: several of the options, 0: or none. choice: one of the options.
     * line: one line that fits the pattern. text: several lines, the most characters.
     */
    public const MODULES = [
        'requests' => [
            'request_hourly' => ['int', 40, 5, 500, ''],
            'request_mail' => ['flag', 1],
            'request_answerhours' => ['int', 24, 0, 168, 'hours'],
            'request_sources' => ['set', 'social,friend,svit,umzaro,content,search,other'],
            'request_invitation' => ['int', 14, 1, 90, 'days'],
            'keepdays' => ['int', 180, 0, 3650, 'days'],
        ],
        'demo' => [
            'demo_seats' => ['int', 4, 1, 8, ''],
            'demo_opens' => ['int', 30, 5, 180, 'minutes'],
            'demo_closes' => ['int', 3, 1, 12, 'hours'],
        ],
        'schedule' => [
            'lesson_break' => ['int', 15, 0, 60, 'minutes'],
            'slot_step' => ['choice', '30'],
            'slot_days' => ['int', 28, 7, 90, 'days'],
            'remind_first' => ['int', 24, 0, 72, 'hours'],
            'remind_second' => ['int', 0, 0, 24, 'hours'],
            'remind_teacher' => ['flag', 1],
        ],
        'classroom' => [
            'class_opens' => ['int', 0, 0, 120, 'minutes'],
            'class_mic' => ['flag', 1],
            'class_cam' => ['flag', 1],
            'class_screen' => ['flag', 1],
            'class_chat' => ['flag', 1],
        ],
        'today' => [
            'today_recordhours' => ['int', 1, 1, 72, 'hours'],
            'today_news' => ['int', 14, 1, 60, 'days'],
            'today_most' => ['int', 10, 3, 50, ''],
        ],
        'duties' => [
            'duties_ready' => ['set', 'lessonplans,hours,absent,mistakes,profile', 0],
            'duties_agreed' => ['flag', 0],
            'duties_day' => ['text', '', 1000],
            'duties_week' => ['text', '', 1000],
            'duties_month' => ['text', '', 1000],
            'duties_quarter' => ['text', '', 1000],
            'duties_year' => ['text', '', 1000],
        ],
        'ownduties' => [
            'ownduties_ready' => ['set', 'planfact,bank,norms,gates,documents', 0],
            'ownduties_agreed' => ['flag', 0],
            'ownduties_day' => ['text', '', 1000],
            'ownduties_week' => ['text', '', 1000],
            'ownduties_month' => ['text', '', 1000],
            'ownduties_quarter' => ['text', '', 1000],
            'ownduties_year' => ['text', '', 1000],
        ],
        'service' => [
            'service_min_answers' => ['int', 3, 1, 10, ''],
            'service_weak_diagnostic' => ['int', 50, 0, 100, 'percent'],
            'service_strong_diagnostic' => ['int', 75, 0, 100, 'percent'],
            'service_weak_course' => ['int', 60, 0, 100, 'percent'],
            'service_window' => ['int', 6, 1, 50, ''],
            'service_days' => ['int', 21, 1, 180, 'days'],
            'service_topics' => ['int', 2, 1, 5, ''],
            'service_training_pass' => ['int', 5, 1, 6, ''],
            'service_steps' => ['days', '1,3,7,14'],
        ],
        'trainer' => [
            'trainer_round' => ['int', 10, 3, 50, ''],
            'trainer_new' => ['int', 10, 0, 50, ''],
            'trainer_days' => ['days', '1,3,7,14,30'],
            'trainer_solid' => ['int', 3, 1, 10, ''],
        ],
        'cards' => [
            'cards_on' => ['flag', 1],
            'cards_new' => ['int', 10, 0, 50, ''],
            'cards_retention' => ['choice', '0.90'],
        ],
        'homework' => [
            'homework_kinds' => ['set', 'order,orderafter,clause,bracket,nicht,dative,sein,participle,agreement,verb,capital,spelling,compound,comma,other'],
            'homework_most' => ['int', 40, 1, 40, ''],
            'homework_tick' => ['flag', 0],
        ],
        'admission' => [
            'admission_attendance' => ['int', 75, 0, 100, 'percent'],
            'admission_homework' => ['int', 70, 0, 100, 'percent'],
            'admission_speaking' => ['int', 60, 0, 100, 'percent'],
            'admission_misses' => ['int', 1, 0, 5, ''],
        ],
        'pronunciation' => [
            'pronunciationopen' => ['flag', 0],
            'pronunciation_length' => ['int', 120, 30, 200, ''],
            'pronunciation_hints' => ['int', 2, 0, 5, ''],
        ],
        'talk' => [
            'talkopen' => ['flag', 0],
            'talkminutes' => ['int', 10, 2, 30, 'minutes'],
            'talk_pace' => ['choice', 'slow'],
            'talk_tries' => ['int', 1, 0, 3, ''],
            'talk_silence' => ['int', 60, 20, 180, 'seconds'],
            'talkfree' => ['flag', 0],
            'talk_topics' => ['set', 'free,cafe,shop,transport,flat,doctor,work,phone'],
            'talkweekly' => ['int', 60, 0, 600, 'minutes'],
            'talkbudget' => ['int', 5, 0, 200, 'dollars'],
        ],
        'tickets' => [
            'tickets_on' => ['flag', 1],
            'tickets_claude' => ['flag', 1],
            'tickets_daily' => ['int', 10, 1, 100, ''],
            'tickets_files' => ['int', 3, 0, 5, ''],
            'tickets_size' => ['int', 50, 1, 60, 'megabytes'],
            'tickets_record' => ['int', 60, 10, 180, 'seconds'],
            'tickets_hours' => ['int', 48, 0, 336, 'hours'],
            'tickets_mail' => ['flag', 1],
            'tickets_rewards' => ['flag', 1],
            'tickets_points' => ['int', 10, 0, 100, ''],
            'tickets_ideapoints' => ['int', 15, 0, 100, ''],
            'tickets_keep' => ['int', 180, 0, 3650, 'days'],
        ],
        'renewal' => [
            'renewalopen' => ['flag', 0],
            'renewal_after' => ['int', 6, 1, 100, ''],
            'renewal_reasons' => ['set', 'zeit,preis,zu_schwer,zu_leicht,methode,technik,ziel,pause,keine_angabe'],
        ],
        'money' => [
            'requirepayment' => ['flag', 0],
            'pay_text' => ['text', '', 1000],
            'pay_days' => ['int', 7, 0, 60, 'days'],
        ],
        'plan' => [
            'plan_warning' => ['int', 10, 1, 50, 'percent'],
            'plan_weeks' => ['int', 8, 2, 26, 'weeks'],
        ],
        'site' => [
            'site_phone' => ['line', '', '/^(\+[0-9][0-9 ()\/-]{5,28})?$/'],
            'site_email' => ['line', '', '/^([^\s@<>"]+@[^\s@<>"]+\.[a-z]{2,})?$/i'],
            'site_languages' => ['set', 'ru,uk,de,en,pl,tr,ar,ro'],
        ],
    ];

    /** @var string[] Modules about learning. The responsible teacher changes them too. */
    private const TEACHING = ['duties', 'service', 'trainer', 'cards', 'homework', 'admission'];

    /** @var array[] Settings another part of the platform keeps: its plugin (null for Moodle itself) and the name there. */
    private const ELSEWHERE = [
        'cards_on' => ['block_spacedeck', 'enabled'],
        'cards_new' => ['block_spacedeck', 'defaultnewperday'],
        'cards_retention' => ['block_spacedeck', 'defaulttargetretention'],
        'site_languages' => [null, 'langlist'],
    ];

    /** @var int The most steps in a list of days, and the longest of them. */
    private const STEPS = 10, LONGEST = 365;

    /**
     * Rule of a setting.
     *
     * @param string $name
     * @return array kind, usual value, limits
     */
    private static function rule(string $name): array {
        foreach (self::MODULES as $settings) {
            if (isset($settings[$name])) {
                return $settings[$name];
            }
        }
        throw new \coding_exception("Unknown setting $name");
    }

    /**
     * The value that counts now. What does not fit the rule is replaced by the usual value.
     *
     * @param string $name
     * @return int|string a number for the kinds int and flag
     */
    public static function get(string $name): int|string {
        [$plugin, $key] = self::ELSEWHERE[$name] ?? ['local_nika', $name];
        $kind = self::rule($name)[0];
        $value = get_config($plugin ?? 'core', $key);
        $value = $value === false ? null : self::clean($name, $value);
        return in_array($kind, ['int', 'flag'], true) ? (int) ($value ?? self::usual($name)) : $value ?? self::usual($name);
    }

    /**
     * The value before anybody changes it.
     *
     * @param string $name
     * @return string
     */
    private static function usual(string $name): string {
        $usual = (string) self::rule($name)[1];
        // Only the languages that are installed.
        return $name === 'site_languages' ? (string) self::clean($name, $usual) : $usual;
    }

    /**
     * The value of a list: chosen options, or days as numbers.
     *
     * @param string $name
     * @return string[]|int[]
     */
    public static function list(string $name): array {
        $value = self::get($name);
        $items = $value === '' ? [] : explode(',', $value);
        return self::rule($name)[0] === 'days' ? array_map(intval(...), $items) : $items;
    }

    /**
     * What can be chosen.
     *
     * @param string $name
     * @return string[] labels by key
     */
    public static function options(string $name): array {
        $named = fn(string $prefix, array $keys) => array_combine($keys, array_map(fn($key) => get_string($prefix . $key, 'local_nika'), $keys));
        return match ($name) {
            'request_sources' => $named('source_', request::SOURCES),
            'renewal_reasons' => $named('reason_', renewal::REASONS),
            'duties_ready', 'ownduties_ready' => array_combine($keys = array_keys($ready = duty::READY[explode('_', $name)[0]]), array_map(
                fn($key) => get_string("duty_{$ready[$key][0]}", 'local_nika') . ': ' . get_string("duty_$key", 'local_nika'),
                $keys,
            )),
            'talk_topics' => $named('talk_topic_', array_keys(talk::TOPICS)),
            'talk_pace' => $named('talk_pace_', array_keys(talk::PACES)),
            'slot_step' => array_combine(['15', '30', '60'], array_map(fn($minutes) => $minutes . ' ' . get_string('min'), ['15', '30', '60'])),
            'cards_retention' => \block_spacedeck\local\deck::retention_options(),
            'homework_kinds' => array_combine(\assignfeedback_nika\hint::KINDS, array_map(
                fn($kind) => $kind === 'other' ? get_string('source_other', 'local_nika') : get_string("kind_$kind", 'assignfeedback_nika'),
                \assignfeedback_nika\hint::KINDS,
            )),
            // A language without its Moodle pack would only promise something.
            'site_languages' => array_filter(site::LANGUAGES, fn($code) => get_string_manager()->translation_exists($code, false), ARRAY_FILTER_USE_KEY),
        };
    }

    /**
     * Bring a value into the form in which it is kept.
     *
     * @param string $name
     * @param mixed $value
     * @return string|null null when it is wrong
     */
    private static function clean(string $name, mixed $value): ?string {
        [$kind, , $least, $most] = self::rule($name) + [2 => null, 3 => null];
        $items = fn() => array_map(trim(...), is_array($value) ? $value : explode(',', (string) $value));
        if (is_array($value) && $kind !== 'set') {
            return null;
        }
        switch ($kind) {
            case 'flag':
                return $value ? '1' : '0';
            case 'int':
                $value = trim((string) $value);
                return preg_match('/^\d{1,6}$/', $value) && $value >= $least && $value <= $most ? (string) (int) $value : null;
            case 'choice':
                return isset(self::options($name)[(string) $value]) ? (string) $value : null;
            case 'set':
                // In the order of the options, without those that no longer exist.
                return implode(',', array_intersect(array_map(strval(...), array_keys(self::options($name))), $items())) ?: ($least === 0 ? '' : null);
            case 'days':
                $days = $items();
                foreach ($days as $i => $day) {
                    if (!preg_match('/^\d{1,3}$/', $day) || $day < 1 || $day > self::LONGEST || $i && (int) $day <= (int) $days[$i - 1]) {
                        return null;
                    }
                }
                return count($days) <= self::STEPS ? implode(',', array_map(intval(...), $days)) : null;
            case 'line':
                return preg_match($least, trim((string) $value)) ? trim((string) $value) : null;
            case 'text':
                $value = trim(str_replace("\r\n", "\n", (string) $value));
                return \core_text::strlen($value) <= $least ? $value : null;
        }
        return null;
    }

    /**
     * Whether this person may change a module: the owner all of them, the responsible teacher those about learning.
     *
     * @param string $module
     * @return bool
     */
    public static function may_edit(string $module): bool {
        global $DB;
        if (has_capability('local/nika:manageschool', \context_system::instance())) {
            return true;
        }
        $courseid = (int) $DB->get_field('course', 'id', ['shortname' => course_pack::COURSE]);
        return in_array($module, self::TEACHING, true) && $courseid && has_capability('local/nika:approve', \context_course::instance($courseid));
    }

    /**
     * Modules this person may change.
     *
     * @return string[]
     */
    public static function editable(): array {
        return array_values(array_filter(array_keys(self::MODULES), self::may_edit(...)));
    }

    /**
     * Save all settings of a module, or none when one of them is wrong.
     *
     * @param string $module
     * @param array $values by name, as the form sends them: what is not ticked is missing
     */
    public static function save(string $module, array $values): void {
        global $CFG;
        self::require_edit($module);
        $new = [];
        foreach (self::MODULES[$module] as $name => [$kind]) {
            $value = self::clean($name, $values[$name] ?? ['flag' => 0, 'set' => []][$kind] ?? null);
            if ($value === null) {
                throw new moodle_exception('product_wrong', 'local_nika', '', get_string("set_$name", 'local_nika'));
            }
            $new[$name] = $value;
        }
        if (isset($new['site_languages']) && !in_array($CFG->lang, explode(',', $new['site_languages']), true)) {
            throw new moodle_exception('configure_mainlanguage', 'local_nika', '', site::LANGUAGES[$CFG->lang] ?? $CFG->lang);
        }
        self::store($new);
    }

    /**
     * Give a module its usual values back.
     *
     * @param string $module
     */
    public static function reset(string $module): void {
        self::require_edit($module);
        $names = array_keys(self::MODULES[$module]);
        self::store(array_combine($names, array_map(self::usual(...), $names)));
    }

    /**
     * Refuse people who may not change a module.
     *
     * @param string $module
     */
    private static function require_edit(string $module): void {
        if (!isset(self::MODULES[$module]) || !self::may_edit($module)) {
            throw new moodle_exception('nopermissions', 'error', '', get_string('configure', 'local_nika'));
        }
    }

    /**
     * Keep checked values and write down what has changed.
     *
     * @param string[] $values by name
     */
    private static function store(array $values): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        foreach ($values as $name => $value) {
            $old = (string) self::get($name);
            if ($old === $value) {
                continue;
            }
            [$plugin, $key] = self::ELSEWHERE[$name] ?? ['local_nika', $name];
            set_config($key, $value, $plugin);
            $label = get_string("set_$name", 'local_nika');
            audit::log('setting', 0, self::say($name, $old), self::say($name, $value), $label);
            if ($name === 'site_languages') {
                get_string_manager()->reset_caches();
            }
        }
        $transaction->allow_commit();
    }

    /**
     * A value for people.
     *
     * @param string $name
     * @param string $value
     * @return string
     */
    public static function say(string $name, string $value): string {
        $rule = self::rule($name);
        $options = fn() => array_intersect_key(self::options($name), array_flip(explode(',', $value)));
        return match ($rule[0]) {
            'flag' => get_string($value ? 'yes' : 'no'),
            'int' => trim($value . ' ' . self::unit($rule[4])),
            'days' => str_replace(',', ', ', $value),
            'set' => match (count($options())) {
                0 => get_string('configure_empty', 'local_nika'),
                count(self::options($name)) => get_string('all'),
                default => implode(', ', $options()),
            },
            'choice' => implode('', $options()),
            default => $value === '' ? get_string('configure_empty', 'local_nika') : $value,
        };
    }

    /**
     * Short name of a unit.
     *
     * @param string $unit
     * @return string
     */
    private static function unit(string $unit): string {
        return ['' => '', 'percent' => '%', 'dollars' => '$', 'minutes' => get_string('min')][$unit] ?? get_string("unit_$unit", 'local_nika');
    }

    /**
     * A module for the page.
     *
     * @param string $module
     * @return array
     */
    public static function export(string $module): array {
        $fields = [];
        foreach (self::MODULES[$module] as $name => $rule) {
            [$kind, $usual] = [$rule[0], self::usual($name)];
            $value = (string) self::get($name);
            $chosen = explode(',', $value);
            $fields[] = [
                'key' => $name,
                'name' => get_string("set_$name", 'local_nika'),
                'text' => get_string("set_{$name}_desc", 'local_nika'),
                'value' => $kind === 'days' ? str_replace(',', ', ', $value) : $value,
                'changed' => $value !== $usual,
                'usual' => self::say($name, $usual),
                'is' . $kind => true,
                'checked' => $kind === 'flag' && $value,
                'least' => $kind === 'int' ? $rule[2] : null,
                'most' => $kind === 'int' ? $rule[3] : ($kind === 'text' ? $rule[2] : null),
                'unit' => $kind === 'int' ? self::unit($rule[4]) : '',
                'options' => in_array($kind, ['set', 'choice'], true) ? array_map(
                    fn($key, $label) => ['setting' => $name, 'key' => $key, 'name' => $label, 'selected' => in_array((string) $key, $chosen, true)],
                    array_keys(self::options($name)),
                    self::options($name),
                ) : [],
            ];
        }
        $changed = count(array_filter(array_column($fields, 'changed')));
        return [
            'key' => $module,
            'name' => get_string("configure_$module", 'local_nika'),
            'text' => get_string("configure_{$module}_desc", 'local_nika'),
            'fields' => $fields,
            'changed' => $changed ? get_string('configure_changed', 'local_nika', $changed) : '',
            'off' => self::missing($module),
        ];
    }

    /**
     * What a module still needs from the administrator before its settings have any effect.
     *
     * @param string $module
     * @return string empty when it works
     */
    private static function missing(string $module): string {
        $ready = match ($module) {
            'classroom', 'talk' => classroom::is_ready(),
            'pronunciation' => (string) get_config('local_nika', 'pronunciationurl') !== '',
            'homework' => \assignfeedback_nika\checker::is_configured(),
            default => true,
        };
        return $ready ? '' : get_string('configure_notconnected', 'local_nika');
    }
}
