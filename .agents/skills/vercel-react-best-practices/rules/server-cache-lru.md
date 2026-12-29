---
title: "Используйте LRU-кеш между запросами"
impact: HIGH
impactDescription: "сохраняет результаты между запросами"
tags: server, cache, lru, cross-request
---

## Используйте LRU-кеш между запросами

`React.cache()` действует в пределах одного запроса. Если последовательным запросам нужны одни и те же данные, например при нажатии сначала кнопки A, затем B, используйте LRU-кеш.

**Реализация**

```typescript
import { LRUCache } from 'lru-cache'

const cache = new LRUCache<string, any>({
  max: 1000,
  ttl: 5 * 60 * 1000  // 5 minutes
})

export async function getUser(id: string) {
  const cached = cache.get(id)
  if (cached) return cached

  const user = await db.user.findUnique({ where: { id } })
  cache.set(id, user)
  return user
}

// Request 1: DB query, result cached
// Request 2: cache hit, no DB query
```

Применяйте, когда последовательные действия пользователя в течение нескольких секунд вызывают разные эндпоинты, которым нужны одинаковые данные.

**В [Fluid Compute](https://vercel.com/docs/fluid-compute) от Vercel** несколько параллельных запросов могут использовать один экземпляр функции и общий LRU-кеш. Кеш сохраняется между запросами без внешнего хранилища вроде Redis.

**В классической serverless-среде** вызовы изолированы. Для общего кеша разных процессов рассмотрите Redis.

Reference: [https://github.com/isaacs/node-lru-cache](https://github.com/isaacs/node-lru-cache)
