---
title: "Используйте Set и Map для поиска за O(1)"
impact: LOW-MEDIUM
impactDescription: "переход от O(n) к O(1)"
tags: javascript, set, map, data-structures, performance
---

## Используйте Set и Map для поиска за O(1)

Для повторных проверок вхождения преобразуйте массив в Set или Map.

**Incorrect (O(n) на проверку):**

```typescript
const allowedIds = ['a', 'b', 'c', ...]
items.filter(item => allowedIds.includes(item.id))
```

**Correct (O(1) на проверку):**

```typescript
const allowedIds = new Set(['a', 'b', 'c', ...])
items.filter(item => allowedIds.has(item.id))
```
