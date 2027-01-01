<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Theme functions.
 *
 * @package    theme_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Main SCSS: the Boost default preset.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nika_get_main_scss_content($theme): string {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
}

/**
 * Brand variables, loaded before Bootstrap.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nika_get_pre_scss($theme): string {
    // The colours and the font of the website, as SCSS variables.
    preg_match_all('/^\s*--(nk-[a-z-]+):\s*(#[0-9a-f]{6}|".*);/m', file_get_contents(__DIR__ . '/site/tokens.css'), $tokens, PREG_SET_ORDER);
    $variables = array_map(fn($token) => "\${$token[1]}: {$token[2]};", $tokens);
    return implode("\n", $variables) . "\n" . file_get_contents(__DIR__ . '/scss/pre.scss');
}

/**
 * Brand styles, loaded last.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nika_get_extra_scss($theme): string {
    return file_get_contents(__DIR__ . '/scss/post.scss') . file_get_contents(__DIR__ . '/scss/desk.scss');
}

/**
 * What the header, the footer and the head of a public website page need.
 *
 * @return array
 */
function theme_nika_site_context(): array {
    global $CFG, $OUTPUT, $PAGE;
    $site = \local_nika\site::class;
    $ui = $site::texts('ui');
    $names = $site::texts('menu');
    $trial = $PAGE->url->compare($site::url('trial'), URL_MATCH_BASE);
    $current = $PAGE->pagelayout === 'frontpage' ? 'home' : ($trial ? 'trial' : (string) $PAGE->url->get_param('p'));
    $legal = ['impressum' => 'Impressum', 'datenschutz' => 'Datenschutz'];
    $links = fn(array $pages): array => array_map(fn($page) => [
        'url' => $site::url($page)->out(false),
        'name' => $names[$page] ?? $legal[$page],
        'active' => $page === $current,
    ], $pages);
    $inlanguage = function (string $code) use ($site, $current): string {
        $url = new core\url($site::url($current));
        $url->param('lang', $code);
        return $url->out(false);
    };
    $languages = array_map(fn($code, $name) => [
        'code' => $code,
        'name' => $name,
        'url' => $inlanguage($code),
        'active' => $code === $site::language(),
    ], array_keys($site::languages()), $site::languages());
    $loggedin = isloggedin() && !isguestuser();
    return [
        ...$site::about_page($current),
        ...$site::call(),
        'doctype' => $OUTPUT->doctype(),
        'htmlattributes' => $OUTPUT->htmlattributes(),
        'base' => "$CFG->wwwroot/theme/nika/site",
        'version' => get_config('theme_nika', 'version'),
        'favicon' => $OUTPUT->image_url('favicon', 'theme')->out(false),
        'cyrillic' => in_array($site::language(), ['ru', 'uk'], true),
        'canonical' => $inlanguage($site::language()),
        'ui' => $ui,
        'open' => $site::is_open(),
        'languages' => $languages,
        'language' => ['short' => $ui['short'], 'name' => $site::LANGUAGES[$site::language()]],
        'homeurl' => $site::url('home')->out(false),
        'accounturl' => (new core\url($loggedin ? '/my/courses.php' : '/login/index.php'))->out(false),
        'account' => $ui[$loggedin ? 'cabinet' : 'login'],
        'menu' => $links($site::MENU),
        'more' => $links($site::SUPPORT),
        'learn' => $links($site::MENU),
        'support' => $links($site::SUPPORT),
        'legal' => $links($site::LEGAL),
        'pageurl' => array_combine($pages = [...$site::MENU, ...$site::SUPPORT], array_map(fn($page) => $site::url($page)->out(false), $pages)),
        ...require("$CFG->dirroot/local/nika/site/facts.php"),
    ];
}
