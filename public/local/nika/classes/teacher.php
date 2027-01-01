<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * Teachers of the school: what the website may say about them. Nothing is public until somebody has made it public.
 */
class teacher {
    /** @var string[] Languages the profile is written in. The other languages of the website show the English text. */
    public const LANGUAGES = ['ru' => 'Русский', 'uk' => 'Українська', 'de' => 'Deutsch', 'en' => 'English'];

    /** @var string[] Texts in each of these languages. */
    public const TEXTS = ['name', 'about', 'qualification'];

    /** @var string[] What can be made public, one by one. */
    public const PUBLIC = ['name', 'photo', 'about', 'qualification'];

    /**
     * Add a teacher with the working hours the school plans with. They are an assumption until the teacher confirms them.
     *
     * @param int $userid
     * @return int
     */
    public static function create(int $userid): int {
        global $DB;
        $id = $DB->insert_record('local_nika_teacher', (object) ['userid' => $userid, 'data' => '{}', 'timemodified' => time()]);
        foreach ([2, 4] as $weekday) {
            $DB->insert_record('local_nika_window', (object) [
                'teacherid' => $id, 'weekday' => $weekday, 'minutestart' => 18 * 60 + 30, 'minuteend' => 20 * 60 + 30,
            ]);
        }
        return $id;
    }

    /**
     * All teachers, the first one first.
     *
     * @return stdClass[] by id, data is an array
     */
    public static function all(): array {
        global $DB;
        return array_map(self::unpack(...), $DB->get_records('local_nika_teacher', null, 'id'));
    }

    /**
     * One teacher.
     *
     * @param int $id 0 for the first one
     * @return stdClass
     */
    public static function get(int $id = 0): stdClass {
        global $DB;
        $all = self::all();
        return $id ? self::unpack($DB->get_record('local_nika_teacher', ['id' => $id], '*', MUST_EXIST))
            : (reset($all) ?: throw new \coding_exception('The school has no teacher'));
    }

    /**
     * Name for the staff: the one of the website, else the one of the account.
     *
     * @param stdClass $teacher
     * @return string
     */
    public static function name(stdClass $teacher): string {
        $name = $teacher->data['name'][self::language()] ?? '';
        $user = $teacher->userid ? \core_user::get_user($teacher->userid) : null;
        return $name ?: ($user ? fullname($user) : get_string('teacher_new', 'local_nika') . " $teacher->id");
    }

    /**
     * Whether a person may change this teacher: the teacher or the owner.
     *
     * @param stdClass $teacher
     * @return bool
     */
    public static function may_edit(stdClass $teacher): bool {
        global $USER;
        return $teacher->userid == $USER->id || has_capability('local/nika:manageschool', \context_system::instance());
    }

    /**
     * Save the profile.
     *
     * @param stdClass $teacher
     * @param array $texts by text and language
     * @param string[] $public what visitors may see
     * @param string $consent when and how the person has agreed to the photo
     * @param string $proof which documents confirm the qualification
     */
    public static function save(stdClass $teacher, array $texts, array $public, string $consent, string $proof): void {
        global $DB;
        $public = array_values(array_intersect(self::PUBLIC, $public));
        $data = ['public' => $public, 'consent' => trim($consent), 'proof' => trim($proof)];
        foreach (self::TEXTS as $text) {
            foreach (array_keys(self::LANGUAGES) as $language) {
                $data[$text][$language] = trim($texts[$text][$language] ?? '');
            }
            if (in_array($text, $public) && array_filter($data[$text], fn($value) => $value === '')) {
                throw new moodle_exception('teacher_languages', 'local_nika', '', get_string("teacher_$text", 'local_nika'));
            }
        }
        if (in_array('photo', $public) && ($data['consent'] === '' || !self::photo($teacher->id))) {
            throw new moodle_exception('teacher_noconsent', 'local_nika');
        }
        if (in_array('qualification', $public) && $data['proof'] === '') {
            throw new moodle_exception('teacher_noproof', 'local_nika');
        }
        if ($public && !in_array('name', $public)) {
            throw new moodle_exception('teacher_noname', 'local_nika');
        }
        $DB->update_record('local_nika_teacher', (object) [
            'id' => $teacher->id,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'timemodified' => time(),
        ]);
        audit::log('teacher', $teacher->id, implode(', ', $teacher->data['public'] ?? []), implode(', ', $public));
    }

    /**
     * Take the name, the photo and the note about the consent from the folder with the lessons. It is not a part of the open code.
     *
     * @param stdClass $teacher
     * @param string $folder with teacher.json and teacher.jpg
     * @return bool whether there was something to take
     */
    public static function load(stdClass $teacher, string $folder): bool {
        if (!is_readable("$folder/teacher.json") || !is_readable("$folder/teacher.jpg")) {
            return false;
        }
        $about = json_decode(file_get_contents("$folder/teacher.json"), true, 8, JSON_THROW_ON_ERROR);
        self::set_photo($teacher->id, "$folder/teacher.jpg");
        foreach (self::PLACES as $place) {
            if (is_readable("$folder/teacher-$place.jpg")) {
                self::set_photo($teacher->id, "$folder/teacher-$place.jpg", $place);
            }
        }
        self::save($teacher, ['name' => $about['name']], ['name', 'photo'], $about['consent'], '');
        return true;
    }

    /**
     * Give a teacher the account of a person who teaches the course.
     *
     * @param stdClass $teacher
     * @param int $userid 0 for none
     */
    public static function set_user(stdClass $teacher, int $userid): void {
        global $DB;
        if ($userid && $DB->record_exists_select('local_nika_teacher', 'userid = ? AND id <> ?', [$userid, $teacher->id])) {
            throw new moodle_exception('teacher_taken', 'local_nika');
        }
        $DB->set_field('local_nika_teacher', 'userid', $userid, ['id' => $teacher->id]);
    }

    /**
     * The teacher a page is about: the one asked for, or the person's own row, or the first one.
     *
     * @return stdClass
     */
    public static function of_page(): stdClass {
        global $DB, $USER;
        $id = optional_param('teacher', 0, PARAM_INT) ?: (int) $DB->get_field('local_nika_teacher', 'id', ['userid' => $USER->id], IGNORE_MULTIPLE);
        $teacher = self::get($id);
        if (!self::may_edit($teacher)) {
            throw new moodle_exception('nopermissions', 'error', '', get_string('teacher', 'local_nika'));
        }
        return $teacher;
    }

    /**
     * Links to the same page about each teacher, for the owner.
     *
     * @param string $page
     * @param int $current
     * @return array[]
     */
    public static function links(string $page, int $current): array {
        $all = array_filter(self::all(), self::may_edit(...));
        return count($all) < 2 ? [] : array_values(array_map(fn($teacher) => [
            'name' => self::name($teacher),
            'url' => (new \core\url("/local/nika/$page.php", ['teacher' => $teacher->id]))->out(false),
            'current' => $teacher->id == $current,
        ], $all));
    }

    /**
     * The photo.
     *
     * @param int $id
     * @return \stored_file|null
     */
    public static function photo(int $id): ?\stored_file {
        $files = get_file_storage()->get_area_files(\context_system::instance()->id, 'local_nika', 'teacher', $id, 'id DESC', false);
        return reset($files) ?: null;
    }

    /** @var string[] More photos of the first teacher, by their place on the website. They follow the same consent. */
    public const PLACES = ['lesson', 'city', 'water', 'trial'];

    /**
     * Addresses of the other photos.
     *
     * @param int $id
     * @return string[] by place
     */
    public static function places(int $id): array {
        $urls = [];
        foreach (get_file_storage()->get_area_files(\context_system::instance()->id, 'local_nika', 'teacherplace', $id, 'filename', false) as $file) {
            $urls[explode('-', $file->get_filename())[0]] = \core\url::make_pluginfile_url(
                $file->get_contextid(),
                'local_nika',
                'teacherplace',
                $id,
                '/',
                $file->get_filename(),
            )->out(false);
        }
        return $urls;
    }

    /**
     * Keep a new photo. Its size is reduced, and data about place and camera is lost by that.
     *
     * @param int $id
     * @param string $path uploaded file
     * @param string $place one of PLACES, empty for the main photo
     */
    public static function set_photo(int $id, string $path, string $place = ''): void {
        $image = filesize($path) <= 20 * 1024 * 1024 ? @imagecreatefromstring(file_get_contents($path)) : false;
        if (!$image) {
            throw new moodle_exception('teacher_wrongphoto', 'local_nika');
        }
        $scale = min(1, 900 / max(imagesx($image), imagesy($image)));
        $small = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale));
        ob_start();
        imagewebp($small, null, 84);
        $content = ob_get_clean();
        $storage = get_file_storage();
        $context = \context_system::instance()->id;
        $area = $place === '' ? 'teacher' : 'teacherplace';
        foreach ($storage->get_area_files($context, 'local_nika', $area, $id, 'id', false) as $file) {
            if ($place === '' || str_starts_with($file->get_filename(), "$place-")) {
                $file->delete();
            }
        }
        $storage->create_file_from_string([
            'contextid' => $context, 'component' => 'local_nika', 'filearea' => $area, 'itemid' => $id,
            'filepath' => '/', 'filename' => ($place === '' ? '' : "$place-") . time() . '.webp',
        ], $content);
    }

    /**
     * Address of the photo.
     *
     * @param int $id
     * @return string empty when there is none
     */
    public static function photo_url(int $id): string {
        $photo = self::photo($id);
        return $photo ? \core\url::make_pluginfile_url($photo->get_contextid(), 'local_nika', 'teacher', $id, '/', $photo->get_filename())->out(false) : '';
    }

    /**
     * The language of the profile for the visitor.
     *
     * @return string
     */
    private static function language(): string {
        return isset(self::LANGUAGES[site::language()]) ? site::language() : 'en';
    }

    /**
     * What visitors see. Without a public name there is no teacher on the website, and the pages use the look of the brand.
     *
     * @return array[] name, about, qualification and photo, empty where not public
     */
    public static function visible(): array {
        $language = self::language();
        $list = [];
        foreach (self::all() as $teacher) {
            $public = $teacher->data['public'] ?? [];
            if (!in_array('name', $public)) {
                continue;
            }
            $row = ['photo' => in_array('photo', $public) ? self::photo_url($teacher->id) : ''];
            foreach (self::TEXTS as $text) {
                $row[$text] = in_array($text, $public) ? $teacher->data[$text][$language] : '';
            }
            $list[] = $row;
        }
        return $list;
    }

    /**
     * The teacher whose face stands for the school: the first one who has agreed to show the photo.
     *
     * @param int[] $userids only these people, everybody when empty
     * @return array|null name and photo
     */
    public static function face(array $userids = []): ?array {
        foreach (self::all() as $teacher) {
            $public = $teacher->data['public'] ?? [];
            $photo = !array_diff(['name', 'photo'], $public) ? self::photo_url($teacher->id) : '';
            if ($photo && (!$userids || in_array($teacher->userid, $userids))) {
                return ['name' => $teacher->data['name'][self::language()], 'photo' => $photo, 'places' => self::places($teacher->id)];
            }
        }
        return null;
    }

    /**
     * Read the profile of a row.
     *
     * @param stdClass $teacher
     * @return stdClass
     */
    private static function unpack(stdClass $teacher): stdClass {
        $teacher->data = json_decode((string) $teacher->data, true) ?: [];
        return $teacher;
    }
}
