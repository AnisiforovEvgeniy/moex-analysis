---
title: "Используйте defer или async в тегах script"
impact: HIGH
impactDescription: "устраняет блокировку рендеринга"
tags: rendering, script, defer, async, performance
---

## Используйте defer или async в тегах script

**Impact: HIGH (устраняет блокировку рендеринга)**

Тег script без `defer` или `async` приостанавливает разбор HTML на время загрузки и выполнения скрипта. Это задерживает первое отображение содержимого и готовность страницы к взаимодействию.

- **`defer`** загружает скрипты параллельно и выполняет их по порядку после разбора HTML
- **`async`** загружает скрипты параллельно и выполняет каждый сразу по готовности без гарантии порядка

Используйте `defer` для скриптов, которые зависят от DOM или других скриптов. Для независимых скриптов, например аналитики, используйте `async`.

**Incorrect (блокирует рендеринг):**

```tsx
export default function Document() {
  return (
    <html>
      <head>
        <script src="https://example.com/analytics.js" />
        <script src="/scripts/utils.js" />
      </head>
      <body>{/* content */}</body>
    </html>
  )
}
```

**Correct (без блокировки):**

```tsx
export default function Document() {
  return (
    <html>
      <head>
        {/* Independent script - use async */}
        <script src="https://example.com/analytics.js" async />
        {/* DOM-dependent script - use defer */}
        <script src="/scripts/utils.js" defer />
      </head>
      <body>{/* content */}</body>
    </html>
  )
}
```

**Примечание.** В Next.js предпочтителен компонент `next/script` со свойством `strategy`.

```tsx
import Script from 'next/script'

export default function Page() {
  return (
    <>
      <Script src="https://example.com/analytics.js" strategy="afterInteractive" />
      <Script src="/scripts/utils.js" strategy="beforeInteractive" />
    </>
  )
}
```

Reference: [MDN - Script element](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/script#defer)
