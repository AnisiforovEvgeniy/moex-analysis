---
title: "Кешируйте обращения к хранилищам"
impact: LOW-MEDIUM
impactDescription: "сокращает дорогие операции ввода-вывода"
tags: javascript, localStorage, storage, caching, performance
---

## Кешируйте обращения к хранилищам

Обращения к `localStorage`, `sessionStorage` и `document.cookie` синхронны и могут быть дорогими. Кешируйте прочитанные значения в памяти.

**Incorrect (чтение хранилища при каждом вызове):**

```typescript
function getTheme() {
  return localStorage.getItem('theme') ?? 'light'
}
// Called 10 times = 10 storage reads
```

**Correct (кеш на основе Map):**

```typescript
const storageCache = new Map<string, string | null>()

function getLocalStorage(key: string) {
  if (!storageCache.has(key)) {
    storageCache.set(key, localStorage.getItem(key))
  }
  return storageCache.get(key)
}

function setLocalStorage(key: string, value: string) {
  localStorage.setItem(key, value)
  storageCache.set(key, value)  // keep cache in sync
}
```

Map работает также в утилитах и обработчиках событий, где нельзя вызвать React-хук.

**Кеширование cookie**

```typescript
let cookieCache: Record<string, string> | null = null

function getCookie(name: string) {
  if (!cookieCache) {
    cookieCache = Object.fromEntries(
      document.cookie.split('; ').map(c => c.split('='))
    )
  }
  return cookieCache[name]
}
```

**Важно: сбрасывайте кеш при внешних изменениях**

Если другая вкладка может изменить хранилище или сервер может установить cookie, сбрасывайте кеш:

```typescript
window.addEventListener('storage', (e) => {
  if (e.key) storageCache.delete(e.key)
})

document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible') {
    storageCache.clear()
  }
})
```
