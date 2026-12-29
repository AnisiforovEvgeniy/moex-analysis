---
title: "Выносите загрузку статических ресурсов на уровень модуля"
impact: HIGH
impactDescription: "устраняет повторные обращения к файлам и сети при каждом запросе"
tags: server, io, performance, next.js, route-handlers, og-image
---

## Выносите загрузку статических ресурсов на уровень модуля

**Impact: HIGH (устраняет повторные обращения к файлам и сети при каждом запросе)**

При загрузке шрифтов, логотипов, изображений или конфигурации в обработчиках маршрутов либо серверных функциях выносите ввод-вывод на уровень модуля. Такой код выполняется один раз при первом импорте и устраняет повторное чтение файлов или сетевые запросы при каждом вызове.

**Incorrect (файл шрифта читается при каждом запросе):**

```typescript
// app/api/og/route.tsx
import { ImageResponse } from 'next/og'

export async function GET(request: Request) {
  // Runs on EVERY request - expensive!
  const fontData = await fetch(
    new URL('./fonts/Inter.ttf', import.meta.url)
  ).then(res => res.arrayBuffer())

  const logoData = await fetch(
    new URL('./images/logo.png', import.meta.url)
  ).then(res => res.arrayBuffer())

  return new ImageResponse(
    <div style={{ fontFamily: 'Inter' }}>
      <img src={logoData} />
      Hello World
    </div>,
    { fonts: [{ name: 'Inter', data: fontData }] }
  )
}
```

**Correct (однократная загрузка при инициализации модуля):**

```typescript
// app/api/og/route.tsx
import { ImageResponse } from 'next/og'

// Module-level: runs ONCE when module is first imported
const fontData = fetch(
  new URL('./fonts/Inter.ttf', import.meta.url)
).then(res => res.arrayBuffer())

const logoData = fetch(
  new URL('./images/logo.png', import.meta.url)
).then(res => res.arrayBuffer())

export async function GET(request: Request) {
  // Await the already-started promises
  const [font, logo] = await Promise.all([fontData, logoData])

  return new ImageResponse(
    <div style={{ fontFamily: 'Inter' }}>
      <img src={logo} />
      Hello World
    </div>,
    { fonts: [{ name: 'Inter', data: font }] }
  )
}
```

**Correct (синхронные операции fs на уровне модуля):**

```typescript
// app/api/og/route.tsx
import { ImageResponse } from 'next/og'
import { readFileSync } from 'fs'
import { join } from 'path'

// Synchronous read at module level - blocks only during module init
const fontData = readFileSync(
  join(process.cwd(), 'public/fonts/Inter.ttf')
)

const logoData = readFileSync(
  join(process.cwd(), 'public/images/logo.png')
)

export async function GET(request: Request) {
  return new ImageResponse(
    <div style={{ fontFamily: 'Inter' }}>
      <img src={logoData} />
      Hello World
    </div>,
    { fonts: [{ name: 'Inter', data: fontData }] }
  )
}
```

**Incorrect (конфигурация читается при каждом вызове):**

```typescript
import fs from 'node:fs/promises'

export async function processRequest(data: Data) {
  const config = JSON.parse(
    await fs.readFile('./config.json', 'utf-8')
  )
  const template = await fs.readFile('./template.html', 'utf-8')

  return render(template, data, config)
}
```

**Correct (конфигурация и шаблон вынесены на уровень модуля):**

```typescript
import fs from 'node:fs/promises'

const configPromise = fs
  .readFile('./config.json', 'utf-8')
  .then(JSON.parse)
const templatePromise = fs.readFile('./template.html', 'utf-8')

export async function processRequest(data: Data) {
  const [config, template] = await Promise.all([
    configPromise,
    templatePromise,
  ])

  return render(template, data, config)
}
```

Когда применять этот приём

- Загрузка шрифтов для генерации изображений Open Graph
- Загрузка статических логотипов, иконок и водяных знаков
- Чтение конфигурации, которая не меняется во время работы
- Загрузка шаблонов писем и других статических шаблонов
- Любой статический ресурс, одинаковый для всех запросов

Когда приём не подходит

- Ресурс зависит от запроса или пользователя
- Файлы могут меняться во время работы (используйте кеш с TTL)
- Загруженные файлы занимают слишком много памяти
- Конфиденциальные данные не должны оставаться в памяти

В [Fluid Compute](https://vercel.com/docs/fluid-compute) от Vercel несколько параллельных запросов используют один экземпляр функции. Статические ресурсы остаются в памяти между запросами без дополнительных затрат на холодный запуск.

В классической serverless-среде код модуля выполняется при каждом холодном запуске. Последующие вызовы используют загруженные ресурсы до завершения работы экземпляра.
