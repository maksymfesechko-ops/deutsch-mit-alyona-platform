<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use stdClass;

/**
 * Mini-groups: a group of the course with a number of seats.
 */
class cohort {
    /**
     * Create a group.
     *
     * @param int $courseid
     * @param string $name
     * @param int $seats 0 for as many as the product has
     * @return int id of the course group
     */
    public static function create(int $courseid, string $name, int $seats = 0): int {
        global $CFG, $DB;
        require_once("$CFG->dirroot/group/lib.php");
        $product = product::get();
        $transaction = $DB->start_delegated_transaction();
        $groupid = groups_create_group((object) ['courseid' => $courseid, 'name' => $name]);
        $DB->insert_record('local_nika_cohort', (object) [
            'groupid' => $groupid,
            'seats' => $seats > 0 ? min($product->seats, $seats) : $product->seats,
            'product' => $product->code,
            'test' => (int) ledger::is_test(),
            'timecreated' => time(),
        ]);
        $transaction->allow_commit();
        return $groupid;
    }

    /**
     * Groups of a course, newest last.
     *
     * @param int $courseid
     * @return stdClass[] by group id: id, name, seats, status, test, taken, waiting
     */
    public static function all(int $courseid): array {
        global $DB;
        $groups = $DB->get_records_sql(
            'SELECT g.id, g.name, c.seats, c.status, c.test FROM {groups} g JOIN {local_nika_cohort} c ON c.groupid = g.id WHERE g.courseid = ? ORDER BY g.id',
            [$courseid],
        );
        foreach ($groups as $group) {
            $group->taken = orders::taken($group->id);
            $group->waiting = $DB->count_records('local_nika_order', ['groupid' => $group->id, 'status' => 'waiting']);
        }
        return $groups;
    }

    /**
     * Groups a person belongs to. A teacher belongs to all of them.
     *
     * @param \context_course $context
     * @param int $userid
     * @return stdClass[] by group id
     */
    public static function of(\context_course $context, int $userid): array {
        $all = self::all($context->instanceid);
        if (has_capability('local/nika:teach', $context, $userid)) {
            return $all;
        }
        return array_filter($all, fn($group) => groups_is_member($group->id, $userid));
    }
}
