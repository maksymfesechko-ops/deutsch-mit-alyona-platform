<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Website texts in German. Words in braces are filled in by local_nika\offer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

return [
    'ui' => [
        'short' => 'DE', 'skip' => 'Zum Inhalt springen', 'nav' => 'Bereiche der Website', 'menu' => 'Menü', 'language' => 'Sprache', 'nika' => 'Eichhörnchen Nika',
        'login' => 'Anmelden', 'cabinet' => 'Mein Bereich',
        'cta_open' => 'Probestunde anfragen', 'cta_closed' => 'Testanmeldung ausprobieren',
        'note_open' => '{trial}', 'note_closed' => 'Wir testen noch intern. Anmeldung und Zahlung sind noch nicht möglich.',
        'final_open' => ['Beginnen Sie mit dem Einstufungstest', 'Beantworten Sie die Fragen auf der Website und kommen Sie dann zur Probestunde. {trial}'],
        'final_closed' => ['Die Anmeldung öffnet nach der Prüfung', 'Zurzeit testet unser Team die Plattform. Anmeldung und Zahlung sind noch nicht möglich.'],
        'foot' => 'Deutsch für Leben und Arbeit in Deutschland. Online-Unterricht aus Hamburg.',
        'foot_learn' => 'Lernen', 'foot_help' => 'Hilfe', 'foot_contact' => 'Kontakt', 'foot_mail' => 'E-Mail', 'foot_legal' => 'Rechtliches',
        'closed' => 'Geschlossener Prototyp. Anmeldung und Zahlung sind noch nicht möglich.', 'calm' => 'Animationen ausschalten',
        'status_testing' => 'Interner Test', 'status_open' => 'Anmeldung offen',
        'start_pending' => 'Geben wir nach dem internen Test bekannt', 'price_pending' => 'Geben wir zusammen mit dem Termin bekannt', 'schedule_pending' => 'Zweimal pro Woche, die Tage stehen noch nicht fest',
        'trial_pending' => 'Die Bedingungen der Probestunde geben wir zum Anmeldestart bekannt.', 'trial_approved' => 'Einstufungstest und Probestunde sind kostenlos. Die Probestunde dauert 30 Minuten, in einer Gruppe mit höchstens vier Personen.',
    ],
    'menu' => ['goals' => 'Ihr Ziel', 'courses' => 'Kurs START', 'program' => 'Programm', 'method' => 'So lernen wir', 'about' => 'Über Alona', 'prices' => 'Preis', 'faq' => 'Fragen', 'contacts' => 'Kontakt', 'saturday' => 'Treffen', 'trial' => 'Probestunde', 'diagnose' => 'Niveau testen'],
    'offer' => [
        'title' => 'Kurs START', 'text' => 'Für Erwachsene, die schon Deutsch gelernt haben, aber im Gespräch ins Stocken geraten.',
        'facts' => [['Unterricht', '8 Termine zu je 60 Minuten'], ['Gruppe', 'Bis zu 4 Personen'], ['Ort', 'Online, direkt im Browser'], ['Wann', '{schedule}'], ['Erklärungen', 'Auf Russisch, gesprochen wird Deutsch'], ['Beginn', '{start}'], ['Preis', '{price}']],
        'link' => 'Was im Kurs steckt',
    ],
    'lessons' => [
        ['Kennenlernen', 'Sich vorstellen, Herkunft und Wohnort nennen. Hier prüfen wir auch, wo Sie stehen.', 'Ich wohne seit zwei Jahren in Hamburg.', ''],
        ['Zahlen, Uhrzeit und Datum', 'Telefonnummer, Tag und Uhrzeit eines Termins notieren.', 'Der Termin ist am 14. März um neun Uhr.', ''],
        ['Tagesablauf', 'Erzählen, wie Ihr Tag aussieht und wann Sie Zeit haben.', 'Ich stehe um sechs auf und arbeite bis vier.', ''],
        ['Wortstellung und Fragen', 'So fragen, dass man Sie versteht, und die Antwort verstehen.', 'Wann fängt der Kurs an?', ''],
        ['Einkaufen', 'Nach Preis und Größe fragen und im Geschäft das Richtige finden.', 'Haben Sie das auch in Größe 40?', ''],
        ['Café und Service', 'Bestellen, um die Rechnung bitten und sagen, wenn etwas nicht stimmt.', 'Wir möchten bitte zahlen.', ''],
        ['Verkehr und Verabredungen', 'Nach dem Weg fragen und Bescheid sagen, wenn Sie sich verspäten.', 'Ich komme zehn Minuten später.', ''],
        ['Gespräch ohne Hilfe', 'Mehrere Situationen nacheinander meistern. Wir vergleichen mit dem ersten Termin.', 'Das habe ich nicht verstanden. Noch einmal, bitte.', ''],
    ],
    'route' => [
        ['START', 'Wird intern geprüft', 'Acht Termine für alle mit Grundkenntnissen: sich vorstellen, verabreden, einkaufen, ankommen.', 'green', true],
        ['A1', 'Unterricht in Arbeit', 'Einfache Sätze über sich, Familie, Alltag, Einkauf und Wege.', 'green', false],
        ['A2', 'Unterricht in Arbeit', 'Wohnen, Arztbesuch, Arbeit, Briefe vom Amt, von früher erzählen.', 'green', false],
        ['B1', 'Geplant', 'Selbstständig über Vertrautes sprechen, Briefe schreiben, Meinung sagen.', 'brown', false],
        ['B2', 'Geplant', 'Besprechungen bei der Arbeit, Argumente, anspruchsvolle Texte.', 'gold', false],
        ['C1', 'Geplant', 'Vorträge, Verhandlungen, feine Unterschiede im Stil.', 'gold', false],
    ],
    'walk' => [
        ['Situation', 'Sie sind im Modegeschäft. Der Pullover gefällt Ihnen, aber die Größe passt nicht.', ''],
        ['Sätze', 'Wir nehmen fertige Sätze, die Sie sofort sagen können.', 'Haben Sie das auch in Größe 40?'],
        ['Dialog', 'Wir gehen das ganze Gespräch durch, von der Begrüßung bis zur Kasse.', 'Moment, ich schaue nach.'],
        ['Übung', 'Wir tauschen Kleidungsstück, Farbe und Preis. Dazu kommt eine kurze Regel.', 'den Pullover, die Jacke, das Hemd'],
        ['Rolle', 'Alona verkauft, Sie kaufen ein, ohne Hilfe.', 'Gut, den nehme ich.'],
    ],
    'faqs' => [
        ['Vor dem Kurs', [
            ['Ich kenne mein Niveau nicht. Was tun?', 'Machen Sie den Einstufungstest auf der Website: 20 Fragen, ohne Registrierung. In der Probestunde hört Alona dann, wie Sie sprechen, und sagt, ob die Gruppe passt.'],
            ['Kann ich bei null anfangen?', 'START ist für Menschen mit Grundkenntnissen, die sich vorstellen können und einfache Fragen verstehen. Einen Kurs ab null bereiten wir noch vor.'],
            ['Brauche ich Zoom?', 'Nein. Der Unterricht öffnet sich im Browser, in Ihrem persönlichen Bereich. Sie müssen nichts installieren.'],
            ['Was brauche ich für den Unterricht?', 'Computer, Tablet oder Handy mit Kamera und Mikrofon, Internet und eine Stunde Ruhe.'],
            ['In welcher Sprache wird erklärt?', 'Auf Russisch. Gesprochen wird so viel Deutsch wie möglich. Die schriftlichen Erklärungen in den Lektionen gibt es auf Russisch und Ukrainisch. Website und Lernbereich gibt es in acht Sprachen.'],
        ]],
        ['Während des Kurses', [
            ['Wie viel Zeit brauche ich zwischen den Terminen?', 'Rechnen Sie jeweils mit 30 bis 40 Minuten für Test, Wörter und Hausaufgabe.'],
            ['Gibt es Aufzeichnungen?', 'Nein, wir zeichnen den Unterricht nicht auf. Sätze, Dialog und Aufgaben bleiben in Ihrem Bereich.'],
            ['Wie geht es nach acht Terminen weiter?', 'Am Ende steht ein kleiner Abschlusstest, der zeigt, was sich verändert hat. Die nächsten acht Termine bereiten wir vor und bieten sie an, sobald sie geprüft sind.'],
        ]],
        ['Zahlung und Ergebnis', [
            ['Wann beginnt die Anmeldung?', 'Nach dem internen Test. Dann nennen wir auch Starttermin und Preis.'],
            ['Wie bezahle ich, und was gilt bei Absage?', 'Die Regeln zu Zahlung, Verschiebung und Rücktritt erhalten Sie, bevor Sie etwas bezahlen.'],
            ['Garantieren Sie ein Niveau oder eine Prüfung?', 'Nein. Acht Termine bringen konkrete Fähigkeiten, kein Niveau. Ein Zertifikat stellen wir nicht aus.'],
            ['Zahlt das Jobcenter den Kurs?', 'Nein. Es ist privater Unterricht.'],
        ]],
    ],
    'home' => [
        'title' => 'Deutsch mit Alyona für Leben und Arbeit in Deutschland', 'description' => 'Live-Unterricht online mit Alona in einer Gruppe bis zu vier Personen: 8 Termine zu je 60 Minuten.',
        'hero' => ['title' => 'Deutsch mit Alyona für Leben und Arbeit in Deutschland', 'text' => '{teacher} unterrichtet Sie live in einer kleinen Gruppe. Mit ihr üben Sie Situationen, die Ihnen jeden Tag begegnen.',
            'proof' => ['8 Termine', 'bis zu 4 Personen', 'online'], 'link' => 'So läuft eine Stunde'],
        'film' => ['sign' => '{teacher}', 'first' => 'Deutsch', 'name' => 'mit Alyona', 'text' => 'Alona Krokhmal unterrichtet selbst, live und online, in Gruppen mit höchstens vier Personen. Sie sprechen in jeder Stunde: beim Bäcker, beim Arzt, am Bahnhof, mit den Nachbarn.', 'listen' => 'Antippen und anhören', 'voice' => 'Computerstimme. Im Unterricht spricht Alona selbst.', 'who' => 'Ihre Lehrerin', 'stops' => [
            ['kaffee', 'Im Café', 'Einen Kaffee und ein Stück Kuchen, bitte.', 'So bestellen Sie.'],
            ['wohnung', 'Auf Wohnungssuche', 'Ist die Wohnung noch frei?', 'So fragen Sie am Telefon.'],
            ['bahn', 'Am Bahnhof', 'Von welchem Gleis fährt der Zug?', 'So fragen Sie nach dem Weg.'],
        ]],
        'talk' => ['title' => 'Probieren Sie es: in der Bäckerei', 'from' => 'Aus der Stunde „Einkaufen“', 'scene' => 'Die Verkäuferin spricht Sie an. Was antworten Sie?',
            'done' => 'Sie haben auf Deutsch Brötchen gekauft. Im Unterricht sagen Sie es laut, und Alona hilft bei der Aussprache.', 'again' => 'Noch einmal',
            'turns' => [
                [['Guten Morgen! Was darf es sein?', ''], 'Die Verkäuferin spricht Sie an. Was antworten Sie?', [
                    ['Zwei Brötchen, bitte.', ''],
                    ['Ich bin Brötchen.', '', 'Damit sagen Sie, dass Sie selbst ein Brötchen sind. Es reichen die Anzahl und das Wort „bitte“.'],
                    ['Wo ist der Bahnhof?', '', 'Eine gute Frage, aber eher für die Straße.'],
                ]],
                [['Gern. Sonst noch etwas?', ''], 'Sie brauchen nichts weiter.', [
                    ['Ja, ich heiße Alex.', '', 'Nach dem Namen fragt hier niemand. Gemeint ist: Möchten Sie noch etwas kaufen?'],
                    ['Nein, danke. Das ist alles.', ''],
                    ['Gute Nacht!', '', 'Das sagt man vor dem Schlafen, nicht morgens in der Bäckerei.'],
                ]],
                [['Das macht 90 Cent. Schönen Tag noch!', '']],
            ]],
        'teacher' => ['title' => 'Alona unterrichtet Sie', 'role' => 'Deutschlehrerin', 'trytitle' => 'Probieren Sie, wie wir im Unterricht sprechen', 'trytext' => 'Ein kurzes Gespräch aus der Stunde „Einkaufen“. Im Live-Unterricht sprechen Sie es laut, und Alona hilft bei der Aussprache.', 'alt' => '{teacher}, Deutschlehrerin', 'link' => 'Mehr über Alona',
            'text' => '{teacher} gibt Probestunden und Unterricht selbst, antwortet auf Hausaufgaben und entscheidet, was die Gruppe als Nächstes braucht.', 'more' => 'Fehler bespricht sie in Ruhe: Erst bringen Sie Ihren Gedanken zu Ende, dann verbessern Sie ihn gemeinsam.', 'speaks' => 'Der Unterricht läuft auf Deutsch. Wenn etwas erklärt werden muss, wechselt Alona ins Russische oder Englische. Ukrainisch versteht sie.'],
        'say' => ['title' => 'Was Sie danach selbst sagen', 'text' => 'Jede Stunde endet mit einem Gespräch, das Sie noch in derselben Woche brauchen können.', 'link' => 'Alle acht Termine', 'items' => [
            ['Einen Termin absprechen', 'Passt Ihnen Dienstag um halb zehn?', ''],
            ['Einkaufen und bestellen', 'Ich hätte gern zwei Brötchen und einen Kaffee.', ''],
            ['Nach dem Weg fragen', 'Entschuldigung, wo fährt die S3 nach Altona ab?', ''],
        ]],
        'tour' => ['title' => 'Alles zum Lernen hinter einem Login', 'text' => 'Unterricht, Material und Hausaufgaben liegen auf unserer eigenen Plattform.', 'tabs' => [
            'cabinet' => ['Lernbereich', 'Nach der Anmeldung sehen Sie sofort den nächsten Termin und was bis dahin zu tun ist: Sätze wiederholen, Test machen, Hausaufgabe abgeben.', 'Lernbereich mit nächstem Termin und Aufgabenliste'],
            'class' => ['Videoklasse', 'Alona, Gruppe, Tafel, Material und Chat auf einem Bildschirm. Läuft im Browser auf Computer und Handy. Wir zeichnen nichts auf.', 'Videoklasse mit Teilnehmenden, Unterrichtsmaterial und Tasten für Mikrofon, Kamera und Handheben'],
            'nuts' => ['Nüsse', 'Der Wörtertrainer. Jedes neue Wort steckt in einer Nuss, schwierige kommen öfter wieder. Tippen Sie auf eine Nuss, um das Wort zu öffnen.', ''],
        ], 'words' => [['Beruf', 'die', 'Arbeit'], ['Praxis', 'der', 'Arzt'], ['Wohnung', 'das', 'Fenster']], 'hint' => 'Welches Wort steckt darin?', 'done' => 'Sie haben drei Wörter geöffnet.', 'again' => 'Schließen und wiederholen'],
        'lesson' => ['title' => 'So läuft eine Stunde', 'text' => '60 Minuten und fünf Schritte, hier am Thema „Einkaufen“.', 'link' => 'Mehr zur Methode'],
        'route' => ['title' => 'Wohin es gehen kann', 'text' => 'Anmelden können Sie sich zunächst nur für START. Die übrigen Stufen folgen, sobald Alona den Unterricht geprüft hat.', 'link' => 'Programm nach Stufen'],
        'faq' => ['title' => 'Häufige Fragen', 'link' => 'Alle Fragen', 'pick' => [[0, 0], [0, 1], [0, 2], [2, 2], [2, 0]]],
    ],
    'goals' => [
        ['type' => 'head', 'title' => 'Wofür brauchen Sie Deutsch?', 'text' => 'Wählen Sie Ihr Ziel. Wir zeigen Ihnen, womit Sie anfangen. Erklärt wird auf Russisch, gesprochen wird Deutsch.'],
        ['type' => 'goals', 'text' => 'Wählen Sie Ihr Ziel. Wir zeigen Ihnen, womit Sie anfangen.', 'labels' => ['Für wen', 'Das lernen Sie', 'Inhalt', 'Niveau', 'Wichtig'], 'first' => 'Erster Kurs der Schule', 'soon' => 'In Vorbereitung', 'check' => 'Niveau testen', 'topics' => 'Themen ansehen', 'link' => 'Alle Ziele im Detail',
            // Code, name, promise, for whom, what is learnt, what is inside, level, note. A goal can be moved or taken out here.
            'items' => [
                ['talk', 'Ins Sprechen kommen', 'Sie haben Deutsch gelernt, aber im Gespräch fehlen die Worte.', 'Sie kennen die Grundlagen, können sich vorstellen und verstehen einfache Fragen.', 'Sich kennenlernen, einen Termin ausmachen, einkaufen, bestellen, nach dem Weg fragen.', 'Kurs START: 8 Termine zu je 60 Minuten, bis zu 4 Personen.', 'Schwaches A1', ''],
                ['work', 'Arbeit', 'Arbeit finden und dort ohne Scheu sprechen.', 'Sie suchen Arbeit in Deutschland oder arbeiten schon und möchten die Kollegen verstehen.', 'Stellenanzeigen lesen, Lebenslauf und Bewerbung schreiben, im Vorstellungsgespräch antworten, eine Schicht übergeben, den Vertrag verstehen.', '38 Termine rund um die Arbeit auf verschiedenen Niveaus.', 'A1 bis B2', ''],
                ['exam', 'Prüfung B1', 'Sich auf die Prüfung vorbereiten und wissen, was kommt.', 'Sie brauchen B1 für die Einbürgerung, den Daueraufenthalt oder eine Ausbildung, oder Sie möchten die Prüfung wiederholen.', 'Aufgaben verstehen, mit Notizen lesen und hören, in 30 Minuten einen Brief schreiben, im mündlichen Teil zu zweit planen.', '10 Termine, darunter eine vollständige Probeprüfung.', 'Sie sprechen schon ungefähr auf B1', 'Die Prüfung legen Sie in einem Prüfungszentrum ab, nicht bei uns. Wir versprechen kein Bestehen. Welches Zertifikat Sie brauchen, sagt Ihnen Ihre Behörde.'],
                ['life', 'Wohnung, Arzt, Ämter', 'Die eigenen Angelegenheiten selbst regeln, ohne Dolmetscher.', 'Sie leben in Deutschland und möchten nicht mehr andere bitten, anzurufen oder einen Brief zu lesen.', 'Eine Wohnung mieten, einen Arzttermin machen, telefonieren, einen Brief vom Amt verstehen und beantworten.', '77 Termine zu Wohnen, Gesundheit, Telefonaten und Papieren.', 'A1 bis B1', 'Wir unterrichten Sprache und geben keine rechtlichen oder medizinischen Ratschläge.'],
                ['school', 'Kind in der Schule', 'Die Schule verstehen und mit Lehrkräften sprechen.', 'Ihr Kind geht in die Kita oder in die Schule.', 'Briefe der Schule lesen, an Lehrkräfte schreiben, im Elterngespräch und am Elternabend sprechen.', '9 Termine für Eltern.', 'A2', ''],
                ['study', 'Ausbildung und Abschluss', 'Einen Beruf lernen oder im eigenen weiterarbeiten.', 'Sie denken an eine Ausbildung, ein Studium oder die Anerkennung Ihres Abschlusses.', 'Einen Kurs auswählen, Anfrage und Motivationsschreiben verfassen, in der Beratung sprechen, eine Präsentation halten.', '21 Termine zu Lernen und Beruf.', 'B1 und B2', 'Den Abschluss erkennt die zuständige Stelle an, wir helfen bei der Sprache.'],
                ['career', 'Karriere', 'Besprechungen, Verhandlungen und ein Team auf Deutsch führen.', 'Sie arbeiten schon auf Deutsch und möchten sicherer sprechen.', 'Verhandeln, über ein Projekt berichten, Feedback geben, Geschäftsbriefe schreiben.', '63 Termine zu Verhandlungen, Projekten, Führung und Korrespondenz.', 'B2 und C1', ''],
            ]],
    ],
    'courses' => [
        ['type' => 'head', 'status' => true, 'title' => 'Kurs START: praktisches Deutsch', 'text' => 'Acht Live-Termine für Erwachsene mit schwachem A1. Wir frischen die Grundlagen auf und wenden sie sofort im Gespräch an.'],
        ['type' => 'offer', 'more' => 'Alle acht Termine nach Themen', 'title' => 'Passt der Kurs zu Ihnen?', 'columns' => [['Ja, wenn Sie', ['sich vorstellen und Ihre Adresse nennen können', 'einfache Fragen verstehen, wenn langsam gesprochen wird', 'zumindest in kurzen Sätzen antworten']], ['Noch nicht, wenn Sie', ['bei null anfangen', 'im Alltag schon frei sprechen', 'eine Prüfungsvorbereitung suchen']]]],
        ['type' => 'columns', 'tone' => 'mist', 'title' => 'Was dazugehört', 'columns' => [['Enthalten', ['8 Live-Termine mit Alona', 'Test am Anfang und am Ende', 'Sätze, Dialoge und Tests im Lernbereich', 'Hausaufgaben mit Antwort von Alona', 'Wörtertrainer „Nüsse“']], ['Nicht enthalten', ['Aufzeichnungen', 'Prüfung und Zertifikat', 'ein Niveau zu einem festen Datum']]]],
        ['type' => 'steps', 'title' => 'So kommen Sie in die Gruppe', 'text' => 'So läuft es, sobald die Anmeldung offen ist.', 'items' => [['Einstufungstest', 'Sie beantworten 20 Fragen und sehen sofort, was schon klappt.'], ['Anfrage', 'Sie schreiben, wie wir Sie erreichen und wofür Sie Deutsch brauchen.'], ['Probestunde', '30 Minuten in einer kleinen Gruppe. Alona hört, wie Sie sprechen, und bietet den Kurs an oder rät ehrlich zum Warten.'], ['Bedingungen', 'Sie erhalten Termine, Preis und Vertrag und lesen alles in Ruhe.'], ['Platz in der Gruppe', 'Nach der Zahlung öffnet sich Ihr Bereich mit Terminplan und erster Stunde.']]],
    ],
    'program' => [
        ['type' => 'head', 'title' => 'Programm', 'text' => 'Der erste Kurs, START, ist bereit zur Prüfung. Den Weg bis C1 bauen wir Stufe für Stufe.'],
        ['type' => 'lessons', 'title' => 'START: acht Termine', 'text' => 'Jeder gehört zu einer Situation. Tippen Sie darauf, um einen Satz aus der Stunde zu sehen.'],
        ['type' => 'route', 'tone' => 'mist', 'title' => 'Der Weg von A1 bis C1', 'text' => 'Der Stand ist echt: Solange eine Stufe nicht geprüft ist, gibt es keine Anmeldung.'],
        ['type' => 'text', 'title' => 'Tempo', 'html' => '<p>Wir versprechen kein Niveau nach einer festen Zahl von Stunden. Es hängt davon ab, wo Sie beginnen und wie viel Sie dazwischen sprechen. Deshalb beginnt und endet der Kurs mit einem Test: Sie sehen den Unterschied.</p>'],
    ],
    'method' => [
        ['type' => 'head', 'title' => 'Erst sprechen, dann die Regel', 'text' => 'Wir unterrichten Deutsch als Zweitsprache: für Menschen, die in Deutschland leben und die Sprache jeden Tag hören.'],
        ['type' => 'walk', 'title' => 'Eine Stunde, fünf Schritte', 'text' => 'Beispiel: „Einkaufen“, 60 Minuten.'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Worauf der Unterricht baut', 'items' => [['So viele Regeln wie heute nötig', 'Grammatik erklären wir dort, wo ein Satz sie braucht.'], ['Fehler in Ruhe besprechen', 'Erst sprechen Sie zu Ende, dann verbessern wir.'], ['Wiederholen und zurückkommen', 'Die Stunde beginnt mit dem letzten Thema, schwierige Wörter kommen wieder.'], ['Sie sprechen', 'Der größte Teil der Zeit gehört Ihnen.']]],
        ['type' => 'text', 'title' => 'Zwischen den Terminen', 'html' => '<p>In Ihrem Bereich liegen Sätze und Dialog der Stunde, ein Selbsttest und eine Hausaufgabe, auf die Alona antwortet. Wörter üben Sie mit den „Nüssen“: Sie wählen der, die oder das, und die Nuss springt auf.</p><p>Das dauert jeweils 30 bis 40 Minuten.</p>'],
    ],
    'about' => [
        ['type' => 'teacher', 'title' => '{teacher}, Lehrerin', 'html' => '<p>Alona gibt den gesamten Unterricht der Schule: Probestunden, Gruppe und Besprechung der Hausaufgaben. Sie prüft auch jede Stunde, bevor sie in den Kurs kommt.</p><p>Sie erklärt auf Russisch und achtet darauf, dass vor allem Sie sprechen.</p>'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'So arbeiten wir', 'items' => [['Ehrlich über das Niveau', 'Nach der Probestunde wissen Sie, was schon klappt und ob die Gruppe passt.'], ['Kleine Gruppe', 'Höchstens vier Personen. Alle haben genug Zeit zum Sprechen.'], ['Keine großen Versprechen', 'Wir garantieren weder Prüfung noch Niveau. Wir zeigen, was Sie gelernt haben.'], ['Ihre Daten sind geschützt', 'Wir zeichnen nichts auf, das Video läuft über den eigenen Server der Schule.']]],
        ['type' => 'text', 'title' => 'Wer dahinter steht', 'html' => '<p>Deutsch mit Alyona wurde von {teacher} und {cofounder} gegründet. Alona verantwortet den Unterricht, Maksym Plattform und Organisation.</p><p>Zwischen den Terminen gibt das Eichhörnchen Nika im Lernbereich Tipps.</p>'],
    ],
    'saturday' => [
        ['type' => 'head', 'title' => 'Treffen in Hamburg', 'text' => 'Eine Idee für später: gemeinsam mit Alona im Café Deutsch sprechen. Termine und Bedingungen stehen noch nicht fest.'],
        ['type' => 'text', 'title' => 'So stellen wir es uns vor', 'html' => '<p>Anderthalb Stunden, eine kleine Runde, ein Thema. Zuerst ein paar fertige Sätze, dann Gespräche zu zweit und eine kurze Besprechung der Fehler, ohne Namen.</p><p>Wir beginnen, wenn der erste Kurs START gelaufen ist. Eine Anmeldung gibt es noch nicht.</p>'],
    ],
    'prices' => [
        ['type' => 'head', 'status' => true, 'title' => 'Preis für START', 'text' => 'Ein Kurs, ein Preis für das ganze Paket, kein Abo.'],
        ['type' => 'offer', 'title' => 'Was im Preis steckt', 'columns' => [['Enthalten', ['8 Live-Termine zu je 60 Minuten', 'Test am Anfang und am Ende', 'Lernbereich, Material und „Nüsse“', 'Alonas Antworten auf Hausaufgaben']], ['Nicht enthalten', ['Aufzeichnungen', 'Prüfung und Zertifikat']]]],
        ['type' => 'text', 'tone' => 'mist', 'title' => 'Zahlung und Absage', 'html' => '<p>Eine Zahlung auf der Website gibt es noch nicht. Zahlungsart und Regeln für Verschiebung und Rücktritt erhalten Sie schriftlich, bevor Sie etwas bezahlen.</p>'],
    ],
    'faq' => [['type' => 'head', 'title' => 'Fragen und Antworten', 'text' => 'Ihre Frage fehlt? Schreiben Sie uns.'], ['type' => 'faq']],
    'contacts' => [['type' => 'contacts', 'title' => 'Schreiben Sie uns', 'text' => 'Erzählen Sie kurz, wie gut Sie Deutsch sprechen und wo Sie es am meisten brauchen. Alona antwortet.', 'items' => [['WhatsApp', '{phone}', '{phonelink}'], ['E-Mail', '{email}', 'mailto:{email}'], ['Ort', 'Hamburg, Unterricht online', '']]]],
    'trial' => ['title' => 'Probestunde', 'text' => '30 Minuten in einer Gruppe mit höchstens vier Personen: Sie probieren Unterricht und Videoraum aus. Erzählen Sie kurz von sich, dann schlagen wir einen Termin vor.', 'text_closed' => 'Dies ist ein Test der Anmeldung. Bitte geben Sie erfundene Namen und Kontaktdaten an, echte Anfragen nehmen wir noch nicht an.',
        'name' => 'Wie dürfen wir Sie ansprechen?', 'contact' => 'Telefon, WhatsApp oder E-Mail', 'contact_hint' => 'Wir melden uns dort, wo es Ihnen passt.', 'level' => 'Ihr Deutsch heute', 'goal' => 'Wofür brauchen Sie Deutsch?', 'goal_hint' => 'Freiwillig. Hilft uns, passende Stunden zu finden.',
        'levels' => ['zero' => 'Ich fange bei null an', 'a1' => 'Grundkenntnisse, Sprechen fällt schwer', 'a2' => 'Im Alltag komme ich zurecht', 'unsure' => 'Weiß ich nicht'],
        'submit' => 'Anfrage senden', 'submit_closed' => 'Testanfrage senden', 'privacy' => 'Wir nutzen die Angaben nur, um Ihnen zu antworten. Mehr dazu:', 'choose' => 'Bitte wählen',
        'error' => 'Bitte prüfen Sie die markierten Felder.', 'error_name' => 'Schreiben Sie, wie wir Sie ansprechen dürfen.', 'error_contact' => 'Geben Sie Telefon oder E-Mail an, damit wir antworten können.', 'error_level' => 'Wählen Sie eine Antwort. „Weiß ich nicht“ ist auch in Ordnung.',
        'error_session' => 'Die Seite war zu lange offen. Prüfen Sie Ihre Angaben und senden Sie sie noch einmal.', 'busy' => 'Gerade kommen zu viele Anfragen an. Versuchen Sie es in einer Stunde oder schreiben Sie uns.',
        'sent' => 'Anfrage gesendet', 'sent_text' => 'Wir melden uns mit einem Termin für die Probestunde.', 'sent_closed' => 'Die Testanfrage ist gespeichert. In der echten Schule würden wir jetzt einen Termin vorschlagen.', 'back' => 'Zur Startseite'],
];
