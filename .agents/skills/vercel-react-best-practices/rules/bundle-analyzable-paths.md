---
title: "Используйте пути, доступные статическому анализу"
impact: HIGH
impactDescription: "предотвращает случайное включение лишних файлов в сборку и трассировку"
tags: bundle, nextjs, vite, webpack, rollup, esbuild, path
---

## Используйте пути, доступные статическому анализу

Сборщик лучше определяет зависимости, когда пути импорта и файловой системы известны на этапе сборки. Сложные вычисления путей вынуждают его включать множество потенциальных файлов, выдавать предупреждения или расширять набор файлов при трассировке.

Используйте явные таблицы соответствий или строковые литералы. Это касается как выбора модулей через `import()`, так и чтения файлов серверным кодом или скриптами сборки.

Если анализ захватывает слишком много файлов, последствия ощутимы:
- Увеличивается размер серверных пакетов
- Сборка длится дольше
- Увеличивается время холодного старта
- Растёт потребление памяти

### Пути импорта

**Incorrect (сборщик не может определить возможные импорты):**

```ts
const PAGE_MODULES = {
  home: './pages/home',
  settings: './pages/settings',
} as const

const Page = await import(PAGE_MODULES[pageName])
```

**Correct (явная таблица разрешённых модулей):**

```ts
const PAGE_MODULES = {
  home: () => import('./pages/home'),
  settings: () => import('./pages/settings'),
} as const

const Page = await PAGE_MODULES[pageName]()
```

### Пути файловой системы

**Incorrect (даже перечисление из двух значений скрывает конечный путь от статического анализа):**

```ts
const baseDir = path.join(process.cwd(), 'content/' + contentKind)
```

**Correct (укажите каждый конечный путь литералом в месте вызова):**

```ts
const baseDir =
  kind === ContentKind.Blog
    ? path.join(process.cwd(), 'content/blog')
    : path.join(process.cwd(), 'content/docs')
```

В серверном коде Next.js это влияет и на трассировку выходных файлов. Выражение `path.join(process.cwd(), someVar)` может расширить набор включённых файлов: Next.js статически анализирует обращения к `import`, `require` и `fs`.

Reference: [Next.js output](https://nextjs.org/docs/app/api-reference/config/next-config-js/output), [Next.js dynamic imports](https://nextjs.org/learn/seo/dynamic-imports), [Vite features](https://vite.dev/guide/features.html), [esbuild API](https://esbuild.github.io/api/), [Rollup dynamic import vars](https://www.npmjs.com/package/@rollup/plugin-dynamic-import-vars), [Webpack dependency management](https://webpack.js.org/guides/dependency-management/)
