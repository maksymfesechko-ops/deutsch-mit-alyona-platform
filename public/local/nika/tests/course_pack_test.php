<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The course as it is delivered: every question is there, and students see nothing the teacher has not approved.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(course_pack::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(material::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(trainer::class)]
final class course_pack_test extends \advanced_testcase {
    /**
     * Drafts stay closed, also at their direct address. Approval opens one lesson, not the others.
     */
    public function test_load(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $pack = new course_pack(course_pack::folder());
        $course = $pack->load();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $seen = fn(): array => array_filter(get_fast_modinfo($course->id, $student->id)->get_cms(), fn($cm) => $cm->uservisible);

        // Every question of the files is in the course.
        $files = glob(course_pack::folder() . '/{ru,pruefung/ru}/*.gift', GLOB_BRACE);
        $written = array_sum(array_map(fn($file) => preg_match_all('/^::/m', file_get_contents($file)), $files));
        $this->assertSame($written, $pack->questions);
        $this->assertCount(10, material::lesson_names($course->id));
        $this->assertCount(0, $seen());
        $this->assertSame([], trainer::decks($student->id));

        // Homework takes voice, pictures and texts, not programs or web pages.
        $types = $DB->get_fieldset('assign_plugin_config', 'value', ['plugin' => 'file', 'name' => 'filetypeslist']);
        $this->assertNotEmpty($types);
        foreach ($types as $type) {
            $this->assertStringContainsString('audio', $type);
        }

        $lesson = current(array_filter(material::all($course->id), fn($material) => $material->number == 1));
        material::set_status($lesson->id, 'approved');
        $this->assertCount(0, $seen());
        material::set_status($lesson->id, 'published');
        $this->assertCount(7, $seen());
        $this->assertCount(1, trainer::decks($student->id));
        material::set_status($lesson->id, 'outdated', 'A mistake');
        $this->assertCount(0, $seen());
    }

    /**
     * Only one of the two languages is shown.
     */
    public function test_languages(): void {
        $this->resetAfterTest();
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        $text = course_pack::both('Имя: <span lang="de">Name</span>.', 'Ім’я: <span lang="de">Name</span>.');
        // The tests have only the English language pack: then the first language is shown, and only that one.
        $shown = strip_tags(format_text($text, FORMAT_HTML, ['context' => \context_system::instance()]));
        $this->assertSame('Имя: Name.', trim($shown));
    }
}
