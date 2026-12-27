"""Writes sample/start: a course with the shape of START and invented exercises, for tests and demonstrations.

    python3 tools/sample_course.py

The real lessons belong to the school and are not in this repository.
"""
import csv
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent / 'sample' / 'start'
WORDS = [
    ('der', 'Baum', 'die Bäume', ('дерево', 'дерево')), ('das', 'Haus', 'die Häuser', ('дом', 'будинок')),
    ('die', 'Blume', 'die Blumen', ('цветок', 'квітка')), ('der', 'Tisch', 'die Tische', ('стол', 'стіл')),
    ('das', 'Buch', 'die Bücher', ('книга', 'книга')), ('die', 'Lampe', 'die Lampen', ('лампа', 'лампа')),
]
TEXTS = {
    'ru': {
        'lesson': 'Учебный пример, урок', 'reserve': 'Учебный пример, запасной урок', 'situation': 'Ситуация', 'phrases': 'Фразы',
        'invented': 'Это выдуманный текст для проверки программы.', 'here': 'Здесь', 'choose': 'Выберите артикль', 'true': 'Верно или неверно?',
        'live': 'Живой урок с Алёной', 'task': 'Напишите три предложения.', 'hint': 'Слово выучите вместе с артиклем.',
    },
    'uk': {
        'lesson': 'Навчальний приклад, урок', 'reserve': 'Навчальний приклад, запасний урок', 'situation': 'Ситуація', 'phrases': 'Фрази',
        'invented': 'Це вигаданий текст для перевірки програми.', 'here': 'Тут', 'choose': 'Виберіть артикль', 'true': 'Правильно чи ні?',
        'live': 'Живий урок з Альоною', 'task': 'Напишіть три речення.', 'hint': 'Слово вивчіть разом з артиклем.',
    },
}


def write(name, text):
    path = ROOT / name
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(text, encoding='utf-8')


def articles(text, count):
    """Questions with three answers, the wrong ones explained."""
    questions = []
    for i in range(count):
        article, word, _, _ = WORDS[i % len(WORDS)]
        wrong = ' '.join(f'~{other}#{text["hint"]}' for other in ('der', 'die', 'das') if other != article)
        questions.append(f'::{i + 1}::[html]<p>{text["choose"]}\\: _____ <b lang\\="de">{word}</b></p>{{={article} {wrong}}}')
    return '\n\n'.join(questions) + '\n'


def statements(text, count):
    return '\n\n'.join(
        f'::{i + 1}::[html]<p>{text["true"]} <b lang\\="de">Hier ist {i + 1}.</b></p>{{{"FT"[i % 2]}}}' for i in range(count)) + '\n'


def main():
    manifest = []
    codes = [f'lesson{n}' for n in range(1, 9)] + ['reserve1', 'reserve2']
    for number, code in enumerate(codes, 1):
        titles = [f'{TEXTS[lang]["reserve" if code.startswith("reserve") else "lesson"]} {number}' for lang in TEXTS]
        manifest.append([code, f'Beispiel {number}', *titles])
        write(f'lehrer/{code}_plan.html', '<h3>План урока</h3><p>0–60: пример.</p>')
        write(f'lehrer/{code}_hoeren_text.html', '<p lang="de">Hier ist eins. Hier ist zwei.</p>')
        for i, (lang, text) in enumerate(TEXTS.items()):
            write(f'{lang}/{code}.html', f'<h3>{text["situation"]}</h3><p>{text["invented"]}</p><h3>{text["phrases"]}</h3>'
                  f'<dl class="dma-phrases"><dt lang="de">Hier ist ein Baum.</dt><dd>{text["here"]} {WORDS[0][3][i]}.</dd></dl>')
            write(f'{lang}/{code}_live.html', f'<h3>{text["live"]}</h3><p>{text["invented"]}</p>')
            write(f'{lang}/{code}_rollen.html', '<h3>A / B</h3><p lang="de">A: Was ist das? B: Das ist ein Buch.</p>')
            write(f'{lang}/{code}_homework.html', f'<p>{text["task"]}</p>')
            write(f'{lang}/{code}_lesen.html', '<p lang="de">Hier ist ein Haus. Vor dem Haus ist ein Baum.</p>')
            write(f'{lang}/{code}.gift', articles(text, 6))
            write(f'{lang}/{code}_lesen.gift', statements(text, 3))
            write(f'{lang}/{code}_hoeren.gift', statements(text, 3))
            with open(ROOT / lang / f'{code}_words.csv', 'w', encoding='utf-8', newline='') as file:
                rows = csv.writer(file, lineterminator='\n')
                for article, word, forms, translation in WORDS:
                    rows.writerow([article, word, forms, translation[i], f'Hier ist {article} {word}.', f'{text["here"]} {translation[i]}.'])
    with open(ROOT / 'manifest.csv', 'w', encoding='utf-8', newline='') as file:
        csv.writer(file, lineterminator='\n').writerows([['id', 'title_de', 'title_ru', 'title_uk'], *manifest])

    for lang, text in TEXTS.items():
        write(f'pruefung/{lang}/diagnostic.gift', articles(text, 6))
        for form in 'AB':
            code = f'pruefung/{lang}/final{form}'
            write(f'{code}_hoeren.gift', statements(text, 3))
            write(f'{code}_lesen.gift', statements(text, 3))
            write(f'{code}_lesen.html', '<p lang="de">Hier ist ein Garten.</p>')
            write(f'{code}_sprache.gift', articles(text, 4))
            write(f'{code}_schreiben.html', f'<p>{text["task"]}</p>')
            write(f'{code}_sprechen.html', f'<p>{text["task"]}</p>')
    for form in 'AB':
        write(f'pruefung/lehrer/final{form}_hoeren_text.html', '<p lang="de">Hier ist eins.</p>')


if __name__ == '__main__':
    main()
