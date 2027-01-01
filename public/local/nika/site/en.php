<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Website texts in English. Words in braces are filled in by local_nika\offer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

return [
    'ui' => [
        'short' => 'EN', 'skip' => 'Skip to content', 'nav' => 'Site sections', 'menu' => 'Menu', 'language' => 'Language', 'nika' => 'Nika the squirrel',
        'login' => 'Log in', 'cabinet' => 'My courses',
        'cta_open' => 'Book a demo lesson', 'cta_closed' => 'Try the test booking',
        'note_open' => '{trial}', 'note_closed' => 'We are still testing in private. Booking and payment are not open yet.',
        'final_open' => ['Start with the level check', 'Answer the questions on the website, then come to a demo lesson. {trial}'],
        'final_closed' => ['Booking opens after testing', 'Our team is testing the platform now. Booking and payment are not open yet.'],
        'foot' => 'German for life and work in Germany. Online lessons from Hamburg.',
        'foot_learn' => 'Learning', 'foot_help' => 'Support', 'foot_contact' => 'Contact', 'foot_mail' => 'Email', 'foot_legal' => 'Legal',
        'closed' => 'Private prototype. Booking and payment are not open yet.', 'calm' => 'Turn off animation',
        'status_testing' => 'Private testing', 'status_open' => 'Booking open',
        'start_pending' => 'To be announced after private testing', 'price_pending' => 'To be announced with the date', 'schedule_pending' => 'Twice a week, days to be confirmed',
        'trial_pending' => 'We will announce the demo lesson terms when booking opens.', 'trial_approved' => 'The level check and the demo lesson are free. The lesson takes 30 minutes, in a group of up to four people.',
    ],
    'menu' => ['goals' => 'Your goal', 'courses' => 'START course', 'program' => 'Programme', 'method' => 'How we learn', 'about' => 'About Alona', 'prices' => 'Price', 'faq' => 'Questions', 'contacts' => 'Contact', 'saturday' => 'Meetings', 'trial' => 'Demo lesson', 'diagnose' => 'Check your level'],
    'offer' => [
        'title' => 'START course', 'text' => 'For adults who have studied German before but get lost in conversation.',
        'facts' => [['Lessons', '8 lessons of 60 minutes'], ['Group', 'Up to 4 people'], ['Where', 'Online, in your browser'], ['When', '{schedule}'], ['Explanations', 'In Russian, we speak German'], ['Start', '{start}'], ['Price', '{price}']],
        'link' => 'What the course covers',
    ],
    'lessons' => [
        ['Getting to know each other', 'Say who you are, where you are from and where you live. We also check where you are starting from.', 'Ich wohne seit zwei Jahren in Hamburg.', 'I have lived in Hamburg for two years.'],
        ['Numbers, times and dates', 'Write down a phone number and the day and time of an appointment.', 'Der Termin ist am 14. März um neun Uhr.', 'The appointment is on 14 March at nine.'],
        ['Daily routine', 'Describe your day and say when you are free.', 'Ich stehe um sechs auf und arbeite bis vier.', 'I get up at six and work until four.'],
        ['Word order and questions', 'Ask a question people understand and make sense of the answer.', 'Wann fängt der Kurs an?', 'When does the course start?'],
        ['Shopping', 'Ask about price and size and find what you need.', 'Haben Sie das auch in Größe 40?', 'Do you have this in size 40?'],
        ['Cafés and service', 'Order, ask for the bill and say when something is wrong.', 'Wir möchten bitte zahlen.', 'We would like to pay, please.'],
        ['Transport and arrangements', 'Ask the way and let someone know you are running late.', 'Ich komme zehn Minuten später.', 'I will be ten minutes late.'],
        ['Conversation without prompts', 'Handle several situations in a row. We compare with the first lesson.', 'Das habe ich nicht verstanden. Noch einmal, bitte.', 'I did not understand. Once more, please.'],
    ],
    'route' => [
        ['START', 'In testing with our team', 'Eight lessons for people who know the basics: introduce yourself, arrange, buy, get there.', 'green', true],
        ['A1', 'Lessons in preparation', 'Simple sentences about yourself, family, your day, shopping and getting around.', 'green', false],
        ['A2', 'Lessons in preparation', 'Housing, doctors, work, official letters, talking about the past.', 'green', false],
        ['B1', 'Planned', 'Independent conversation on familiar topics, letters, your own opinion.', 'brown', false],
        ['B2', 'Planned', 'Discussions at work, arguments, demanding texts.', 'gold', false],
        ['C1', 'Planned', 'Talks, negotiations, fine points of style.', 'gold', false],
    ],
    'walk' => [
        ['Situation', 'You are in a clothes shop. You like the jumper, but the size is wrong.', ''],
        ['Phrases', 'We take ready-made phrases you can say straight away.', 'Haben Sie das auch in Größe 40?'],
        ['Dialogue', 'We go through the whole conversation, from hello to the till.', 'Moment, ich schaue nach.'],
        ['Practice', 'We swap the item, colour and price, and add one short rule.', 'den Pullover, die Jacke, das Hemd'],
        ['Role play', 'Alona is behind the counter, you shop without prompts.', 'Gut, den nehme ich.'],
    ],
    'faqs' => [
        ['Before you start', [
            ['I do not know my level. What should I do?', 'Take the level check on the website: 20 questions, no registration. Then, at the demo lesson, Alona listens to you speak and says whether the group fits.'],
            ['Can I start from zero?', 'START is for people who know the basics: you can introduce yourself and understand simple questions. A course from zero is still in preparation.'],
            ['Do I need Zoom?', 'No. The lesson opens in your browser, in your own student area. There is nothing to install.'],
            ['What do I need for lessons?', 'A computer, tablet or phone with a camera and microphone, internet and a quiet hour.'],
            ['Which language are explanations in?', 'Russian. We speak as much German as possible. The written explanations in the lessons are in Russian and Ukrainian. The website and student area are in eight languages.'],
        ]],
        ['During the course', [
            ['How much time do I need between lessons?', 'Plan 30 to 40 minutes after each one for the test, words and homework.'],
            ['Can I get a recording?', 'No, we do not record lessons. Phrases, dialogue and exercises stay in your student area.'],
            ['What happens after eight lessons?', 'You take a final check and see what has changed. The next eight lessons are in preparation, and we will offer them once they are reviewed.'],
        ]],
        ['Payment and results', [
            ['When does booking open?', 'After private testing. We will announce the start date and price then.'],
            ['How do I pay, and what about cancelling?', 'You receive the terms for payment, rescheduling and withdrawal before you pay anything.'],
            ['Do you guarantee a level or an exam?', 'No. Eight lessons give you specific skills, not a level. We do not issue a certificate.'],
            ['Does the Jobcenter pay for the course?', 'No. These are private lessons.'],
        ]],
    ],
    'home' => [
        'title' => 'German with Alyona for life and work in Germany', 'description' => 'Live online lessons with Alona in a group of up to four: 8 lessons of 60 minutes.',
        'hero' => ['title' => 'German with Alyona for life and work in Germany', 'text' => '{teacher} teaches you live in a small group. With her you practise the situations you meet every day.',
            'proof' => ['8 lessons', 'up to 4 people', 'online'], 'link' => 'How a lesson works'],
        'film' => ['sign' => '{teacher}', 'first' => 'German', 'name' => 'with Alyona', 'text' => 'Alona Krokhmal teaches every lesson herself, live and online, in groups of up to four. You speak in each lesson: at the bakery, at the doctor’s, at the station, with your neighbours.', 'listen' => 'Tap to listen', 'voice' => 'Computer voice. In lessons Alona speaks herself.', 'who' => 'Your teacher', 'stops' => [
            ['kaffee', 'In a café', 'Einen Kaffee und ein Stück Kuchen, bitte.', 'A coffee and a piece of cake, please.'],
            ['wohnung', 'Looking for a flat', 'Ist die Wohnung noch frei?', 'Is the flat still available?'],
            ['bahn', 'At the station', 'Von welchem Gleis fährt der Zug?', 'Which platform does the train leave from?'],
        ]],
        'talk' => ['title' => 'Try it: you are in a bakery', 'from' => 'From the lesson “Shopping”', 'scene' => 'The shop assistant speaks to you. What do you say?',
            'done' => 'You have bought bread rolls in German. In the lesson you say it out loud and Alona helps with pronunciation.', 'again' => 'Once more',
            'turns' => [
                [['Guten Morgen! Was darf es sein?', 'Good morning! What would you like?'], 'The shop assistant speaks to you. What do you say?', [
                    ['Zwei Brötchen, bitte.', 'Two bread rolls, please.'],
                    ['Ich bin Brötchen.', '', 'That means “I am a bread roll”. To ask for something, the number and the word bitte are enough.'],
                    ['Wo ist der Bahnhof?', '', 'That asks where the station is. Useful, but in the street.'],
                ]],
                [['Gern. Sonst noch etwas?', 'Of course. Anything else?'], 'You do not need anything else.', [
                    ['Ja, ich heiße Alex.', '', 'Nobody is asking your name. Sonst noch etwas? means “Anything else?”.'],
                    ['Nein, danke. Das ist alles.', 'No, thank you. That is all.'],
                    ['Gute Nacht!', '', 'That is “Good night”. A surprise in a bakery in the morning.'],
                ]],
                [['Das macht 90 Cent. Schönen Tag noch!', 'That is 90 cents. Have a nice day!']],
            ]],
        'teacher' => ['title' => 'Alona teaches every lesson', 'role' => 'German teacher', 'trytitle' => 'Try how we talk in a lesson', 'trytext' => 'A short conversation from the lesson “Shopping”. In the live lesson you say it out loud, and Alona helps with pronunciation.', 'alt' => '{teacher}, German teacher', 'link' => 'More about Alona',
            'text' => '{teacher} gives the demo lessons and classes herself, answers homework and decides what the group needs next.', 'more' => 'She handles mistakes calmly: first you finish your thought, then you improve it together.', 'speaks' => 'Lessons are in German. When something needs explaining, Alona switches to Russian or English. She understands Ukrainian.'],
        'say' => ['title' => 'What you will say on your own', 'text' => 'Every lesson ends with a conversation you can use the same week.', 'link' => 'All eight lessons', 'items' => [
            ['Arrange a time', 'Passt Ihnen Dienstag um halb zehn?', 'Does Tuesday at half past nine suit you?'],
            ['Buy and order', 'Ich hätte gern zwei Brötchen und einen Kaffee.', 'I would like two bread rolls and a coffee.'],
            ['Ask the way', 'Entschuldigung, wo fährt die S3 nach Altona ab?', 'Excuse me, where does the S3 to Altona leave from?'],
        ]],
        'tour' => ['title' => 'Everything for learning behind one login', 'text' => 'Lessons, materials and homework live on our own platform.', 'tabs' => [
            'cabinet' => ['Student area', 'After logging in you see your next lesson and what to do before it: review phrases, take the test, hand in homework.', 'Student area with the next lesson and a to-do list'],
            'class' => ['Video class', 'Alona, the group, the board, lesson materials and chat on one screen. It runs in the browser on a computer or phone. We do not record lessons.', 'Video class with participants, lesson materials and buttons for microphone, camera and raised hand'],
            'nuts' => ['Nuts', 'The word trainer. Each new word hides in a nut, and hard ones come back more often. Tap a nut to open the word.', ''],
        ], 'words' => [['work', 'die', 'Arbeit'], ['doctor', 'der', 'Arzt'], ['window', 'das', 'Fenster']], 'hint' => 'How do you say this in German?', 'done' => 'You have opened three words.', 'again' => 'Close and repeat'],
        'lesson' => ['title' => 'How a lesson works', 'text' => '60 minutes and five steps, shown here with the topic “Shopping”.', 'link' => 'More about the method'],
        'route' => ['title' => 'Where you can go from here', 'text' => 'At first you will only be able to book START. The other stages follow once Alona has reviewed the lessons.', 'link' => 'Programme by stage'],
        'faq' => ['title' => 'Common questions', 'link' => 'All questions', 'pick' => [[0, 0], [0, 1], [0, 2], [2, 2], [2, 0]]],
    ],
    'goals' => [
        ['type' => 'head', 'title' => 'What do you need German for?', 'text' => 'Choose your goal. We will show you where to start. Explanations are in Russian, in class we speak German.'],
        ['type' => 'goals', 'text' => 'Choose your goal. We will show you where to start.', 'labels' => ['Who it is for', 'What you learn', 'What is inside', 'Level', 'Please note'], 'first' => 'The school’s first course', 'soon' => 'In preparation', 'check' => 'Check your level', 'topics' => 'See the topics', 'link' => 'All goals in detail',
            // Code, name, promise, for whom, what is learnt, what is inside, level, note. A goal can be moved or taken out here.
            'items' => [
                ['talk', 'Start speaking', 'You have studied German but get lost in conversation.', 'You know the basics, can introduce yourself and understand simple questions.', 'Meet people, agree on a time, buy what you need, order, ask the way.', 'The START course: 8 lessons of 60 minutes, up to 4 people.', 'Early A1', ''],
                ['work', 'Work', 'Find a job and speak with ease there.', 'You are looking for work in Germany, or already have a job and want to understand your colleagues.', 'Read job ads, write a CV and an application, answer in an interview, hand over a shift, make sense of a contract.', '38 lessons about work at different levels.', 'A1 to B2', ''],
                ['exam', 'B1 exam', 'Prepare for the exam and know what to expect.', 'You need B1 for citizenship, permanent residence or training, or you want to retake the exam.', 'Understand the tasks, read and listen with notes, write a letter in 30 minutes, plan together in the speaking part.', '10 lessons, including one full practice exam.', 'You already speak at about B1', 'You take the exam at an exam centre, not with us. We do not promise a pass. Ask your authority which certificate you need.'],
                ['life', 'Home, doctor, offices', 'Handle your own affairs without an interpreter.', 'You live in Germany and are tired of asking others to call or read a letter for you.', 'Rent a flat, make a doctor’s appointment, phone, understand a letter from an office and reply.', '77 lessons on housing, health, phone calls and paperwork.', 'A1 to B1', 'We teach the language and give no legal or medical advice.'],
                ['school', 'Child at school', 'Understand the school and talk to the teacher.', 'Your child goes to kindergarten or school.', 'Read letters from school, write to a teacher, speak at a meeting and at a parents’ evening.', '9 lessons for parents.', 'A2', ''],
                ['study', 'Training and diplomas', 'Learn a profession or carry on with your own.', 'You are thinking about an Ausbildung, a degree or having your diploma recognised.', 'Choose a course, write an enquiry and a motivation letter, speak at an advice session, give a presentation.', '21 lessons about study and profession.', 'B1 and B2', 'The authority recognises the diploma, we help with the language.'],
                ['career', 'Career', 'Lead meetings, negotiations and a team in German.', 'You already work in German and want to speak with more confidence.', 'Negotiate, report on a project, give feedback, write business letters.', '63 lessons on negotiations, projects, leadership and letters.', 'B2 and C1', ''],
            ]],
    ],
    'courses' => [
        ['type' => 'head', 'status' => true, 'title' => 'START course: practical German', 'text' => 'Eight live lessons for adults with a weak A1. We rebuild the basics and use them in conversation straight away.'],
        ['type' => 'offer', 'more' => 'All eight lessons by topic', 'title' => 'Is the course right for you?', 'columns' => [['Yes, if you', ['can say your name and address', 'understand simple questions when people speak slowly', 'answer at least in short sentences']], ['Not yet, if you', ['are starting from zero', 'already speak freely in everyday life', 'are looking for exam preparation']]]],
        ['type' => 'columns', 'tone' => 'mist', 'title' => 'What is included', 'columns' => [['Included', ['8 live lessons with Alona', 'a check at the start and at the end', 'phrases, dialogues and tests in your student area', 'homework answered by Alona', 'the “Nuts” word trainer']], ['Not included', ['recordings', 'exam and certificate', 'a promised level by a set date']]]],
        ['type' => 'steps', 'title' => 'How to join the group', 'text' => 'This is how it will work once booking opens.', 'items' => [['Level check', 'You answer 20 questions and see at once what already works.'], ['Request', 'You tell us how to reach you and where you need German.'], ['Demo lesson', '30 minutes in a small group. Alona listens to you speak and offers the course, or honestly suggests waiting.'], ['Terms', 'You receive the schedule, price and contract and read them in your own time.'], ['Your place', 'After payment your student area opens with the schedule and first lesson.']]],
    ],
    'program' => [
        ['type' => 'head', 'title' => 'Programme', 'text' => 'The first course, START, is ready for review. We are building the road to C1 stage by stage.'],
        ['type' => 'lessons', 'title' => 'START: eight lessons', 'text' => 'Each one is about one situation. Tap to see a sentence from the lesson.'],
        ['type' => 'route', 'tone' => 'mist', 'title' => 'The road from A1 to C1', 'text' => 'These statuses are real: until a stage has been reviewed, it cannot be booked.'],
        ['type' => 'text', 'title' => 'Pace', 'html' => '<p>We do not promise a level after a set number of lessons. It depends on where you start and how much you speak in between. That is why the course begins and ends with a check: you see the difference.</p>'],
    ],
    'method' => [
        ['type' => 'head', 'title' => 'Speak first, then the rule', 'text' => 'We teach German as a second language: for people who live in Germany and hear it every day.'],
        ['type' => 'walk', 'title' => 'One lesson, five steps', 'text' => 'Example: “Shopping”, 60 minutes.'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'What our teaching rests on', 'items' => [['Only as many rules as today needs', 'We explain grammar where a sentence needs it.'], ['Mistakes, calmly', 'First you finish your thought, then we correct.'], ['Repeat and return', 'Lessons begin with the last topic, and hard words come back.'], ['You do the talking', 'Most of the lesson belongs to your own speech.']]],
        ['type' => 'text', 'title' => 'Between lessons', 'html' => '<p>Your student area holds the phrases and dialogue of the lesson, a self-test and homework that Alona answers. You learn words with “Nuts”: pick der, die or das, and the nut cracks open.</p><p>It takes 30 to 40 minutes after each lesson.</p>'],
    ],
    'about' => [
        ['type' => 'teacher', 'title' => '{teacher}, teacher', 'html' => '<p>Alona gives every lesson at the school: demo lessons, the group and homework feedback. She also reviews each lesson before it goes into the course.</p><p>She explains in Russian and makes sure that you do most of the talking.</p>'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'How we work', 'items' => [['Honest about your level', 'After the demo lesson you know what already works and whether the group fits.'], ['A small group', 'Up to four people, so everyone has time to speak.'], ['No big promises', 'We do not guarantee an exam or a level. We show what you have learned to do.'], ['Your data is protected', 'We do not record lessons, and video runs through the school’s own server.']]],
        ['type' => 'text', 'title' => 'Who is behind it', 'html' => '<p>Deutsch mit Alyona was founded by {teacher} and {cofounder}. Alona is responsible for teaching, Maksym for the platform and organisation.</p><p>Between lessons, Nika the squirrel gives hints in the student area.</p>'],
    ],
    'saturday' => [
        ['type' => 'head', 'title' => 'Meetings in Hamburg', 'text' => 'An idea for later: speaking German in a café, at one table with Alona. Dates and terms are not set yet.'],
        ['type' => 'text', 'title' => 'How we imagine it', 'html' => '<p>An hour and a half, a small group, one topic. First a few ready-made phrases, then conversation in pairs and a short look at mistakes, without names.</p><p>We will begin after the first START course. There is no booking for meetings now.</p>'],
    ],
    'prices' => [
        ['type' => 'head', 'status' => true, 'title' => 'Price of the START course', 'text' => 'One course, one price for the whole package, no subscription.'],
        ['type' => 'offer', 'title' => 'What the price covers', 'columns' => [['Included', ['8 live lessons of 60 minutes', 'a check at the start and at the end', 'student area, materials and “Nuts”', 'Alona’s answers to your homework']], ['Not included', ['recordings', 'exam and certificate']]]],
        ['type' => 'text', 'tone' => 'mist', 'title' => 'Payment and cancelling', 'html' => '<p>There is no payment on the website yet. You receive the payment method and the rules for rescheduling and withdrawal in writing before you pay anything.</p>'],
    ],
    'faq' => [['type' => 'head', 'title' => 'Questions and answers', 'text' => 'Yours is missing? Write to us.'], ['type' => 'faq']],
    'contacts' => [['type' => 'contacts', 'title' => 'Write to us', 'text' => 'Tell us briefly what your level is and where you need German most. Alona answers.', 'items' => [['WhatsApp', '{phone}', '{phonelink}'], ['Email', '{email}', 'mailto:{email}'], ['Where we are', 'Hamburg, lessons online', '']]]],
    'trial' => ['title' => 'Demo lesson', 'text' => '30 minutes in a group of up to four people: you try the lesson and the video classroom. Tell us a little about yourself and we will suggest a time.', 'text_closed' => 'This is a test of the booking form. Please enter a made-up name and contact: we are not taking real requests yet.',
        'name' => 'What should we call you?', 'contact' => 'Phone, WhatsApp or email', 'contact_hint' => 'We will write wherever suits you.', 'level' => 'Your German now', 'goal' => 'What do you need German for?', 'goal_hint' => 'Optional. It helps us find the right lessons.',
        'levels' => ['zero' => 'Starting from zero', 'a1' => 'I know the basics but struggle to speak', 'a2' => 'I manage everyday topics', 'unsure' => 'I do not know'],
        'submit' => 'Send request', 'submit_closed' => 'Send test request', 'privacy' => 'We use this only to answer your request. More:', 'choose' => 'Choose',
        'error' => 'Please check the marked fields.', 'error_name' => 'Tell us what to call you.', 'error_contact' => 'Give a phone number or email so that we can answer.', 'error_level' => 'Choose an answer. “I do not know” is fine too.',
        'error_session' => 'The page was open for too long. Check your details and send them again.', 'busy' => 'Too many requests right now. Try again in an hour or write to us.',
        'sent' => 'Request sent', 'sent_text' => 'We will contact you and suggest a time for the demo lesson.', 'sent_closed' => 'The test request is saved. In the real school we would suggest a time now.', 'back' => 'Back to the home page'],
];
