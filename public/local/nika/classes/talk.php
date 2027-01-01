<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Speaking practice with an artificial partner.
 *
 * Every talk has a room of its own on the school's video server: one student and the program server/talk/agent.py. It never enters
 * a live lesson. In a dialogue of a lesson the partner plays the other role. That happens on the school's own server and costs nothing.
 * In a free conversation Claude answers: the words go to Anthropic, so nobody starts without having agreed. Minutes and money of
 * these are counted here, and the program asks here before it connects to the paid service.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class talk {
    /** @var string Name under which the program waits for work on the video server. */
    private const AGENT = 'nika-talk';

    /** @var string What the consent is about. */
    private const CONSENT = 'talk';

    /** @var int Version of the consent text. A new text needs a new consent. */
    public const CONSENT_VERSION = 1;

    /** @var int Seconds the program has to begin. Talks that never began cost nothing. */
    private const START_WAIT = 2 * MINSECS;

    /** @var int The shortest talk worth starting, in seconds. */
    private const SHORTEST = MINSECS;

    /** @var int The most one minute may cost, in millionths of a dollar. The program ends a talk that gets more expensive. */
    private const MINUTE_LIMIT = 10000;

    /** @var string What the topic of a dialogue begins with. The id of the lesson and the role of the student follow. */
    private const LESSON = 'lesson-';

    /** @var string[] Situations of the programme A1 to A2, as the partner is told. */
    public const TOPICS = [
        'free' => 'Ein lockeres Gespräch über den Alltag: Name, Herkunft, Familie, Wohnort, Hobbys, Tagesablauf. Du bist ein freundlicher Gesprächspartner.',
        'cafe' => 'Im Café. Du bist die Bedienung, die lernende Person bestellt Essen und Getränke, fragt nach Preisen und bezahlt.',
        'shop' => 'Im Supermarkt und im Kleidergeschäft. Du bist die Verkäuferin, die lernende Person sucht etwas, fragt nach Größe und Preis.',
        'transport' => 'Am Bahnhof. Du arbeitest an der Information, die lernende Person kauft eine Fahrkarte und fragt nach dem Weg.',
        'flat' => 'Eine Wohnungsbesichtigung. Du vermietest die Wohnung, die lernende Person fragt nach Zimmern, Miete, Kaution und Einzug.',
        'doctor' => 'In der Arztpraxis. Du arbeitest am Empfang, die lernende Person beschreibt einfache Beschwerden und macht einen Termin. Gib keine medizinischen Ratschläge.',
        'work' => 'Auf der Arbeit. Du bist eine neue Kollegin, ihr sprecht über Aufgaben, Arbeitszeiten und Pausen.',
        'phone' => 'Ein Telefonat. Du arbeitest bei einer Behörde, die lernende Person vereinbart oder verschiebt einen Termin.',
    ];

    /** @var float[] How slowly the partner speaks: 1 is the voice as it is. */
    public const PACES = ['slowest' => 1.5, 'slow' => 1.25, 'usual' => 1.0];

    /**
     * Whether the school offers talks.
     *
     * @return bool
     */
    public static function is_open(): bool {
        return setting::get('talkopen') && classroom::is_ready();
    }

    /**
     * Whether the school also offers free conversations, which cost money.
     *
     * @return bool
     */
    public static function is_free_open(): bool {
        return self::is_open() && setting::get('talkfree');
    }

    /**
     * Courses in which a person may practise: as a teacher, or as a student whose next lesson is in order.
     *
     * @param int $userid
     * @return bool[] by id of the course, true for a teacher
     */
    public static function courses(int $userid): array {
        $courses = [];
        foreach (array_keys(enrol_get_users_courses($userid, true)) as $courseid) {
            $context = \context_course::instance($courseid);
            $teacher = has_capability('local/nika:teach', $context, $userid);
            $groups = $teacher ? [] : array_keys(cohort::of($context, $userid));
            if ($teacher || !$groups || array_filter($groups, fn($groupid) => orders::may_attend($userid, $groupid))) {
                $courses[$courseid] = $teacher;
            }
        }
        return $courses;
    }

    /**
     * Whether a person has agreed to the present text.
     *
     * @param int $userid
     * @return bool
     */
    public static function has_consent(int $userid): bool {
        global $DB;
        return $DB->record_exists('local_nika_consent', [
            'userid' => $userid, 'item' => self::CONSENT, 'version' => self::CONSENT_VERSION, 'timewithdrawn' => 0,
        ]);
    }

    /**
     * Note that a person is of age and agrees.
     *
     * @param int $userid
     * @param bool $adult
     * @param bool $agrees
     */
    public static function agree(int $userid, bool $adult, bool $agrees): void {
        global $DB;
        if (!$adult || !$agrees) {
            throw new moodle_exception('talk_needconsent', 'local_nika');
        }
        if (!self::has_consent($userid)) {
            $DB->insert_record('local_nika_consent', (object) [
                'userid' => $userid, 'item' => self::CONSENT, 'version' => self::CONSENT_VERSION, 'timecreated' => time(), 'timewithdrawn' => 0,
            ]);
        }
    }

    /**
     * Take the consent back. A talk that is going on ends.
     *
     * @param int $userid
     */
    public static function withdraw(int $userid): void {
        global $DB;
        $DB->set_field('local_nika_consent', 'timewithdrawn', time(), ['userid' => $userid, 'item' => self::CONSENT, 'timewithdrawn' => 0]);
        foreach ($DB->get_fieldset_select('local_nika_talk', 'id', "userid = ? AND status <> 'ended' AND topic NOT LIKE 'lesson-%' AND timecreated > ?", [$userid, time() - HOURSECS]) as $id) {
            classroom::remove(self::room((int) $id), "user-$userid");
        }
    }

    /**
     * Seconds a person may still talk freely, counted over the last seven days.
     *
     * @param int $userid
     * @return int
     */
    public static function left(int $userid): int {
        global $DB;
        $used = $DB->get_field_sql(
            "SELECT COALESCE(SUM(seconds), 0) FROM {local_nika_talk} WHERE userid = ? AND topic NOT LIKE 'lesson-%' AND timecreated > ? AND (status <> 'new' OR timecreated > ?)",
            [$userid, time() - WEEKSECS, time() - self::START_WAIT],
        );
        return max(0, setting::get('talkweekly') * MINSECS - (int) $used);
    }

    /**
     * Length of the next free conversation of a person in seconds, 0 when nothing is left.
     *
     * @param int $userid
     * @return int
     */
    public static function length(int $userid): int {
        $seconds = min(setting::get('talkminutes') * MINSECS, self::left($userid));
        return $seconds < self::SHORTEST ? 0 : $seconds;
    }

    /**
     * What the school has spent this month, with the highest price of the talks that are going on.
     *
     * @return int millionths of a dollar
     */
    public static function spent(): int {
        global $DB;
        $month = (new \DateTimeImmutable('first day of this month midnight', \core_date::get_server_timezone_object()))->getTimestamp();
        return (int) $DB->get_field_sql(
            "SELECT COALESCE(SUM(cost), 0) FROM {local_nika_talk} WHERE timecreated >= ? AND (status <> 'new' OR timecreated > ?)",
            [$month, time() - self::START_WAIT],
        );
    }

    /**
     * Reserve time and money for a talk and let the current user into its room. The program comes by itself when the room opens.
     *
     * @param string $topic
     * @return array pass, and seconds of the talk
     */
    public static function start(string $topic): array {
        global $DB, $USER;
        $userid = (int) $USER->id;
        $lesson = self::lesson($topic);
        if (!($lesson ? self::is_open() : self::is_free_open()) || !self::courses($userid)) {
            throw new moodle_exception('talk_closed', 'local_nika');
        }
        if (!$lesson && !self::has_consent($userid)) {
            throw new moodle_exception('talk_needconsent', 'local_nika');
        }
        if ($lesson ? !dialogue::all($userid, $lesson[0]) : !in_array($topic, setting::list('talk_topics'), true)) {
            throw new moodle_exception('invalidrecord', 'error');
        }
        $transaction = $DB->start_delegated_transaction();
        try {
            $id = self::reserve($userid, $topic);
            $transaction->allow_commit();
        } catch (moodle_exception $problem) {
            $transaction->rollback($problem);
        }
        // The school's video server learns no name either: nobody else is in the room.
        $pass = classroom::pass(self::room($id), "user-$userid", '', false, [
            'video' => ['canPublishSources' => ['microphone'], 'canPublishData' => false],
            'roomConfig' => [
                'agents' => [['agentName' => self::AGENT, 'metadata' => json_encode(['talk' => $id])]],
                'emptyTimeout' => 30,
                'departureTimeout' => 5,
                'maxParticipants' => 2,
            ],
        ]);
        return ['pass' => $pass, 'seconds' => (int) $DB->get_field('local_nika_talk', 'seconds', ['id' => $id])];
    }

    /**
     * Lesson and role in the topic of a dialogue.
     *
     * @param string $topic
     * @return int[] empty for a free conversation
     */
    private static function lesson(string $topic): array {
        return preg_match('~^' . self::LESSON . '([1-9]\d{0,9})-([01])$~', $topic, $match) ? [(int) $match[1], (int) $match[2]] : [];
    }

    /**
     * Count the minutes and the highest price of a talk before it begins.
     *
     * @param int $userid
     * @param string $topic
     * @return int id of the talk
     */
    private static function reserve(int $userid, string $topic): int {
        global $DB;
        // One after another, so that two clicks or two students do not spend the same money twice.
        $DB->get_record_sql("SELECT id FROM {config_plugins} WHERE plugin = 'local_nika' AND name = 'version' FOR UPDATE", [], MUST_EXIST);
        $busy = "userid = ? AND (status = 'new' AND timecreated > ? OR status = 'running' AND timestart + seconds > ?)";
        if ($DB->record_exists_select('local_nika_talk', $busy, [$userid, time() - 20, time()])) {
            throw new moodle_exception('talk_running', 'local_nika');
        }
        $lesson = self::lesson($topic);
        $seconds = $lesson ? setting::get('talkminutes') * MINSECS : self::length($userid);
        if (!$seconds) {
            throw new moodle_exception('talk_nominutes', 'local_nika');
        }
        $cost = $lesson ? 0 : intdiv($seconds * self::MINUTE_LIMIT, MINSECS);
        if (!$lesson && self::spent() + $cost > setting::get('talkbudget') * 1000000) {
            throw new moodle_exception('talk_nobudget', 'local_nika');
        }
        return $DB->insert_record('local_nika_talk', (object) [
            'userid' => $userid, 'topic' => $topic, 'lang' => current_language(), 'status' => 'new', 'seconds' => $seconds, 'cost' => $cost,
            'timecreated' => time(), 'timestart' => 0,
        ]);
    }

    /**
     * Name of the room of a talk.
     *
     * @param int $id
     * @return string
     */
    private static function room(int $id): string {
        return "talk-$id";
    }

    /**
     * Answer the program of the partner. Only it and the video server know the secret that signs the message.
     *
     * @param string $token claims: talk and event, at the end also seconds and cost
     * @return array|null what to do, null when the message is not accepted
     */
    public static function report(string $token): ?array {
        $config = get_config('local_nika');
        if (!classroom::is_ready()) {
            return null;
        }
        try {
            $claims = JWT::decode($token, new Key($config->videosecret, 'HS256'));
        } catch (\Exception) {
            return null;
        }
        // Passes for the rooms are signed with the same secret, and every student has seen one. They have no such audience.
        if (($claims->iss ?? '') !== $config->videokey || ($claims->aud ?? '') !== self::AGENT || empty($claims->exp)) {
            return null;
        }
        return match ($claims->event ?? '') {
            'start' => self::begin((int) $claims->talk),
            'end' => self::finish((int) $claims->talk, (int) $claims->seconds, (int) $claims->cost),
            default => null,
        };
    }

    /**
     * The program is in the room and asks whether it may begin. Every talk begins once.
     *
     * @param int $id
     * @return array|null
     */
    private static function begin(int $id): ?array {
        global $DB;
        $talk = $DB->get_record('local_nika_talk', ['id' => $id]);
        if (!$talk || $talk->status !== 'new' || $talk->timecreated < time() - self::START_WAIT) {
            return null;
        }
        $userid = (int) $talk->userid;
        $lesson = self::lesson($talk->topic);
        $dialogue = $lesson && self::is_open() ? dialogue::all($userid, $lesson[0])[$lesson[0]] ?? null : null;
        if ($lesson ? !$dialogue : !self::is_free_open() || !self::has_consent($userid)) {
            return null;
        }
        $DB->update_record('local_nika_talk', (object) ['id' => $id, 'status' => 'running', 'timestart' => time()]);
        $order = [
            'seconds' => (int) $talk->seconds,
            'pace' => self::PACES[setting::get('talk_pace')],
            'tries' => setting::get('talk_tries'),
            'silence' => setting::get('talk_silence'),
        ];
        if ($dialogue) {
            $own = $dialogue->roles[$lesson[1]];
            return $order + ['lines' => array_map(fn($line) => ['own' => $line[0] === $own, 'text' => $line[1]], $dialogue->lines)];
        }
        return $order + ['maxcost' => (int) $talk->cost, 'task' => self::TOPICS[$talk->topic], 'lang' => $talk->lang];
    }

    /**
     * A talk is over: count what it really took.
     *
     * @param int $id
     * @param int $seconds
     * @param int $cost millionths of a dollar
     * @return array|null
     */
    private static function finish(int $id, int $seconds, int $cost): ?array {
        global $DB;
        $talk = $DB->get_record('local_nika_talk', ['id' => $id]);
        if (!$talk || $talk->status === 'new') {
            return null;
        }
        if ($talk->status === 'running') {
            $DB->update_record('local_nika_talk', (object) [
                'id' => $id, 'status' => 'ended', 'seconds' => max(0, min($seconds, (int) $talk->seconds)), 'cost' => max(0, $cost),
            ]);
        }
        return [];
    }

    /**
     * Minutes, rounded down, for people.
     *
     * @param int $seconds
     * @return int
     */
    public static function minutes(int $seconds): int {
        return intdiv($seconds, MINSECS);
    }
}
