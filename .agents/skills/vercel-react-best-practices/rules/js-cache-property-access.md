---
title: "Кешируйте обращения к свойствам в циклах"
impact: LOW-MEDIUM
impactDescription: "сокращает число обращений"
tags: javascript, loops, optimization, caching
---

## Кешируйте обращения к свойствам в циклах

Сохраняйте значения свойств, которые многократно читаются в часто выполняемом коде.

**Incorrect (три обращения на каждую из N итераций):**

```typescript
for (let i = 0; i < arr.length; i++) {
  process(obj.config.settings.value)
}
```

**Correct (одно обращение за весь цикл):**

```typescript
const value = obj.config.settings.value
const len = arr.length
for (let i = 0; i < len; i++) {
  process(value)
}
```
