<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The calculator gives the same cents as the financial model of the school.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(economy::class)]
final class economy_test extends \advanced_testcase {
    public function test_control_examples(): void {
        $this->resetAfterTest();
        $data = json_decode(file_get_contents(__DIR__ . '/fixtures/economy_cases.json'), true);
        $this->assertEqualsCanonicalizing(array_column($data['params'], 'name'), array_keys(economy::PARAMS));
        foreach ($data['params'] as $param) {
            $this->assertEquals($param['base'], economy::PARAMS[$param['name']][0], $param['name']);
        }
        $this->assertNotEmpty($data['cases']);
        foreach ($data['cases'] as $case) {
            $input = array_map(floatval(...), $case['input']) + array_map(fn($param) => (float) $param[0], economy::PARAMS);
            $result = array_intersect_key(economy::calculate($input), $case['expected']);
            // The model rounds halves to the even digit.
            $this->assertEqualsWithDelta($case['expected'], $result, 0.00011, $case['name']);
        }
    }

    public function test_save(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        teacher::create(0);
        $this->assertEqualsWithDelta(1.3125, economy::lesson_hours(), 0.0001);
        economy::save(['price_new' => 144, 'hours_week' => 6]);
        $this->assertEquals(144, economy::params()['price_new']);
        $this->assertEquals(6, teacher::get()->hours);
        $this->expectExceptionMessage(get_string('economy_wrong', 'local_nika', get_string('economy_seats', 'local_nika')));
        economy::save(['seats' => 9]);
    }
}
