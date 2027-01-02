<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Upgrade steps.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_nika_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026122703) {
        $table = new xmldb_table('local_nika_request');
        $fields = [
            new xmldb_field('timing', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'unsure', 'format'),
            new xmldb_field('accesskey', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'status'),
            new xmldb_field('trialtime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'accesskey'),
            new xmldb_field('timeinvited', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'trialtime'),
            new xmldb_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timeinvited'),
            new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        foreach ($DB->get_records('local_nika_request', null, '', 'id, timecreated') as $request) {
            $request->accesskey = random_string(32);
            $request->timemodified = $request->timecreated;
            $DB->update_record('local_nika_request', $request);
        }
        $dbman->change_field_notnull($table, new xmldb_field('accesskey', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null, 'status'));
        $index = new xmldb_index('accesskey', XMLDB_INDEX_UNIQUE, ['accesskey']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        if (!$dbman->table_exists('local_nika_lesson')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_nika_lesson');
        }
        upgrade_plugin_savepoint(true, 2026122703, 'local', 'nika');
    }

    if ($oldversion < 2026122705) {
        \local_nika\today::simplify();
        upgrade_plugin_savepoint(true, 2026122705, 'local', 'nika');
    }

    if ($oldversion < 2026122706) {
        set_config('langlist', 'ru,uk,de,en');
        upgrade_plugin_savepoint(true, 2026122706, 'local', 'nika');
    }

    if ($oldversion < 2026122800) {
        foreach (['material', 'cohort', 'order', 'entry', 'posting', 'refund', 'attendance', 'gate', 'change'] as $name) {
            if (!$dbman->table_exists("local_nika_$name")) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', "local_nika_$name");
            }
        }
        $table = new xmldb_table('local_nika_request');
        $field = new xmldb_field('timing');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        $table = new xmldb_table('local_nika_word');
        foreach (['translation', 'exampletranslation'] as $name) {
            $default = $name === 'translation' ? null : '';
            $dbman->change_field_precision($table, new xmldb_field($name, XMLDB_TYPE_CHAR, '1333', null, XMLDB_NOTNULL, null, $default));
        }
        $table = new xmldb_table('local_nika_lesson');
        $fields = [
            new xmldb_field('groupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'studentid'),
            new xmldb_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'planned', 'timestart'),
            new xmldb_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null, 'status'),
            new xmldb_field('timereminded', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'note'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        // Lessons of the only group there was so far.
        $DB->execute("UPDATE {local_nika_lesson}
                         SET groupid = COALESCE((SELECT MIN(g.id) FROM {groups} g
                                                  WHERE g.courseid = {local_nika_lesson}.courseid AND g.idnumber = 'nika-group'), 0)
                       WHERE studentid = 0");
        foreach ($DB->get_fieldset_select('groups', 'id', "idnumber = 'nika-group'") as $groupid) {
            $DB->insert_record('local_nika_cohort', (object) ['groupid' => $groupid, 'timecreated' => time()]);
        }
        upgrade_plugin_savepoint(true, 2026122800, 'local', 'nika');
    }

    if ($oldversion < 2026122900) {
        foreach (['local_nika_teacher', 'local_nika_window', 'local_nika_absence'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        $table = new xmldb_table('local_nika_lesson');
        $field = new xmldb_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'groupid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // So far an approved lesson that students could see had no state of its own.
        $DB->execute("UPDATE {local_nika_material} SET status = 'published'
                       WHERE status = 'approved' AND sectionid IN (SELECT id FROM {course_sections} WHERE visible = 1)");
        // The only teacher so far.
        $teacher = $DB->get_field('user', 'id', ['username' => 'alyona', 'deleted' => 0]);
        if (!$DB->record_exists('local_nika_teacher', [])) {
            $id = \local_nika\teacher::create((int) $teacher);
            $DB->set_field('local_nika_lesson', 'teacherid', $id);
        }
        upgrade_plugin_savepoint(true, 2026122900, 'local', 'nika');
    }

    if ($oldversion < 2026122901) {
        // With several courses the number of a lesson no longer tells which words belong to it.
        $table = new xmldb_table('local_nika_material');
        $field = new xmldb_field('deckid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'sectionid');
        if (!$DB->get_manager()->field_exists($table, $field)) {
            $DB->get_manager()->add_field($table, $field);
        }
        $DB->execute('UPDATE {local_nika_material} SET deckid = COALESCE((SELECT MIN(d.id) FROM {local_nika_deck} d WHERE d.sortorder = {local_nika_material}.number), 0) WHERE number > 0');
        upgrade_plugin_savepoint(true, 2026122901, 'local', 'nika');
    }

    if ($oldversion < 2026123000) {
        foreach (['local_nika_product', 'local_nika_demo', 'local_nika_goal', 'local_nika_training'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        // Later upgrades may change the tables, so the columns stand here as they were.
        $columns = [
            ['local_nika_request', 'source', XMLDB_TYPE_CHAR, '20', null],
            ['local_nika_request', 'score', XMLDB_TYPE_INTEGER, '3', '-1'],
            ['local_nika_request', 'answers', XMLDB_TYPE_CHAR, '100', null],
            ['local_nika_request', 'lang', XMLDB_TYPE_CHAR, '10', null],
            ['local_nika_request', 'demoid', XMLDB_TYPE_INTEGER, '10', '0'],
            ['local_nika_cohort', 'product', XMLDB_TYPE_CHAR, '20', 'START'],
            ['local_nika_order', 'answer', XMLDB_TYPE_CHAR, '10', null],
            ['local_nika_order', 'answerreason', XMLDB_TYPE_CHAR, '20', null],
            ['local_nika_order', 'answernote', XMLDB_TYPE_CHAR, '255', null],
            ['local_nika_order', 'report', XMLDB_TYPE_INTEGER, '10', '0'],
            ['local_nika_entry', 'category', XMLDB_TYPE_CHAR, '20', null],
            ['local_nika_entry', 'product', XMLDB_TYPE_CHAR, '20', null],
        ];
        foreach ($columns as [$name, $column, $type, $length, $default]) {
            $table = new xmldb_table($name);
            $field = new xmldb_field($column, $type, $length, null, XMLDB_NOTNULL, null, $default);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table('local_nika_order');
        $field = new xmldb_field('teacherword', XMLDB_TYPE_TEXT);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $DB->set_field('local_nika_entry', 'category', 'other', ['type' => 'expense', 'category' => '']);
        // The offer moves into the register of products and waits for a new confirmation.
        \local_nika\product::seed();
        foreach (['offerprice', 'offerstart', 'offerschedule', 'economy', 'confirmed_price', 'confirmed_finance'] as $name) {
            unset_config($name, 'local_nika');
        }
        set_config('offerapproved', 0, 'local_nika');
        upgrade_plugin_savepoint(true, 2026123000, 'local', 'nika');
    }

    if ($oldversion < 2027010120) {
        // Cards from mistakes, also from the tests students have already finished.
        foreach ($DB->get_fieldset_sql('SELECT DISTINCT courseid FROM {local_nika_material}') as $courseid) {
            \local_nika\cards::add((int) $courseid);
            $attempts = $DB->get_fieldset_sql(
                "SELECT t.id FROM {quiz_attempts} t JOIN {quiz} q ON q.id = t.quiz WHERE q.course = ? AND t.state = 'finished' AND t.preview = 0 ORDER BY t.id",
                [$courseid],
            );
            array_map(fn($id) => \block_spacedeck\task\extract_attempt::queue((int) $id), $attempts);
        }
        upgrade_plugin_savepoint(true, 2027010120, 'local', 'nika');
    }

    if ($oldversion < 2027010150) {
        foreach (['local_nika_consent', 'local_nika_talk'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_plugin_savepoint(true, 2027010150, 'local', 'nika');
    }

    if ($oldversion < 2027010200) {
        $table = new xmldb_table('local_nika_lesson');
        foreach ([
            new xmldb_field('timebegun', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0),
            new xmldb_field('step', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, 0),
        ] as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        foreach (['local_nika_mark', 'local_nika_admission'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_plugin_savepoint(true, 2027010200, 'local', 'nika');
    }

    if ($oldversion < 2027010230) {
        set_config('langlist', implode(',', array_keys(\local_nika\site::LANGUAGES)));
        upgrade_plugin_savepoint(true, 2027010230, 'local', 'nika');
    }

    if ($oldversion < 2027010240) {
        foreach (['local_nika_request', 'local_nika_demo'] as $name) {
            $table = new xmldb_table($name);
            $field = new xmldb_field('test', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, 0);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
                $DB->set_field($name, 'test', (int) \local_nika\ledger::is_test());
            }
        }
        upgrade_plugin_savepoint(true, 2027010240, 'local', 'nika');
    }

    if ($oldversion < 2027010270) {
        if (!$dbman->table_exists('local_nika_ticket')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_nika_ticket');
        }
        upgrade_plugin_savepoint(true, 2027010270, 'local', 'nika');
    }

    return true;
}
