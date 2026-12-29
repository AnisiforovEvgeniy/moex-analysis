---
title: "Уточняйте зависимости эффектов"
impact: LOW
impactDescription: "сокращает число повторных запусков эффекта"
tags: rerender, useEffect, dependencies, optimization
---

## Уточняйте зависимости эффектов

Указывайте примитивные значения вместо объектов в зависимостях эффекта.

**Incorrect (повторный запуск при изменении любого поля пользователя):**

```tsx
useEffect(() => {
  console.log(user.id)
}, [user])
```

**Correct (повторный запуск только при изменении id):**

```tsx
useEffect(() => {
  console.log(user.id)
}, [user.id])
```

**Вычисляйте производное состояние вне эффекта**

```tsx
// Incorrect: runs on width=767, 766, 765...
useEffect(() => {
  if (width < 768) {
    enableMobileMode()
  }
}, [width])

// Correct: runs only on boolean transition
const isMobile = width < 768
useEffect(() => {
  if (isMobile) {
    enableMobileMode()
  }
}, [isMobile])
```
