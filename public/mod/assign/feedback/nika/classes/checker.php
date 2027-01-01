<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace assignfeedback_nika;

/**
 * Finds possible mistakes in a German text with LanguageTool on the school's own server.
 *
 * @package    assignfeedback_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class checker {
    /** Longer texts are checked only up to here, in UTF-16 units. C1 homework has about 2500. */
    private const LENGTH = 12000;

    /** What kind of mistake a rule of LanguageTool finds. The first match counts. */
    private const RULES = [
        '/^NIKA_V2_NACH/' => 'orderafter',
        '/^NIKA_V2_/' => 'order',
        '/^NIKA_NEBENSATZ_|^SUBJ_VERBLETZT|^SATZSTELLUNG_KON/' => 'clause',
        '/^NIKA_(PARTIZIP|INFINITIV)_/' => 'bracket',
        '/^NIKA_NICHT_/' => 'nicht',
        '/^NIKA_DATIV_/' => 'dative',
        '/^NIKA_PERFEKT_|^HILFSVERB_HABEN_SEIN/' => 'sein',
        '/^DE_SIMPLE_REPLACE_/' => 'participle',
        '/^DE_VERBAGREEMENT|^SUBJECT_VERB_AGREEMENT/' => 'verb',
        '/AGREEMENT/' => 'agreement',
        '/^GERMAN_SPELLER/' => 'spelling',
    ];

    /** The same by category. Categories that are not here speak about style and typography: no help for a learner. */
    private const CATEGORIES = [
        'CASING' => 'capital', 'COMPOUNDING' => 'compound', 'PUNCTUATION' => 'comma', 'HILFESTELLUNG_KOMMASETZUNG' => 'comma',
        'TYPOS' => 'other', 'GRAMMAR' => 'other', 'CONFUSED_WORDS' => 'other',
        'NIKA_WORTSTELLUNG' => 'other', 'NIKA_GRAMMATIK' => 'other', 'MISC' => 'other',
    ];

    /**
     * Whether the school has a checker.
     *
     * @return bool
     */
    public static function is_configured(): bool {
        return (string) get_config('assignfeedback_nika', 'url') !== '';
    }

    /**
     * Possible mistakes in what a student has written.
     *
     * @param string $html
     * @return hint[]|null null when the checker does not answer
     */
    public static function check(string $html): ?array {
        global $CFG;
        $text = self::plain($html);
        if (!preg_match('/[a-zäöüß]{2}/iu', $text)) {
            return [];
        }
        $cache = \cache::make('assignfeedback_nika', 'hints');
        $key = sha1(get_config('assignfeedback_nika', 'version') . $text);
        if (($saved = $cache->get($key)) !== false) {
            return self::wanted(hint::decode($saved));
        }
        require_once($CFG->libdir . '/filelib.php');
        // The address is set by the administrator and is normally this same machine, which Moodle would refuse.
        $curl = new \curl(['ignoresecurity' => true, 'proxy' => false]);
        $answer = $curl->post(
            rtrim(get_config('assignfeedback_nika', 'url'), '/') . '/v2/check',
            http_build_query(['language' => 'de-DE', 'text' => $text], '', '&'),
            ['CURLOPT_TIMEOUT' => 10, 'CURLOPT_CONNECTTIMEOUT' => 2],
        );
        $answer = $curl->get_errno() ? null : json_decode((string) $answer, true);
        if (!is_array($answer['matches'] ?? null)) {
            return null;
        }
        $hints = self::hints($text, $answer['matches']);
        $cache->set($key, hint::encode($hints));
        return self::wanted($hints);
    }

    /**
     * The hints the school wants to see, by the settings of the module.
     *
     * @param hint[] $hints
     * @return hint[]
     */
    private static function wanted(array $hints): array {
        $kinds = \local_nika\setting::list('homework_kinds');
        return array_slice(array_filter($hints, fn($hint) => in_array($hint->kind, $kinds, true)), 0, \local_nika\setting::get('homework_most'), true);
    }

    /**
     * Text without markup. Paragraphs stay apart, otherwise two sentences become one.
     *
     * @param string $html
     * @return string
     */
    public static function plain(string $html): string {
        $text = preg_replace('/\s+/u', ' ', $html);
        $text = preg_replace('~<(br|/p|/div|/li|/h\d|/tr|/td)\b[^>]*>~i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace(['/[^\S\n]+/u', '/ ?\n\s*/u'], [' ', "\n\n"], $text));
        return self::cut($text, 0, self::LENGTH);
    }

    /**
     * Turns the answer of LanguageTool into hints.
     *
     * @param string $text
     * @param array $matches
     * @return hint[] by key, in the order of the text
     */
    public static function hints(string $text, array $matches): array {
        $found = [];
        foreach ($matches as $match) {
            $kind = self::kind($match['rule']['id'], $match['rule']['category']['id']);
            $start = $match['offset'];
            $end = $start + $match['length'];
            $wrong = self::cut($text, $start, $match['length']);
            if (!$kind || trim($wrong) === '' || preg_match('/\p{Cyrillic}/u', $wrong)) {
                continue;
            }
            $before = self::cut($text, 0, $start);
            if ($kind === 'spelling' && self::is_name($before, $wrong)) {
                continue;
            }
            $after = preg_match('/^.*?(?:[.!?](?=\s|$)|(?=\n)|$)/su', self::cut($text, $end), $rest) ? $rest[0] : '';
            $right = self::correction($kind, $wrong, $after, array_column($match['replacements'] ?? [], 'value'));
            if ($kind === 'spelling' && $right !== $wrong && mb_strtolower($right) === mb_strtolower($wrong)) {
                $kind = 'capital';
            }
            $before = preg_replace('/^.*(?:\n|[.!?]\s+)(?=\S|$)/su', '', $before);
            $hint = new hint($kind, $before, $wrong, $after, $right, $kind === 'other' ? $match['message'] : '');
            // Two rules often see the same words. The more exact kind stays.
            foreach ($found as $i => [$from, $to, $other]) {
                if ($start < $to && $end > $from) {
                    if (array_search($kind, hint::KINDS) >= array_search($other->kind, hint::KINDS)) {
                        continue 2;
                    }
                    unset($found[$i]);
                }
            }
            $found[] = [$start, $end, $hint];
        }
        usort($found, fn($a, $b) => $a[0] <=> $b[0]);
        $hints = [];
        foreach ($found as [, , $hint]) {
            $hints[$hint->key()] = $hint;
        }
        return $hints;
    }

    /**
     * Kind of a mistake.
     *
     * @param string $rule
     * @param string $category
     * @return string|null null when a learner has no use for it
     */
    private static function kind(string $rule, string $category): ?string {
        foreach (self::RULES as $pattern => $kind) {
            if (preg_match($pattern, $rule)) {
                return $kind;
            }
        }
        return self::CATEGORIES[$category] ?? null;
    }

    /**
     * The most probable correction.
     *
     * @param string $kind
     * @param string $wrong
     * @param string $after the rest of the sentence
     * @param string[] $offers
     * @return string empty when there is none
     */
    private static function correction(string $kind, string $wrong, string $after, array $offers): string {
        if (($kind === 'order' || $kind === 'orderafter') && preg_match('/^(\S+) (\S+)$/u', $wrong, $words)) {
            return "$words[2] $words[1]";
        }
        if (($kind === 'clause' || $kind === 'bracket') && preg_match('/^((?:\S+ )?)(\S+)$/u', $wrong, $words)) {
            // "ich bin" before "krank." is "ich krank bin". With "und" nobody can tell where the clause ends.
            $rest = preg_match('/^ ([^,;:.!?]+)/u', $after, $part) ? trim($part[1]) : '';
            return $rest === '' || preg_match('/\b(und|oder|aber)\b/u', $rest) ? '' : "$words[1]$rest $words[2]";
        }
        $offers = array_slice($offers, 0, 8);
        if ($kind === 'spelling') {
            // "Kaffe" is "Kaffee", not "Waffe": learners rarely miss the first letter.
            $first = fn($word) => mb_strtolower(mb_substr($word, 0, 1));
            $same = array_filter($offers, fn($offer) => $first($offer) === $first($wrong));
            $offers = array_merge($same, $offers);
        }
        if ($kind === 'verb' && preg_match('/^(er|sie|es|man)\s/iu', $wrong, $subject)) {
            // "Er geht", not the rare "er gehe".
            $same = array_filter($offers, fn($offer) => preg_match("/^$subject[1]\\s.*t$/iu", $offer));
            $offers = array_merge($same, $offers);
        }
        return $offers[0] ?? '';
    }

    /**
     * Whether an unknown word is the name somebody introduces: "Ich heiße Olena Kovalenko".
     *
     * @param string $before text before the word
     * @param string $word
     * @return bool
     */
    private static function is_name(string $before, string $word): bool {
        return preg_match('/^\p{Lu}/u', $word)
            && preg_match('/\b(hei(ß|ss)(e|t|en)|[Nn]ame ist|Herrn?|Frau|Liebe[r]?|Hallo,?)(\s+\p{Lu}[\p{L}-]*)?\s+$/u', $before);
    }

    /**
     * Part of a text. LanguageTool counts in UTF-16, where an emoji takes two places.
     *
     * @param string $text
     * @param int $start
     * @param int|null $length
     * @return string
     */
    private static function cut(string $text, int $start, ?int $length = null): string {
        $wide = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
        return mb_convert_encoding(substr($wide, $start * 2, $length === null ? null : $length * 2), 'UTF-8', 'UTF-16LE');
    }
}
