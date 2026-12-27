<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');

/**
 * Reads the Russian and the Ukrainian file of a test together, so that one question holds both languages.
 */
class bilingual_import extends \qformat_gift {
    /** @var string Html shown above the questions, for example a text to read. */
    private string $introduction = '';

    /** @var string[] Lines of the second file. */
    private array $second = [];

    /**
     * Give the second language and the text above the questions.
     *
     * @param string $file
     * @param string $introduction
     */
    public function set_second(string $file, string $introduction = ''): void {
        $this->second = explode("\n", str_replace("\r", '', file_get_contents($file)));
        $this->introduction = $introduction;
    }

    #[\Override]
    protected function readquestions($lines) {
        $first = parent::readquestions($lines);
        $second = parent::readquestions($this->second);
        if (count($first) !== count($second)) {
            throw new \coding_exception('The two languages have a different number of questions');
        }
        $questions = array_map($this->merge(...), $first, $second);
        if ($this->introduction !== '') {
            array_unshift($questions, $this->defaultquestion());
            $questions[0]->qtype = 'description';
            $questions[0]->name = 'text';
            $questions[0]->questiontext = $this->introduction;
            $questions[0]->questiontextformat = FORMAT_HTML;
            $questions[0]->defaultmark = 0;
            $questions[0]->length = 0;
            $questions[0]->generalfeedback = '';
        }
        return $questions;
    }

    /**
     * Put two versions of a value together.
     *
     * @param mixed $first
     * @param mixed $second
     * @return mixed
     */
    private function merge(mixed $first, mixed $second): mixed {
        if (is_object($first)) {
            return (object) $this->merge((array) $first, (array) $second);
        }
        if (is_array($first)) {
            foreach ($first as $key => $value) {
                $first[$key] = $key === 'name' ? $value : $this->merge($value, $second[$key]);
            }
            return $first;
        }
        return is_string($first) && $first !== $second ? course_pack::both($first, $second) : $first;
    }
}
