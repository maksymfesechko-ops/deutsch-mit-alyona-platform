<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every language of the website is complete: the same texts, the same gaps to fill in, nothing left in another language.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(site::class)]
final class languages_test extends \advanced_testcase {
    /**
     * The languages.
     *
     * @return array[]
     */
    public static function languages(): array {
        return array_combine(array_keys(site::LANGUAGES), array_map(fn($language) => [$language], array_keys(site::LANGUAGES)));
    }

    /**
     * The website texts of a language, as one flat list.
     *
     * @param string $language
     * @return string[] by path
     */
    private static function texts(string $language): array {
        $flat = [];
        $walk = function (array $texts, string $path) use (&$walk, &$flat): void {
            foreach ($texts as $key => $text) {
                is_array($text) ? $walk($text, "$path/$key") : $flat["$path/$key"] = (string) $text;
            }
        };
        $walk(require(__DIR__ . "/../site/$language.php"), '');
        return $flat;
    }

    /**
     * The strings of a plugin in a language, without the fallback to English.
     *
     * @param string $language
     * @return string[]
     */
    private static function strings(string $language): array {
        $string = [];
        require(__DIR__ . "/../lang/$language/local_nika.php");
        return $string;
    }

    /**
     * What a text leaves open: {trial}, {$a->name}.
     *
     * @param string $text
     * @return string[]
     */
    private static function gaps(string $text): array {
        preg_match_all('/\{[^{}]*\}/', $text, $found);
        $gaps = array_unique($found[0]);
        sort($gaps);
        return $gaps;
    }

    /**
     * The website has the same texts in every language.
     *
     * @param string $language
     */
    #[DataProvider('languages')]
    public function test_website_is_complete(string $language): void {
        $english = self::texts('en');
        $german = self::texts('de');
        $texts = self::texts($language);
        $this->assertSame(array_keys($english), array_keys($texts));
        $cyrillic = in_array($language, ['ru', 'uk'], true);
        foreach ($texts as $path => $text) {
            if ($language !== 'de') {
                // A German example needs no translation on the German website.
                $this->assertSame($english[$path] === '', $text === '', "$language$path");
            }
            if (!$cyrillic) {
                $this->assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', $text, "$language$path");
            }
            if ($language !== 'en' && $english[$path] !== $german[$path] && str_word_count($english[$path]) > 5) {
                $this->assertNotSame($english[$path], $text, "$language$path");
            }
        }
    }

    /**
     * Strings of the student area exist under the same names and with the same gaps as in English.
     *
     * @param string $language
     */
    #[DataProvider('languages')]
    public function test_strings_fit(string $language): void {
        $english = self::strings('en');
        $strings = self::strings($language);
        $this->assertSame([], array_diff_key($strings, $english));
        foreach ($strings as $name => $text) {
            $this->assertSame(self::gaps($english[$name]), self::gaps($text), "$language $name");
        }
        foreach (['today', 'classroom', 'progress', 'trainer', 'schedule', 'diagnose_submit', 'message_first'] as $name) {
            $this->assertArrayHasKey($name, $strings);
        }
    }

    /**
     * A language is offered only while it is named in the settings of Moodle, and the level check has its texts.
     */
    public function test_choice(): void {
        $this->resetAfterTest();
        $this->assertSame(['en' => 'English'], site::languages());
        $texts = ['ru' => 'Не знаю', 'uk' => 'Не знаю', 'de' => 'Ich weiß es nicht', 'en' => 'I don’t know'];
        $this->assertSame('Не знаю', service::text($texts, 'uk'));
        $this->assertSame('Nie wiem', service::text($texts, 'pl'));
        $this->assertSame('I don’t know', service::text($texts, 'fa'));
        $this->assertSame('Подсказка', service::text(['ru' => 'Подсказка', 'uk' => 'Підказка'], 'pl'));
    }
}
