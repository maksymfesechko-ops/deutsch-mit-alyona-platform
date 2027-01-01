<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace assignfeedback_nika;

/**
 * One possible mistake in a text: where it is, what is wrong, what would be right.
 *
 * @package    assignfeedback_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hint {
    /** Kinds of mistakes. Each has an explanation in the language of the reader: the string kind_*. */
    public const KINDS = [
        'order', 'orderafter', 'clause', 'bracket', 'nicht', 'dative', 'sein', 'participle',
        'agreement', 'verb', 'capital', 'spelling', 'compound', 'comma', 'other',
    ];

    /**
     * Constructor.
     *
     * @param string $kind one of KINDS
     * @param string $before the sentence up to the mistake
     * @param string $wrong
     * @param string $after the rest of the sentence
     * @param string $right the correction, may be empty
     * @param string $message German explanation of the checker, kept only for the kind "other"
     */
    public function __construct(
        /** @var string */
        public readonly string $kind,
        /** @var string */
        public readonly string $before,
        /** @var string */
        public readonly string $wrong,
        /** @var string */
        public readonly string $after,
        /** @var string */
        public readonly string $right = '',
        /** @var string */
        public readonly string $message = '',
    ) {
    }

    /**
     * Name of the hint in the form. The same mistake in the same sentence keeps it.
     *
     * @return string
     */
    public function key(): string {
        return 'h' . substr(sha1("$this->kind\n$this->before\n$this->wrong\n$this->after"), 0, 12);
    }

    /**
     * The same mistake with the teacher's correction.
     *
     * @param string $right
     * @return self
     */
    public function corrected(string $right): self {
        return new self($this->kind, $this->before, $this->wrong, $this->after, $right, $this->message);
    }

    /**
     * Data for the template.
     *
     * @return array
     */
    public function export(): array {
        return [
            'before' => $this->before, 'wrong' => $this->wrong, 'after' => $this->after, 'right' => $this->right,
            'why' => $this->kind === 'other' ? $this->message : get_string("kind_$this->kind", 'assignfeedback_nika'),
            'german' => $this->kind === 'other',
        ];
    }

    /**
     * Hints as text for the database and the form.
     *
     * @param self[] $hints
     * @return string
     */
    public static function encode(array $hints): string {
        return json_encode(array_values(array_map('get_object_vars', $hints)), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Hints from text. Whatever does not look like a hint is left out.
     *
     * @param string $json
     * @return self[] by key
     */
    public static function decode(string $json): array {
        $hints = [];
        foreach ((array) json_decode($json, true) as $row) {
            if (!is_array($row) || !in_array($row['kind'] ?? '', self::KINDS, true)) {
                continue;
            }
            $texts = array_map(
                fn($name) => is_string($row[$name] ?? null) ? $row[$name] : '',
                ['before', 'wrong', 'after', 'right', 'message'],
            );
            $hint = new self($row['kind'], ...$texts);
            $hints[$hint->key()] = $hint;
        }
        return $hints;
    }
}
