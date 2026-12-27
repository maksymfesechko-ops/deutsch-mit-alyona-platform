<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

/**
 * The diagnostic, trainings and the report: the control examples of the curriculum.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(service::class)]
final class service_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->content(json_decode(file_get_contents(__DIR__ . '/fixtures/service.json'), true));
    }

    protected function tearDown(): void {
        $this->content(null);
        parent::tearDown();
    }

    /**
     * Use other texts and questions than the installed ones.
     *
     * @param array|null $data
     */
    private function content(?array $data): void {
        (new \ReflectionProperty(service::class, 'data'))->setValue(null, $data);
    }

    /**
     * First answers about one topic.
     *
     * @param string $topic
     * @param string $answers digits, 1 is right
     * @param int $day
     * @return array[]
     */
    private function answers(string $topic, string $answers, int $day = 10): array {
        return array_map(fn($digit) => ['topic' => $topic, 'correct' => $digit === '1', 'day' => $day], str_split($answers));
    }

    public function test_bands(): void {
        foreach (range(0, 20) as $score) {
            $band = match (true) {
                $score < 6 => 'zu_frueh',
                $score < 8 => 'grenze_unten',
                $score < 16 => 'passt',
                $score < 18 => 'grenze_oben',
                default => 'zu_hoch',
            };
            $this->assertSame($band, service::diagnose(str_pad(str_repeat('1', $score), 20, '0'))['band'], "Score $score");
        }
    }

    public function test_topics_of_the_diagnostic(): void {
        $answers = implode('', array_map(fn($topic) => (int) in_array($topic, ['verben', 'satz', 'fragen', 'wege']), service::data()['diag']));
        $found = service::diagnose($answers);
        $this->assertSame(9, $found['score']);
        $this->assertEqualsCanonicalizing(['artikel', 'zeit'], $found['weak']);
        $this->assertSame(['verben', 'satz'], $found['strong']);
        $this->assertCount(2, service::diagnose(str_repeat('0', 20))['weak']);
    }

    public function test_recommendations(): void {
        $this->assertSame([], service::recommend($this->answers('zeit', '00'), 10), 'Too few answers');
        $this->assertSame([], service::recommend($this->answers('zeit', '11100'), 10), '60 % is enough');
        $mixed = [...$this->answers('zeit', '100'), ...$this->answers('satz', '000'), ...$this->answers('wege', '0100')];
        $this->assertSame(['satz', 'wege'], service::recommend($mixed, 10), 'The weakest first, two at most');
        $this->assertSame([], service::recommend($this->answers('zeit', '000', 1), 30), 'Old answers do not count');
        $better = [...$this->answers('zeit', '0000', 5), ...$this->answers('zeit', '111111', 9)];
        $this->assertSame([], service::recommend($better, 10), 'Only the last six count');
    }

    public function test_spacing(): void {
        $steps = [[0, 5, 0, [1, 3]], [1, 6, 3, [2, 10]], [2, 5, 10, [3, 24]], [3, 6, 24, [4, null]], [2, 4, 10, [0, 11]]];
        foreach ($steps as [$step, $right, $day, $expected]) {
            $this->assertSame($expected, service::next_training($step, $right, $day));
        }
        $user = $this->getDataGenerator()->create_user();
        service::save_training($user->id, 'zeit', 6);
        // A second good training on the same day is practice and not a step.
        service::save_training($user->id, 'zeit', 6);
        global $DB;
        $this->assertEquals(1, $DB->get_field('local_nika_training', 'step', ['userid' => $user->id]));
        service::save_training($user->id, 'zeit', 2);
        $this->assertEquals(0, $DB->get_field('local_nika_training', 'step', ['userid' => $user->id]));
    }

    public function test_questions(): void {
        $question = service::questions('zeit')[0];
        $this->assertSame('drei', $question['options'][$question['right']]);
        $this->assertSame('10', service::mark([$question, ['number' => 2] + $question], [1 => (string) $question['right'], 2 => 'x']));
    }

    public function test_report(): void {
        $good = [
            'besucht' => 8, 'hausaufgaben' => 8, 'woerter' => 90, 'kann' => [], 'diag' => [], 'jetzt' => [], 'wort' => 'x', 'naechstes_frei' => false,
            'teile' => ['hoerenlesen' => 6, 'sprache' => 6, 'schreiben' => 6, 'sprechen' => 12],
        ];
        $spoke = ['teile' => ['sprechen' => 11] + $good['teile']];
        $done = service::report($good, 'ru');
        $this->assertSame(['weiter', true, false], [$done['state'], $done['ready'], $done['offer']]);
        $this->assertTrue(service::report(['naechstes_frei' => true] + $good, 'ru')['offer']);
        $weak = service::report($spoke + ['jetzt' => ['satz' => [1, 6]]] + $good, 'ru');
        $this->assertSame(['wiederholen', ['satz']], [$weak['state'], $weak['weak']]);
        $repeat = service::report($spoke + $good, 'ru');
        $this->assertSame('Сначала потренируйте: разговор. Преподаватель подскажет, с чего начать.', $repeat['next']);
        $missing = service::report(['teile' => ['hoerenlesen' => 9]] + $good, 'ru');
        $this->assertSame(['unvollstaendig', false, null], [$missing['state'], $missing['ready'], $missing['next']]);
        $this->assertFalse(service::report(['wort' => ' '] + $good, 'ru')['ready']);
        foreach (['ru', 'uk'] as $lang) {
            $all = service::report(['jetzt' => ['satz' => [1, 6]], 'diag' => ['satz' => [1, 3]]] + $good, $lang);
            $this->assertStringNotContainsString('{{', json_encode($all));
        }
    }
}
