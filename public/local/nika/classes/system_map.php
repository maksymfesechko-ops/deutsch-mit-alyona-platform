<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The map of the school's system: processes, arrows, forks and money on one canvas.
 *
 * What is drawn and how lies in content/map, outside this repository: map.json with the blocks, map.js and map.css with the page.
 * Here the blocks get what the running school knows: what is switched on, how the modules are set, what waits for somebody.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class system_map {
    /** @var string[] Files the page may ask for, with their types. */
    public const FILES = [
        'shema.js' => 'text/javascript', 'zoom.js' => 'text/javascript', 'map.js' => 'text/javascript', 'map.css' => 'text/css',
        'video.mp4' => 'video/mp4', 'video.jpg' => 'image/jpeg', 'video.vtt' => 'text/vtt',
    ];

    /** @var string[] Capabilities the pages of the school ask for. Empty for pages that are open to everybody on the staff. */
    private const PAGES = [
        'home' => '', 'today' => '', 'diagnose' => '', 'teacher' => '', 'launch' => '',
        'schedule' => 'teach', 'availability' => 'teach', 'materials' => 'teach', 'classroom' => 'teach', 'students' => 'teach', 'journal' => 'teach',
        'pronunciation' => 'teach',
        'requests' => 'managerequests', 'money' => 'managemoney',
        'plan' => 'manageschool', 'economy' => 'manageschool', 'products' => 'manageschool', 'control' => 'manageschool', 'gates' => 'manageschool',
    ];

    /**
     * Folder with the map.
     *
     * @return string
     */
    private static function folder(): string {
        global $CFG;
        return PHPUNIT_TEST ? __DIR__ . '/../tests/fixtures/map' : "$CFG->root/content/map";
    }

    /**
     * Whether this school has a map.
     *
     * @return bool
     */
    public static function is_installed(): bool {
        return is_readable(self::folder() . '/map.json');
    }

    /**
     * Full path of a file of the map.
     *
     * @param string $name
     * @return string|null null when there is no such file
     */
    public static function path(string $name): ?string {
        $path = self::folder() . "/$name";
        return isset(self::FILES[$name]) && is_file($path) ? $path : null;
    }

    /**
     * Address of a file of the map.
     *
     * @param string $name
     * @return string empty when there is no such file
     */
    public static function url(string $name): string {
        $path = self::path($name);
        return $path ? (new \core\url('/local/nika/map_file.php', ['f' => $name, 'v' => filemtime($path)]))->out(false) : '';
    }

    /**
     * Whether this person may see the map: the owner and the responsible teacher, no student and no visitor.
     *
     * @return bool
     */
    public static function may_see(): bool {
        return isloggedin() && !isguestuser() && setting::editable();
    }

    /**
     * Refuse everybody else.
     */
    public static function require_see(): void {
        if (!self::may_see()) {
            throw new \core\exception\moodle_exception('nopermissions', 'error', '', get_string('map', 'local_nika'));
        }
    }

    /**
     * The map with the state of the school right now. There are only numbers in it, no names of people.
     *
     * @return array
     */
    public static function export(): array {
        $map = json_decode(file_get_contents(self::folder() . '/map.json'), true, 32, JSON_THROW_ON_ERROR);
        foreach ($map['blocks'] as &$block) {
            // What is written and only waits to be switched on or connected is neither working nor in development.
            foreach ($block['needs'] ?? [] as $need => $reason) {
                if ($block['state'] === 'work' && !self::has($need)) {
                    $block['state'] = 'off';
                    $block['why'] = $reason;
                }
            }
            $block['pages'] = array_values(array_filter(array_map(self::page(...), $block['pages'])));
            unset($block['needs']);
        }
        unset($block);
        foreach ($map['nodes'] as &$node) {
            if (isset($node['count'])) {
                [$what, $label] = $node['count'];
                $number = self::count($what);
                $node['count'] = $number ? "$label: $number" : '';
            }
        }
        unset($node);
        $modules = [];
        foreach (array_unique(array_merge(...array_column($map['blocks'], 'modules'))) as $module) {
            $modules[$module] = [
                'name' => get_string("configure_$module", 'local_nika'),
                'url' => setting::may_edit($module) ? (new \core\url('/local/nika/configure.php', ['module' => $module]))->out(false) : '',
                'settings' => array_map(fn($name) => [
                    'key' => $name,
                    'name' => get_string("set_$name", 'local_nika'),
                    'value' => shorten_text(setting::say($name, (string) setting::get($name)), 60),
                ], array_keys(setting::MODULES[$module])),
            ];
        }
        return ['modules' => $modules, 'test' => ledger::is_test()] + $map;
    }

    /**
     * Link to a page of the school.
     *
     * @param string $name
     * @return array|null null when this person may not open it
     */
    private static function page(string $name): ?array {
        if (!self::may_open($name)) {
            return null;
        }
        $url = match ($name) {
            'home' => new \core\url('/', ['redirect' => 0]),
            'today' => new \core\url('/my/'),
            'diagnose' => site::url('diagnose'),
            default => new \core\url("/local/nika/$name.php"),
        };
        return ['name' => get_string($name === 'home' ? 'map_home' : $name, 'local_nika'), 'url' => $url->out(false)];
    }

    /**
     * Whether this person may open a page.
     *
     * @param string $name
     * @return bool
     */
    private static function may_open(string $name): bool {
        $capability = self::PAGES[$name] ?? throw new \coding_exception("Unknown page $name");
        if ($capability === '') {
            return $name !== 'launch' || has_capability('local/nika:manageschool', \context_system::instance());
        }
        if ($capability !== 'teach') {
            return has_capability("local/nika:$capability", \context_system::instance());
        }
        $courseid = classroom::my_course();
        return $courseid && has_capability('local/nika:teach', \context_course::instance($courseid));
    }

    /**
     * Whether the school has what a block needs to work.
     *
     * @param string $need
     * @return bool
     */
    private static function has(string $need): bool {
        global $CFG;
        return match ($need) {
            'open' => site::is_open(),
            'mail' => !empty($CFG->smtphosts) && empty($CFG->noemailever),
            'video' => classroom::is_ready(),
            'pay' => setting::get('pay_text') !== '',
            'homework' => \assignfeedback_nika\checker::is_configured(),
            'cards' => (bool) setting::get('cards_on'),
            'pronunciation' => (setting::get('pronunciationopen') || material::is_preview()) && (string) get_config('local_nika', 'pronunciationurl') !== '',
            'talk' => talk::is_open(),
            'renewal' => (bool) setting::get('renewalopen'),
            'price' => offer::is_approved(),
            default => throw new \coding_exception("Unknown need $need"),
        };
    }

    /**
     * How much waits at a block.
     *
     * @param string $what
     * @return int
     */
    private static function count(string $what): int {
        global $DB;
        $test = (int) ledger::is_test();
        return match ($what) {
            'requests' => $DB->count_records('local_nika_request', ['status' => 'new', 'test' => $test]),
            'demos' => $DB->count_records('local_nika_demo', ['status' => 'planned', 'test' => $test]),
            'waiting' => $DB->count_records('local_nika_order', ['status' => 'waiting', 'test' => $test]),
            'debts' => count(array_filter(
                $DB->get_records_select('local_nika_order', "status IN ('accepted', 'finished') AND test = ?", [$test]),
                fn($order) => orders::summary($order)['debt'] > 0,
            )),
            'refunds' => $DB->count_records('local_nika_refund', ['status' => 'requested']),
            'lessons' => $DB->count_records_select('local_nika_lesson', "status = 'planned' AND timestart > ?", [time()]),
            'records' => $DB->count_records_select(
                'local_nika_lesson',
                "status = 'planned' AND timestart < ?",
                [time() - setting::get('today_recordhours') * HOURSECS],
            ),
            'drafts' => $DB->count_records_select('local_nika_material', "status NOT IN ('approved', 'published')"),
            'homework' => $DB->count_records_sql(
                "SELECT COUNT(*)
                   FROM {assign_submission} s
                   JOIN {assign} a ON a.id = s.assignment
                   JOIN {user} u ON u.id = s.userid AND u.deleted = 0
              LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid AND g.attemptnumber = s.attemptnumber
                  WHERE s.latest = 1 AND s.status = 'submitted' AND (g.id IS NULL OR g.grader <= 0 OR g.timemodified < s.timemodified)",
            ),
            'decide' => count(renewal::waiting()['decide']),
            'renew' => count(renewal::waiting()['order']),
            'reports' => $DB->count_records_select('local_nika_order', "status = 'finished' AND report = 0 AND userid > 0 AND test = ?", [$test]),
            default => throw new \coding_exception("Unknown number $what"),
        };
    }
}
