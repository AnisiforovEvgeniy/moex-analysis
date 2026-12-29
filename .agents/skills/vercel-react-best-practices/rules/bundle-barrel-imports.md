---
title: "Избегайте импорта через файлы массового реэкспорта"
impact: CRITICAL
impactDescription: "импорт занимает 200–800 мс и замедляет сборку"
tags: bundle, imports, tree-shaking, barrel-files, performance
---

## Избегайте импорта через файлы массового реэкспорта

Импортируйте непосредственно из исходных файлов, чтобы не загружать тысячи ненужных модулей. Файл массового реэкспорта (barrel file) служит общей точкой входа и экспортирует другие модули, например `index.js` с `export * from './module'`.

В библиотеках значков и компонентов точка входа может содержать **до 10 000 реэкспортов**. Один только импорт многих React-пакетов занимает **200–800 мс**. Это замедляет разработку и холодный старт в продакшене.

**Ограничения tree shaking.** Сборщик не оптимизирует внешнюю библиотеку, исключённую из сборки. Если включить её для tree shaking, анализ всего графа модулей существенно замедлит сборку.

**Incorrect (импортируется вся библиотека):**

```tsx
import { Check, X, Menu } from 'lucide-react'
// Loads 1,583 modules, takes ~2.8s extra in dev
// Runtime cost: 200-800ms on every cold start

import { Button, TextField } from '@mui/material'
// Loads 2,225 modules, takes ~4.2s extra in dev
```

**Correct - Рекомендуемый вариант для Next.js 13.5 и новее**

```js
// next.config.js - automatically optimizes barrel imports at build time
module.exports = {
  experimental: {
    optimizePackageImports: ['lucide-react', '@mui/material']
  }
}
```

```tsx
// Keep the standard imports - Next.js transforms them to direct imports
import { Check, X, Menu } from 'lucide-react'
// Full TypeScript support, no manual path wrangling
```

Так сохраняются проверка типов TypeScript и автодополнение редактора без затрат на массовый реэкспорт.

**Correct - Прямой импорт для проектов без Next.js**

```tsx
import Button from '@mui/material/Button'
import TextField from '@mui/material/TextField'
// Loads only what you use
```

> **Особенность TypeScript.** Некоторые библиотеки, в частности `lucide-react`, не поставляют `.d.ts` для вложенных путей импорта. Импорт из `lucide-react/dist/esm/icons/check` получает неявный тип `any` и вызывает ошибку при `strict` или `noImplicitAny`. По возможности используйте `optimizePackageImports` или проверьте наличие типов для вложенного пути.

В приведённых измерениях оптимизации ускорили запуск среды разработки на 15–70%, сборку на 28%, холодный старт на 40%, а также заметно ускорили HMR.

Примеры библиотек: `lucide-react`, `@mui/material`, `@mui/icons-material`, `@tabler/icons-react`, `react-icons`, `@headlessui/react`, `@radix-ui/react-*`, `lodash`, `ramda`, `date-fns`, `rxjs`, `react-use`.

Reference: [How we optimized package imports in Next.js](https://vercel.com/blog/how-we-optimized-package-imports-in-next-js)
