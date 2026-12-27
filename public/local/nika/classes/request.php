<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Trial lesson requests: from the form to the student account.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use stdClass;

/**
 * Trial lesson requests: from the form to the student account.
 *
 * Every request has a personal link. It opens the trial lesson and, later, lets the student create their own login.
 */
class request {
    /** @var string[] Statuses, the same as in the school's CRM. */
    public const STATUSES = ['new', 'inprogress', 'scheduled', 'attended', 'student', 'declined', 'noanswer'];

    /** @var string[] Self-assessed levels. */
    public const LEVELS = ['zero', 'a1', 'a2', 'unsure'];

    /** @var string[] Lesson formats. Only the group is on offer, the other one is kept for later. */
    public const FORMATS = ['group', 'single'];

    /** @var string[] Statuses after which the request is deleted when its time is up. */
    public const CLOSED = ['student', 'declined', 'noanswer'];

    /** @var int How long before the trial lesson the room opens, in seconds. */
    private const OPENS = 30 * MINSECS;

    /** @var int How long after the start the room stays open, in seconds. */
    private const CLOSES = 3 * HOURSECS;

    /** @var int How long a new student may create their login, in seconds. */
    private const INVITATION = 14 * DAYSECS;

    /** @var int The most requests accepted in one hour. */
    private const HOURLY_LIMIT = 40;

    /**
     * Fields of the form that are missing or wrong.
     *
     * @param string[] $values name, contact, level, goal
     * @return string[] names of the fields, each under its own name
     */
    public static function missing(array $values): array {
        $wrong = array_filter([
            'name' => $values['name'] === '' || \core_text::strlen($values['name']) > 100,
            'contact' => \core_text::strlen($values['contact']) < 5 || \core_text::strlen($values['contact']) > 150,
            'level' => !in_array($values['level'], self::LEVELS, true),
        ]);
        return array_combine(array_keys($wrong), array_keys($wrong));
    }

    /**
     * Save a new request and tell the people who handle requests.
     *
     * @param stdClass $data checked name, contact, level and goal
     * @return bool false when too many requests arrive at once
     */
    public static function create(stdClass $data): bool {
        global $DB;
        if ($DB->count_records_select('local_nika_request', 'timecreated > ?', [time() - HOURSECS]) >= self::HOURLY_LIMIT) {
            return false;
        }
        $DB->insert_record('local_nika_request', (object) [
            'name' => $data->name,
            'contact' => $data->contact,
            'level' => $data->level,
            'format' => 'group',
            'goal' => \core_text::substr($data->goal, 0, 1000),
            'status' => 'new',
            'accesskey' => random_string(32),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        // The email carries no personal details, they stay on the school's server.
        $list = (new \core\url('/local/nika/requests.php'))->out(false);
        foreach (get_users_by_capability(\context_system::instance(), 'local/nika:managerequests') as $user) {
            $strings = get_string_manager();
            email_to_user(
                $user,
                \core_user::get_noreply_user(),
                $strings->get_string('mail_subject', 'local_nika', null, $user->lang),
                $strings->get_string('mail_text', 'local_nika', $list, $user->lang),
            );
        }
        return true;
    }

    /**
     * The request behind a personal link.
     *
     * @param string $key
     * @return stdClass|null null when the link is wrong or no longer valid
     */
    public static function by_key(string $key): ?stdClass {
        global $DB;
        if (strlen($key) !== 32) {
            return null;
        }
        $request = $DB->get_record('local_nika_request', ['accesskey' => $key]);
        return $request && !in_array($request->status, ['declined', 'noanswer'], true) ? $request : null;
    }

    /**
     * The personal link of a request.
     *
     * @param stdClass $request
     * @return \core\url
     */
    public static function link(stdClass $request): \core\url {
        return new \core\url('/local/nika/visit.php', ['k' => $request->accesskey]);
    }

    /**
     * Change the status, the format and the time of the trial lesson.
     *
     * @param stdClass $request
     * @param string $status
     * @param string $format
     * @param int $trialtime 0 when there is no time yet
     * @param int $groupid the group a new student joins, 0 for none
     * @param string $reason
     */
    public static function update(stdClass $request, string $status, string $format, int $trialtime, int $groupid = 0, string $reason = ''): void {
        global $DB;
        if (!in_array($status, self::STATUSES, true) || !in_array($format, self::FORMATS, true)) {
            throw new \invalid_parameter_exception('Unknown status or format');
        }
        if ($trialtime && $trialtime != $request->trialtime && in_array($status, ['new', 'inprogress'], true)) {
            $status = 'scheduled';
        }
        $change = ['id' => $request->id, 'status' => $status, 'format' => $format, 'trialtime' => $trialtime, 'timemodified' => time()];
        if ($status === 'student' && $request->status !== 'student') {
            $change['timeinvited'] = time();
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('local_nika_request', (object) $change);
        audit::log('request', $request->id, $request->status, $status, $reason);
        if ($status === 'student' && $format === 'group' && $groupid && !$request->userid) {
            orders::place($groupid, ['requestid' => $request->id]);
        }
        $transaction->allow_commit();
    }

    /**
     * The order that came out of a request.
     *
     * @param stdClass $request
     * @return stdClass|null
     */
    public static function order(stdClass $request): ?stdClass {
        global $DB;
        return $DB->get_record_select('local_nika_order', "requestid = ? AND status <> 'cancelled'", [$request->id], '*', IGNORE_MULTIPLE) ?: null;
    }

    /**
     * The room of a trial lesson on the video server.
     *
     * @param stdClass $request
     * @return string
     */
    public static function room(stdClass $request): string {
        return "trial-$request->id";
    }

    /**
     * Whether the guest may enter the trial lesson now.
     *
     * @param stdClass $request
     * @return bool
     */
    public static function is_open(stdClass $request): bool {
        return $request->status === 'scheduled' && $request->trialtime - self::OPENS <= time() && !self::is_over($request);
    }

    /**
     * Whether the time of the trial lesson has passed.
     *
     * @param stdClass $request
     * @return bool
     */
    public static function is_over(stdClass $request): bool {
        return $request->trialtime + self::CLOSES < time();
    }

    /**
     * Whether the person behind the request may create a login now.
     *
     * @param stdClass $request
     * @return bool
     */
    public static function is_invited(stdClass $request): bool {
        return $request->status === 'student' && !$request->userid && $request->timeinvited + self::INVITATION > time()
            && self::order($request)?->status !== 'waiting';
    }

    /**
     * What is wrong with the details of a new login.
     *
     * @param string[] $values firstname, lastname, email, password
     * @return string[] messages under the names of the fields
     */
    public static function account_errors(array $values): array {
        global $DB;
        $errors = [];
        foreach (['firstname', 'lastname'] as $field) {
            if ($values[$field] === '' || \core_text::strlen($values[$field]) > 100) {
                $errors[$field] = get_string($values[$field] === '' ? 'required' : 'maximumchars', '', 100);
            }
        }
        if (!validate_email($values['email']) || strlen($values['email']) > 100) {
            $errors['email'] = get_string('invalidemail');
        } else if ($DB->record_exists_select('user', 'LOWER(email) = LOWER(?) AND deleted = 0', [$values['email']])) {
            $errors['email'] = get_string('emailexists');
        }
        $problem = '';
        if (!check_password_policy($values['password'], $problem)) {
            $errors['password'] = trim(html_to_text($problem, 0, false));
        }
        return $errors;
    }

    /**
     * Create the student's own login and enrol them in the course.
     *
     * @param stdClass $request
     * @param stdClass $data checked form data: firstname, lastname, email, password
     * @return stdClass the new user
     */
    public static function create_account(stdClass $request, stdClass $data): stdClass {
        global $CFG, $DB;
        require_once("$CFG->dirroot/user/lib.php");
        require_once("$CFG->dirroot/group/lib.php");

        $transaction = $DB->start_delegated_transaction();
        // One link makes one account, even when the form is sent twice.
        $select = 'id = ? AND userid = 0';
        if (!$DB->record_exists_select('local_nika_request', "$select AND status = 'student'", [$request->id])) {
            throw new \core\exception\moodle_exception('visit_invalid', 'local_nika');
        }
        $userid = user_create_user((object) [
            'username' => "student$request->id",
            'password' => $data->password,
            'firstname' => $data->firstname,
            'lastname' => $data->lastname,
            'email' => $data->email,
            'confirmed' => 1,
            'auth' => 'manual',
            'mnethostid' => $CFG->mnet_localhost_id,
            'lang' => current_language(),
        ]);
        $courseid = self::courseid();
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], '*', MUST_EXIST);
        $role = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        enrol_get_plugin('manual')->enrol_user($instance, $userid, $role);
        foreach ($DB->get_records('local_nika_order', ['requestid' => $request->id, 'status' => 'accepted']) as $order) {
            $DB->update_record('local_nika_order', (object) ['id' => $order->id, 'userid' => $userid, 'timemodified' => time()]);
            groups_add_member($order->groupid, $userid);
        }
        $DB->update_record('local_nika_request', (object) ['id' => $request->id, 'userid' => $userid, 'timemodified' => time()]);
        $transaction->allow_commit();
        return \core_user::get_user($userid, '*', MUST_EXIST);
    }

    /**
     * The course new students join.
     *
     * @return int
     */
    public static function courseid(): int {
        global $DB;
        return (int) $DB->get_field('course', 'id', ['shortname' => course_pack::COURSE], MUST_EXIST);
    }

    /**
     * Delete closed requests that are older than the school keeps them.
     */
    public static function delete_old(): void {
        global $DB;
        $days = (int) get_config('local_nika', 'keepdays');
        if ($days <= 0) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal(self::CLOSED);
        $DB->delete_records_select('local_nika_request', "status $in AND timemodified < ?", [...$params, time() - $days * DAYSECS]);
    }
}
