<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Website texts in Romanian. Not yet read by a native speaker. Words in braces are filled in by local_nika\offer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

return [
    'ui' => [
        'short' => 'RO', 'skip' => 'Salt la conținut', 'nav' => 'Secțiunile site-ului', 'menu' => 'Meniu', 'language' => 'Limba', 'nika' => 'Veverița Nika',
        'login' => 'Autentificare', 'cabinet' => 'Cursurile mele',
        'cta_open' => 'Înscrieți-vă la lecția demonstrativă', 'cta_closed' => 'Încercați înscrierea de test',
        'note_open' => '{trial}', 'note_closed' => 'Testăm încă în cerc restrâns. Înscrierea și plata nu sunt deschise.',
        'final_open' => ['Începeți cu verificarea nivelului', 'Răspundeți la întrebările de pe site, apoi veniți la o lecție demonstrativă. {trial}'],
        'final_closed' => ['Înscrierea se deschide după testare', 'Echipa noastră testează acum platforma. Înscrierea și plata nu sunt deschise.'],
        'foot' => 'Germană pentru viață și muncă în Germania. Lecții online din Hamburg.',
        'foot_learn' => 'Învățare', 'foot_help' => 'Ajutor', 'foot_contact' => 'Contact', 'foot_mail' => 'E-mail', 'foot_legal' => 'Documente',
        'closed' => 'Prototip închis. Înscrierea și plata nu sunt deschise.', 'calm' => 'Opriți animațiile',
        'status_testing' => 'Testare internă', 'status_open' => 'Înscriere deschisă',
        'start_pending' => 'Anunțăm după testarea internă', 'price_pending' => 'Anunțăm odată cu data', 'schedule_pending' => 'De două ori pe săptămână, zilele se stabilesc',
        'trial_pending' => 'Anunțăm condițiile lecției demonstrative când se deschide înscrierea.', 'trial_approved' => 'Verificarea nivelului și lecția demonstrativă sunt gratuite. Lecția durează 30 de minute, într-o grupă de cel mult patru persoane.',
    ],
    'menu' => ['goals' => 'Scopul dvs.', 'courses' => 'Cursul START', 'program' => 'Program', 'method' => 'Cum învățăm', 'about' => 'Despre Alona', 'prices' => 'Preț', 'faq' => 'Întrebări', 'contacts' => 'Contact', 'saturday' => 'Întâlniri', 'trial' => 'Lecție demonstrativă', 'diagnose' => 'Verificați nivelul'],
    'offer' => [
        'title' => 'Cursul START', 'text' => 'Pentru adulți care au mai învățat germana, dar se pierd în conversație.',
        'facts' => [['Lecții', '8 lecții a câte 60 de minute'], ['Grupă', 'Cel mult 4 persoane'], ['Unde', 'Online, în browser'], ['Când', '{schedule}'], ['Explicații', 'În rusă, vorbim germană'], ['Început', '{start}'], ['Preț', '{price}']],
        'link' => 'Ce cuprinde cursul',
    ],
    'lessons' => [
        ['Să ne cunoaștem', 'Să vă prezentați, să spuneți de unde sunteți și unde locuiți. Aici vedem și de unde porniți.', 'Ich wohne seit zwei Jahren in Hamburg.', 'Locuiesc de doi ani în Hamburg.'],
        ['Numere, ore și date', 'Să notați un număr de telefon, ziua și ora unei programări.', 'Der Termin ist am 14. März um neun Uhr.', 'Programarea este pe 14 martie, la ora nouă.'],
        ['Programul zilei', 'Să povestiți cum vă decurge ziua și când sunteți liber.', 'Ich stehe um sechs auf und arbeite bis vier.', 'Mă trezesc la șase și lucrez până la patru.'],
        ['Ordinea cuvintelor și întrebări', 'Să puneți o întrebare pe înțelesul celorlalți și să înțelegeți răspunsul.', 'Wann fängt der Kurs an?', 'Când începe cursul?'],
        ['Cumpărături', 'Să întrebați de preț și mărime și să găsiți ce vă trebuie.', 'Haben Sie das auch in Größe 40?', 'Aveți și mărimea 40?'],
        ['Cafenea și servicii', 'Să comandați, să cereți nota, să spuneți când ceva nu e în regulă.', 'Wir möchten bitte zahlen.', 'Am dori să plătim, vă rugăm.'],
        ['Transport și întâlniri', 'Să întrebați de drum și să anunțați că întârziați.', 'Ich komme zehn Minuten später.', 'Ajung cu zece minute mai târziu.'],
        ['Conversație fără ajutor', 'Treceți prin mai multe situații la rând. Comparăm cu prima lecție.', 'Das habe ich nicht verstanden. Noch einmal, bitte.', 'Nu am înțeles. Încă o dată, vă rog.'],
    ],
    'route' => [
        ['START', 'În testare cu echipa', 'Opt lecții pentru cei care știu bazele: să se prezinte, să stabilească o întâlnire, să cumpere, să ajungă undeva.', 'green', true],
        ['A1', 'Pregătim lecțiile', 'Propoziții simple despre dvs., familie, zi, cumpărături și drum.', 'green', false],
        ['A2', 'Pregătim lecțiile', 'Locuință, medic, muncă, scrisori de la autorități, povestiri despre trecut.', 'green', false],
        ['B1', 'Planificat', 'Conversație liberă pe teme cunoscute, scrisori, părerea proprie.', 'brown', false],
        ['B2', 'Planificat', 'Discuții la serviciu, argumente, texte dificile.', 'gold', false],
        ['C1', 'Planificat', 'Prezentări, negocieri, nuanțe de stil.', 'gold', false],
    ],
    'walk' => [
        ['Situație', 'Sunteți într-un magazin de haine. Puloverul vă place, dar mărimea nu e bună.', ''],
        ['Expresii', 'Luăm expresii gata făcute, pe care le puteți spune imediat.', 'Haben Sie das auch in Größe 40?'],
        ['Dialog', 'Parcurgem toată conversația, de la salut până la casă.', 'Moment, ich schaue nach.'],
        ['Exercițiu', 'Schimbăm obiectul, culoarea și prețul. Adăugăm o regulă scurtă.', 'den Pullover, die Jacke, das Hemd'],
        ['Rol', 'Alona e la tejghea, dvs. cumpărați fără ajutor.', 'Gut, den nehme ich.'],
    ],
    'faqs' => [
        ['Înainte de început', [
            ['Nu îmi știu nivelul. Ce fac?', 'Faceți verificarea nivelului pe site: 20 de întrebări, fără înregistrare. Apoi, la lecția demonstrativă, Alona ascultă cum vorbiți și vă spune dacă grupa vi se potrivește.'],
            ['Pot începe de la zero?', 'START este pentru cei care știu bazele: se pot prezenta și înțeleg întrebări simple. Cursul de la zero este în pregătire.'],
            ['Am nevoie de Zoom?', 'Nu. Lecția se deschide în browser, în contul dvs. Nu trebuie să instalați nimic.'],
            ['De ce am nevoie la lecții?', 'De un calculator, o tabletă sau un telefon cu cameră și microfon, de internet și de o oră liniștită.'],
            ['În ce limbă sunt explicațiile?', 'În rusă. Vorbim însă cât mai mult germană. Explicațiile scrise din lecții sunt în rusă și ucraineană, în română nu sunt traduse încă. Site-ul și contul sunt în română.'],
        ]],
        ['În timpul cursului', [
            ['Cât timp îmi trebuie între lecții?', 'Rezervați 30–40 de minute după fiecare: test, cuvinte și temă.'],
            ['Pot primi înregistrarea?', 'Nu, nu înregistrăm lecțiile. Expresiile, dialogul și exercițiile rămân în cont.'],
            ['Ce urmează după opt lecții?', 'Faceți o verificare finală și vedeți ce s-a schimbat. Următoarele opt lecții sunt în pregătire și le vom oferi după ce sunt verificate.'],
        ]],
        ['Plată și rezultat', [
            ['Când se deschide înscrierea?', 'După testarea internă. Atunci anunțăm și data de început, și prețul.'],
            ['Cum plătesc și ce se întâmplă dacă renunț?', 'Primiți condițiile de plată, reprogramare și renunțare înainte de a plăti ceva.'],
            ['Garantați un nivel sau un examen?', 'Nu. Opt lecții oferă abilități concrete, nu un nivel. Nu eliberăm certificat.'],
            ['Plătește Jobcenter cursul?', 'Nu. Sunt lecții private.'],
        ]],
    ],
    'home' => [
        'title' => 'Germană cu Alona pentru viață și muncă în Germania', 'description' => 'Lecții online în direct cu Alona, într-o grupă de cel mult patru persoane: 8 lecții a câte 60 de minute.',
        'hero' => ['title' => 'Germană cu Alona pentru viață și muncă în Germania', 'text' => '{teacher} predă ea însăși, în direct, într-o grupă mică. Cu ea exersați situațiile pe care le întâlniți zilnic.',
            'proof' => ['8 lecții', 'cel mult 4 persoane', 'online'], 'link' => 'Cum decurge o lecție'],
        'film' => ['sign' => '{teacher}', 'first' => 'Germană', 'name' => 'cu Alona', 'text' => 'Alona Krokhmal predă ea însăși, în direct și online, în grupe de cel mult patru persoane. Vorbiți la fiecare lecție: la brutărie, la medic, la gară, cu vecinii.', 'listen' => 'Apăsați și ascultați', 'voice' => 'Voce generată de calculator. La lecții vorbește chiar Alona.', 'who' => 'Profesoara dvs.', 'stops' => [
            ['kaffee', 'La cafenea', 'Einen Kaffee und ein Stück Kuchen, bitte.', 'O cafea și o bucată de prăjitură, vă rog.'],
            ['wohnung', 'Căutați locuință', 'Ist die Wohnung noch frei?', 'Locuința mai este liberă?'],
            ['bahn', 'La gară', 'Von welchem Gleis fährt der Zug?', 'De la ce linie pleacă trenul?'],
        ]],
        'talk' => ['title' => 'Încercați: sunteți la brutărie', 'from' => 'Din lecția „Cumpărături”', 'scene' => 'Vânzătoarea vă vorbește. Ce răspundeți?',
            'done' => 'Ați cumpărat chifle în germană. La lecție spuneți asta cu voce tare, iar Alona vă ajută cu pronunția.', 'again' => 'Încă o dată',
            'turns' => [
                [['Guten Morgen! Was darf es sein?', 'Bună dimineața! Ce doriți?'], 'Vânzătoarea vă vorbește. Ce răspundeți?', [
                    ['Zwei Brötchen, bitte.', 'Două chifle, vă rog.'],
                    ['Ich bin Brötchen.', '', 'Asta înseamnă „Eu sunt chiflă”. Ca să cereți ceva, ajung numărul și cuvântul bitte.'],
                    ['Wo ist der Bahnhof?', '', 'Asta întreabă „Unde este gara?”. E util, dar pe stradă.'],
                ]],
                [['Gern. Sonst noch etwas?', 'Cu plăcere. Mai doriți ceva?'], 'Nu mai aveți nevoie de nimic.', [
                    ['Ja, ich heiße Alex.', '', 'Nu vă întreabă nimeni cum vă cheamă. Sonst noch etwas? înseamnă „Mai doriți ceva?”.'],
                    ['Nein, danke. Das ist alles.', 'Nu, mulțumesc. Asta e tot.'],
                    ['Gute Nacht!', '', 'Asta e „Noapte bună”. Dimineața, la brutărie, s-ar mira.'],
                ]],
                [['Das macht 90 Cent. Schönen Tag noch!', 'Face 90 de cenți. O zi frumoasă!']],
            ]],
        'teacher' => ['title' => 'Alona ține fiecare lecție', 'role' => 'profesoară de germană', 'trytitle' => 'Încercați cum vorbim la lecție', 'trytext' => 'O conversație scurtă din lecția „Cumpărături”. La lecția în direct o spuneți cu voce tare, iar Alona vă ajută cu pronunția.', 'alt' => '{teacher}, profesoară de germană', 'link' => 'Mai multe despre Alona',
            'text' => '{teacher} ține ea însăși lecțiile demonstrative și cursurile, răspunde la teme și decide ce îi trebuie grupei mai departe.', 'more' => 'Discută greșelile calm: întâi vă duceți gândul la capăt, apoi îl corectați împreună.', 'speaks' => 'Lecțiile sunt în germană. Când ceva trebuie explicat, Alona trece la rusă sau engleză. Înțelege și ucraineana.'],
        'say' => ['title' => 'Ce veți spune singur', 'text' => 'Fiecare lecție se încheie cu o conversație utilă chiar în aceeași săptămână.', 'link' => 'Toate cele opt lecții', 'items' => [
            ['Să stabiliți o oră', 'Passt Ihnen Dienstag um halb zehn?', 'Vă convine marți la nouă și jumătate?'],
            ['Să cumpărați și să comandați', 'Ich hätte gern zwei Brötchen und einen Kaffee.', 'Aș dori două chifle și o cafea.'],
            ['Să întrebați de drum', 'Entschuldigung, wo fährt die S3 nach Altona ab?', 'Nu vă supărați, de unde pleacă S3 spre Altona?'],
        ]],
        'tour' => ['title' => 'Tot ce vă trebuie, într-un singur cont', 'text' => 'Lecțiile, materialele și temele se află pe platforma noastră.', 'tabs' => [
            'cabinet' => ['Contul', 'După autentificare vedeți imediat următoarea lecție și ce aveți de făcut: să repetați expresiile, să faceți testul, să predați tema.', 'Contul elevului cu lecția următoare și lista de sarcini'],
            'class' => ['Clasa video', 'Alona, grupa, tabla, materialele și chatul pe un singur ecran. Merge în browser, pe calculator și pe telefon. Nu înregistrăm lecțiile.', 'Clasa video: participanți, materiale și butoane pentru microfon, cameră și mâna ridicată'],
            'nuts' => ['Nuci', 'Exerciții de vocabular. Fiecare cuvânt nou e ascuns într-o nucă, iar cele grele revin mai des. Apăsați nuca pentru a descoperi cuvântul.', ''],
        ], 'words' => [['munca', 'die', 'Arbeit'], ['medicul', 'der', 'Arzt'], ['fereastra', 'das', 'Fenster']], 'hint' => 'Cum se spune în germană?', 'done' => 'Ați descoperit trei cuvinte.', 'again' => 'Închideți și repetați'],
        'lesson' => ['title' => 'Cum decurge o lecție', 'text' => '60 de minute și cinci pași, cu exemplul temei „Cumpărături”.', 'link' => 'Mai multe despre metodă'],
        'route' => ['title' => 'Până unde puteți ajunge', 'text' => 'La început vă veți putea înscrie doar la START. Celelalte etape apar după ce Alona verifică lecțiile.', 'link' => 'Programul pe etape'],
        'faq' => ['title' => 'Întrebări frecvente', 'link' => 'Toate întrebările', 'pick' => [[0, 0], [0, 1], [0, 2], [2, 2], [2, 0]]],
    ],
    'goals' => [
        ['type' => 'head', 'title' => 'De ce aveți nevoie de germană?', 'text' => 'Alegeți scopul dvs. Vă arătăm cu ce să începeți. Explicațiile sunt în rusă, la lecție vorbim germană.'],
        ['type' => 'goals', 'text' => 'Alegeți scopul dvs. Vă arătăm cu ce să începeți.', 'labels' => ['Pentru cine', 'Ce învățați', 'Ce cuprinde', 'Nivel', 'Important'], 'first' => 'Primul curs al școlii', 'soon' => 'În pregătire', 'check' => 'Verificați nivelul', 'topics' => 'Vedeți temele', 'link' => 'Toate scopurile în detaliu',
            // Code, name, promise, for whom, what is learnt, what is inside, level, note. A goal can be moved or taken out here.
            'items' => [
                ['talk', 'Să începeți să vorbiți', 'Ați învățat germana, dar vă pierdeți în conversație.', 'Știți bazele, vă puteți prezenta și înțelegeți întrebări simple.', 'Să faceți cunoștință, să stabiliți o oră, să cumpărați, să comandați, să întrebați de drum.', 'Cursul START: 8 lecții a câte 60 de minute, cel mult 4 persoane.', 'A1 de început', ''],
                ['munca', 'Muncă', 'Să găsiți de lucru și să vorbiți acolo fără teamă.', 'Căutați de lucru în Germania sau lucrați deja și vreți să vă înțelegeți colegii.', 'Să citiți anunțuri, să scrieți un CV și o cerere, să răspundeți la interviu, să predați tura, să înțelegeți contractul.', '38 de lecții despre muncă, la niveluri diferite.', 'De la A1 la B2', ''],
                ['exam', 'Examenul B1', 'Să vă pregătiți de examen și să știți ce vă așteaptă.', 'Aveți nevoie de B1 pentru cetățenie, ședere permanentă sau formare, ori vreți să repetați examenul.', 'Să înțelegeți cerințele, să citiți și să ascultați cu notițe, să scrieți o scrisoare în 30 de minute, să planificați în doi la proba orală.', '10 lecții, printre care un examen de probă complet.', 'Vorbiți deja aproximativ la nivelul B1', 'Examenul se dă la un centru de examinare, nu la noi. Nu promitem promovarea. Întrebați la autoritatea dvs. ce certificat vă trebuie.'],
                ['life', 'Casă, medic, autorități', 'Să vă rezolvați singur treburile, fără traducător.', 'Locuiți în Germania și v-ați săturat să rugați pe alții să sune sau să vă citească o scrisoare.', 'Să închiriați o locuință, să faceți o programare la medic, să telefonați, să înțelegeți o scrisoare oficială și să răspundeți.', '77 de lecții despre locuință, sănătate, telefoane și acte.', 'De la A1 la B1', 'Predăm limba și nu dăm sfaturi juridice sau medicale.'],
                ['school', 'Copilul la școală', 'Să înțelegeți școala și să vorbiți cu profesorul.', 'Aveți un copil la grădiniță sau la școală.', 'Să citiți scrisorile de la școală, să îi scrieți profesorului, să vorbiți la întâlnire și la ședința cu părinții.', '9 lecții pentru părinți.', 'A2', ''],
                ['study', 'Formare și diplomă', 'Să învățați o meserie sau să continuați în a dvs.', 'Vă gândiți la Ausbildung, la studii sau la recunoașterea diplomei.', 'Să alegeți un curs, să scrieți o solicitare și o scrisoare de motivație, să vorbiți la consiliere, să țineți o prezentare.', '21 de lecții despre studii și meserie.', 'B1 și B2', 'Diploma o recunoaște autoritatea, noi ajutăm cu limba.'],
                ['career', 'Carieră', 'Să conduceți ședințe, negocieri și o echipă în germană.', 'Lucrați deja în germană și vreți să vorbiți mai sigur.', 'Să negociați, să prezentați un proiect, să dați feedback, să scrieți scrisori de afaceri.', '63 de lecții despre negocieri, proiecte, conducere și corespondență.', 'B2 și C1', ''],
            ]],
    ],
    'courses' => [
        ['type' => 'head', 'status' => true, 'title' => 'Cursul START: germană practică', 'text' => 'Opt lecții în direct pentru adulți cu un A1 slab. Refacem bazele și le folosim imediat în conversație.'],
        ['type' => 'offer', 'more' => 'Toate cele opt lecții, pe teme', 'title' => 'Vi se potrivește cursul?', 'columns' => [['Da, dacă', ['vă puteți spune numele și adresa', 'înțelegeți întrebări simple când se vorbește rar', 'răspundeți măcar în propoziții scurte']], ['Încă nu, dacă', ['începeți de la zero', 'vorbiți deja liber în viața de zi cu zi', 'căutați pregătire pentru examen']]]],
        ['type' => 'columns', 'tone' => 'mist', 'title' => 'Ce este inclus', 'columns' => [['Inclus', ['8 lecții în direct cu Alona', 'verificare la început și la sfârșit', 'expresii, dialoguri și teste în cont', 'teme cu răspunsul Alonei', 'exercițiile de vocabular „Nuci”']], ['Nu este inclus', ['înregistrări', 'examen și certificat', 'un nivel promis până la o anumită dată']]]],
        ['type' => 'steps', 'title' => 'Cum intrați în grupă', 'text' => 'Așa va fi când se deschide înscrierea.', 'items' => [['Verificarea nivelului', 'Răspundeți la 20 de întrebări și vedeți imediat ce merge deja.'], ['Cererea', 'Ne scrieți cum vă contactăm și unde aveți nevoie de germană.'], ['Lecție demonstrativă', '30 de minute într-o grupă mică. Alona ascultă cum vorbiți și vă propune cursul sau vă sfătuiește sincer să mai așteptați.'], ['Condiții', 'Primiți orarul, prețul și contractul și le citiți în liniște.'], ['Locul dvs. în grupă', 'După plată se deschide contul cu orarul și prima lecție.']]],
    ],
    'program' => [
        ['type' => 'head', 'title' => 'Program', 'text' => 'Primul curs, START, este gata de verificare. Construim drumul până la C1 etapă cu etapă.'],
        ['type' => 'lessons', 'title' => 'START: opt lecții', 'text' => 'Fiecare este despre o singură situație. Apăsați pentru a vedea o frază din lecție.'],
        ['type' => 'route', 'tone' => 'mist', 'title' => 'Drumul de la A1 la C1', 'text' => 'Stadiile sunt reale: cât timp o etapă nu e verificată, nu există înscriere.'],
        ['type' => 'text', 'title' => 'Ritm', 'html' => '<p>Nu promitem un nivel după un anumit număr de lecții. Depinde de unde porniți și cât vorbiți între lecții. De aceea cursul începe și se termină cu o verificare: vedeți diferența.</p>'],
    ],
    'method' => [
        ['type' => 'head', 'title' => 'Întâi vorbim, apoi regula', 'text' => 'Predăm germana ca a doua limbă: pentru oameni care trăiesc în Germania și o aud zilnic.'],
        ['type' => 'walk', 'title' => 'O lecție, cinci pași', 'text' => 'Exemplu: „Cumpărături”, 60 de minute.'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Pe ce se bazează învățarea', 'items' => [['Atâtea reguli câte trebuie azi', 'Explicăm gramatica acolo unde propoziția are nevoie de ea.'], ['Greșelile, cu calm', 'Întâi vă duceți gândul la capăt, apoi corectăm.'], ['Repetăm și revenim', 'Lecția începe cu tema trecută, iar cuvintele grele revin.'], ['Dvs. vorbiți', 'Cea mai mare parte a lecției este pentru vorbirea dvs.']]],
        ['type' => 'text', 'title' => 'Între lecții', 'html' => '<p>În cont găsiți expresiile și dialogul lecției, un test de autoevaluare și tema la care răspunde Alona. Cuvintele le învățați cu „Nuci”: alegeți der, die sau das, iar nuca se sparge.</p><p>Durează 30–40 de minute după fiecare lecție.</p>'],
    ],
    'about' => [
        ['type' => 'teacher', 'title' => '{teacher}, profesoară', 'html' => '<p>Alona ține toate lecțiile școlii: demonstrativele, grupa și discutarea temelor. Tot ea verifică fiecare lecție înainte de a intra în curs.</p><p>Explică în rusă și are grijă ca la lecție să vorbiți mai ales dvs.</p>'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Cum lucrăm', 'items' => [['Sinceri despre nivel', 'După lecția demonstrativă știți ce merge deja și dacă grupa vi se potrivește.'], ['O grupă mică', 'Cel mult patru persoane, deci fiecare are timp să vorbească.'], ['Fără promisiuni mari', 'Nu garantăm un examen sau un nivel. Arătăm ce ați învățat să faceți.'], ['Datele dvs. sunt protejate', 'Nu înregistrăm lecțiile, iar imaginea trece prin serverul propriu al școlii.']]],
        ['type' => 'text', 'title' => 'Cine se află în spate', 'html' => '<p>Deutsch mit Alyona a fost fondată de {teacher} și {cofounder}. Alona răspunde de predare, Maksym de platformă și organizare.</p><p>Între lecții, veverița Nika dă indicii în cont.</p>'],
    ],
    'saturday' => [
        ['type' => 'head', 'title' => 'Întâlniri în Hamburg', 'text' => 'O idee pentru mai târziu: conversație în germană la cafenea, la aceeași masă cu Alona. Datele și condițiile nu sunt stabilite.'],
        ['type' => 'text', 'title' => 'Cum ne imaginăm', 'html' => '<p>O oră și jumătate, o grupă mică, o temă. Întâi câteva expresii gata făcute, apoi conversație în perechi și o scurtă discuție despre greșeli, fără nume.</p><p>Începem după primul curs START. Acum nu există înscriere la întâlniri.</p>'],
    ],
    'prices' => [
        ['type' => 'head', 'status' => true, 'title' => 'Prețul cursului START', 'text' => 'Un curs, un preț pentru tot pachetul, fără abonament.'],
        ['type' => 'offer', 'title' => 'Ce cuprinde prețul', 'columns' => [['Inclus', ['8 lecții în direct a câte 60 de minute', 'verificare la început și la sfârșit', 'cont, materiale și „Nuci”', 'răspunsurile Alonei la temele dvs.']], ['Nu este inclus', ['înregistrări', 'examen și certificat']]]],
        ['type' => 'text', 'tone' => 'mist', 'title' => 'Plată și renunțare', 'html' => '<p>Pe site nu se poate plăti încă. Primiți în scris modul de plată și regulile de reprogramare și renunțare înainte de a plăti ceva.</p>'],
    ],
    'faq' => [['type' => 'head', 'title' => 'Întrebări și răspunsuri', 'text' => 'Nu ați găsit întrebarea dvs.? Scrieți-ne.'], ['type' => 'faq']],
    'contacts' => [['type' => 'contacts', 'title' => 'Scrieți-ne', 'text' => 'Spuneți-ne pe scurt ce nivel aveți și unde vă trebuie cel mai mult germana. Răspunde Alona.', 'items' => [['WhatsApp', '{phone}', '{phonelink}'], ['E-mail', '{email}', 'mailto:{email}'], ['Unde suntem', 'Hamburg, lecții online', '']]]],
    'trial' => ['title' => 'Lecție demonstrativă', 'text' => '30 de minute într-o grupă de cel mult patru persoane: încercați lecția și clasa video. Spuneți-ne câte ceva despre dvs. și vă propunem o oră.', 'text_closed' => 'Acesta este un test al formularului. Scrieți un nume și un contact inventate: încă nu primim cereri reale.',
        'name' => 'Cum să vă spunem?', 'contact' => 'Telefon, WhatsApp sau e-mail', 'contact_hint' => 'Vă scriem acolo unde vă este mai ușor.', 'level' => 'Germana dvs. acum', 'goal' => 'De ce aveți nevoie de germană?', 'goal_hint' => 'Opțional. Ne ajută să alegem lecțiile potrivite.',
        'levels' => ['zero' => 'Încep de la zero', 'a1' => 'Știu bazele, dar vorbesc greu', 'a2' => 'Mă descurc în viața de zi cu zi', 'unsure' => 'Nu știu'],
        'submit' => 'Trimiteți cererea', 'submit_closed' => 'Trimiteți cererea de test', 'privacy' => 'Folosim datele doar pentru a răspunde la cerere. Detalii:', 'choose' => 'Alegeți',
        'error' => 'Verificați câmpurile marcate.', 'error_name' => 'Scrieți cum să vă spunem.', 'error_contact' => 'Scrieți un telefon sau un e-mail, ca să vă putem răspunde.', 'error_level' => 'Alegeți un răspuns. „Nu știu” e și el potrivit.',
        'error_session' => 'Pagina a stat deschisă prea mult. Verificați datele și trimiteți din nou.', 'busy' => 'Sunt prea multe cereri acum. Încercați peste o oră sau scrieți-ne.',
        'sent' => 'Cererea a fost trimisă', 'sent_text' => 'Vă contactăm și vă propunem o oră pentru lecția demonstrativă.', 'sent_closed' => 'Cererea de test a fost salvată. În școala reală v-am propune acum o oră.', 'back' => 'Înapoi la pagina principală'],
];
