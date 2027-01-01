<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Drafts of the legal pages. German is the binding language, so there is one version. Not checked by a lawyer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

return [
    'impressum' => [
        ['type' => 'legal', 'title' => 'Impressum', 'html' => '
<h2>Angaben gemäß § 5 DDG</h2>
<p><mark>{legalname}</mark><br>Deutsch mit Alyona<br><mark>{address}</mark> Hamburg</p>
<h2>Kontakt</h2>
<p>Telefon: {phone}<br>E-Mail: <a href="mailto:{email}">{email}</a></p>
<h2>Umsatzsteuer</h2>
<p><mark>[Umsatzsteuer-Identifikationsnummer oder Wirtschafts-Identifikationsnummer, falls vorhanden]</mark></p>
<h2>Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV</h2>
<p><mark>[Name und Anschrift, nur bei journalistisch-redaktionellen Beiträgen nötig]</mark></p>
<h2>Verbraucherstreitbeilegung</h2>
<p><mark>[Bestätigen: Wir sind nicht bereit und nicht verpflichtet, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.]</mark></p>'],
    ],
    'datenschutz' => [
        ['type' => 'legal', 'title' => 'Datenschutzerklärung', 'html' => '
<h2>1. Verantwortliche Stelle</h2>
<p><mark>[Name und Anschrift wie im Impressum]</mark><br>E-Mail: <a href="mailto:{email}">{email}</a></p>
<h2>2. Aufruf der Website</h2>
<p>Beim Aufruf verarbeitet der Server technisch notwendige Daten wie IP-Adresse, Zeitpunkt, aufgerufene Seite und Browsertyp, um die Website sicher bereitzustellen (Art. 6 Abs. 1 lit. f DSGVO). Hosting: <mark>[Anbieter, Serverstandort, Speicherdauer der Protokolle]</mark>.</p>
<h2>3. Cookies</h2>
<p>Die Website setzt ein technisch notwendiges Sitzungs-Cookie, zum Beispiel für die Sprachwahl und die Anmeldung im Kursbereich (§ 25 Abs. 2 TDDDG). Werbe- und Analyse-Cookies werden nicht eingesetzt.</p>
<h2>4. Anfrage zur Probestunde</h2>
<p>Wir speichern Name, Kontaktangabe, Sprachniveau, gewünschtes Format, passende Zeiten und Ihr Ziel, um Ihre Anfrage zu beantworten und einen Termin zu vereinbaren (Art. 6 Abs. 1 lit. b DSGVO). Abgeschlossene Anfragen werden nach <mark>[180 Tagen, Frist bestätigen]</mark> gelöscht.</p>
<h2>5. Kursbereich</h2>
<p>Für Lernende speichern wir Zugangsdaten, Unterrichtstermine, Testergebnisse, Hausaufgaben, Kommentare der Lehrkraft und den Lernstand im Worttrainer, um den Unterricht durchzuführen (Art. 6 Abs. 1 lit. b DSGVO). Löschung: <mark>[Frist nach Kursende festlegen]</mark>.</p>
<h2>6. WhatsApp und E-Mail</h2>
<p>Wenn Sie uns über WhatsApp oder E-Mail schreiben, verarbeiten auch diese Anbieter Ihre Daten. <mark>[Anbieter, Rechtsgrundlage und Drittlandübermittlung ergänzen]</mark>.</p>
<h2>7. Videounterricht</h2>
<p>Der Live-Unterricht läuft über unseren eigenen Videoserver (Software LiveKit). Dabei werden Vorname, IP-Adresse, Bild, Ton und Chatnachrichten übertragen, um die Stunde durchzuführen (Art. 6 Abs. 1 lit. b DSGVO). Die Stunden werden nicht aufgezeichnet, der Chat wird nicht gespeichert. Serverstandort: <mark>[ergänzen]</mark>.</p>
' . (\local_nika\talk::is_open() ? '<h2>7a. Sprechübung mit dem Programm</h2>
<p>Lernende können die Dialoge der Lektionen laut mit einem Programm üben. Die Stimme wird nur auf unserem Server verarbeitet, in Text umgewandelt und sofort verworfen. Wir speichern Lektion, Zeit und Dauer, keine Aufnahme und keinen Text. <mark>[Rechtsgrundlage und Löschfrist ergänzen]</mark></p>
' : '') . (\local_nika\talk::is_free_open() ? '<p>Volljährige Lernende können außerdem freiwillig frei mit einem KI-Programm sprechen. Dabei wird der Text des Gesagten, nicht die Stimme, an Anthropic übertragen (Claude API) und dort verarbeitet, auch außerhalb der EU. Rechtsgrundlage ist die Einwilligung (Art. 6 Abs. 1 lit. a DSGVO), sie kann auf der Seite „Sprechpartner“ jederzeit widerrufen werden. Name und Kontaktdaten übertragen wir nicht. Nach den Angaben von Anthropic werden die Texte in der Regel innerhalb von 30 Tagen gelöscht, bei Verdacht auf Missbrauch später. Wir speichern Thema, Zeit, Dauer und die Einwilligung. <mark>[Vertragspartner, Auftragsverarbeitung, Garantien für die Drittlandübermittlung und Löschfrist ergänzen]</mark></p>
' : '') . '<h2>8. Lautes Lesen</h2>
<p>Wenn Sie im Kursbereich einen Satz laut lesen und aufnehmen, prüft ein Programm auf unserem eigenen Server die Aussprache (Art. 6 Abs. 1 lit. b DSGVO, <mark>[Rechtsgrundlage bestätigen]</mark>). Aufnahme und Ergebnis werden nicht gespeichert und nicht an Dritte weitergegeben. Die Nutzung ist freiwillig.</p>
<h2>9. Ihre Rechte</h2>
<p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch (Art. 15 bis 21 DSGVO). Eine Einwilligung können Sie jederzeit widerrufen. Sie können sich außerdem bei einer Aufsichtsbehörde beschweren, zum Beispiel beim Hamburgischen Beauftragten für Datenschutz und Informationsfreiheit.</p>
<h2>10. Stand</h2>
<p><mark>[Datum der Freigabe]</mark></p>'],
    ],
];
