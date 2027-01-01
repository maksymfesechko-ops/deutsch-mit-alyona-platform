<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Website texts in Polish. Not yet read by a native speaker. Words in braces are filled in by local_nika\offer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

return [
    'ui' => [
        'short' => 'PL', 'skip' => 'Przejdź do treści', 'nav' => 'Sekcje strony', 'menu' => 'Menu', 'language' => 'Język', 'nika' => 'Wiewiórka Nika',
        'login' => 'Zaloguj się', 'cabinet' => 'Moje kursy',
        'cta_open' => 'Zapisz się na lekcję pokazową', 'cta_closed' => 'Wypróbuj zapis testowy',
        'note_open' => '{trial}', 'note_closed' => 'Trwają zamknięte testy. Zapisy i płatności nie są jeszcze otwarte.',
        'final_open' => ['Zacznij od sprawdzenia poziomu', 'Odpowiedz na pytania na stronie, a potem przyjdź na lekcję pokazową. {trial}'],
        'final_closed' => ['Zapisy ruszą po testach', 'Nasz zespół sprawdza teraz platformę. Zapisy i płatności nie są jeszcze otwarte.'],
        'foot' => 'Niemiecki do życia i pracy w Niemczech. Lekcje online z Hamburga.',
        'foot_learn' => 'Nauka', 'foot_help' => 'Pomoc', 'foot_contact' => 'Kontakt', 'foot_mail' => 'E-mail', 'foot_legal' => 'Dokumenty',
        'closed' => 'Zamknięty prototyp. Zapisy i płatności nie są jeszcze otwarte.', 'calm' => 'Wyłącz animacje',
        'status_testing' => 'Zamknięte testy', 'status_open' => 'Zapisy otwarte',
        'start_pending' => 'Podamy po testach wewnętrznych', 'price_pending' => 'Podamy razem z datą', 'schedule_pending' => 'Dwa razy w tygodniu, dni ustalamy',
        'trial_pending' => 'Warunki lekcji pokazowej podamy, gdy ruszą zapisy.', 'trial_approved' => 'Sprawdzenie poziomu i lekcja pokazowa są bezpłatne. Lekcja trwa 30 minut, w grupie do czterech osób.',
    ],
    'menu' => ['goals' => 'Twój cel', 'courses' => 'Kurs START', 'program' => 'Program', 'method' => 'Jak uczymy', 'about' => 'O Alonie', 'prices' => 'Cena', 'faq' => 'Pytania', 'contacts' => 'Kontakt', 'saturday' => 'Spotkania', 'trial' => 'Lekcja pokazowa', 'diagnose' => 'Sprawdź poziom'],
    'offer' => [
        'title' => 'Kurs START', 'text' => 'Dla dorosłych, którzy uczyli się już niemieckiego, ale gubią się w rozmowie.',
        'facts' => [['Lekcje', '8 lekcji po 60 minut'], ['Grupa', 'Do 4 osób'], ['Gdzie', 'Online, w przeglądarce'], ['Kiedy', '{schedule}'], ['Objaśnienia', 'Po rosyjsku, mówimy po niemiecku'], ['Start', '{start}'], ['Cena', '{price}']],
        'link' => 'Co jest w kursie',
    ],
    'lessons' => [
        ['Poznajmy się', 'Przedstawić się, powiedzieć, skąd jesteś i gdzie mieszkasz. Tu sprawdzamy też, od czego zaczynasz.', 'Ich wohne seit zwei Jahren in Hamburg.', 'Od dwóch lat mieszkam w Hamburgu.'],
        ['Liczby, godziny i daty', 'Zapisać numer telefonu oraz dzień i godzinę wizyty.', 'Der Termin ist am 14. März um neun Uhr.', 'Wizyta jest 14 marca o dziewiątej.'],
        ['Plan dnia', 'Opowiedzieć o swoim dniu i powiedzieć, kiedy masz czas.', 'Ich stehe um sechs auf und arbeite bis vier.', 'Wstaję o szóstej i pracuję do czwartej.'],
        ['Szyk zdania i pytania', 'Zadać pytanie tak, żeby inni zrozumieli, i zrozumieć odpowiedź.', 'Wann fängt der Kurs an?', 'Kiedy zaczyna się kurs?'],
        ['Zakupy', 'Zapytać o cenę i rozmiar, znaleźć to, czego potrzebujesz.', 'Haben Sie das auch in Größe 40?', 'Czy jest to też w rozmiarze 40?'],
        ['Kawiarnia i obsługa', 'Zamówić, poprosić o rachunek, powiedzieć, że coś jest nie tak.', 'Wir möchten bitte zahlen.', 'Chcielibyśmy zapłacić.'],
        ['Transport i umawianie się', 'Zapytać o drogę i uprzedzić o spóźnieniu.', 'Ich komme zehn Minuten später.', 'Przyjdę dziesięć minut później.'],
        ['Rozmowa bez podpowiedzi', 'Przejść przez kilka sytuacji z rzędu. Porównujemy z pierwszą lekcją.', 'Das habe ich nicht verstanden. Noch einmal, bitte.', 'Nie rozumiem. Jeszcze raz, proszę.'],
    ],
    'route' => [
        ['START', 'Testujemy w zespole', 'Osiem lekcji dla osób, które znają podstawy: przedstawić się, umówić się, kupić, dojechać.', 'green', true],
        ['A1', 'Przygotowujemy lekcje', 'Proste zdania o sobie, rodzinie, dniu, zakupach i drodze.', 'green', false],
        ['A2', 'Przygotowujemy lekcje', 'Mieszkanie, lekarz, praca, pisma z urzędów, opowiadanie o przeszłości.', 'green', false],
        ['B1', 'W planach', 'Samodzielna rozmowa na znane tematy, listy, własne zdanie.', 'brown', false],
        ['B2', 'W planach', 'Dyskusje w pracy, argumenty, trudne teksty.', 'gold', false],
        ['C1', 'W planach', 'Wystąpienia, negocjacje, niuanse stylu.', 'gold', false],
    ],
    'walk' => [
        ['Sytuacja', 'Jesteś w sklepie z ubraniami. Sweter się podoba, ale rozmiar nie pasuje.', ''],
        ['Zwroty', 'Bierzemy gotowe zwroty, które od razu można powiedzieć.', 'Haben Sie das auch in Größe 40?'],
        ['Dialog', 'Przechodzimy przez całą rozmowę, od powitania do kasy.', 'Moment, ich schaue nach.'],
        ['Ćwiczenie', 'Zmieniamy rzecz, kolor i cenę. Do tego jedna krótka zasada.', 'den Pullover, die Jacke, das Hemd'],
        ['Rola', 'Alona stoi za ladą, a Ty kupujesz bez podpowiedzi.', 'Gut, den nehme ich.'],
    ],
    'faqs' => [
        ['Przed startem', [
            ['Nie znam swojego poziomu. Co robić?', 'Sprawdź poziom na stronie: 20 pytań, bez rejestracji. Potem na lekcji pokazowej Alona posłucha, jak mówisz, i powie, czy grupa pasuje.'],
            ['Czy można zacząć od zera?', 'START jest dla osób, które znają podstawy: potrafią się przedstawić i rozumieją proste pytania. Kurs od zera dopiero przygotowujemy.'],
            ['Czy potrzebny jest Zoom?', 'Nie. Lekcja otwiera się w przeglądarce, na Twoim koncie. Niczego nie trzeba instalować.'],
            ['Czego potrzebuję na lekcje?', 'Komputera, tabletu lub telefonu z kamerą i mikrofonem, internetu i spokojnej godziny.'],
            ['W jakim języku są objaśnienia?', 'Po rosyjsku. Mówimy przy tym jak najwięcej po niemiecku. Pisemne objaśnienia w lekcjach są po rosyjsku i ukraińsku, na polski jeszcze ich nie przetłumaczyliśmy. Strona i konto są po polsku.'],
        ]],
        ['W trakcie kursu', [
            ['Ile czasu potrzeba między lekcjami?', 'Zaplanuj 30–40 minut po każdej lekcji: test, słówka i zadanie domowe.'],
            ['Czy dostanę nagranie?', 'Nie, lekcji nie nagrywamy. Zwroty, dialog i ćwiczenia zostają na Twoim koncie.'],
            ['Co będzie po ośmiu lekcjach?', 'Końcowe sprawdzenie pokaże, co się zmieniło. Kolejne osiem lekcji przygotowujemy i zaproponujemy, gdy będą sprawdzone.'],
        ]],
        ['Płatność i wynik', [
            ['Kiedy ruszą zapisy?', 'Po testach wewnętrznych. Wtedy podamy też datę startu i cenę.'],
            ['Jak zapłacić i co z rezygnacją?', 'Warunki płatności, zmiany terminu i rezygnacji dostaniesz, zanim cokolwiek zapłacisz.'],
            ['Czy gwarantujecie poziom albo egzamin?', 'Nie. Osiem lekcji daje konkretne umiejętności, a nie poziom. Certyfikatu nie wydajemy.'],
            ['Czy Jobcenter płaci za kurs?', 'Nie. To lekcje prywatne.'],
        ]],
    ],
    'home' => [
        'title' => 'Niemiecki z Aloną do życia i pracy w Niemczech', 'description' => 'Lekcje na żywo online z Aloną w grupie do czterech osób: 8 lekcji po 60 minut.',
        'hero' => ['title' => 'Niemiecki z Aloną do życia i pracy w Niemczech', 'text' => '{teacher} sama prowadzi lekcje na żywo w małej grupie. Ćwiczysz z nią sytuacje, które spotykasz na co dzień.',
            'proof' => ['8 lekcji', 'do 4 osób', 'online'], 'link' => 'Jak wygląda lekcja'],
        'film' => ['sign' => '{teacher}', 'first' => 'Niemiecki', 'name' => 'z Aloną', 'text' => 'Alona Krokhmal sama prowadzi lekcje na żywo online, w grupach do czterech osób. Mówisz na każdej lekcji: w piekarni, u lekarza, na dworcu, z sąsiadami.', 'listen' => 'Naciśnij i posłuchaj', 'voice' => 'Głos komputerowy. Na lekcjach mówi sama Alona.', 'who' => 'Twoja nauczycielka', 'stops' => [
            ['kaffee', 'W kawiarni', 'Einen Kaffee und ein Stück Kuchen, bitte.', 'Kawę i kawałek ciasta, proszę.'],
            ['wohnung', 'Szukasz mieszkania', 'Ist die Wohnung noch frei?', 'Czy mieszkanie jest jeszcze wolne?'],
            ['bahn', 'Na dworcu', 'Von welchem Gleis fährt der Zug?', 'Z którego peronu odjeżdża pociąg?'],
        ]],
        'talk' => ['title' => 'Spróbuj: jesteś w piekarni', 'from' => 'Z lekcji „Zakupy”', 'scene' => 'Sprzedawczyni mówi do Ciebie. Co odpowiesz?',
            'done' => 'Bułki kupione po niemiecku. Na lekcji powiesz to na głos, a Alona pomoże z wymową.', 'again' => 'Jeszcze raz',
            'turns' => [
                [['Guten Morgen! Was darf es sein?', 'Dzień dobry! Co podać?'], 'Sprzedawczyni mówi do Ciebie. Co odpowiesz?', [
                    ['Zwei Brötchen, bitte.', 'Dwie bułki, proszę.'],
                    ['Ich bin Brötchen.', '', 'To znaczy „Jestem bułką”. Aby o coś poprosić, wystarczy liczba i słowo bitte.'],
                    ['Wo ist der Bahnhof?', '', 'To pytanie „Gdzie jest dworzec?”. Przyda się, ale na ulicy.'],
                ]],
                [['Gern. Sonst noch etwas?', 'Proszę bardzo. Coś jeszcze?'], 'Nie potrzebujesz nic więcej.', [
                    ['Ja, ich heiße Alex.', '', 'Nikt nie pyta o imię. Sonst noch etwas? znaczy „Coś jeszcze?”.'],
                    ['Nein, danke. Das ist alles.', 'Nie, dziękuję. To wszystko.'],
                    ['Gute Nacht!', '', 'To „Dobranoc”. Rano w piekarni będą zdziwieni.'],
                ]],
                [['Das macht 90 Cent. Schönen Tag noch!', 'To będzie 90 centów. Miłego dnia!']],
            ]],
        'teacher' => ['title' => 'Lekcje prowadzi Alona', 'role' => 'nauczycielka niemieckiego', 'trytitle' => 'Zobacz, jak rozmawiamy na lekcji', 'trytext' => 'Krótka rozmowa z lekcji „Zakupy”. Na żywej lekcji powiesz to na głos, a Alona pomoże z wymową.', 'alt' => '{teacher}, nauczycielka niemieckiego', 'link' => 'Więcej o Alonie',
            'text' => '{teacher} sama prowadzi lekcje pokazowe i zajęcia, odpowiada na zadania domowe i decyduje, czego grupa potrzebuje dalej.', 'more' => 'Błędy omawia spokojnie: najpierw kończysz myśl, potem razem ją poprawiacie.', 'speaks' => 'Lekcje są po niemiecku. Gdy trzeba coś objaśnić, Alona przechodzi na rosyjski lub angielski. Rozumie też ukraiński.'],
        'say' => ['title' => 'Co powiesz samodzielnie', 'text' => 'Każda lekcja kończy się rozmową, która przyda się w tym samym tygodniu.', 'link' => 'Wszystkie osiem lekcji', 'items' => [
            ['Umówić się na godzinę', 'Passt Ihnen Dienstag um halb zehn?', 'Czy pasuje Panu lub Pani wtorek o wpół do dziesiątej?'],
            ['Kupić i zamówić', 'Ich hätte gern zwei Brötchen und einen Kaffee.', 'Poproszę dwie bułki i kawę.'],
            ['Zapytać o drogę', 'Entschuldigung, wo fährt die S3 nach Altona ab?', 'Przepraszam, skąd odjeżdża S3 do Altony?'],
        ]],
        'tour' => ['title' => 'Cała nauka pod jednym logowaniem', 'text' => 'Lekcje, materiały i zadania domowe są na naszej własnej platformie.', 'tabs' => [
            'cabinet' => ['Konto', 'Po zalogowaniu od razu widać najbliższą lekcję i to, co zrobić przed nią: powtórzyć zwroty, rozwiązać test, oddać zadanie domowe.', 'Konto ucznia z najbliższą lekcją i listą zadań'],
            'class' => ['Klasa wideo', 'Alona, grupa, tablica, materiały i czat na jednym ekranie. Działa w przeglądarce na komputerze i telefonie. Lekcji nie nagrywamy.', 'Klasa wideo: uczestnicy, materiały i przyciski mikrofonu, kamery i podniesionej ręki'],
            'nuts' => ['Orzeszki', 'Trener słówek. Nowe słowo kryje się w orzechu, a trudne wracają częściej. Naciśnij orzech, aby odkryć słowo.', ''],
        ], 'words' => [['praca', 'die', 'Arbeit'], ['lekarz', 'der', 'Arzt'], ['okno', 'das', 'Fenster']], 'hint' => 'Jak to jest po niemiecku?', 'done' => 'Trzy słowa odkryte.', 'again' => 'Zamknij i powtórz'],
        'lesson' => ['title' => 'Jak wygląda lekcja', 'text' => '60 minut i pięć kroków na przykładzie tematu „Zakupy”.', 'link' => 'Więcej o metodzie'],
        'route' => ['title' => 'Dokąd można dojść', 'text' => 'Na początek będzie można zapisać się tylko na START. Kolejne etapy pojawią się, gdy Alona sprawdzi lekcje.', 'link' => 'Program według etapów'],
        'faq' => ['title' => 'Częste pytania', 'link' => 'Wszystkie pytania', 'pick' => [[0, 0], [0, 1], [0, 2], [2, 2], [2, 0]]],
    ],
    'goals' => [
        ['type' => 'head', 'title' => 'Po co Ci niemiecki?', 'text' => 'Wybierz swój cel. Pokażemy, od czego zacząć. Objaśnienia są po rosyjsku, na lekcji mówimy po niemiecku.'],
        ['type' => 'goals', 'text' => 'Wybierz swój cel. Pokażemy, od czego zacząć.', 'labels' => ['Dla kogo', 'Czego się uczysz', 'Co jest w środku', 'Poziom', 'Ważne'], 'first' => 'Pierwszy kurs szkoły', 'soon' => 'W przygotowaniu', 'check' => 'Sprawdź poziom', 'topics' => 'Zobacz tematy', 'link' => 'Wszystkie cele szczegółowo',
            // Code, name, promise, for whom, what is learnt, what is inside, level, note. A goal can be moved or taken out here.
            'items' => [
                ['talk', 'Zacząć mówić', 'Niemiecki nie jest Ci obcy, ale w rozmowie brakuje słów.', 'Znasz podstawy, potrafisz się przedstawić i rozumiesz proste pytania.', 'Poznać kogoś, umówić się na godzinę, kupić, zamówić, zapytać o drogę.', 'Kurs START: 8 lekcji po 60 minut, do 4 osób.', 'Początkowe A1', ''],
                ['praca', 'Praca', 'Znaleźć pracę i swobodnie w niej rozmawiać.', 'Szukasz pracy w Niemczech albo już pracujesz i chcesz rozumieć kolegów.', 'Czytać ogłoszenia, pisać CV i podanie, odpowiadać na rozmowie kwalifikacyjnej, przekazać zmianę, zrozumieć umowę.', '38 lekcji o pracy na różnych poziomach.', 'Od A1 do B2', ''],
                ['exam', 'Egzamin B1', 'Przygotować się do egzaminu i wiedzieć, co Cię czeka.', 'Potrzebujesz B1 do obywatelstwa, stałego pobytu lub nauki zawodu albo chcesz powtórzyć egzamin.', 'Rozumieć polecenia, czytać i słuchać z notatkami, napisać list w 30 minut, planować we dwoje w części ustnej.', '10 lekcji, w tym jeden pełny egzamin próbny.', 'Mówisz już mniej więcej na B1', 'Egzamin zdaje się w centrum egzaminacyjnym, nie u nas. Nie obiecujemy zdania. O wymagany certyfikat zapytaj w swoim urzędzie.'],
                ['life', 'Dom, lekarz, urzędy', 'Załatwiać swoje sprawy samodzielnie, bez tłumacza.', 'Mieszkasz w Niemczech i nie chcesz już prosić innych o telefon czy przeczytanie listu.', 'Wynająć mieszkanie, umówić się do lekarza, zadzwonić, zrozumieć pismo z urzędu i na nie odpowiedzieć.', '77 lekcji o mieszkaniu, zdrowiu, telefonach i dokumentach.', 'Od A1 do B1', 'Uczymy języka i nie udzielamy porad prawnych ani medycznych.'],
                ['school', 'Dziecko w szkole', 'Rozumieć szkołę i rozmawiać z nauczycielem.', 'Masz dziecko w przedszkolu lub szkole.', 'Czytać listy ze szkoły, pisać do nauczyciela, rozmawiać na spotkaniu i na zebraniu rodziców.', '9 lekcji dla rodziców.', 'A2', ''],
                ['study', 'Nauka zawodu i dyplom', 'Zdobyć zawód albo pracować dalej w swoim.', 'Myślisz o Ausbildung, studiach lub uznaniu dyplomu.', 'Wybrać kurs, napisać zapytanie i list motywacyjny, porozmawiać na konsultacji, przedstawić prezentację.', '21 lekcji o nauce i zawodzie.', 'B1 i B2', 'Dyplom uznaje urząd, my pomagamy z językiem.'],
                ['career', 'Kariera', 'Prowadzić spotkania, negocjacje i zespół po niemiecku.', 'Pracujesz już po niemiecku i chcesz mówić pewniej.', 'Negocjować, mówić o projekcie, dawać informację zwrotną, pisać listy służbowe.', '63 lekcje o negocjacjach, projektach, kierowaniu zespołem i korespondencji.', 'B2 i C1', ''],
            ]],
    ],
    'courses' => [
        ['type' => 'head', 'status' => true, 'title' => 'Kurs START: praktyczny niemiecki', 'text' => 'Osiem lekcji na żywo dla dorosłych ze słabym A1. Odbudowujemy podstawy i od razu używamy ich w rozmowie.'],
        ['type' => 'offer', 'more' => 'Wszystkie osiem lekcji według tematów', 'title' => 'Czy ten kurs jest dla Ciebie?', 'columns' => [['Tak, jeśli', ['potrafisz podać imię i adres', 'rozumiesz proste pytania, gdy ktoś mówi powoli', 'odpowiadasz choćby krótkimi zdaniami']], ['Jeszcze nie, jeśli', ['zaczynasz od zera', 'swobodnie rozmawiasz już na codzienne tematy', 'szukasz przygotowania do egzaminu']]]],
        ['type' => 'columns', 'tone' => 'mist', 'title' => 'Co obejmuje kurs', 'columns' => [['W cenie', ['8 lekcji na żywo z Aloną', 'sprawdzenie na początku i na końcu', 'zwroty, dialogi i testy na koncie', 'zadania domowe z odpowiedzią Alony', 'trener słówek „Orzeszki”']], ['Nie obejmuje', ['nagrań lekcji', 'egzaminu i certyfikatu', 'obietnicy poziomu na konkretny dzień']]]],
        ['type' => 'steps', 'title' => 'Jak dołączyć do grupy', 'text' => 'Tak to będzie wyglądać, gdy ruszą zapisy.', 'items' => [['Sprawdzenie poziomu', 'Odpowiadasz na 20 pytań i od razu widzisz, co już wychodzi.'], ['Zgłoszenie', 'Piszesz, jak się skontaktować i do czego potrzebny jest niemiecki.'], ['Lekcja pokazowa', '30 minut w małej grupie. Alona słucha, jak mówisz, i proponuje kurs albo uczciwie radzi poczekać.'], ['Warunki', 'Dostajesz harmonogram, cenę i umowę i spokojnie je czytasz.'], ['Miejsce w grupie', 'Po zapłacie otwiera się konto z harmonogramem i pierwszą lekcją.']]],
    ],
    'program' => [
        ['type' => 'head', 'title' => 'Program', 'text' => 'Pierwszy kurs, START, jest gotowy do sprawdzenia. Drogę do C1 budujemy etap po etapie.'],
        ['type' => 'lessons', 'title' => 'START: osiem lekcji', 'text' => 'Każda dotyczy jednej sytuacji. Naciśnij, aby zobaczyć zdanie z lekcji.'],
        ['type' => 'route', 'tone' => 'mist', 'title' => 'Droga od A1 do C1', 'text' => 'Te statusy są prawdziwe: dopóki etap nie jest sprawdzony, nie ma na niego zapisów.'],
        ['type' => 'text', 'title' => 'Tempo', 'html' => '<p>Nie obiecujemy poziomu po określonej liczbie lekcji. Zależy to od tego, od czego zaczynasz i ile mówisz między lekcjami. Dlatego kurs zaczyna się i kończy sprawdzeniem: widzisz różnicę.</p>'],
    ],
    'method' => [
        ['type' => 'head', 'title' => 'Najpierw mówimy, potem zasada', 'text' => 'Uczymy niemieckiego jako drugiego języka: dla osób, które mieszkają w Niemczech i słyszą go na co dzień.'],
        ['type' => 'walk', 'title' => 'Jedna lekcja, pięć kroków', 'text' => 'Przykład: „Zakupy”, 60 minut.'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Na czym opiera się nauka', 'items' => [['Tyle zasad, ile potrzeba dziś', 'Gramatykę objaśniamy tam, gdzie bez niej nie da się powiedzieć zdania.'], ['Błędy bez stresu', 'Najpierw kończysz myśl, potem poprawiamy.'], ['Powtarzamy i wracamy', 'Lekcja zaczyna się od poprzedniego tematu, a trudne słowa wracają.'], ['Mówisz Ty', 'Większość lekcji należy do Twoich wypowiedzi.']]],
        ['type' => 'text', 'title' => 'Między lekcjami', 'html' => '<p>Na koncie są zwroty i dialog z lekcji, test do samodzielnego sprawdzenia i zadanie domowe, na które odpowiada Alona. Słówek uczysz się w „Orzeszkach”: wybierasz der, die lub das, a orzech pęka.</p><p>Zajmuje to 30–40 minut po każdej lekcji.</p>'],
    ],
    'about' => [
        ['type' => 'teacher', 'title' => '{teacher}, nauczycielka', 'html' => '<p>Alona prowadzi wszystkie lekcje szkoły: pokazowe, w grupie i omówienie zadań domowych. Sprawdza też każdą lekcję, zanim trafi do kursu.</p><p>Objaśnia po rosyjsku i dba o to, żeby na lekcji najwięcej mówili uczniowie.</p>'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Jak pracujemy', 'items' => [['Uczciwie mówimy o poziomie', 'Po lekcji pokazowej wiesz, co już wychodzi i czy grupa pasuje.'], ['Mała grupa', 'Do czterech osób, więc każdy ma czas mówić.'], ['Bez wielkich obietnic', 'Nie gwarantujemy egzaminu ani poziomu. Pokazujemy, czego udało się nauczyć.'], ['Twoje dane są chronione', 'Lekcji nie nagrywamy, a wideo działa na własnym serwerze szkoły.']]],
        ['type' => 'text', 'title' => 'Kto za tym stoi', 'html' => '<p>Deutsch mit Alyona założyli {teacher} i {cofounder}. Alona odpowiada za nauczanie, Maksym za platformę i organizację.</p><p>Między lekcjami na koncie podpowiada wiewiórka Nika.</p>'],
    ],
    'saturday' => [
        ['type' => 'head', 'title' => 'Spotkania w Hamburgu', 'text' => 'Pomysł na później: rozmowa po niemiecku w kawiarni, przy jednym stole z Aloną. Terminów i warunków jeszcze nie ma.'],
        ['type' => 'text', 'title' => 'Jak to sobie wyobrażamy', 'html' => '<p>Półtorej godziny, mała grupa, jeden temat. Najpierw kilka gotowych zwrotów, potem rozmowa w parach i krótkie omówienie błędów, bez nazwisk.</p><p>Zaczniemy po pierwszym kursie START. Zapisów na spotkania teraz nie ma.</p>'],
    ],
    'prices' => [
        ['type' => 'head', 'status' => true, 'title' => 'Cena kursu START', 'text' => 'Jeden kurs, jedna cena za cały pakiet, bez abonamentu.'],
        ['type' => 'offer', 'title' => 'Co obejmuje cena', 'columns' => [['W cenie', ['8 lekcji na żywo po 60 minut', 'sprawdzenie na początku i na końcu', 'konto, materiały i „Orzeszki”', 'odpowiedzi Alony na zadania domowe']], ['Nie obejmuje', ['nagrań lekcji', 'egzaminu i certyfikatu']]]],
        ['type' => 'text', 'tone' => 'mist', 'title' => 'Płatność i rezygnacja', 'html' => '<p>Płatności na stronie jeszcze nie ma. Sposób płatności oraz zasady zmiany terminu i rezygnacji dostaniesz na piśmie, zanim cokolwiek zapłacisz.</p>'],
    ],
    'faq' => [['type' => 'head', 'title' => 'Pytania i odpowiedzi', 'text' => 'Nie ma Twojego pytania? Napisz do nas.'], ['type' => 'faq']],
    'contacts' => [['type' => 'contacts', 'title' => 'Napisz do nas', 'text' => 'Napisz krótko, jaki masz poziom i gdzie najbardziej potrzebujesz niemieckiego. Odpowiada Alona.', 'items' => [['WhatsApp', '{phone}', '{phonelink}'], ['E-mail', '{email}', 'mailto:{email}'], ['Gdzie jesteśmy', 'Hamburg, lekcje online', '']]]],
    'trial' => ['title' => 'Lekcja pokazowa', 'text' => '30 minut w grupie do czterech osób: próbujesz lekcji i klasy wideo. Napisz kilka słów o sobie, a zaproponujemy termin.', 'text_closed' => 'To test formularza. Podaj zmyślone imię i kontakt: prawdziwych zgłoszeń jeszcze nie przyjmujemy.',
        'name' => 'Jak się do Ciebie zwracać?', 'contact' => 'Telefon, WhatsApp lub e-mail', 'contact_hint' => 'Napiszemy tam, gdzie Ci wygodnie.', 'level' => 'Twój niemiecki teraz', 'goal' => 'Po co Ci niemiecki?', 'goal_hint' => 'Nieobowiązkowe. Pomoże dobrać lekcje.',
        'levels' => ['zero' => 'Zaczynam od zera', 'a1' => 'Znam podstawy, mówię z trudem', 'a2' => 'Radzę sobie w codziennych sprawach', 'unsure' => 'Nie wiem'],
        'submit' => 'Wyślij zgłoszenie', 'submit_closed' => 'Wyślij zgłoszenie testowe', 'privacy' => 'Dane służą tylko do odpowiedzi na zgłoszenie. Więcej:', 'choose' => 'Wybierz',
        'error' => 'Sprawdź zaznaczone pola.', 'error_name' => 'Napisz, jak się do Ciebie zwracać.', 'error_contact' => 'Podaj telefon lub e-mail, żebyśmy mogli odpowiedzieć.', 'error_level' => 'Wybierz odpowiedź. „Nie wiem” też jest w porządku.',
        'error_session' => 'Strona była otwarta zbyt długo. Sprawdź dane i wyślij jeszcze raz.', 'busy' => 'Teraz jest za dużo zgłoszeń. Spróbuj za godzinę albo napisz do nas.',
        'sent' => 'Zgłoszenie wysłane', 'sent_text' => 'Skontaktujemy się i zaproponujemy termin lekcji pokazowej.', 'sent_closed' => 'Zgłoszenie testowe zapisane. W prawdziwej szkole zaproponowalibyśmy teraz termin.', 'back' => 'Wróć na stronę główną'],
];
