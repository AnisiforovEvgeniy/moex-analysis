---
title: "Используйте динамический импорт тяжёлых компонентов"
impact: CRITICAL
impactDescription: "напрямую влияет на TTI и LCP"
tags: bundle, dynamic-import, code-splitting, next-dynamic
---

## Используйте динамический импорт тяжёлых компонентов

Используйте `next/dynamic` для отложенной загрузки крупных компонентов, которые не нужны при первом рендере.

**Incorrect (Monaco добавляет около 300 КБ к основному блоку):**

```tsx
import { MonacoEditor } from './monaco-editor'

function CodePanel({ code }: { code: string }) {
  return <MonacoEditor value={code} />
}
```

**Correct (Monaco загружается по требованию):**

```tsx
import dynamic from 'next/dynamic'

const MonacoEditor = dynamic(
  () => import('./monaco-editor').then(m => m.MonacoEditor),
  { ssr: false }
)

function CodePanel({ code }: { code: string }) {
  return <MonacoEditor value={code} />
}
```
