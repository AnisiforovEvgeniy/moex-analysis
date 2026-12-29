---
title: "Устраняйте цепочки ожиданий в обработчиках API"
impact: CRITICAL
impactDescription: "ускорение в 2–10 раз"
tags: api-routes, server-actions, waterfalls, parallelization
---

## Устраняйте цепочки ожиданий в обработчиках API

В обработчиках API и Server Actions запускайте независимые операции сразу, даже если результат понадобится позже.

**Incorrect (конфигурация ждёт авторизации, а данные ждут обе операции):**

```typescript
export async function GET(request: Request) {
  const session = await auth()
  const config = await fetchConfig()
  const data = await fetchData(session.user.id)
  return Response.json({ data, config })
}
```

**Correct (авторизация и загрузка конфигурации начинаются сразу):**

```typescript
export async function GET(request: Request) {
  const sessionPromise = auth()
  const configPromise = fetchConfig()
  const session = await sessionPromise
  const [config, data] = await Promise.all([
    configPromise,
    fetchData(session.user.id)
  ])
  return Response.json({ data, config })
}
```

Для более сложных связей используйте `better-all`, чтобы автоматически выполнять максимум операций параллельно (см. «Параллельное выполнение с учётом зависимостей»).
