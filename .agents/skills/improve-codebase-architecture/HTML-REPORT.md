# Формат HTML-отчёта

Сохрани архитектурный обзор одним самостоятельным HTML-файлом во временном каталоге ОС. Подключай Tailwind и Mermaid через CDN. Для графов удобно использовать Mermaid, а схемы относительных размеров и разрезы лучше рисовать вручную с помощью div и встроенного SVG. Сочетай оба подхода, чтобы схемы отражали особенности каждого предложения.

## Каркас

```html
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <title>Architecture review for {{repo name}}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script type="module">
      import mermaid from "https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs";
      mermaid.initialize({ startOnLoad: true, theme: "neutral", securityLevel: "loose" });
    </script>
    <style>
      /* small custom layer for things Tailwind doesn't cover cleanly:
         dashed seam lines, hand-drawn-feeling arrow heads, etc. */
      .seam { stroke-dasharray: 4 4; }
      .leak { stroke: #dc2626; }
      .deep { background: linear-gradient(135deg, #0f172a, #1e293b); }
    </style>
  </head>
  <body class="bg-stone-50 text-slate-900 font-sans">
    <main class="max-w-5xl mx-auto px-6 py-12 space-y-12">
      <header>...</header>
      <section id="candidates" class="space-y-10">...</section>
      <section id="top-recommendation">...</section>
    </main>
  </body>
</html>
```

## Шапка отчёта

Укажи название репозитория, дату и краткую легенду. Прямоугольник обозначает module, пунктир обозначает seam, красная стрелка показывает утечку деталей, тёмный прямоугольник с толстой рамкой обозначает deep module. Затем сразу переходи к вариантам.

## Карточка предложения

Основное объяснение даёт схема. Пиши коротко и просто, используя словарь навыка `/codebase-design`.

Каждому предложению соответствует один элемент `<article>`.

- **Заголовок.** Кратко назови предлагаемое углубление, например «Collapse the Order intake pipeline».
- **Метки.** Покажи уверенность в рекомендации цветом: изумрудный для `Strong`, янтарный для `Worth exploring`, серо-синий для `Speculative`. Добавь категорию зависимости: `in-process`, `local-substitutable`, `ports & adapters` или `mock`.
- **Файлы.** Список моноширинным шрифтом с классами `font-mono text-sm`.
- **Схема до и после.** Отведи ей центральное место и размести варианты в двух соседних колонках. Образцы приведены ниже.
- **Проблема.** Одним предложением опиши затруднение.
- **Решение.** Одним предложением опиши изменение.
- **Выигрыш.** Не более шести слов на пункт. Примеры: «Tests hit one interface», «Pricing logic stops leaking», «Delete 4 shallow wrappers».
- **Замечание об ADR.** При необходимости укажи его одной строкой в блоке с янтарным фоном.

Если схема требует целого абзаца пояснений, перерисуй её.

## Виды схем

Выбирай форму по содержанию каждого предложения. Используй разные виды схем.

### Граф Mermaid для зависимостей и последовательности вызовов

Используй `flowchart` или `graph`, чтобы показать цепочку вызовов и её сложность. Помести диаграмму в карточку Tailwind. Настрой classDef: окрась утечки в красный, а deep module сделай тёмным. Для сравнения шести обращений до изменения с одним после подходит диаграмма последовательности.

```html
<div class="rounded-lg border border-slate-200 bg-white p-4">
  <pre class="mermaid">
    flowchart LR
      A[OrderHandler] --> B[OrderValidator]
      B --> C[OrderRepo]
      C -.leak.-> D[PricingClient]
      classDef leak stroke:#dc2626,stroke-width:2px;
      class C,D leak
  </pre>
</div>
```

### Блоки и стрелки вручную, если компоновка Mermaid неудобна

Для модулей используй `<div>` с рамкой и подписью. Стрелки рисуй элементами SVG `<line>` или `<path>` с абсолютным позиционированием внутри относительно позиционированного контейнера. Это удобно для схемы углублённого модуля с толстой рамкой и приглушёнными внутренними деталями.

### Разрез для цепочки поверхностных слоёв

Уложи горизонтальные полосы (`h-12 border-l-4`) друг над другом в порядке прохождения вызова. На схеме до изменения покажи шесть тонких слоёв, каждый из которых почти ничего не делает. На схеме после покажи одну толстую полосу с названием объединённой ответственности.

### Сравнение размеров интерфейса и реализации

Покажи module двумя прямоугольниками: один представляет размер interface, второй представляет implementation. У shallow module они почти одинаковой высоты. У deep module первый прямоугольник низкий, а второй высокий.

### Сворачивание графа вызовов

До изменения покажи дерево вызовов вложенными блоками. После сверни дерево в один блок, приглушённо изобразив внутри вызовы, которые стали внутренними.

## Оформление

- Оформляй отчёт как иллюстрированный материал. Оставляй свободное пространство. Для заголовков подойдёт шрифт с засечками, например `font-serif` с палитрой stone/slate.
- Выбери один акцентный цвет (изумрудный или индиго). Красным обозначай утечки, янтарным предупреждения.
- Ориентируйся на высоту схемы около 320 пикселей, чтобы обе версии помещались рядом без прокрутки.
- Для подписей модулей внутри схем используй `text-xs uppercase tracking-wider`, чтобы их можно было отличить от элементов интерфейса.
- Из скриптов подключай только Tailwind CDN и ESM-импорт Mermaid. В остальном отчёт статичен, интерактивность ограничена отрисовкой Mermaid.

## Основная рекомендация

Используй одну увеличенную карточку. Укажи название варианта, одной фразой объясни выбор и добавь якорную ссылку на его карточку.

## Язык отчёта

Пиши кратко, простым английским языком. Архитектурные существительные и глаголы бери из навыка `/codebase-design`. Даже при сокращении текста сохраняй точную терминологию.

**Используй именно эти слова:** module, interface, implementation, depth, deep, shallow, seam, adapter, leverage, locality.

**Не подменяй термины:** component, service, unit вместо module; API, signature вместо interface; boundary вместо seam; layer, wrapper вместо module, если имеется в виду именно module.

**Примеры формулировок для англоязычного отчёта**

- «Order intake module is shallow: interface nearly matches the implementation.»
- «Pricing leaks across the seam.»
- «Deepen: one interface, one place to test.»
- «Two adapters justify the seam: HTTP in prod, in-memory in tests.»

**В пунктах о выигрыше** используй словарь: *«locality: bugs concentrate in one module»*, *«leverage: one interface, N call sites»*, *«interface shrinks; implementation absorbs the wrappers»*. Формулировки *«easier to maintain»* и *«cleaner code»* слишком общие и не опираются на словарь.

Убирай вводные обороты и неопределённые оговорки вроде «it’s worth noting that…». Если предложение помещается в пункт списка, используй пункт. Если пункт не нужен, удали его. Прежде чем вводить новый термин, поищи подходящий в словаре `/codebase-design`.
