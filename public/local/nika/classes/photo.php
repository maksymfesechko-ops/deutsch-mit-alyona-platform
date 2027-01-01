<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * The photograph of a lesson.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_nika;

/**
 * Chooses a photograph that fits the theme of a lesson. The pictures are in theme/nika/site/photo.
 */
class photo {
    /** @var string[] Photograph => words of the Russian or Ukrainian title, the first match counts. */
    private const THEMES = [
        'freundinnen' => 'знакомств|соседка|подруг|праздник|подарок',
        'u3' => 'числа|время|даты|район|гамбург|город',
        'haende' => 'распорядок|один день|привычк|утро',
        'kaese' => 'покупк|цены|упаковк|магазин|рынок|едим|заказ и доставк|салат',
        'cafe' => 'кафе|заказ|ресторан|счёт',
        'bahnhof' => 'транспорт|поезд|вокзал|пересадк|билет',
        'fenster' => 'отпуск|отел|поломка',
        'arzt' => 'врач|аптек|болит|больниц|здоров|самочувств|прививк|приём|сон$',
        'rathaus' => 'суббота|ведомств|справк|документ|закон|выборы|страховк|налог',
        'kisten' => 'переезж|переезд|новосель|почт|посылк',
        'haus' => 'соседи|в доме|правила дома|аренд|хозяйк|управляющ',
        'balkon' => 'квартир|жиль|комнат|ремонт',
        'werkstatt' => 'работ|смена|профес|коллег|ausbildung|начальн|проект|команд',
        'papiere' => 'письм|договор|жалоб|рекламац|кредит|бюджет|деньги|отчёт|резюме|услови',
        'telefon' => 'телефон|звон|новости|радио|подкаст|интернет|сети|экран',
        'tisch' => 'вопросы и ответы|спор|дебат|обсужд|разговор|переговор|круглый стол|соглас|договорит|уступ',
        'heft' => 'слова|учить|экзамен|курс|школ|лекци|текст|эссе|план|sprachbausteine|проверка|глагол',
    ];

    /** @var string[] For lessons about the language itself. */
    private const OTHER = ['tee', 'karte', 'alster', 'heft', 'freundinnen', 'kanal', 'tisch', 'fenster', 'cafe'];

    /**
     * The name of the photograph.
     *
     * @param string $title title of the lesson in any languages
     * @param int $number a number that stays the same for the lesson
     * @return string
     */
    public static function of(string $title, int $number = 0): string {
        $title = \core_text::strtolower(strip_tags($title));
        foreach (self::THEMES as $photo => $words) {
            if (preg_match("/$words/u", $title)) {
                return $photo;
            }
        }
        return self::OTHER[$number % count(self::OTHER)];
    }

    /**
     * Address of the photograph.
     *
     * @param string $name
     * @param bool $small
     * @return string
     */
    public static function url(string $name, bool $small = false): string {
        return (new \core\url("/theme/nika/site/photo/$name" . ($small ? '-s' : '') . '.webp'))->out(false);
    }
}
