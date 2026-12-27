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
 * Lessons and tests of a course. Students see one only after the teacher has approved and published it.
 */
class material {
    /** @var string[] The way of a lesson to the student. The last one means that an approved lesson has to be read again. */
    public const STATUSES = ['draft', 'aichecked', 'testing', 'review', 'approved', 'published', 'outdated'];

    /** @var string[] States only the responsible teacher can give. */
    public const TEACHER = ['approved', 'published'];

    /** @var string[] States that volunteers may see while the school is being tried out. */
    private const TRIAL = ['testing', 'review'];

    /**
     * Whether volunteers try the school out and see lessons the teacher has not approved yet, with a note about it.
     * Never while the website is open to everybody or the orders are real.
     *
     * @return bool
     */
    public static function is_preview(): bool {
        $config = get_config('local_nika');
        return !empty($config->preview) && empty($config->open) && empty($config->realmoney);
    }

    /**
     * Whether students see a material: published by the teacher, or offered to the volunteers.
     *
     * @param stdClass $material
     * @return bool
     */
    public static function is_shown(stdClass $material): bool {
        return $material->status === 'published' || self::is_preview() && in_array($material->status, self::TRIAL);
    }

    /**
     * The settings have changed: show the materials ready for an internal test to the volunteers or hide them again.
     */
    public static function apply_preview(): void {
        global $DB;
        foreach ($DB->get_records('local_nika_material') as $material) {
            self::show($material);
        }
    }

    /**
     * Lessons of the schedule by number, in the language of the user.
     *
     * @param int $courseid
     * @return string[]
     */
    public static function lesson_names(int $courseid): array {
        global $DB;
        $names = $DB->get_records_select_menu('local_nika_material', 'courseid = ? AND number > 0', [$courseid], 'number', 'number, name');
        return array_map(format_string(...), $names);
    }

    /**
     * All materials of a course with their state.
     *
     * @param int $courseid
     * @return stdClass[]
     */
    public static function all(int $courseid): array {
        global $DB;
        return $DB->get_records_sql(
            "SELECT m.*, s.section, s.visible FROM {local_nika_material} m JOIN {course_sections} s ON s.id = m.sectionid
              WHERE m.courseid = ? ORDER BY s.section",
            [$courseid],
        );
    }

    /**
     * Give a material another state. Whoever calls this has checked that the person may do it.
     *
     * @param int $id
     * @param string $status
     * @param string $note what was checked or what has to be changed
     */
    public static function set_status(int $id, string $status, string $note = ''): void {
        global $DB, $USER;
        $material = self::get($id);
        if (!in_array($status, self::STATUSES, true)) {
            throw new \invalid_parameter_exception('Unknown status');
        }
        if ($status === 'published' && !in_array($material->status, self::TEACHER)) {
            throw new moodle_exception('material_notapproved', 'local_nika');
        }
        if (in_array($status, ['aichecked', 'outdated']) && trim($note) === '') {
            throw new moodle_exception('material_neednote', 'local_nika');
        }
        $new = (object) ['id' => $id, 'status' => $status];
        if (!in_array($status, self::TEACHER)) {
            $new->userid = $new->timeapproved = 0;
        } else if (!in_array($material->status, self::TEACHER)) {
            $new->userid = $USER->id;
            $new->timeapproved = time();
        }
        $DB->update_record('local_nika_material', $new);
        audit::log('material', $id, $material->status, $status, $note);
        self::show(self::get($id));
    }

    /**
     * States a person can give to a material now.
     *
     * @param stdClass $material
     * @param bool $mayapprove
     * @return string[]
     */
    public static function next(stdClass $material, bool $mayapprove): array {
        $approved = in_array($material->status, self::TEACHER);
        // The next step of the way comes first.
        $place = array_search($material->status, self::STATUSES);
        $statuses = array_merge(array_slice(self::STATUSES, $place + 1), array_slice(self::STATUSES, 0, $place));
        return array_values(array_filter($statuses, fn($status) => $status !== $material->status && match ($status) {
            'approved' => $mayapprove,
            'published' => $mayapprove && $approved,
            'outdated' => $approved,
            // An approval ends with a reason, that is with the state above.
            default => !$approved,
        }));
    }

    /**
     * Save the texts only the teacher sees.
     *
     * @param int $id
     * @param string $plan
     * @param string $listening
     * @param bool $mayapprove
     */
    public static function save_texts(int $id, string $plan, string $listening, bool $mayapprove): void {
        global $DB;
        $material = self::get($id);
        $new = ['plan' => clean_text($plan), 'listening' => clean_text($listening)];
        if ($new === ['plan' => (string) $material->plan, 'listening' => (string) $material->listening]) {
            return;
        }
        $DB->update_record('local_nika_material', (object) (['id' => $id] + $new));
        self::edited($material, $mayapprove);
    }

    /**
     * What happened to a material, newest first.
     *
     * @param int $id
     * @return stdClass[]
     */
    public static function history(int $id): array {
        global $DB;
        return $DB->get_records('local_nika_change', ['item' => 'material', 'itemid' => $id], 'id DESC', '*', 0, 30);
    }

    /**
     * Somebody edited an activity: what the teacher approved is no longer what students would see.
     *
     * @param \core\event\base $event
     */
    public static function changed(\core\event\base $event): void {
        global $DB;
        if ($event->contextlevel != CONTEXT_MODULE) {
            return;
        }
        $sectionid = $DB->get_field('course_modules', 'section', ['id' => $event->contextinstanceid]);
        $material = $sectionid ? $DB->get_record('local_nika_material', ['sectionid' => $sectionid]) : null;
        if ($material) {
            self::edited($material, has_capability('local/nika:approve', $event->get_context(), $event->userid));
        }
    }

    /**
     * A check is about the text as it was. The teacher who edits a lesson has read it, so an approval stays then.
     *
     * @param stdClass $material
     * @param bool $mayapprove whether the teacher who approves has done it
     */
    public static function edited(stdClass $material, bool $mayapprove): void {
        $note = get_string('material_changed', 'local_nika');
        if ($material->status === 'aichecked') {
            self::set_status($material->id, 'draft', $note);
        } else if (in_array($material->status, self::TEACHER) && !$mayapprove) {
            self::set_status($material->id, 'outdated', $note);
        } else if (!CLI_SCRIPT || PHPUNIT_TEST) {
            audit::log('material', $material->id, $material->status, $material->status, get_string('material_edited', 'local_nika'));
        }
    }

    /**
     * The phrases, the dialogue and the role play of a lesson for the live classroom.
     *
     * @param int $courseid
     * @param int $number
     * @param bool $teacher the teacher also gets the plan and the text to read out
     * @return string html
     */
    public static function for_class(int $courseid, int $number, bool $teacher): string {
        global $DB;
        $material = $DB->get_record('local_nika_material', ['courseid' => $courseid, 'number' => $number], '*', MUST_EXIST);
        if (!$teacher && !self::is_shown($material)) {
            return '';
        }
        $context = \context_course::instance($courseid);
        $options = ['context' => $context, 'noclean' => true];
        $html = '';
        foreach (['page' => 'content', 'label' => 'intro'] as $module => $field) {
            $texts = $DB->get_fieldset_sql(
                "SELECT i.$field FROM {{$module}} i JOIN {course_modules} cm ON cm.instance = i.id JOIN {modules} m ON m.id = cm.module AND m.name = ?
                  WHERE cm.section = ? ORDER BY cm.id",
                [$module, $material->sectionid],
            );
            // One by one: the filter shows only the last of adjoining texts.
            $html .= implode('', array_map(fn($text) => format_text($text, FORMAT_HTML, $options), $texts));
        }
        if (!in_array($material->status, self::TEACHER) && self::is_preview()) {
            $html = \html_writer::tag('p', get_string('preview_note', 'local_nika'), ['class' => 'nk-preview']) . $html;
        }
        if ($teacher) {
            $html = \html_writer::tag('details', \html_writer::tag('summary', get_string('material_plan', 'local_nika')) . $material->plan)
                . \html_writer::tag('details', \html_writer::tag('summary', get_string('material_listening', 'local_nika')) . $material->listening) . $html;
        }
        return $html;
    }

    /**
     * One material.
     *
     * @param int $id
     * @return stdClass
     */
    public static function get(int $id): stdClass {
        global $DB;
        return $DB->get_record('local_nika_material', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Show or hide the section with the activities, as the state says.
     *
     * @param stdClass $material
     */
    private static function show(stdClass $material): void {
        global $CFG, $DB;
        require_once("$CFG->dirroot/course/lib.php");
        $visible = (int) self::is_shown($material);
        $section = $DB->get_record('course_sections', ['id' => $material->sectionid], '*', MUST_EXIST);
        if ($section->visible != $visible) {
            course_update_section($material->courseid, $section, ['visible' => $visible]);
        }
    }
}
