---
title: "Устраняйте повторные операции в пределах запроса с помощью React.cache()"
impact: MEDIUM
impactDescription: "устраняет дублирование в пределах запроса"
tags: server, cache, react-cache, deduplication
---

## Устраняйте повторные операции в пределах запроса с помощью React.cache()

Применяйте `React.cache()` для устранения повторных серверных операций. Наибольшую пользу это приносит при аутентификации и запросах к базе данных.

**Usage:**

```typescript
import { cache } from 'react'

export const getCurrentUser = cache(async () => {
  const session = await auth()
  if (!session?.user?.id) return null
  return await db.user.findUnique({
    where: { id: session.user.id }
  })
})
```

В пределах одного запроса несколько вызовов `getCurrentUser()` выполнят запрос к базе только один раз.

**Избегайте создания объекта непосредственно в аргументах**

`React.cache()` сравнивает аргументы поверхностно с помощью `Object.is`. Если при каждом вызове создавать объект заново, ссылка будет другой и результат из кеша использоваться не будет.

**Incorrect (промах при каждом обращении к кешу):**

```typescript
const getUser = cache(async (params: { uid: number }) => {
  return await db.user.findUnique({ where: { id: params.uid } })
})

// Each call creates new object, never hits cache
getUser({ uid: 1 })
getUser({ uid: 1 })  // Cache miss, runs query again
```

**Correct (попадание в кеш):**

```typescript
const getUser = cache(async (uid: number) => {
  return await db.user.findUnique({ where: { id: uid } })
})

// Primitive args use value equality
getUser(1)
getUser(1)  // Cache hit, returns cached result
```

Если нужен объект, передавайте одну и ту же ссылку.

```typescript
const params = { uid: 1 }
getUser(params)  // Query runs
getUser(params)  // Cache hit (same reference)
```

**Особенность Next.js**

В Next.js API `fetch` дополнен мемоизацией запросов. Одинаковые URL и параметры позволяют объединить вызовы в пределах одного запроса, поэтому для них `React.cache()` не требуется. Для других асинхронных задач `React.cache()` по-прежнему нужен.

- Запросы к базе данных (Prisma, Drizzle и другие)
- Ресурсоёмкие вычисления
- Проверки подлинности
- Операции с файловой системой
- Другие асинхронные операции без fetch

Используйте `React.cache()`, чтобы устранять повторы этих операций в дереве компонентов.

Reference: [React.cache documentation](https://react.dev/reference/react/cache)
