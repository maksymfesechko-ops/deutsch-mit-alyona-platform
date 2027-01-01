<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_nika;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/resourcelib.php');

use stdClass;

/**
 * Builds a course from a folder with lessons: START from content/start, its continuations from content/start-2 and so on. Nothing in it is approved, students cannot see it.
 */
class course_pack {
    /** @var string Short name of the course. */
    public const COURSE = 'START';

    /** @var int Questions loaded. */
    public int $questions = 0;

    /** @var string State of the materials: ready for the internal test only if the manifest says so for every lesson. */
    private string $status = 'draft';

    /** @var stdClass The new course. */
    private stdClass $course;

    /**
     * Prepare loading.
     *
     * @param string $dir folder with ru, uk, lehrer, pruefung and manifest.csv
     */
    public function __construct(private readonly string $dir) {
        if (!is_readable("$dir/manifest.csv")) {
            throw new \coding_exception("No course content in $dir");
        }
    }

    /**
     * The course that follows: START 2 after START, START 3 after START 2.
     *
     * @param int $courseid
     * @return int 0 when nothing follows
     */
    public static function next(int $courseid): int {
        global $DB;
        $name = (string) $DB->get_field('course', 'shortname', ['id' => $courseid]);
        if (!preg_match('/^' . self::COURSE . '(?: (\d+))?$/', $name, $match)) {
            return 0;
        }
        return (int) $DB->get_field('course', 'id', ['shortname' => self::COURSE . ' ' . ((int) ($match[1] ?? 1) + 1)]);
    }

    /**
     * Where the lessons are: the real ones when they are installed, otherwise the sample from the open repository.
     *
     * @return string
     */
    public static function folder(): string {
        global $CFG;
        $real = "$CFG->root/content/start";
        return is_dir($real) ? $real : "$CFG->root/sample/start";
    }

    /**
     * One text in both languages. The German words inside get a neutral tag, because the language filter ends at the first span.
     *
     * @param string $ru
     * @param string $uk
     * @return string
     */
    public static function both(string $ru, string $uk): string {
        $plain = fn($text) => trim(preg_replace('~<span lang="de">(.*?)</span>~s', '<i lang="de">$1</i>', $text));
        return '<span lang="ru" class="multilang">' . $plain($ru) . '</span><span lang="uk" class="multilang">' . $plain($uk) . '</span>';
    }

    /**
     * Create the course.
     *
     * @param string $name full and short name of the course
     * @return stdClass
     */
    public function load(string $name = self::COURSE): stdClass {
        global $DB;
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);

        $manifest = array_map(str_getcsv(...), file("$this->dir/manifest.csv", FILE_IGNORE_NEW_LINES));
        $columns = array_shift($manifest);
        $lessons = array_map(fn($row) => (object) array_combine($columns, $row), $manifest);
        $ready = array_filter($lessons, fn($lesson) => ($lesson->status ?? '') === 'ready_for_internal_testing');
        $this->status = $lessons && count($ready) === count($lessons) ? 'testing' : 'draft';
        // Only the first course asks what a new student already knows.
        $diagnostic = is_file("$this->dir/pruefung/ru/diagnostic.gift");
        $finals = $this->forms();
        $this->course = create_course((object) [
            'fullname' => $name,
            'shortname' => $name,
            'category' => \core_course_category::get_default()->id,
            'format' => 'topics',
            'numsections' => count($lessons) + count($finals) + (int) $diagnostic,
            'enablecompletion' => 1,
            'showactivitydates' => 0,
            'newsitems' => 0,
        ]);

        $sections = array_values($DB->get_records_select('course_sections', 'course = ? AND section > 0', [$this->course->id], 'section'));
        if ($diagnostic) {
            $this->section(array_shift($sections), 'diagnostic', 'test', 0, ['Проверка уровня', 'Перевірка рівня']);
            $this->exam(1, 'diagnostic', ['Проверка уровня', 'Перевірка рівня'], 1);
        }
        $number = (int) preg_replace('/\D/', '', $lessons[0]->id);
        foreach ($lessons as $lesson) {
            $this->lesson(array_shift($sections), $number++, $lesson);
        }
        foreach ($finals as $i => $form) {
            // The last package has a test for each part of the level: A11-A is form A for A1.1.
            [$variant, $level] = array_pad(array_reverse(explode('-', $form)), 2, '');
            $level = $level ? ' ' . preg_replace('/^(\w\d)(\d)$/', '$1.$2', $level) : '';
            $this->section(array_shift($sections), "final$form", 'test', 0, ["Итоговая проверка$level, вариант $variant", "Підсумкова перевірка$level, варіант $variant"]);
            $this->finals(count($lessons) + (int) $diagnostic + $i + 1, $form);
        }
        // Last of all, because hiding a section also closes the direct addresses of everything that is in it.
        foreach ($DB->get_records_select('course_sections', 'course = ? AND section > 0', [$this->course->id]) as $section) {
            course_update_section($this->course, $section, ['visible' => 0]);
        }
        rebuild_course_cache($this->course->id, true);
        cards::add($this->course->id);
        return $this->course;
    }

    /**
     * Forms of the final test in the folder: A and B, or A11-A, A11-B, A1-A and A1-B with the longer code first.
     *
     * @return string[]
     */
    private function forms(): array {
        $forms = array_map(fn($file) => substr(basename($file, '_sprache.gift'), 5), glob("$this->dir/pruefung/ru/final*_sprache.gift"));
        usort($forms, fn($a, $b) => [strlen($b), $a] <=> [strlen($a), $b]);
        return $forms;
    }

    /**
     * Name a section and note that it waits for the teacher.
     *
     * @param stdClass $section
     * @param string $code
     * @param string $kind
     * @param int $number
     * @param string[] $name Russian and Ukrainian
     * @param int $deckid words of the lesson
     */
    private function section(stdClass $section, string $code, string $kind, int $number, array $name, int $deckid = 0): void {
        global $DB;
        $title = self::both(($number ? "$number. " : '') . $name[0], ($number ? "$number. " : '') . $name[1]);
        course_update_section($this->course, $section, ['name' => $title]);
        $hash = hash_init('sha1');
        foreach (glob("$this->dir/{ru,uk,lehrer,pruefung/*}/$code{.,_}*", GLOB_BRACE) as $file) {
            hash_update_file($hash, $file);
        }
        $teacher = $kind === 'test' ? 'pruefung/lehrer' : 'lehrer';
        $DB->insert_record('local_nika_material', (object) [
            'courseid' => $this->course->id,
            'code' => $code,
            'kind' => $kind,
            'number' => $number,
            'name' => self::both($name[0], $name[1]),
            'sectionid' => $section->id,
            'deckid' => $deckid,
            'plan' => $this->file("$teacher/{$code}_plan.html"),
            'listening' => $this->file("$teacher/{$code}_hoeren_text.html"),
            'status' => $this->status,
            'contenthash' => hash_final($hash),
        ]);
    }

    /**
     * One lesson: the text, the words, the tests, the role play and the homework.
     *
     * @param stdClass $section
     * @param int $number
     * @param stdClass $lesson row of the manifest
     */
    private function lesson(stdClass $section, int $number, stdClass $lesson): void {
        global $CFG, $DB;
        $kind = str_starts_with($lesson->id, 'reserve') ? 'reserve' : 'lesson';
        $deckid = $DB->insert_record('local_nika_deck', [
            'name' => self::both("$number. $lesson->title_ru", "$number. $lesson->title_uk"),
            'sortorder' => $number,
        ]);
        $this->section($section, $lesson->id, $kind, $number, [$lesson->title_ru, $lesson->title_uk], $deckid);
        $rows = array_map(
            fn($lang) => array_map(str_getcsv(...), file("$this->dir/$lang/{$lesson->id}_words.csv", FILE_IGNORE_NEW_LINES)),
            ['ru', 'uk'],
        );
        foreach ($rows[0] as $i => [$article, $word, $forms, $translation, $example, $exampletranslation]) {
            $DB->insert_record('local_nika_word', [
                'deckid' => $deckid,
                'article' => $article,
                'word' => $word,
                'forms' => $forms,
                'translation' => self::both($translation, $rows[1][$i][3]),
                'example' => $example,
                'exampletranslation' => self::both($exampletranslation, $rows[1][$i][5]),
            ]);
        }

        $view = ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1];
        $text = $this->text("$lesson->id.html", '', "{$lesson->id}_dialog");
        $this->module('page', $section->section, $view + [
            'name' => self::both('Ситуация, фразы и диалог', 'Ситуація, фрази та діалог'),
            'page' => ['text' => $text, 'format' => FORMAT_HTML, 'itemid' => 0],
            'content' => $text,
            'contentformat' => FORMAT_HTML,
            'display' => RESOURCELIB_DISPLAY_OPEN,
            'printintro' => 0,
            'printlastmodified' => 0,
        ]);
        $this->module('url', $section->section, $view + [
            'name' => self::both('Орешки: слова урока', 'Горішки: слова уроку'),
            'externalurl' => $CFG->wwwroot . '/local/nika/trainer.php?deck=' . $deckid,
            'display' => RESOURCELIB_DISPLAY_OPEN,
        ]);
        $this->quiz($section->section, $lesson->id, ['Практика', 'Практика']);
        $this->quiz($section->section, "{$lesson->id}_lesen", ['Чтение', 'Читання'], ['introduction' => $this->text("{$lesson->id}_lesen.html")]);
        $this->module('label', $section->section, [
            'name' => self::both('Живой урок', 'Живий урок'),
            'introeditor' => [
                'text' => $this->text(["{$lesson->id}_live.html", "{$lesson->id}_rollen.html"]),
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ],
        ]);
        $this->quiz($section->section, "{$lesson->id}_hoeren", cards::LISTENING, [
            // Help with the words before listening. The text of the recording is for the teacher only.
            'introduction' => is_file("$this->dir/ru/{$lesson->id}_hoeren.html") ?
                $this->text("{$lesson->id}_hoeren.html", '', "{$lesson->id}_hoeren") : $this->text([], '', "{$lesson->id}_hoeren"),
        ]);
        $this->homework($section->section, self::both('Домашнее задание', 'Домашнє завдання'), $this->text("{$lesson->id}_homework.html"));
    }

    /**
     * A final test: listening, reading, grammar, writing, speaking.
     *
     * @param int $section
     * @param string $form one of forms()
     */
    private function finals(int $section, string $form): void {
        $code = "final$form";
        $this->exam($section, "{$code}_hoeren", ['Слушание', 'Слухання'], 0, $this->text([], '', "{$code}_hoeren"));
        $this->exam($section, "{$code}_lesen", ['Чтение', 'Читання'], 0, $this->text("{$code}_lesen.html", 'pruefung/'));
        $this->exam($section, "{$code}_sprache", ['Слова и грамматика', 'Слова та граматика']);
        $this->homework($section, self::both('Письмо', 'Письмо'), $this->text("{$code}_schreiben.html", 'pruefung/'));
        $this->homework($section, self::both('Разговор', 'Розмова'), $this->text("{$code}_sprechen.html", 'pruefung/'), false);
    }

    /**
     * A test that keeps its key: one attempt, the student sees only the result.
     *
     * @param int $section
     * @param string $file
     * @param string[] $name
     * @param int $perpage questions on a page, 0 for all
     * @param string $introduction
     */
    private function exam(int $section, string $file, array $name, int $perpage = 0, string $introduction = ''): void {
        $this->quiz($section, $file, $name, [
            'folder' => 'pruefung/',
            'introduction' => $introduction,
            'perpage' => $perpage,
            'settings' => [
                'attempts' => 1, 'preferredbehaviour' => 'deferredfeedback', 'correctnessduring' => 0, 'marksduring' => 0,
                'maxmarksduring' => 0, 'specificfeedbackduring' => 0, 'generalfeedbackduring' => 0, 'rightanswerduring' => 0,
            ] + array_fill_keys(array_merge(...array_map(
                fn($time) => ["attempt$time", "correctness$time", "specificfeedback$time", "generalfeedback$time", "rightanswer$time"],
                ['immediately', 'open', 'closed'],
            )), 0),
        ]);
    }

    /**
     * A test from two GIFT files.
     *
     * @param int $sectionnum
     * @param string $file
     * @param string[] $name
     * @param array $options folder, introduction, perpage, settings
     */
    private function quiz(int $sectionnum, string $file, array $name, array $options = []): void {
        global $DB;
        $introduction = $options['introduction'] ?? '';
        $settings = ($options['settings'] ?? []) + [
            'name' => self::both($name[0], $name[1]),
            'timeopen' => 0, 'timeclose' => 0, 'timelimit' => 0, 'overduehandling' => 'autosubmit', 'graceperiod' => 0,
            'attempts' => 0, 'grademethod' => QUIZ_GRADEHIGHEST, 'grade' => 10, 'sumgrades' => 0, 'decimalpoints' => 0,
            'questiondecimalpoints' => -1, 'navmethod' => 'free', 'shuffleanswers' => 1,
            'preferredbehaviour' => 'immediatefeedback', 'canredoquestions' => 0, 'attemptonlast' => 0,
            'quizpassword' => '', 'subnet' => '', 'browsersecurity' => '-', 'delay1' => 0, 'delay2' => 0,
            'showuserpicture' => 0, 'showblocks' => 0, 'questionsperpage' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1, 'completiongradeitemnumber' => 0,
        ];
        foreach (['during', 'immediately', 'open'] as $time) {
            foreach (['attempt', 'correctness', 'marks', 'maxmarks', 'specificfeedback', 'generalfeedback', 'rightanswer'] as $part) {
                $settings += ["$part$time" => 1];
            }
        }
        $quiz = $this->module('quiz', $sectionnum, $settings);
        $context = \context_module::instance($quiz->coursemodule);
        $folder = $options['folder'] ?? '';
        $importer = new bilingual_import();
        $importer->set_second("$this->dir/{$folder}uk/$file.gift", $introduction);
        $importer->setCategory(question_get_default_category($context->id, true));
        $importer->setCourse($this->course);
        $importer->setContexts([$context]);
        $importer->setFilename("$this->dir/{$folder}ru/$file.gift");
        $importer->setCatfromfile(false);
        $importer->setContextfromfile(false);
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        ob_start();
        $ok = $importer->importpreprocess() && $importer->importprocess();
        $log = ob_get_clean();
        if (!$ok) {
            throw new \coding_exception("Questions of $file were not imported: " . strip_tags($log));
        }
        $record = $DB->get_record('quiz', ['id' => $quiz->instance], '*', MUST_EXIST);
        $perpage = $options['perpage'] ?? ($introduction !== '' ? 0 : 1);
        foreach ($importer->questionids as $i => $questionid) {
            quiz_add_quiz_question($questionid, $record, $perpage ? $i + 1 : 1);
        }
        \mod_quiz\quiz_settings::create($record->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        $this->questions += count($importer->questionids) - ($introduction !== '' ? 1 : 0);
    }

    /**
     * A task the teacher checks.
     *
     * @param int $section
     * @param string $name
     * @param string $text
     * @param bool $handin whether the student hands something in; otherwise only the teacher gives a mark
     */
    private function homework(int $section, string $name, string $text, bool $handin = true): void {
        $this->module('assign', $section, [
            'name' => $name,
            'introeditor' => ['text' => $text, 'format' => FORMAT_HTML, 'itemid' => 0],
            'alwaysshowdescription' => 1, 'submissiondrafts' => 0, 'requiresubmissionstatement' => 0,
            'sendnotifications' => 0, 'sendlatenotifications' => 0, 'sendstudentnotifications' => 1,
            'duedate' => 0, 'cutoffdate' => 0, 'gradingduedate' => 0, 'allowsubmissionsfromdate' => 0, 'grade' => 10,
            'teamsubmission' => 0, 'requireallteammemberssubmit' => 0, 'teamsubmissiongroupingid' => 0, 'blindmarking' => 0,
            'markingworkflow' => 0, 'markingallocation' => 0, 'maxattempts' => -1, 'attemptreopenmethod' => 'untilpass',
            'assignsubmission_onlinetext_enabled' => (int) $handin, 'assignsubmission_file_enabled' => (int) $handin,
            'assignsubmission_file_maxfiles' => 1, 'assignsubmission_file_maxsizebytes' => 20 * 1024 * 1024,
            // A voice message, a photo of the notebook or a text. Telephones save voice as mp4, 3gp or ogg.
            'assignsubmission_file_filetypes' => 'audio,web_image,.heic,.mp4,.3gp,.pdf,.docx,.odt,.txt',
            'assignfeedback_comments_enabled' => 1,
        ] + ($handin ? ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1] : []));
    }

    /**
     * Create an activity.
     *
     * @param string $module
     * @param int $section
     * @param array $data
     * @return stdClass
     */
    private function module(string $module, int $section, array $data): stdClass {
        global $DB;
        return create_module((object) ($data + [
            'modulename' => $module,
            'module' => $DB->get_field('modules', 'id', ['name' => $module], MUST_EXIST),
            'course' => $this->course->id,
            'section' => $section,
            'visible' => 1,
            'visibleoncoursepage' => 1,
            'cmidnumber' => '',
            'groupmode' => 0,
            'groupingid' => 0,
            'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'completion' => COMPLETION_TRACKING_NONE,
        ]));
    }

    /**
     * A text in both languages. Several files become one text, because the filter shows only one of adjoining translations.
     *
     * @param string|string[] $names
     * @param string $folder
     * @param string $audio name of a sound: it stands above the dialogue, or below the text when there is no dialogue
     * @return string empty when there is neither text nor sound
     */
    private function text(string|array $names, string $folder = '', string $audio = ''): string {
        $read = function (string $lang) use ($names, $folder, $audio): string {
            $text = implode("\n", array_map(fn($name) => $this->file("$folder$lang/$name", true), (array) $names));
            $text = audio::phrases($text, $lang);
            $player = $audio === '' ? '' : audio::player(basename($this->dir) . "/$audio.mp3", $lang);
            $dialog = strpos($text, '<ul class="dma-dialog"');
            return $dialog === false ? $text . $player : substr_replace($text, $player, $dialog, 0);
        };
        [$ru, $uk] = [$read('ru'), $read('uk')];
        return $ru . $uk === '' ? '' : self::both($ru, $uk);
    }

    /**
     * Read a file of the package.
     *
     * @param string $path
     * @param bool $required
     * @return string empty when an optional file is missing
     */
    private function file(string $path, bool $required = false): string {
        if (!$required && !is_file("$this->dir/$path")) {
            return '';
        }
        return file_get_contents("$this->dir/$path");
    }
}
