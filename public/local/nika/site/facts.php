<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Facts that are the same on every page. Names and contacts of the real school stay out of the code:
 * they come from content/school.json, which lies outside the public folder.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$file = $CFG->root . '/content/school.json';
$facts = (is_readable($file) ? json_decode(file_get_contents($file), true) : []) + [
    'teacher' => ['ru' => 'Алёна', 'uk' => 'Альона', 'de' => 'Alyona', 'en' => 'Alyona'],
    'cofounder' => ['ru' => 'Максим', 'uk' => 'Максим', 'de' => 'Maksym', 'en' => 'Maksym'],
    'phone' => '+49 000 000000',
    'email' => 'schule@example.com',
    'legalname' => '[Vor- und Nachname]',
    'address' => '[Straße, Postleitzahl]',
];
foreach (['phone', 'email'] as $name) {
    $facts[$name] = local_nika\setting::get("site_$name") ?: $facts[$name];
}
$language = local_nika\site::language();
$facts = array_map(fn($fact) => is_array($fact) ? ($fact[$language] ?? $fact['en']) : $fact, $facts);
$facts['phonelink'] = 'https://wa.me/' . preg_replace('/\D/', '', $facts['phone']);
return $facts;
