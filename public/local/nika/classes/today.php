<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The first page after logging in.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

/**
 * What a person sees first after logging in: the next lesson and what is waiting for them.
 */
class today {
    /**
     * Data for the template local_nika/today.
     *
     * @return array|null null when the user has no course
     */
    public static function export(): ?array {
        global $USER;
        $courseid = enrol_get_my_courses() ? classroom::my_course() : 0;
        if (!$courseid) {
            return has_capability('local/nika:manageschool', \context_system::instance()) ? self::owner() : null;
        }
        $context = \context_course::instance($courseid);
        $teacher = has_capability('local/nika:teach', $context);
        $lessons = schedule::upcoming($context, (int) $USER->id);
        $next = $lessons ? reset($lessons) : null;
        return [
            'hello' => get_string('today_hello', 'local_nika', $USER->firstname),
            'photo' => photo::of($next ? material::lesson_names($courseid)[$next->number] ?? '' : '', $next->number ?? 0),
            'next' => $next ? [
                'when' => schedule::when((int) $next->timestart),
                'name' => $next->number . '. ' . (material::lesson_names($courseid)[$next->number] ?? ''),
                'who' => $teacher && $next->studentid ? (classroom::students($context)[$next->studentid] ?? '') : '',
            ] : null,
            'face' => $teacher ? null : teacher::face(array_keys(get_users_by_capability($context, 'local/nika:teach', 'u.id'))),
            'classroomurl' => classroom::url($courseid, $next ? (int) $next->groupid : 0, $next ? (int) $next->studentid : 0)->out(false),
            'scheduleurl' => (new \core\url('/local/nika/schedule.php'))->out(false),
            'items' => [...self::ticket_news(), ...($teacher ? [...self::plan($courseid, $next), ...self::teacher_items()] : self::student_items($courseid, $context))],
            'duties' => duty::export(duty::modules()),
            'sesskey' => sesskey(),
            'dutyurl' => (new \core\url('/local/nika/duty.php'))->out(false),
        ];
    }

    /**
     * The owner has no lessons: the list leads to the school's own pages.
     *
     * @return array
     */
    private static function owner(): array {
        global $DB, $USER;
        $page = fn(string $name) => new \core\url("/local/nika/$name.php");
        $refunds = $DB->count_records('local_nika_refund', ['status' => 'requested']);
        $status = array_count_values(array_column(gates::latest(), 'status'));
        return [
            'hello' => get_string('today_hello', 'local_nika', $USER->firstname),
            'owner' => true,
            'duties' => duty::export(duty::modules()),
            'sesskey' => sesskey(),
            'dutyurl' => (new \core\url('/local/nika/duty.php'))->out(false),
            'items' => [
                self::item('launch', count(array_filter(launch::STEPS, launch::is_done(...))) . ' / ' . count(launch::STEPS), $page('launch')),
                self::item('panel', get_string('panel', 'local_nika'), $page('panel')),
                self::item('requests', self::new_requests() ?: '0', $page('requests')),
                ...self::ticket_news(),
                ...self::tickets(),
                self::item('refunds', (string) $refunds, $page('money')),
                ...self::orders_to_make(),
                ...self::debts(),
                self::item('gates', ($status['pass'] ?? 0) . ' / ' . count(gates::GATES), $page('gates')),
            ],
        ];
    }

    /**
     * What waits for a student: checked homework, the next step in the course, words, cards, a message to the teacher.
     *
     * @param int $courseid
     * @param \context_course $context
     * @return array[]
     */
    private static function student_items(int $courseid, \context_course $context): array {
        global $DB, $USER;
        $items = [];
        $modinfo = get_fast_modinfo($courseid);

        $checked = $DB->get_records_sql(
            "SELECT g.id, g.grade, a.id AS assignid, a.name, a.grade AS maxgrade
               FROM {assign_grades} g
               JOIN {assign} a ON a.id = g.assignment
              WHERE a.course = :courseid AND g.userid = :userid AND g.grader > 0 AND g.timemodified > :since
           ORDER BY g.timemodified DESC",
            ['courseid' => $courseid, 'userid' => $USER->id, 'since' => time() - setting::get('today_news') * DAYSECS],
            0,
            3,
        );
        foreach ($checked as $grade) {
            $cm = $modinfo->get_instances_of('assign')[$grade->assignid] ?? null;
            if ($cm?->uservisible) {
                $score = $grade->grade >= 0 && $grade->maxgrade > 0
                    ? get_string('today_score', 'local_nika', ['grade' => format_float($grade->grade, 1, true, true), 'max' => (int) $grade->maxgrade])
                    : '';
                $items[] = self::item('checked', format_string($grade->name) . $score, $cm->url);
            }
        }

        $step = desk::next_step($courseid, (int) $USER->id);
        if ($step && $step->timestart > time() - setting::get('today_news') * DAYSECS) {
            $items[] = self::item('nextstep', $step->nextstep, new \core\url('/local/nika/progress.php'));
        }

        $completion = new \completion_info($modinfo->get_course());
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->uservisible && $cm->url && $completion->is_enabled($cm)
                    && $completion->get_data($cm, true)->completionstate == COMPLETION_INCOMPLETE) {
                $items[] = self::item('continue', get_section_name($courseid, $cm->get_section_info()) . ': ' . $cm->get_formatted_name(), $cm->url);
                break;
            }
        }

        foreach ($DB->get_records('local_nika_order', ['userid' => $USER->id], 'id DESC') as $order) {
            if (!$order->answer && renewal::is_asked($order)) {
                $items[] = self::item('renewal', get_string('renewal', 'local_nika'), new \core\url('/local/nika/progress.php', null, 'renewal'));
            }
            if ($order->report > time() - setting::get('today_news') * DAYSECS) {
                $items[] = self::item('report', $order->number, new \core\url('/local/nika/report.php', ['order' => $order->id]));
            }
        }
        foreach (service::trainings($courseid, (int) $USER->id) as $training) {
            $items[] = self::item('training', $training['name'], new \core\url($training['url']));
        }

        $due = $DB->get_records_sql(
            "SELECT w.deckid, COUNT(*) AS words
               FROM {local_nika_progress} p
               JOIN {local_nika_word} w ON w.id = p.wordid
              WHERE p.userid = :userid AND p.timedue <= :now
           GROUP BY w.deckid
           ORDER BY words DESC, w.deckid",
            ['userid' => $USER->id, 'now' => time()],
        );
        if ($due) {
            $url = new \core\url('/local/nika/trainer.php', ['deck' => array_key_first($due)]);
            $items[] = self::item('words', get_string('today_wordcount', 'local_nika', array_sum(array_column($due, 'words'))), $url);
        }
        if ($cards = cards::waiting($courseid, (int) $USER->id)) {
            $items[] = self::item('cards', get_string('today_cardcount', 'local_nika', $cards), new \core\url('/local/nika/cards.php'));
        }

        $items[] = self::item('course', get_string('today_coursetext', 'local_nika'), new \core\url('/course/view.php', ['id' => $courseid]));

        $teachers = array_intersect_key(
            get_users_by_capability($context, 'local/nika:teach', 'u.*', 'u.id'),
            get_enrolled_users($context, '', 0, 'u.id'),
        );
        if ($teachers) {
            $teacher = reset($teachers);
            $items[] = self::item('message', $teacher->firstname, new \core\url('/message/index.php', ['id' => $teacher->id]));
        }
        return $items;
    }

    /**
     * The plan of the next lesson, first on the list of the teacher.
     *
     * @param int $courseid
     * @param \stdClass|null $next
     * @return array[]
     */
    private static function plan(int $courseid, ?\stdClass $next): array {
        return $next ? [self::item(
            'plan',
            "$next->number. " . (material::lesson_names($courseid)[$next->number] ?? ''),
            new \core\url('/local/nika/lesson.php', ['id' => $next->id]),
        )] : [];
    }

    /**
     * Students who said yes to the next package and may go on. Somebody has to make the order.
     *
     * @return array[]
     */
    private static function orders_to_make(): array {
        if (!has_capability('local/nika:managemoney', \context_system::instance())) {
            return [];
        }
        return array_map(
            fn($order) => self::item('makeorder', fullname(\core_user::get_user($order->userid)), new \core\url('/local/nika/money.php', ['order' => $order->id])),
            renewal::waiting()['order'],
        );
    }

    /**
     * How many requests are new, and how many of them have waited too long.
     *
     * @return string empty when there is none
     */
    private static function new_requests(): string {
        global $DB;
        $new = $DB->count_records('local_nika_request', ['status' => 'new']);
        $hours = setting::get('request_answerhours');
        $late = $hours ? $DB->count_records_select('local_nika_request', "status = 'new' AND timecreated < ?", [time() - $hours * HOURSECS]) : 0;
        return $new ? $new . ($late ? '. ' . get_string('today_late', 'local_nika', ['count' => $late, 'hours' => $hours]) : '') : '';
    }

    /**
     * Answers to the own reports that were not seen yet.
     *
     * @return array[]
     */
    private static function ticket_news(): array {
        global $USER;
        return array_values(array_map(
            fn($ticket) => self::item('ticketnews', "№ $ticket->id: " . get_string("ticket_$ticket->status", 'local_nika'), new \core\url('/local/nika/ticket.php', null, "ticket-$ticket->id")),
            ticket::news((int) $USER->id),
        ));
    }

    /**
     * Reports that wait for the school.
     *
     * @return array[]
     */
    private static function tickets(): array {
        [$waiting, $late] = ticket::role() === 'student' ? [0, 0] : ticket::waiting();
        $text = $waiting . ($late ? '. ' . get_string('today_late', 'local_nika', ['count' => $late, 'hours' => setting::get('tickets_hours')]) : '');
        return $waiting ? [self::item('tickets', $text, new \core\url('/local/nika/tickets.php'))] : [];
    }

    /**
     * Orders that are still not paid some days after they were made.
     *
     * @return array[]
     */
    private static function debts(): array {
        global $DB;
        $days = setting::get('pay_days');
        if (!$days || !has_capability('local/nika:managemoney', \context_system::instance())) {
            return [];
        }
        $items = [];
        $orders = $DB->get_records_select(
            'local_nika_order',
            "status IN ('accepted', 'finished') AND test = ? AND timecreated < ?",
            [(int) ledger::is_test(), time() - $days * DAYSECS],
            'id',
        );
        foreach ($orders as $order) {
            if (count($items) < setting::get('today_most') && $debt = orders::summary($order)['debt']) {
                $items[] = self::item('debt', "$order->number, " . offer::money($debt), new \core\url('/local/nika/money.php', ['order' => $order->id]));
            }
        }
        return $items;
    }

    /**
     * Groups where somebody waits although a seat is free.
     *
     * @return array[]
     */
    private static function free_seats(): array {
        global $DB;
        if (!has_capability('local/nika:managemoney', \context_system::instance())) {
            return [];
        }
        $items = [];
        $groups = $DB->get_records_sql(
            "SELECT g.id, g.name, c.seats, MIN(o.id) AS orderid
               FROM {local_nika_order} o JOIN {groups} g ON g.id = o.groupid JOIN {local_nika_cohort} c ON c.groupid = o.groupid
              WHERE o.status = 'waiting' GROUP BY g.id, g.name, c.seats ORDER BY g.name",
        );
        foreach ($groups as $group) {
            if (orders::taken((int) $group->id) < $group->seats) {
                $items[] = self::item('seat', format_string($group->name), new \core\url('/local/nika/money.php', ['order' => $group->orderid]));
            }
        }
        return $items;
    }

    /**
     * What waits for the teacher: the school first, then every course with groups.
     *
     * @return array[]
     */
    private static function teacher_items(): array {
        global $DB;
        $items = [];
        $courses = classroom::teaching();
        if (has_capability('local/nika:managerequests', \context_system::instance())) {
            if ($new = self::new_requests()) {
                $items[] = self::item('requests', $new, new \core\url('/local/nika/requests.php'));
            }
            $attended = $DB->get_fieldset('local_nika_request', 'name', ['status' => 'attended']);
            if ($attended) {
                $items[] = self::item('offer', implode(', ', $attended), new \core\url('/local/nika/requests.php'));
            }
        }
        $items = [...$items, ...self::tickets(), ...self::free_seats()];
        foreach ($DB->get_records('local_nika_order', ['status' => 'finished', 'report' => 0], 'id') as $order) {
            if ($order->userid && service::data()) {
                $items[] = self::item('writereport', fullname(\core_user::get_user($order->userid)), new \core\url('/local/nika/report.php', ['order' => $order->id]));
            }
        }
        foreach (renewal::waiting()['decide'] as $order) {
            if (isset($courses[$order->courseid])) {
                $url = new \core\url('/local/nika/journal.php', ['course' => $order->courseid, 'group' => $order->groupid]);
                $items[] = self::item('admission', fullname(\core_user::get_user($order->userid)), $url);
            }
        }
        $items = [...$items, ...self::orders_to_make(), ...self::debts()];
        foreach ($courses as $courseid => $name) {
            $own = self::course_items($courseid);
            if (count($courses) > 1) {
                $own = array_map(fn($item) => ['text' => format_string($name) . ": $item[text]"] + $item, $own);
            }
            $items = [...$items, ...$own];
        }
        return $items;
    }

    /**
     * What waits for the teacher in one course: groups without lessons, records, materials, homework.
     *
     * @param int $courseid
     * @return array[]
     */
    private static function course_items(int $courseid): array {
        global $DB;
        $items = [];
        foreach (cohort::all($courseid) as $group) {
            if ($group->taken && !$DB->record_exists('local_nika_lesson', ['groupid' => $group->id, 'status' => 'planned'])) {
                $items[] = self::item('planlessons', format_string($group->name), new \core\url('/local/nika/schedule.php', ['id' => $courseid], 'add'));
            }
        }
        $open = $DB->count_records_select(
            'local_nika_lesson',
            "courseid = ? AND status = 'planned' AND timestart < ?",
            [$courseid, time() - setting::get('today_recordhours') * HOURSECS],
        );
        if ($open) {
            $items[] = self::item('record', (string) $open, new \core\url('/local/nika/students.php', ['course' => $courseid]));
        }
        $drafts = $DB->count_records_select(
            'local_nika_material',
            "courseid = ? AND status NOT IN ('approved', 'published')",
            [$courseid],
        );
        if ($drafts) {
            $items[] = self::item('materials', (string) $drafts, new \core\url('/local/nika/materials.php', ['course' => $courseid]));
        }
        $reports = $DB->count_records_sql(
            'SELECT COUNT(*) FROM {block_spacedeck_flags} f JOIN {block_spacedeck_cards} c ON c.id = f.cardid WHERE c.courseid = ? AND f.resolved = 0',
            [$courseid],
        );
        if ($reports) {
            $items[] = self::item('cardreports', (string) $reports, new \core\url('/blocks/spacedeck/manage_deck.php', ['courseid' => $courseid, 'tab' => 'reports']));
        }
        $modinfo = get_fast_modinfo($courseid);
        $names = \core_user\fields::for_name()->get_sql('u', true);
        $waiting = $DB->get_records_sql(
            "SELECT s.id, s.assignment, s.userid, a.name $names->selects
               FROM {assign_submission} s
               JOIN {assign} a ON a.id = s.assignment
               JOIN {user} u ON u.id = s.userid AND u.deleted = 0
          LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = s.userid AND g.attemptnumber = s.attemptnumber
              WHERE a.course = :courseid AND s.latest = 1 AND s.status = 'submitted'
                    AND (g.id IS NULL OR g.grader <= 0 OR g.timemodified < s.timemodified)
           ORDER BY s.timemodified",
            ['courseid' => $courseid] + $names->params,
            0,
            setting::get('today_most'),
        );
        foreach ($waiting as $submission) {
            $cm = $modinfo->get_instances_of('assign')[$submission->assignment] ?? null;
            if ($cm?->uservisible) {
                $url = new \core\url($cm->url, ['action' => 'grader', 'userid' => $submission->userid]);
                $items[] = self::item('homework', fullname($submission) . ': ' . format_string($submission->name), $url);
            }
        }
        $items[] = self::item('course', get_string('today_coursetext', 'local_nika'), new \core\url('/course/view.php', ['id' => $courseid]));
        return $items;
    }

    /**
     * One line of the list.
     *
     * @param string $kind the string today_$kind says what to do
     * @param string $text
     * @param \core\url $url
     * @return array
     */
    private static function item(string $kind, string $text, \core\url $url): array {
        return ['key' => $kind,
            'label' => get_string("today_$kind", 'local_nika'), 'text' => $text, 'url' => $url->out(false)];
    }

    /**
     * Switch off the parts of the platform the school does not use, so that menus stay short.
     */
    public static function simplify(): void {
        foreach (['enableblogs', 'enablebadges', 'usetags', 'enablenotes', 'enablecustomreports', 'enableanalytics'] as $name) {
            set_config($name, 0);
        }
        set_config('customusermenuitems', "profile,moodle|/user/profile.php\ngrades,grades|/grade/report/mygrades.php");
        set_config('supportpage', (new \core\url('/local/nika/page.php', ['p' => 'contacts']))->out(false));
        // The school may have chosen its languages already.
        if (!get_config('core', 'langlist')) {
            set_config('langlist', implode(',', array_keys(site::LANGUAGES)));
        }
        set_config('showdataretentionsummary', 0, 'tool_dataprivacy');
    }
}
