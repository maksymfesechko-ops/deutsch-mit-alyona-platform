<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Public website pages.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use core\url;

/**
 * Pages of the public website.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site {
    /** @var string[] Pages shown in the main menu, in order. */
    public const MENU = ['goals', 'courses', 'program', 'method', 'about', 'prices'];

    /** @var string[] Pages that help a visitor. */
    public const SUPPORT = ['faq', 'contacts'];

    /** @var string[] Legal drafts, written in German only. */
    public const LEGAL = ['impressum', 'datenschutz'];

    /** @var string[] Languages of the website, under their own names. Each has its texts in site/ and its strings in lang/. */
    public const LANGUAGES = [
        'ru' => 'Русский', 'uk' => 'Українська', 'de' => 'Deutsch', 'en' => 'English',
        'pl' => 'Polski', 'tr' => 'Türkçe', 'ar' => 'العربية', 'ro' => 'Română',
    ];

    /** @var string[] Photographs of the goals. */
    private const GOALS = ['talk' => 'tisch', 'work' => 'werkstatt', 'exam' => 'heft', 'life' => 'arzt', 'school' => 'schule', 'study' => 'papiere', 'career' => 'telefon'];

    /** @var array[] Texts read so far. */
    private static array $texts = [];

    /**
     * Whether the school has opened the website. Until then it says that it is a prototype and asks search engines to stay away.
     *
     * @return bool
     */
    public static function is_open(): bool {
        return (bool) get_config('local_nika', 'open');
    }

    /**
     * Address of a page. Besides website pages, "home", "login", "trial" and "diagnose" are known.
     *
     * @param string $name
     * @return url
     */
    public static function url(string $name): url {
        return match ($name) {
            'home' => new url('/', ['redirect' => 0]),
            'login' => new url('/my/courses.php'),
            'trial' => new url('/local/nika/trial.php'),
            'diagnose' => new url('/local/nika/diagnose.php'),
            default => new url('/local/nika/page.php', ['p' => $name]),
        };
    }

    /**
     * The languages a visitor can choose: those installed in Moodle and named in its setting langlist.
     *
     * @return string[] names by code
     */
    public static function languages(): array {
        return array_intersect_key(self::LANGUAGES, get_string_manager()->get_list_of_translations());
    }

    /**
     * The language the website is shown in.
     *
     * @return string
     */
    public static function language(): string {
        $language = substr(current_language(), 0, 2);
        return isset(self::LANGUAGES[$language]) ? $language : 'en';
    }

    /**
     * A section of the texts in the visitor's language, with the facts filled in.
     *
     * @param string $section
     * @return array|null null if there is no such section
     */
    public static function texts(string $section): ?array {
        global $CFG;
        $language = self::language();
        if (!isset(self::$texts[$language])) {
            $texts = require("$CFG->dirroot/local/nika/site/$language.php");
            $texts += require("$CFG->dirroot/local/nika/site/legal.php");
            $facts = require("$CFG->dirroot/local/nika/site/facts.php");
            $facts += offer::facts($texts['ui']);
            $replace = array_combine(array_map(fn($key) => '{' . $key . '}', array_keys($facts)), $facts);
            array_walk_recursive($texts, function (&$value) use ($replace) {
                $value = is_string($value) ? strtr($value, $replace) : $value;
            });
            self::$texts[$language] = $texts;
        }
        return self::$texts[$language][$section] ?? null;
    }

    /**
     * What a page is called and how it describes itself to search engines and messengers.
     *
     * @param string $name
     * @return string[] title and description
     */
    public static function about_page(string $name): array {
        $home = self::texts('home');
        if ($name === 'home') {
            return ['title' => $home['title'] . ' | Deutsch mit Alyona', 'description' => $home['description']];
        }
        $page = self::texts($name);
        $first = $page[0] ?? $page;
        return ['title' => $first['title'] . ' | Deutsch mit Alyona', 'description' => $first['text'] ?? $home['description']];
    }

    /**
     * Teachers for a page, in one of three looks: the brand alone, one teacher, or several of them.
     *
     * @return array
     */
    public static function teachers(): array {
        $people = teacher::visible();
        return ['people' => $people, 'one' => count($people) === 1 ? $people[0] : null, 'brand' => !$people, 'several' => count($people) > 1];
    }

    /**
     * The card of the course on offer.
     *
     * @param bool $short leave out what the first screen of the home page has just said
     * @return array
     */
    public static function offer(bool $short = false): array {
        $ui = self::texts('ui');
        $offer = self::texts('offer');
        return [
            'title' => $offer['title'],
            'text' => $offer['text'],
            'status' => $ui[self::is_open() ? 'status_open' : 'status_testing'],
            'facts' => self::named(array_slice($offer['facts'], $short ? 3 : 0), ['name', 'value']),
            'link' => ['url' => self::url('courses')->out(false), 'text' => $offer['link']],
        ];
    }

    /**
     * Template data for the home page.
     *
     * @return array
     */
    public static function home(): array {
        global $CFG;
        $home = self::texts('home');
        $turns = array_map(fn($turn) => array_filter([
            'says' => $turn[0],
            'hint' => $turn[1] ?? '',
            'answers' => array_map(
                fn($answer) => array_filter(['text' => [$answer[0], $answer[1]], 'why' => $answer[2] ?? '']),
                $turn[2] ?? [],
            ),
        ]), $home['talk']['turns']);
        $talk = ['turns' => $turns, 'done' => $home['talk']['done'], 'again' => $home['talk']['again']];
        $tabs = [];
        foreach ($home['tour']['tabs'] as $id => [$name, $text, $alt]) {
            $tabs[] = [
                'id' => $id,
                'name' => $name,
                'text' => $text,
                'alt' => $alt,
                'image' => $id === 'nuts' ? null : "$CFG->wwwroot/theme/nika/site/img/$id",
                'nuts' => $id !== 'nuts' ? null : [
                    'words' => self::named($home['tour']['words'], ['prompt', 'article', 'word']),
                    'hint' => $home['tour']['hint'],
                    'done' => $home['tour']['done'],
                    'again' => $home['tour']['again'],
                ],
            ];
        }
        $questions = self::texts('faqs');
        return [
            'hero' => $home['hero'],
            'film' => ['stops' => array_map(
                fn($stop) => $stop + ['photo' => ['kaffee' => 'cafe', 'wohnung' => 'balkon', 'bahn' => 'bahnhof'][$stop['id']]],
                self::named($home['film']['stops'], ['id', 'name', 'german', 'text']),
            )] + $home['film'],
            'talk' => [
                ...$home['talk'],
                'first' => [['german' => $turns[0]['says'][0], 'text' => $turns[0]['says'][1]]],
                'json' => json_encode($talk, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR),
            ],
            'teacher' => $home['teacher'],
            'teachers' => self::teachers(),
            'offer' => self::offer(true),
            'goals' => self::goals(),
            'say' => ['items' => self::named($home['say']['items'], ['name', 'german', 'text'])] + $home['say'],
            'tour' => ['title' => $home['tour']['title'], 'text' => $home['tour']['text'], 'tabs' => $tabs],
            'lesson' => $home['lesson'] + ['steps' => self::named(self::texts('walk'), ['name', 'text', 'german'])],
            'route' => $home['route'] + ['items' => self::route()],
            'faq' => $home['faq'] + ['items' => array_map(
                fn($pick) => array_combine(['question', 'answer'], $questions[$pick[0]][1][$pick[1]]),
                $home['faq']['pick'],
            )],
        ];
    }

    /**
     * Template data for a page made of blocks.
     *
     * @param string $name
     * @return array|null null if there is no such page
     */
    public static function page(string $name): ?array {
        global $CFG;
        $known = [...self::MENU, ...self::SUPPORT, ...self::LEGAL, 'saturday'];
        if (!in_array($name, $known, true)) {
            return null;
        }
        $legal = in_array($name, self::LEGAL, true);
        return [
            'blocks' => array_map(self::block(...), self::texts($name)),
            'base' => "$CFG->wwwroot/theme/nika/site",
            'programurl' => self::url('program')->out(false),
            'scene' => ['courses' => 'freundinnen', 'program' => 'u3', 'method' => 'heft', 'prices' => 'alster', 'faq' => 'tee'][$name] ?? null,
            'film' => self::texts('home')['film'],
            'phrases' => self::named(self::texts('home')['film']['stops'], ['id', 'name', 'german', 'text']),
            'speaks' => self::texts('home')['teacher']['speaks'],
            'more' => self::texts('home')['teacher']['more'],
            'showfinal' => !$legal,
            ...self::call(),
        ];
    }

    /**
     * The invitation to a demonstration, and to the diagnostic before it. While the website is closed it leads to the test form and says so.
     *
     * @return array
     */
    public static function call(): array {
        $ui = self::texts('ui');
        $state = self::is_open() ? 'open' : 'closed';
        return [
            'trialurl' => self::url('trial')->out(false),
            'diagnoseurl' => service::is_ready() ? self::url('diagnose')->out(false) : '',
            'diagnose' => self::texts('menu')['diagnose'],
            'cta' => $ui["cta_$state"],
            'ctanote' => $ui["note_$state"],
            'face' => teacher::face(),
            'final' => array_combine(['title', 'text'], $ui["final_$state"]),
        ];
    }

    /**
     * Why people learn German, and what the school has for each goal. Only the first course can be checked and booked.
     *
     * @return array title, link and items
     */
    public static function goals(): array {
        [$head, $goals] = self::texts('goals');
        $ready = service::is_ready();
        $keys = ['id', 'name', 'promise', 'who', 'learn', 'inside', 'level', 'note'];
        return [
            'title' => $head['title'],
            'text' => $goals['text'],
            'link' => $goals['link'],
            'goalsurl' => self::url('goals')->out(false),
            'items' => array_map(fn($goal) => $goal + [
                'photo' => self::GOALS[$goal['id']] ?? 'heft',
                'now' => $goal['id'] === 'talk',
                'status' => $goals[$goal['id'] === 'talk' ? 'first' : 'soon'],
                'rows' => array_values(array_filter(array_map(
                    fn($label, $key) => ['label' => $label, 'text' => $goal[$key]],
                    $goals['labels'],
                    ['who', 'learn', 'inside', 'level', 'note'],
                ), fn($row) => $row['text'] !== '')),
                'button' => $goal['id'] !== 'talk' ? $goals['topics'] : ($ready ? $goals['check'] : self::texts('menu')['courses']),
                'buttonurl' => self::url($goal['id'] !== 'talk' ? 'program' : ($ready ? 'diagnose' : 'courses'))->out(false),
            ], self::named($goals['items'], $keys)),
        ];
    }

    /**
     * Turn a block from a text file into template data.
     *
     * @param array $block
     * @return array
     */
    private static function block(array $block): array {
        $ui = self::texts('ui');
        switch ($block['type']) {
            case 'head':
                $block['status'] = empty($block['status']) ? null : $ui[self::is_open() ? 'status_open' : 'status_testing'];
                break;
            case 'offer':
                $block['offer'] = ['link' => null] + self::offer();
                $block['columns'] = self::columns($block['columns']);
                break;
            case 'columns':
                $block['columns'] = self::columns($block['columns']);
                break;
            case 'lessons':
                $block['items'] = self::named(self::texts('lessons'), ['name', 'text', 'german', 'translation']);
                break;
            case 'goals':
                $block = self::goals() + $block;
                break;
            case 'route':
                $block['items'] = self::route();
                break;
            case 'walk':
                $block['items'] = self::named(self::texts('walk'), ['name', 'text', 'german']);
                break;
            case 'steps':
            case 'ideas':
                $block['items'] = self::named($block['items'], ['name', 'text']);
                break;
            case 'faq':
                $block['groups'] = array_map(fn($group) => [
                    'name' => $group[0],
                    'items' => self::named($group[1], ['question', 'answer']),
                ], self::texts('faqs'));
                break;
            case 'teacher':
                $block['teachers'] = self::teachers();
                break;
            case 'contacts':
                $block['items'] = self::named($block['items'], ['name', 'text', 'url']);
                break;
        }
        return ['is' . $block['type'] => true, 'tone' => '', ...$block];
    }

    /**
     * Stages from the first course to C1.
     *
     * @return array[]
     */
    private static function route(): array {
        return self::named(self::texts('route'), ['name', 'status', 'text', 'nut', 'now']);
    }

    /**
     * Two lists side by side: what belongs and what does not.
     *
     * @param array[] $columns
     * @return array[]
     */
    private static function columns(array $columns): array {
        return array_map(fn($column, $i) => ['name' => $column[0], 'items' => $column[1], 'no' => $i > 0], $columns, array_keys($columns));
    }

    /**
     * Give names to the values of short rows.
     *
     * @param array[] $rows
     * @param string[] $keys
     * @return array[]
     */
    private static function named(array $rows, array $keys): array {
        return array_map(fn($row) => array_combine($keys, $row), $rows);
    }
}
