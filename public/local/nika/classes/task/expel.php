<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika\task;

use local_nika\classroom;

/**
 * Keeps a person who lost access out of a live lesson until every pass in their browser has expired.
 */
class expel extends \core\task\adhoc_task {
    /** @var int How long to watch, in seconds. The video server hands out passes for ten minutes while a lesson runs. */
    private const WATCH = 11 * MINSECS;

    /**
     * Put the person out now and keep watching.
     *
     * @param string $room
     * @param string $identity
     */
    public static function start(string $room, string $identity): void {
        if (classroom::remove($room, $identity)) {
            self::again($room, $identity, time() + self::WATCH);
        }
    }

    #[\Override]
    public function execute() {
        $data = $this->get_custom_data();
        classroom::remove($data->room, $data->identity);
        if (time() < $data->until) {
            self::again($data->room, $data->identity, $data->until);
        }
    }

    /**
     * Look again in a minute.
     *
     * @param string $room
     * @param string $identity
     * @param int $until
     */
    private static function again(string $room, string $identity, int $until): void {
        $task = new self();
        $task->set_custom_data(['room' => $room, 'identity' => $identity, 'until' => $until]);
        $task->set_next_run_time(time() + MINSECS);
        \core\task\manager::queue_adhoc_task($task);
    }
}
