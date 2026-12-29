---
title: "Распараллеливайте вложенные запросы данных"
impact: CRITICAL
impactDescription: "устраняет последовательные ожидания на сервере"
tags: server, rsc, parallel-fetching, promise-chaining
---

## Распараллеливайте вложенные запросы данных

При параллельной загрузке вложенных данных связывайте зависимые запросы внутри промиса каждого элемента. Тогда один медленный элемент не задержит остальные.

**Incorrect (один медленный элемент задерживает все вложенные запросы):**

```tsx
const chats = await Promise.all(
  chatIds.map(id => getChat(id))
)

const chatAuthors = await Promise.all(
  chats.map(chat => getUser(chat.author))
)
```

Если один из ста вызовов `getChat(id)` выполняется медленно, загрузка авторов остальных 99 чатов задерживается, хотя данные для неё уже готовы.

**Correct (каждый элемент запускает собственный вложенный запрос):**

```tsx
const chatAuthors = await Promise.all(
  chatIds.map(id => getChat(id).then(chat => getUser(chat.author)))
)
```

Каждый элемент независимо выполняет цепочку `getChat` → `getUser`. Медленный чат не задерживает загрузку авторов остальных чатов.
