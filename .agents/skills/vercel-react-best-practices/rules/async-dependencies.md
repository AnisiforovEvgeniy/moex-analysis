---
title: "Параллельное выполнение с учётом зависимостей"
impact: CRITICAL
impactDescription: "ускорение в 2–10 раз"
tags: async, parallelization, dependencies, better-all
---

## Параллельное выполнение с учётом зависимостей

Для операций с частичными зависимостями используйте `better-all`: библиотека запускает каждую задачу, как только готовы её входные данные.

**Incorrect (профиль без необходимости ждёт конфигурацию):**

```typescript
const [user, config] = await Promise.all([
  fetchUser(),
  fetchConfig()
])
const profile = await fetchProfile(user.id)
```

**Correct (профиль и конфигурация загружаются параллельно):**

```typescript
import { all } from 'better-all'

const { user, config, profile } = await all({
  async user() { return fetchUser() },
  async config() { return fetchConfig() },
  async profile() {
    return fetchProfile((await this.$.user).id)
  }
})
```

**Вариант без дополнительных библиотек**

Можно заранее создать все промисы и в конце дождаться их через `Promise.all()`.

```typescript
const userPromise = fetchUser()
const profilePromise = userPromise.then(user => fetchProfile(user.id))

const [user, config, profile] = await Promise.all([
  userPromise,
  fetchConfig(),
  profilePromise
])
```

Reference: [https://github.com/shuding/better-all](https://github.com/shuding/better-all)
