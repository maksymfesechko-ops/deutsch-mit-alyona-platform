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
 * Reading a sentence of the lesson aloud: the service in server/pronunciation says which sounds to repeat.
 *
 * The recording goes to the service on the same server and is forgotten there. The result is a hint, it is not stored
 * and never becomes a mark: how well the service hears real learners has not been measured yet.
 */
class pronunciation {
    /** @var int Bytes of a recording: 15 seconds, 16 kHz, 16 bit, one channel. */
    private const MOST = 16000 * 2 * 15 + 4096;

    /** @var int The longest sentence to read. */
    private const SENTENCE = 120;

    /** @var int Hints for one reading. More would only discourage. */
    private const HINTS = 2;

    /** @var string[] The hint for a sound. */
    private const SOUNDS = [
        'ç' => 'ich', 'x' => 'ach', 'h' => 'h', 'ŋ' => 'ng', 'ʃ' => 'sch', 'ts' => 'z', 'pf' => 'pf',
        'ʏ' => 'ue', 'y' => 'ue', 'yː' => 'ue', 'œ' => 'oe', 'ø' => 'oe', 'øː' => 'oe',
        'ʁ' => 'r', 'ɾ' => 'r', 'r' => 'r', 'ɐ' => 'er', 'ə' => 'e', 'aɪ' => 'ei', 'ɔʏ' => 'eu',
    ];

    /**
     * Whether the page is open to the user. Until the owner opens it to students, only teachers and volunteers have it.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_open(int $userid): bool {
        $config = get_config('local_nika');
        if (empty($config->pronunciationurl)) {
            return false;
        }
        if (!empty($config->pronunciationopen) || material::is_preview()) {
            return true;
        }
        foreach (array_keys(enrol_get_users_courses($userid, true)) as $courseid) {
            if (has_capability('local/nika:teach', \context_course::instance($courseid), $userid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Sentences of a lesson to read aloud.
     *
     * @param int $deckid
     * @return \stdClass[]
     */
    public static function sentences(int $deckid): array {
        global $DB;
        $sentences = [];
        foreach ($DB->get_records('local_nika_word', ['deckid' => $deckid], 'id', 'id, example, exampletranslation') as $word) {
            if (trim($word->example) !== '' && \core_text::strlen($word->example) <= self::SENTENCE) {
                $sentences[trim($word->example)] ??= $word;
            }
        }
        return array_values($sentences);
    }

    /**
     * Check one reading.
     *
     * @param int $userid
     * @param int $wordid the word whose example was read
     * @param string $recording WAV
     * @return array[] words: text, status (good, fair, again, missed), start, end and hint
     */
    public static function check(int $userid, int $wordid, string $recording): array {
        global $CFG, $DB;
        $word = $DB->get_record('local_nika_word', ['id' => $wordid], 'id, deckid, example', MUST_EXIST);
        if (!self::is_open($userid) || !isset(trainer::decks($userid)[$word->deckid])) {
            throw new moodle_exception('invalidrecord', 'error');
        }
        if (strlen($recording) > self::MOST || !str_starts_with($recording, 'RIFF')) {
            throw new moodle_exception('pronunciation_error_long', 'local_nika');
        }
        require_once($CFG->libdir . '/filelib.php');
        // The service runs on this server, where Moodle otherwise forbids requests.
        $curl = new \curl(['ignoresecurity' => true]);
        $curl->setHeader(['Content-Type: audio/wav', 'X-Text: ' . rawurlencode(trim($word->example))]);
        $url = rtrim(get_config('local_nika', 'pronunciationurl'), '/') . '/check';
        $answer = json_decode($curl->post($url, $recording, ['CURLOPT_TIMEOUT' => 20, 'CURLOPT_CONNECTTIMEOUT' => 2]), true);
        if (($curl->get_info()['http_code'] ?? 0) != 200 || !isset($answer['words'])) {
            $reason = $answer['error'] ?? '';
            throw new moodle_exception('pronunciation_error_' . (in_array($reason, ['silent', 'short', 'long']) ? $reason : 'busy'), 'local_nika');
        }
        return self::explain($answer['words']);
    }

    /**
     * Turn the answer of the service into words for the learner.
     *
     * @param array[] $words
     * @return array[]
     */
    public static function explain(array $words): array {
        // Hints go to clear mistakes first, then to doubtful words.
        $of = fn($status) => array_filter($words, fn($word) => $word['status'] === $status && $word['sounds']);
        $chosen = array_slice([...$of('again'), ...$of('fair')], 0, self::HINTS);
        $result = [];
        foreach ($words as $word) {
            $status = in_array($word['status'], ['good', 'again', 'missed']) ? $word['status'] : 'fair';
            $hint = '';
            if ($status === 'missed') {
                $hint = get_string('pronunciation_hint_missed', 'local_nika');
            } else if ($word['sounds'] && in_array($word, $chosen, true)) {
                $hint = self::hint($word['sounds'][0]);
            }
            $result[] = ['text' => $word['text'], 'status' => $status, 'start' => $word['start'], 'end' => $word['end'], 'hint' => $hint];
        }
        return $result;
    }

    /**
     * How to say a sound.
     *
     * @param array $sound
     * @return string
     */
    private static function hint(array $sound): string {
        $name = match ($sound['length'] ?? null) {
            'too_short' => 'long',
            'too_long' => 'short',
            default => self::SOUNDS[$sound['expected']] ?? 'other',
        };
        return get_string("pronunciation_hint_$name", 'local_nika', $sound['expected']);
    }
}
