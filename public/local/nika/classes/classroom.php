<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Live lessons on the school's own LiveKit server.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

use Firebase\JWT\JWT;

/**
 * Live lessons on the school's own LiveKit server.
 *
 * Every mini-group has a room, and every student a private one.
 */
class classroom {
    /** @var int How long a pass may be used to enter, in seconds. The page asks for a new one when the student enters. */
    private const PASS_LIFETIME = 60;

    /** @var string[] Texts the page script needs. */
    private const STRINGS = [
        'wait', 'waitstudent', 'you', 'teacher', 'screenof', 'nodevice', 'failed', 'lost', 'left', 'reconnecting', 'handup', 'noscreen',
    ];

    /**
     * Whether the video server is configured.
     *
     * @return bool
     */
    public static function is_ready(): bool {
        $config = get_config('local_nika');
        return !empty($config->videourl) && !empty($config->videokey) && !empty($config->videosecret);
    }

    /**
     * Name of a room on the video server.
     *
     * @param int $courseid
     * @param int $groupid
     * @param int $studentid 0 for the room of the group
     * @return string
     */
    public static function room(int $courseid, int $groupid, int $studentid): string {
        return "course-$courseid" . ($studentid ? "-student-$studentid" : "-group-$groupid");
    }

    /**
     * Students of a course who can have private lessons.
     *
     * @param \context_course $context
     * @return string[] full names by user id
     */
    public static function students(\context_course $context): array {
        $users = get_enrolled_users($context, '', 0, 'u.*', 'u.firstname, u.lastname', 0, 0, true);
        $teachers = get_users_by_capability($context, 'local/nika:teach', 'u.id');
        return array_map(fullname(...), array_diff_key($users, $teachers));
    }

    /**
     * Whether a user may enter a room of a course they have access to.
     *
     * @param \context_course $context
     * @param int $groupid
     * @param int $studentid 0 for the room of the group
     * @param int $userid
     * @return bool
     */
    public static function can_enter(\context_course $context, int $groupid, int $studentid, int $userid): bool {
        if (has_capability('local/nika:teach', $context, $userid)) {
            return $studentid ? isset(self::students($context)[$studentid]) : isset(cohort::all($context->instanceid)[$groupid]);
        }
        if (!is_enrolled($context, $userid, '', true)) {
            return false;
        }
        return $studentid ? $studentid === $userid : isset(cohort::of($context, $userid)[$groupid]);
    }

    /**
     * The pass of the current user for a room, or an error when they may not enter.
     *
     * @param int $courseid
     * @param int $groupid
     * @param int $studentid
     * @return string
     */
    public static function own_pass(int $courseid, int $groupid, int $studentid): string {
        global $USER;
        $context = \context_course::instance($courseid);
        $teacher = has_capability('local/nika:teach', $context);
        if (!self::can_enter($context, $groupid, $studentid, (int) $USER->id)) {
            throw new \core\exception\moodle_exception('classroom_noaccess', 'local_nika');
        }
        if (!$teacher && !$studentid && !orders::may_attend((int) $USER->id, $groupid)) {
            throw new \core\exception\moodle_exception('classroom_unpaid', 'local_nika');
        }
        if (!$teacher && !self::is_door_open($courseid, $groupid, $studentid)) {
            throw new \core\exception\moodle_exception('classroom_early', 'local_nika', '', setting::get('class_opens'));
        }
        return self::pass(self::room($courseid, $groupid, $studentid), "user-$USER->id", $USER->firstname, $teacher, $teacher ? [] : self::rights());
    }

    /**
     * Whether students may enter a room now. Without a limit it is always open, otherwise only around a lesson.
     *
     * @param int $courseid
     * @param int $groupid
     * @param int $studentid
     * @return bool
     */
    private static function is_door_open(int $courseid, int $groupid, int $studentid): bool {
        global $DB;
        $minutes = setting::get('class_opens');
        // A lesson the teacher has just recorded may still be going on.
        return !$minutes || $DB->record_exists_select(
            'local_nika_lesson',
            "courseid = ? AND groupid = ? AND studentid = ? AND status IN ('planned', 'delivered') AND timestart > ? AND timestart <= ?",
            [$courseid, $studentid ? 0 : $groupid, $studentid, time() - max(schedule::RUNNING, availability::length()), time() + $minutes * MINSECS],
        );
    }

    /**
     * What a pass says about students when they may not show their screen.
     *
     * @return array claims for pass()
     */
    public static function rights(): array {
        return setting::get('class_screen') ? [] : ['video' => ['canPublishSources' => ['camera', 'microphone']]];
    }

    /**
     * Put a person out of a room at once.
     *
     * @param string $room
     * @param string $identity
     * @return bool whether the person was there
     */
    public static function remove(string $room, string $identity): bool {
        global $CFG;
        if (!self::is_ready()) {
            return false;
        }
        require_once($CFG->libdir . '/filelib.php');
        $config = get_config('local_nika');
        $pass = JWT::encode([
            'iss' => $config->videokey,
            'nbf' => time() - 10,
            'exp' => time() + self::PASS_LIFETIME,
            'video' => ['roomAdmin' => true, 'room' => $room],
        ], $config->videosecret, 'HS256');
        $curl = new \curl(['ignoresecurity' => true]);
        $curl->setHeader(["Authorization: Bearer $pass", 'Content-Type: application/json']);
        $server = preg_replace('/^ws/', 'http', rtrim($config->videourl, '/'));
        $curl->post("$server/twirp/livekit.RoomService/RemoveParticipant", json_encode(['room' => $room, 'identity' => $identity]), ['CURLOPT_TIMEOUT' => 5]);
        return !$curl->get_errno() && $curl->get_info()['http_code'] === 200;
    }

    /**
     * A person lost their place in a group or a course: end their lesson. Their browser may hold a pass for some more minutes,
     * so a task keeps checking.
     *
     * @param \core\event\base $event
     */
    public static function expel(\core\event\base $event): void {
        global $DB;
        $userid = (int) $event->relateduserid;
        $groups = $event instanceof \core\event\group_member_removed ? [$event->objectid]
            : $DB->get_fieldset_select('groups', 'id', 'courseid = ?', [$event->courseid]);
        foreach ($groups as $groupid) {
            task\expel::start(self::room($event->courseid, (int) $groupid, 0), "user-$userid");
        }
        if (!$event instanceof \core\event\group_member_removed) {
            task\expel::start(self::room($event->courseid, 0, $userid), "user-$userid");
        }
    }

    /**
     * Course of the current user: where their next live lesson is. Without one it is the first course of a teacher and the latest
     * one of a student. An administrator takes part in no course and sees the first one of the school.
     *
     * @return int 0 for none
     */
    public static function my_course(): int {
        global $DB, $USER;
        $courseids = array_keys(enrol_get_my_courses());
        sort($courseids);
        $courseid = (int) reset($courseids);
        if (count($courseids) > 1) {
            $teacher = has_capability('local/nika:teach', \context_course::instance($courseid));
            [$in, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
            $mine = '(l.studentid = :userid OR EXISTS (SELECT 1 FROM {groups_members} m WHERE m.groupid = l.groupid AND m.userid = :memberid))';
            $next = $DB->get_records_sql(
                "SELECT l.id, l.courseid FROM {local_nika_lesson} l WHERE l.courseid $in AND l.status = 'planned' AND l.timestart > :time"
                    . ($teacher ? '' : " AND $mine") . ' ORDER BY l.timestart, l.id',
                $params + ['time' => time() - schedule::RUNNING] + ($teacher ? [] : ['userid' => $USER->id, 'memberid' => $USER->id]),
                0,
                1,
            );
            $courseid = (int) ($next ? reset($next)->courseid : ($teacher ? $courseid : end($courseids)));
        }
        if (!$courseid && ($school = (int) $DB->get_field('course', 'id', ['shortname' => course_pack::COURSE]))) {
            $courseid = has_capability('local/nika:teach', \context_course::instance($school)) ? $school : 0;
        }
        return $courseid;
    }

    /**
     * Courses with groups in which the current user teaches, and the first course of the school.
     *
     * @return string[] short names by course id
     */
    public static function teaching(): array {
        global $DB;
        $courses = $DB->get_records_sql_menu(
            'SELECT c.id, c.shortname FROM {course} c
              WHERE c.shortname = ? OR EXISTS (SELECT 1 FROM {groups} g JOIN {local_nika_cohort} k ON k.groupid = g.id WHERE g.courseid = c.id) ORDER BY c.id',
            [course_pack::COURSE],
        );
        return array_filter($courses, fn($id) => has_capability('local/nika:teach', \context_course::instance($id)), ARRAY_FILTER_USE_KEY);
    }

    /**
     * The given course, or the first one of the current user.
     *
     * @param int $courseid
     * @return int
     */
    public static function courseid(int $courseid): int {
        require_login(null, false);
        $courseid = $courseid ?: self::my_course();
        if (!$courseid) {
            redirect(new \core\url('/my/courses.php'), get_string('classroom_nocourse', 'local_nika'));
        }
        return $courseid;
    }

    /**
     * Address of a room.
     *
     * @param int $courseid
     * @param int $groupid
     * @param int $studentid 0 for the room of the group
     * @return \core\url
     */
    public static function url(int $courseid, int $groupid, int $studentid): \core\url {
        return new \core\url('/local/nika/classroom.php', ['id' => $courseid] + ($studentid ? ['student' => $studentid] : ['group' => $groupid]));
    }

    /**
     * Print the whole live lesson page.
     *
     * @param array $lesson title, backurl and room; optional teacher, courseid, groupid, studentid, next, rooms, desk: data of the teacher's desk, and visit: the key of a trial lesson
     */
    public static function show(array $lesson): void {
        global $CFG, $OUTPUT, $PAGE, $USER;
        $lesson += ['teacher' => false, 'courseid' => 0, 'groupid' => 0, 'studentid' => 0, 'next' => '', 'rooms' => [], 'visit' => '', 'desk' => null];
        $ready = self::is_ready();
        if ($ready) {
            $PAGE->requires->js_call_amd('local_nika/classroom', 'init');
            if ($lesson['desk']) {
                $PAGE->requires->js_call_amd('local_nika/desk', 'init');
            }
        }
        $strings = [];
        foreach (self::STRINGS as $key) {
            $strings[$key] = get_string("classroom_$key", 'local_nika');
        }
        $names = material::lesson_names($lesson['courseid'] ?: request::courseid());
        echo $OUTPUT->header();
        echo $OUTPUT->render_from_template('local_nika/classroom', [
            'ready' => $ready,
            'teacher' => $lesson['teacher'],
            'desk' => $lesson['desk'],
            'courseurl' => $lesson['backurl']->out(false),
            'brandurl' => "$CFG->wwwroot/theme/nika/site/img/brand.svg",
            'chat' => (bool) setting::get('class_chat'),
            'stickers' => $lesson['visit'] ? [] : ticket::stickers((int) $USER->id),
            'ticketurl' => !$lesson['visit'] && ticket::is_open() ? (new \core\url('/local/nika/ticket.php'))->out(false) : '',
            'screen' => $lesson['teacher'] || setting::get('class_screen'),
            'face' => $lesson['teacher'] ? null : teacher::face(),
            'nikaurl' => $OUTPUT->image_url('nika-wave', 'theme')->out(false),
            'roomname' => $lesson['title'],
            'next' => $lesson['next'],
            'hasrooms' => count($lesson['rooms']) > 1,
            'rooms' => $lesson['rooms'],
            'lessons' => array_map(fn($number, $name) => ['number' => $number, 'name' => $name], array_keys($names), $names),
            'config' => $ready ? json_encode([
                'server' => get_config('local_nika', 'videourl'),
                'library' => (new \core\url('/local/nika/vendor/livekit/livekit-client.umd.js', ['v' => '2.26.3']))->out(false),
                'room' => $lesson['room'],
                'courseid' => $lesson['courseid'],
                'groupid' => $lesson['groupid'],
                'studentid' => $lesson['studentid'],
                'visit' => $lesson['visit'],
                'teacher' => $lesson['teacher'],
                'microphone' => $lesson['teacher'] || setting::get('class_mic'),
                'camera' => $lesson['teacher'] || setting::get('class_cam'),
                'strings' => $strings,
                'stickers' => ticket::STICKERS,
                'stickerurl' => "$CFG->wwwroot/theme/nika/site/img/sticker-",
            ], JSON_UNESCAPED_UNICODE) : '',
        ]);
        echo $OUTPUT->footer();
    }

    /**
     * A signed pass for one person and one room.
     *
     * @param string $room
     * @param string $identity unique in the room
     * @param string $name shown to the others
     * @param bool $teacher
     * @param array $more claims that are added or replace the usual ones
     * @return string empty when the video server is not configured
     */
    public static function pass(string $room, string $identity, string $name, bool $teacher, array $more = []): string {
        if (!self::is_ready()) {
            return '';
        }
        $config = get_config('local_nika');
        return JWT::encode(array_replace_recursive([
            'iss' => $config->videokey,
            'sub' => $identity,
            'name' => $name,
            'metadata' => json_encode(['teacher' => $teacher]),
            'nbf' => time() - 30,
            'exp' => time() + self::PASS_LIFETIME,
            'video' => [
                'room' => $room,
                'roomJoin' => true,
                'canPublish' => true,
                'canPublishData' => true,
                'canSubscribe' => true,
                'canUpdateOwnMetadata' => false,
            ],
        ], $more), $config->videosecret, 'HS256');
    }
}
