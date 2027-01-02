<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * What people report about the school.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use core\exception\moodle_exception;
use stdClass;

/**
 * Reports of people: something does not work, a mistake in a lesson, an idea. Each has a number, a status, somebody who takes care of it
 * and an answer for its author. What is done brings points, awards and stickers. They cost nothing and change no price.
 */
class ticket {
    /** @var string[] What a report is about. */
    public const KINDS = ['bug', 'lesson', 'idea'];

    /** @var string[] Statuses. A question waits for the author, a planned idea for its time. */
    public const STATUSES = ['new', 'work', 'question', 'planned', 'done', 'declined'];

    /** @var string[] Statuses in which the school has to act. */
    public const WAITING = ['new', 'work'];

    /** @var string[] Who takes care of a report. */
    public const ASSIGNEES = ['claude', 'teacher', 'owner'];

    /** @var string[] Files people may send, by the type found in their content. */
    public const TYPES = [
        'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp',
        'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov', 'video/3gpp' => '3gp',
    ];

    /** @var array[] Awards: how many finished reports, of which kind (empty for all), and the sticker that comes with the award. */
    public const AWARDS = [
        'first' => [1, '', 'ruhe'],
        'idea' => [1, 'idea', 'super'],
        'eye' => [3, '', 'geschafft'],
        'paw' => [7, '', 'nuss'],
        'keeper' => [15, '', ''],
    ];

    /** @var string[] Stickers and what they say. German, so that the chat teaches too. The first two belong to everybody. */
    public const STICKERS = [
        'hallo' => 'Hallo!', 'hilfe' => 'Wie bitte?', 'ruhe' => 'Ganz ruhig!', 'super' => 'Super!', 'geschafft' => 'Geschafft!', 'nuss' => 'Nuss geknackt!',
    ];

    /** @var int The longest text, in characters. */
    public const LENGTH = 4000;

    /**
     * Whether the current person may write to the team.
     *
     * @return bool
     */
    public static function is_open(): bool {
        return setting::get('tickets_on') && isloggedin() && !isguestuser();
    }

    /**
     * What the current person is at the school.
     *
     * @return string student, teacher or owner
     */
    public static function role(): string {
        if (has_capability('local/nika:manageschool', \context_system::instance())) {
            return 'owner';
        }
        return setting::may_edit('duties') ? 'teacher' : 'student';
    }

    /**
     * Whether the current person may see and answer a report: the owner all of them, the teacher what concerns lessons or was given to them.
     *
     * @param stdClass $ticket
     * @return bool
     */
    public static function may_handle(stdClass $ticket): bool {
        return match (self::role()) {
            'owner' => true,
            'teacher' => $ticket->kind === 'lesson' || $ticket->assignee === 'teacher',
            default => false,
        };
    }

    /**
     * Save a report.
     *
     * @param string $kind
     * @param string $text
     * @param string $page where it happened, a path on this website
     * @param string $device
     * @param string[] $paths files on the disk of the server
     * @return int its number
     */
    public static function add(string $kind, string $text, string $page = '', string $device = '', array $paths = []): int {
        global $DB, $USER;
        $text = trim($text);
        if (!self::is_open()) {
            throw new moodle_exception('ticket_closed', 'local_nika');
        }
        if (!in_array($kind, self::KINDS, true) || \core_text::strlen($text) < 5 || \core_text::strlen($text) > self::LENGTH) {
            throw new moodle_exception('ticket_short', 'local_nika');
        }
        if ($DB->count_records_select('local_nika_ticket', 'userid = ? AND timecreated > ?', [$USER->id, time() - DAYSECS]) >= setting::get('tickets_daily')) {
            throw new moodle_exception('ticket_many', 'local_nika');
        }
        $types = self::check($paths);
        $transaction = $DB->start_delegated_transaction();
        $ticket = (object) [
            'userid' => $USER->id,
            'role' => self::role(),
            'kind' => $kind,
            'text' => $text,
            'page' => \core_text::substr($page, 0, 255),
            'device' => \core_text::substr($device, 0, 255),
            'status' => 'new',
            'assignee' => setting::get('tickets_claude') ? 'claude' : 'owner',
            'timecreated' => time(),
            'timemodified' => time(),
            'timeseen' => time(),
        ];
        $ticket->id = $DB->insert_record('local_nika_ticket', $ticket);
        self::store($ticket->id, $paths, $types);
        audit::log('ticket', $ticket->id, '', 'new');
        $transaction->allow_commit();
        self::tell_staff($ticket);
        return $ticket->id;
    }

    /**
     * Refuse files that are too many, too large or neither a picture nor a video.
     *
     * @param string[] $paths
     * @return string[] types in the same order
     */
    private static function check(array $paths): array {
        if (count($paths) > setting::get('tickets_files')) {
            throw new moodle_exception('ticket_toomany', 'local_nika', '', setting::get('tickets_files'));
        }
        $types = [];
        foreach ($paths as $path) {
            $type = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
            if (!isset(self::TYPES[$type])) {
                throw new moodle_exception('ticket_wrongfile', 'local_nika');
            }
            if (filesize($path) > setting::get('tickets_size') * 1024 * 1024) {
                throw new moodle_exception('ticket_large', 'local_nika', '', setting::get('tickets_size'));
            }
            $types[] = $type;
        }
        return $types;
    }

    /**
     * Keep the files. The names people gave them may tell something personal and are dropped.
     *
     * @param int $id
     * @param string[] $paths
     * @param string[] $types
     */
    private static function store(int $id, array $paths, array $types): void {
        global $USER;
        foreach (array_values($paths) as $i => $path) {
            get_file_storage()->create_file_from_pathname([
                'contextid' => \context_system::instance()->id,
                'component' => 'local_nika',
                'filearea' => 'ticket',
                'itemid' => $id,
                'filepath' => '/',
                'filename' => "$id-" . (count(self::files($id)) + 1) . '.' . self::TYPES[$types[$i]],
                'userid' => $USER->id,
                'mimetype' => $types[$i],
            ], $path);
        }
    }

    /**
     * Files of a report.
     *
     * @param int $id
     * @return \stored_file[]
     */
    public static function files(int $id): array {
        return array_values(get_file_storage()->get_area_files(\context_system::instance()->id, 'local_nika', 'ticket', $id, 'filename', false));
    }

    /**
     * Change the status, give the report to somebody else, answer the author.
     *
     * @param stdClass $ticket
     * @param string $status
     * @param string $assignee
     * @param string $answer empty keeps the answer there is
     */
    public static function update(stdClass $ticket, string $status, string $assignee, string $answer = ''): void {
        global $DB;
        $answer = trim($answer);
        if (!in_array($status, self::STATUSES, true) || !in_array($assignee, self::ASSIGNEES, true) || \core_text::strlen($answer) > self::LENGTH) {
            throw new moodle_exception('invaliddata', 'error');
        }
        $new = $answer !== '' && $answer !== (string) $ticket->answer;
        // Nobody is left without a word about why nothing will change or what is missing.
        if ($status !== $ticket->status && in_array($status, ['question', 'declined'], true) && !$new) {
            throw new moodle_exception('ticket_needanswer', 'local_nika');
        }
        $news = $new || $status !== $ticket->status;
        $points = match (true) {
            $status === 'declined' => 0,
            $status === 'done' && !$ticket->points => setting::get($ticket->kind === 'idea' ? 'tickets_ideapoints' : 'tickets_points'),
            default => (int) $ticket->points,
        };
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('local_nika_ticket', (object) [
            'id' => $ticket->id,
            'status' => $status,
            'assignee' => $assignee,
            'answer' => $new ? $answer : $ticket->answer,
            'points' => $points,
            'timemodified' => $news ? time() : $ticket->timemodified,
            'timedone' => $status === 'done' ? ($ticket->timedone ?: time()) : 0,
            'timeconfirmed' => $status === 'done' ? $ticket->timeconfirmed : 0,
        ]);
        audit::log('ticket', $ticket->id, $ticket->status, $status, $new ? $answer : '');
        audit::log('ticket', $ticket->id, $ticket->assignee, $assignee);
        $transaction->allow_commit();
        if ($news && $ticket->userid) {
            self::tell((int) $ticket->userid, 'ticket_news', $ticket->id, "ticket_$status", 'ticket');
        }
    }

    /**
     * The author answers: it works now, or something more to say. More to say brings a report back to the team.
     *
     * @param stdClass $ticket
     * @param string $text empty when it works
     * @param string[] $paths more files
     */
    public static function reply(stdClass $ticket, string $text = '', array $paths = []): void {
        global $DB, $USER;
        if ((int) $ticket->userid !== (int) $USER->id) {
            throw new moodle_exception('nopermissions', 'error', '', get_string('ticket', 'local_nika'));
        }
        $text = trim($text);
        if ($text === '') {
            if ($ticket->status === 'done') {
                $DB->set_field('local_nika_ticket', 'timeconfirmed', time(), ['id' => $ticket->id]);
            }
            return;
        }
        $all = "$ticket->text\n\n[" . output_page::time(time()) . "] $text";
        if (\core_text::strlen($all) > 4 * self::LENGTH || $ticket->status === 'declined') {
            throw new moodle_exception('ticket_newone', 'local_nika');
        }
        $types = self::check($paths);
        $transaction = $DB->start_delegated_transaction();
        self::store($ticket->id, $paths, $types);
        $DB->update_record('local_nika_ticket', (object) [
            'id' => $ticket->id, 'text' => $all, 'status' => 'new', 'timedone' => 0, 'timeconfirmed' => 0, 'timemodified' => time(), 'timeseen' => time(),
        ]);
        audit::log('ticket', $ticket->id, $ticket->status, 'new', get_string('ticket_byauthor', 'local_nika'));
        $transaction->allow_commit();
        self::tell_staff($ticket);
    }

    /**
     * Tell those who take care of a report that it waits.
     *
     * @param stdClass $ticket
     */
    private static function tell_staff(stdClass $ticket): void {
        global $USER;
        if (!setting::get('tickets_mail')) {
            return;
        }
        $users = get_users_by_capability(\context_system::instance(), 'local/nika:manageschool', 'u.id');
        if ($ticket->kind === 'lesson' || $ticket->assignee === 'teacher') {
            $users += get_users_by_capability(\context_course::instance(request::courseid()), 'local/nika:approve', 'u.id');
        }
        foreach (array_keys($users) as $userid) {
            if ($userid !== (int) $USER->id) {
                self::tell($userid, 'ticket_arrived', $ticket->id, "ticketkind_$ticket->kind", 'tickets');
            }
        }
    }

    /**
     * Send a notification without the text of the report: it may be personal, and letters leave the server.
     *
     * @param int $userid
     * @param string $string
     * @param int $id
     * @param string $what name of a string
     * @param string $page
     */
    private static function tell(int $userid, string $string, int $id, string $what, string $page): void {
        $user = \core_user::get_user($userid);
        if (!$user || $user->deleted || $user->suspended) {
            return;
        }
        $old = force_current_language($user->lang);
        $url = new \core\url("/local/nika/$page.php", null, "ticket-$id");
        $message = new \core\message\message();
        $message->component = 'local_nika';
        $message->name = 'ticket';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = get_string($string, 'local_nika', ['number' => $id, 'what' => get_string($what, 'local_nika')]);
        $message->fullmessage = $message->subject . "\n\n" . $url->out(false);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html(s($message->fullmessage), false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = get_string($page, 'local_nika');
        message_send($message);
        force_current_language($old);
    }

    /**
     * How many reports wait for the current person's side of the school, and how many of them too long.
     *
     * @return int[] waiting, late
     */
    public static function waiting(): array {
        global $DB;
        $tickets = array_filter(
            $DB->get_records_list('local_nika_ticket', 'status', self::WAITING, '', 'id, kind, assignee, timemodified'),
            self::may_handle(...),
        );
        $hours = setting::get('tickets_hours');
        return [count($tickets), $hours ? count(array_filter($tickets, fn($ticket) => $ticket->timemodified < time() - $hours * HOURSECS)) : 0];
    }

    /**
     * Reports of a person with an answer they have not seen.
     *
     * @param int $userid
     * @return stdClass[]
     */
    public static function news(int $userid): array {
        global $DB;
        return $DB->get_records_select('local_nika_ticket', 'userid = ? AND timemodified > timeseen', [$userid], 'timemodified DESC', 'id, status');
    }

    /**
     * Points, awards and stickers of a person.
     *
     * @param int $userid
     * @return array
     */
    public static function rewards(int $userid): array {
        global $DB;
        $done = $DB->get_records_sql_menu(
            'SELECT kind, COUNT(*) FROM {local_nika_ticket} WHERE userid = ? AND points > 0 GROUP BY kind',
            [$userid],
        );
        $count = fn(string $kind) => (int) ($kind === '' ? array_sum($done) : $done[$kind] ?? 0);
        $awards = [];
        $mine = array_slice(array_keys(self::STICKERS), 0, 2);
        foreach (self::AWARDS as $name => [$need, $kind, $sticker]) {
            $has = $count($kind) >= $need;
            if ($has && $sticker) {
                $mine[] = $sticker;
            }
            $awards[] = [
                'key' => $name,
                'name' => get_string("award_$name", 'local_nika'),
                'text' => get_string("award_{$name}_desc", 'local_nika'),
                'has' => $has,
                'count' => min($need, $count($kind)) . ' / ' . $need,
                'sticker' => $sticker ? self::sticker($sticker) : null,
            ];
        }
        return [
            'points' => (int) $DB->get_field_sql('SELECT COALESCE(SUM(points), 0) FROM {local_nika_ticket} WHERE userid = ?', [$userid]),
            'awards' => $awards,
            'stickers' => array_map(self::sticker(...), $mine),
        ];
    }

    /**
     * Stickers a person may send in the chat of the classroom.
     *
     * @param int $userid
     * @return array[] key, text and url
     */
    public static function stickers(int $userid): array {
        return setting::get('tickets_rewards') ? self::rewards($userid)['stickers'] : [];
    }

    /**
     * One sticker.
     *
     * @param string $key
     * @return array
     */
    private static function sticker(string $key): array {
        return ['key' => $key, 'text' => self::STICKERS[$key], 'url' => (new \core\url("/theme/nika/site/img/sticker-$key.webp"))->out(false)];
    }

    /**
     * A report for a page.
     *
     * @param stdClass $ticket
     * @return array
     */
    public static function export(stdClass $ticket): array {
        return [
            'id' => $ticket->id,
            'kind' => get_string("ticketkind_$ticket->kind", 'local_nika'),
            'text' => $ticket->text,
            'status' => $ticket->status,
            'statusname' => get_string("ticket_$ticket->status", 'local_nika'),
            'done' => $ticket->status === 'done',
            'confirmed' => (bool) $ticket->timeconfirmed,
            'answer' => (string) $ticket->answer,
            'points' => setting::get('tickets_rewards') ? (int) $ticket->points : 0,
            'time' => output_page::time((int) $ticket->timecreated),
            'timedone' => output_page::time((int) $ticket->timedone),
            'files' => array_map(fn($file) => [
                'url' => \core\url::make_pluginfile_url($file->get_contextid(), 'local_nika', 'ticket', $ticket->id, '/', $file->get_filename())->out(false),
                'name' => $file->get_filename(),
                'video' => str_starts_with($file->get_mimetype(), 'video/'),
            ], self::files($ticket->id)),
        ];
    }

    /**
     * Forget the files and the technical details of reports that are long finished. The line in the list stays, and so do the awards.
     */
    public static function clean(): void {
        global $DB;
        $days = setting::get('tickets_keep');
        if (!$days) {
            return;
        }
        $old = $DB->get_fieldset_select(
            'local_nika_ticket',
            'id',
            "status IN ('done', 'declined') AND timemodified < ?",
            [time() - $days * DAYSECS],
        );
        foreach ($old as $id) {
            get_file_storage()->delete_area_files(\context_system::instance()->id, 'local_nika', 'ticket', $id);
            $DB->set_field('local_nika_ticket', 'device', '', ['id' => $id]);
        }
    }

    /**
     * Delete the reports of people with everything that belongs to them.
     *
     * @param int[] $userids
     */
    public static function forget(array $userids): void {
        global $DB;
        foreach (array_keys($DB->get_records_list('local_nika_ticket', 'userid', $userids, '', 'id')) as $id) {
            get_file_storage()->delete_area_files(\context_system::instance()->id, 'local_nika', 'ticket', $id);
            $DB->delete_records('local_nika_change', ['item' => 'ticket', 'itemid' => $id]);
            $DB->delete_records('local_nika_ticket', ['id' => $id]);
        }
    }
}
