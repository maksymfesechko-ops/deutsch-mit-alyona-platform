<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

use core\exception\moodle_exception;

/**
 * The map of the system: who sees it, what it says about the school and which files it gives away.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(system_map::class)]
final class system_map_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course(['shortname' => course_pack::COURSE, 'numsections' => 10]);
    }

    /**
     * The blocks of the map by name.
     *
     * @return array[]
     */
    private static function blocks(): array {
        return array_column(system_map::export()['blocks'], null, 'id');
    }

    /**
     * Only the owner and the responsible teacher see the map.
     */
    public function test_access(): void {
        $this->assertTrue(system_map::is_installed());
        $this->assertTrue(system_map::may_see());
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->assertTrue(system_map::may_see());
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->assertFalse(system_map::may_see());
        $this->setGuestUser();
        $this->assertFalse(system_map::may_see());
        $this->setUser(null);
        $this->assertFalse(system_map::may_see());
        $this->expectException(moodle_exception::class);
        system_map::require_see();
    }

    /**
     * A finished block that is not switched on says so with its reason. A plan stays a plan.
     */
    public function test_states(): void {
        $before = self::blocks();
        $this->assertSame('work', $before['plain']['state']);
        $this->assertSame(['later', 'Not yet.'], [$before['later']['state'], $before['later']['why']]);
        $this->assertSame(['off', 'No pay'], [$before['need-pay']['state'], $before['need-pay']['why']]);
        $this->assertSame('work', $before['need-cards']['state']);
        $this->assertArrayNotHasKey('needs', $before['need-pay']);

        set_config('pay_text', 'IBAN DE00', 'local_nika');
        set_config('enabled', 0, 'block_spacedeck');
        $after = self::blocks();
        $this->assertSame('work', $after['need-pay']['state']);
        $this->assertSame('off', $after['need-cards']['state']);
    }

    /**
     * Every module is there with its settings. A teacher gets links only to what a teacher may open.
     */
    public function test_modules_and_pages(): void {
        $map = system_map::export();
        $this->assertSame(array_keys(setting::MODULES), array_keys($map['modules']));
        foreach ($map['modules'] as $key => $module) {
            $this->assertStringContainsString("module=$key", $module['url']);
            $this->assertCount(count(setting::MODULES[$key]), $module['settings']);
        }

        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $map = system_map::export();
        $this->assertSame('', $map['modules']['plan']['url']);
        $this->assertNotSame('', $map['modules']['homework']['url']);
        $pages = implode(' ', array_column($map['blocks'][0]['pages'], 'url'));
        $this->assertStringContainsString('journal.php', $pages);
        foreach (['economy', 'products', 'control', 'gates', 'launch'] as $page) {
            $this->assertStringNotContainsString("$page.php", $pages);
        }
    }

    /**
     * Numbers show what waits, and nothing about the people behind them.
     */
    public function test_numbers(): void {
        global $DB;
        $numbers = fn() => array_filter(array_column(system_map::export()['nodes'], 'count', 'id'));
        $this->assertSame([], $numbers());
        $request = [
            'name' => 'Oksana Geheim', 'contact' => 'oksana@example.com', 'status' => 'new', 'test' => (int) ledger::is_test(),
            'timecreated' => time(), 'timemodified' => time(),
        ];
        $DB->insert_record('local_nika_request', (object) $request);
        $this->assertSame(['count-requests' => 'requests: 1'], $numbers());
        $this->assertStringNotContainsString('Geheim', json_encode(system_map::export()));
    }

    /**
     * Only the files of the page are given away.
     */
    public function test_files(): void {
        $this->assertFileExists(system_map::path('map.js'));
        $this->assertStringContainsString('f=map.js', system_map::url('map.js'));
        foreach (['map.json', '../map/map.js', 'zoom.js', ''] as $name) {
            $this->assertNull(system_map::path($name), $name);
            $this->assertSame('', system_map::url($name), $name);
        }
    }
}
