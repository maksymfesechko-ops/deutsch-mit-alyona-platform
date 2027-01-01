<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hints about mistakes: the teacher sees all of them while grading, the student only those the teacher has chosen.
 *
 * @package    assignfeedback_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use assignfeedback_nika\checker;
use assignfeedback_nika\hint;

defined('MOODLE_INTERNAL') || die();

/**
 * The feedback plugin.
 */
class assign_feedback_nika extends assign_feedback_plugin {
    #[\Override]
    public function get_name() {
        return get_string('pluginname', 'assignfeedback_nika');
    }

    #[\Override]
    public function is_enabled() {
        // Works in every homework with a text field, also in those created before this plugin.
        return checker::is_configured() && $this->assignment->get_submission_plugin_by_type('onlinetext')?->is_enabled();
    }

    #[\Override]
    public function is_configurable() {
        return false;
    }

    /**
     * What the student is shown for this grade.
     *
     * @param int $gradeid
     * @return hint[]
     */
    private function saved(int $gradeid): array {
        global $DB;
        return hint::decode((string) $DB->get_field('assignfeedback_nika', 'hints', ['grade' => $gradeid]));
    }

    #[\Override]
    public function get_form_elements_for_user($grade, MoodleQuickForm $mform, stdClass $data, $userid) {
        $submission = $this->assignment->get_user_submission($userid, false, $grade->attemptnumber ?? -1);
        $text = $submission && $submission->status === ASSIGN_SUBMISSION_STATUS_SUBMITTED
            ? $this->assignment->get_submission_plugin_by_type('onlinetext')->get_editor_text('onlinetext', $submission->id)
            : '';
        $saved = $grade ? $this->saved($grade->id) : [];
        $found = trim(strip_tags($text)) === '' ? [] : checker::check($text);
        $hints = ($found ?? []) + $saved;
        if (!$hints && trim(strip_tags($text)) === '') {
            return false;
        }
        $note = match (true) {
            $found === null => 'unavailable',
            !$hints => 'nothing',
            default => 'choose',
        };
        $mform->addElement('static', 'assignfeedbacknika_note', $this->get_name(), get_string($note, 'assignfeedback_nika'));
        // Before the first mark everything can be ticked already, the teacher then takes out what is wrong.
        $tick = (!$grade || $grade->grade === null || $grade->grade < 0) && \local_nika\setting::get('homework_tick');
        foreach ($hints as $key => $hint) {
            $name = "assignfeedbacknika_$key";
            $mform->addElement('html', $this->render([$hint], true));
            $mform->addGroup([
                $mform->createElement('text', "{$name}_right", '', [
                    'aria-label' => get_string('right', 'assignfeedback_nika', $hint->wrong),
                    'placeholder' => get_string('right_short', 'assignfeedback_nika'), 'maxlength' => 255,
                ]),
                $mform->createElement('advcheckbox', "{$name}_show", '', get_string('show', 'assignfeedback_nika')),
            ], "{$name}_group", '', ' ', false);
            $mform->setType("{$name}_right", PARAM_TEXT);
            $mform->setDefault("{$name}_right", ($saved[$key] ?? $hint)->right);
            $mform->setDefault("{$name}_show", (int) (isset($saved[$key]) || $tick));
        }
        // The teacher decides about what is on the screen, even if the student changes the text or the checker stops meanwhile.
        $mform->addElement('hidden', 'assignfeedbacknika_hints', hint::encode($hints));
        $mform->setType('assignfeedbacknika_hints', PARAM_RAW);
        return true;
    }

    /**
     * The hints the teacher has ticked in the form.
     *
     * @param stdClass $data
     * @return hint[]|null null when the form had no hints
     */
    private function chosen(stdClass $data): ?array {
        if (!isset($data->assignfeedbacknika_hints)) {
            return null;
        }
        $chosen = [];
        foreach (hint::decode($data->assignfeedbacknika_hints) as $key => $hint) {
            if (!empty($data->{"assignfeedbacknika_{$key}_show"})) {
                $chosen[$key] = $hint->corrected(trim($data->{"assignfeedbacknika_{$key}_right"} ?? ''));
            }
        }
        return $chosen;
    }

    #[\Override]
    public function is_feedback_modified(stdClass $grade, stdClass $data) {
        $chosen = $this->chosen($data);
        return $chosen !== null && hint::encode($chosen) !== hint::encode($this->saved($grade->id));
    }

    #[\Override]
    public function save(stdClass $grade, stdClass $data) {
        global $DB;
        $chosen = $this->chosen($data);
        if ($chosen === null) {
            return true;
        }
        $DB->delete_records('assignfeedback_nika', ['grade' => $grade->id]);
        if ($chosen) {
            $DB->insert_record('assignfeedback_nika', (object) [
                'assignment' => $grade->assignment, 'grade' => $grade->id, 'hints' => hint::encode($chosen),
            ]);
        }
        return true;
    }

    /**
     * HTML of hints.
     *
     * @param hint[] $hints
     * @param bool $teacher in the grading form, where the correction is a field of its own
     * @return string
     */
    private function render(array $hints, bool $teacher = false): string {
        global $OUTPUT;
        return $OUTPUT->render_from_template('assignfeedback_nika/hints', [
            'hints' => array_map(fn($hint) => $hint->export(), array_values($hints)),
            'teacher' => $teacher,
        ]);
    }

    #[\Override]
    public function view_summary(stdClass $grade, &$showviewlink) {
        $showviewlink = false;
        return $this->view($grade);
    }

    #[\Override]
    public function view(stdClass $grade) {
        $hints = $this->saved($grade->id);
        return $hints ? $this->render($hints) : '';
    }

    #[\Override]
    public function is_empty(stdClass $grade) {
        return !$this->saved($grade->id);
    }

    #[\Override]
    public function delete_instance() {
        global $DB;
        $DB->delete_records('assignfeedback_nika', ['assignment' => $this->assignment->get_instance()->id]);
        return true;
    }
}
