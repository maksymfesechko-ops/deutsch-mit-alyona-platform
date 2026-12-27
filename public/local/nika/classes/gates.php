<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The fourteen gates before the first public sale. A gate nobody has checked is not passed.
 */
class gates {
    /** @var string[] Results of a check. */
    public const STATUSES = ['pass', 'fail', 'blocked', 'notrun'];

    /** @var string[] Gates and who answers for them. */
    public const GATES = [
        'BR01' => 'tech', 'BR02' => 'alyona', 'BR03' => 'tech', 'BR04' => 'alyona', 'BR05' => 'maksym', 'BR06' => 'maksym', 'BR07' => 'tech',
        'BR08' => 'tech', 'BR09' => 'tech', 'BR10' => 'tech', 'BR11' => 'tech', 'BR12' => 'tech', 'BR13' => 'both', 'BR14' => 'both',
    ];

    /**
     * Write down a check. Earlier checks stay.
     *
     * @param string $code
     * @param string $status
     * @param string $version
     * @param string $actual what the check has shown
     * @param string $evidence where to see it
     */
    public static function record(string $code, string $status, string $version, string $actual, string $evidence): void {
        global $DB, $USER;
        if (!isset(self::GATES[$code]) || !in_array($status, self::STATUSES, true)) {
            throw new \invalid_parameter_exception('Unknown gate or status');
        }
        if ($status === 'pass' && (trim($evidence) === '' || trim($version) === '')) {
            throw new \core\exception\moodle_exception('gate_evidence', 'local_nika');
        }
        $DB->insert_record('local_nika_gate', (object) [
            'code' => $code,
            'status' => $status,
            'version' => $version,
            'actual' => $actual,
            'evidence' => $evidence,
            'userid' => $USER->id,
            'timecreated' => time(),
        ]);
    }

    /**
     * The last check of every gate.
     *
     * @return \stdClass[] by code
     */
    public static function latest(): array {
        global $DB;
        $last = $DB->get_records_sql('SELECT g.code, g.* FROM {local_nika_gate} g JOIN (SELECT code, MAX(id) AS id FROM {local_nika_gate} GROUP BY code) m ON m.id = g.id');
        $gates = [];
        foreach (array_keys(self::GATES) as $code) {
            $gates[$code] = $last[$code] ?? (object) ['code' => $code, 'status' => 'notrun', 'version' => '', 'actual' => '', 'evidence' => '', 'userid' => 0, 'timecreated' => 0];
        }
        return $gates;
    }

    /**
     * Whether the school may open: every gate passed.
     *
     * @return bool
     */
    public static function is_go(): bool {
        return !array_filter(self::latest(), fn($gate) => $gate->status !== 'pass');
    }
}
