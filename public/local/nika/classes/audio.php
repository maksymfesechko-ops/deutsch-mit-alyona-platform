<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The sound of the lessons: dialogues and listening texts of a package, and one file for each word.
 *
 * The files lie next to the lessons, outside the folder of the web server: audio/start/lesson1_dialog.mp3, audio/words/….mp3.
 * A lesson without a file looks as it did before.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class audio {
    /** @var string names the page may ask for */
    private const NAME = '~^(?:words/[0-9a-f]{16}|start(?:-\d+)?/([a-zA-Z]+[\w-]*?)_(?:dialog|hoeren))\.mp3$~';

    /**
     * Full path of a file.
     *
     * @param string $name
     * @return string|null null when there is no such file
     */
    public static function path(string $name): ?string {
        global $CFG;
        $path = "$CFG->root/audio/$name";
        return preg_match(self::NAME, $name) && is_file($path) ? $path : null;
    }

    /**
     * Name of the file with a word. It follows the text: a corrected word loses the old sound and never gets a wrong one.
     *
     * @param string $article
     * @param string $word
     * @return string
     */
    public static function word(string $article, string $word): string {
        return 'words/' . substr(sha1(trim("$article $word")), 0, 16) . '.mp3';
    }

    /**
     * Put a button to every German phrase that has a sound.
     *
     * @param string $html list of phrases, the German ones in dt
     * @param string $lang ru or uk
     * @return string
     */
    public static function phrases(string $html, string $lang): string {
        return preg_replace_callback('~(<dt lang="de">)(.*?)(</dt>)~s', function (array $match) use ($lang): string {
            $text = preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5));
            $url = self::url(self::word('', $text));
            $button = $url === '' ? '' : ' ' . \core\output\html_writer::link($url, '', [
                'class' => 'dma-say', 'data-say' => '', 'role' => 'button', 'aria-label' => ($lang === 'uk' ? 'Слухати: ' : 'Слушать: ') . trim($text),
            ]);
            return $match[1] . $match[2] . $button . $match[3];
        }, $html);
    }

    /**
     * Address of a file.
     *
     * @param string $name
     * @return string empty when there is no such file
     */
    public static function url(string $name): string {
        $path = self::path($name);
        return $path ? (new \core\url('/local/nika/audio.php', ['f' => $name, 'v' => filemtime($path)]))->out(false) : '';
    }

    /**
     * A player with a note that the voice is not a person's.
     *
     * @param string $name
     * @param string $lang ru or uk
     * @return string empty when there is no such file
     */
    public static function player(string $name, string $lang): string {
        $url = self::url($name);
        return $url === '' ? '' : \core\output\html_writer::tag('figure',
            \core\output\html_writer::tag('audio', '', ['controls' => 'controls', 'preload' => 'none', 'src' => $url]) .
            \core\output\html_writer::tag('figcaption', $lang === 'uk' ? 'Голос створив комп’ютер' : 'Голос создан компьютером'),
            ['class' => 'dma-audio']);
    }

    /**
     * Whether the person may hear the file: a word always, a lesson only when it is open to this person.
     *
     * @param string $name
     * @return bool
     */
    public static function may_hear(string $name): bool {
        global $DB;
        if (!preg_match(self::NAME, $name, $match)) {
            return false;
        }
        foreach (isset($match[1]) ? $DB->get_records('local_nika_material', ['code' => $match[1]]) : [] as $material) {
            $course = get_course($material->courseid);
            $section = can_access_course($course) ? get_fast_modinfo($course)->get_section_info_by_id($material->sectionid) : null;
            if ($section?->uservisible) {
                return true;
            }
        }
        return !isset($match[1]);
    }
}
