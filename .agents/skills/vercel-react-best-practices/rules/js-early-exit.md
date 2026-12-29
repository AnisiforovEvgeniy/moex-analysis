---
title: "Завершайте функцию, когда результат известен"
impact: LOW-MEDIUM
impactDescription: "устраняет лишние вычисления"
tags: javascript, functions, optimization, early-return
---

## Завершайте функцию, когда результат известен

Как только результат определён, верните его и пропустите оставшуюся обработку.

**Incorrect (обработка продолжается после получения ответа):**

```typescript
function validateUsers(users: User[]) {
  let hasError = false
  let errorMessage = ''
  
  for (const user of users) {
    if (!user.email) {
      hasError = true
      errorMessage = 'Email required'
    }
    if (!user.name) {
      hasError = true
      errorMessage = 'Name required'
    }
    // Continues checking all users even after error found
  }
  
  return hasError ? { valid: false, error: errorMessage } : { valid: true }
}
```

**Correct (возврат при первой ошибке):**

```typescript
function validateUsers(users: User[]) {
  for (const user of users) {
    if (!user.email) {
      return { valid: false, error: 'Email required' }
    }
    if (!user.name) {
      return { valid: false, error: 'Name required' }
    }
  }

  return { valid: true }
}
```
