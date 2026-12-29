---
title: "Версионируйте данные localStorage и храните только нужные поля"
impact: MEDIUM
impactDescription: "предотвращает конфликты схем и экономит место"
tags: client, localStorage, storage, versioning, data-minimization
---

## Версионируйте данные localStorage и храните только нужные поля

Добавьте версию в префикс ключа и сохраняйте только необходимые поля. Так можно избежать конфликтов схем и случайной записи конфиденциальных данных.

**Incorrect:**

```typescript
// No version, stores everything, no error handling
localStorage.setItem('userConfig', JSON.stringify(fullUserObject))
const data = localStorage.getItem('userConfig')
```

**Correct:**

```typescript
const VERSION = 'v2'

function saveConfig(config: { theme: string; language: string }) {
  try {
    localStorage.setItem(`userConfig:${VERSION}`, JSON.stringify(config))
  } catch {
    // Throws in incognito/private browsing, quota exceeded, or disabled
  }
}

function loadConfig() {
  try {
    const data = localStorage.getItem(`userConfig:${VERSION}`)
    return data ? JSON.parse(data) : null
  } catch {
    return null
  }
}

// Migration from v1 to v2
function migrate() {
  try {
    const v1 = localStorage.getItem('userConfig:v1')
    if (v1) {
      const old = JSON.parse(v1)
      saveConfig({ theme: old.darkMode ? 'dark' : 'light', language: old.lang })
      localStorage.removeItem('userConfig:v1')
    }
  } catch {}
}
```

**Сохраняйте только нужные поля ответа сервера**

```typescript
// User object has 20+ fields, only store what UI needs
function cachePrefs(user: FullUser) {
  try {
    localStorage.setItem('prefs:v1', JSON.stringify({
      theme: user.preferences.theme,
      notifications: user.preferences.notifications
    }))
  } catch {}
}
```

**Обрабатывайте исключения через try-catch.** `getItem()` и `setItem()` могут выбрасывать исключения в приватном режиме Safari или Firefox, при исчерпании квоты или отключённом хранилище.

**Результат:** версии упрощают изменение схемы, а выбор полей сокращает объём данных и защищает от случайной записи токенов, персональных данных и внутренних флагов.
