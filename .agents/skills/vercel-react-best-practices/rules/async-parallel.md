---
title: "Используйте Promise.all() для независимых операций"
impact: CRITICAL
impactDescription: "ускорение в 2–10 раз"
tags: async, parallelization, promises, waterfalls
---

## Используйте Promise.all() для независимых операций

Если результаты асинхронных операций не зависят друг от друга, выполняйте их одновременно через `Promise.all()`.

**Incorrect (последовательно, три цикла запроса и ответа):**

```typescript
const user = await fetchUser()
const posts = await fetchPosts()
const comments = await fetchComments()
```

**Correct (параллельно, один цикл запроса и ответа):**

```typescript
const [user, posts, comments] = await Promise.all([
  fetchUser(),
  fetchPosts(),
  fetchComments()
])
```
