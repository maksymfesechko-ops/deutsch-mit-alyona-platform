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
 * Lessons and tests of a course. Students see one only after the teacher has approved and opened it.
 */
class material {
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
     * The teacher has read the material and takes responsibility for it.
     *
     * @param int $id
     */
    public static function approve(int $id): void {
        global $DB, $USER;
        $material = self::get($id);
        $DB->update_record('local_nika_material', (object) ['id' => $id, 'status' => 'approved', 'userid' => $USER->id, 'timeapproved' => time()]);
        audit::log('material', $id, $material->status, 'approved');
    }

    /**
     * Take the approval back. Students no longer see the material.
     *
     * @param int $id
     * @param string $reason
     */
    public static function withdraw(int $id, string $reason = ''): void {
        global $DB;
        $material = self::get($id);
        $DB->update_record('local_nika_material', (object) ['id' => $id, 'status' => 'draft', 'userid' => 0, 'timeapproved' => 0]);
        audit::log('material', $id, $material->status, 'draft', $reason);
        self::show($material, false);
    }

    /**
     * Show an approved material to the students or hide it.
     *
     * @param int $id
     * @param bool $open
     */
    public static function open(int $id, bool $open): void {
        $material = self::get($id);
        if ($open && $material->status !== 'approved') {
            throw new moodle_exception('material_notapproved', 'local_nika');
        }
        self::show($material, $open);
        audit::log('material', $id, '', $open ? 'open' : 'closed');
    }

    /**
     * Somebody edited an activity: what the teacher approved is no longer what students would see.
     *
     * @param \core\event\base $event
     */
    public static function changed(\core\event\base $event): void {
        global $DB;
        $sectionid = $DB->get_field('course_modules', 'section', ['id' => $event->objectid]);
        $material = $sectionid ? $DB->get_record('local_nika_material', ['sectionid' => $sectionid, 'status' => 'approved']) : null;
        // The teacher who edits a lesson has read it.
        if ($material && !has_capability('local/nika:approve', $event->get_context(), $event->userid)) {
            self::withdraw($material->id, get_string('material_changed', 'local_nika'));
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
        if (!$teacher && $material->status !== 'approved') {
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
     * Show or hide the section with the activities.
     *
     * @param stdClass $material
     * @param bool $visible
     */
    private static function show(stdClass $material, bool $visible): void {
        global $CFG, $DB;
        require_once("$CFG->dirroot/course/lib.php");
        $section = $DB->get_record('course_sections', ['id' => $material->sectionid], '*', MUST_EXIST);
        course_update_section($material->courseid, $section, ['visible' => (int) $visible]);
    }
}
