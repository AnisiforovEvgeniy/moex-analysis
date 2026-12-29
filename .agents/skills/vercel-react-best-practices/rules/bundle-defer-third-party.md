---
title: "Откладывайте загрузку второстепенных сторонних библиотек"
impact: MEDIUM
impactDescription: "загрузка после гидратации"
tags: bundle, third-party, analytics, defer
---

## Откладывайте загрузку второстепенных сторонних библиотек

Аналитика, журналы и мониторинг ошибок не нужны для первого взаимодействия с интерфейсом. Загружайте их после гидратации.

**Incorrect (увеличивает начальную загрузку):**

```tsx
import { Analytics } from '@vercel/analytics/react'

export default function RootLayout({ children }) {
  return (
    <html>
      <body>
        {children}
        <Analytics />
      </body>
    </html>
  )
}
```

**Correct (загрузка после гидратации):**

```tsx
import dynamic from 'next/dynamic'

const Analytics = dynamic(
  () => import('@vercel/analytics/react').then(m => m.Analytics),
  { ssr: false }
)

export default function RootLayout({ children }) {
  return (
    <html>
      <body>
        {children}
        <Analytics />
      </body>
    </html>
  )
}
```
