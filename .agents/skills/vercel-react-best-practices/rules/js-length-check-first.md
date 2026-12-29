---
title: "Сначала сравнивайте длины массивов"
impact: MEDIUM-HIGH
impactDescription: "исключает дорогое сравнение при разной длине"
tags: javascript, arrays, performance, optimization, comparison
---

## Сначала сравнивайте длины массивов

Перед сортировкой, глубоким сравнением или сериализацией сравните длины массивов. Массивы разной длины заведомо различны.

Приём особенно полезен при частых сравнениях в обработчиках событий и циклах рендера.

**Incorrect (дорогое сравнение выполняется всегда):**

```typescript
function hasChanges(current: string[], original: string[]) {
  // Always sorts and joins, even when lengths differ
  return current.sort().join() !== original.sort().join()
}
```

Обе сортировки O(n log n) выполняются даже при `current.length` равном 5 и `original.length` равном 100. Дополнительные затраты создают объединение элементов в строки и сравнение строк.

**Correct (сначала проверка длины за O(1)):**

```typescript
function hasChanges(current: string[], original: string[]) {
  // Early return if lengths differ
  if (current.length !== original.length) {
    return true
  }
  // Only sort when lengths match
  const currentSorted = current.toSorted()
  const originalSorted = original.toSorted()
  for (let i = 0; i < currentSorted.length; i++) {
    if (currentSorted[i] !== originalSorted[i]) {
      return true
    }
  }
  return false
}
```

Преимущества такого сравнения:
- Пропускает сортировку и объединение при разной длине массивов
- Экономит память на строки, особенно для больших массивов
- Сохраняет исходные массивы
- Завершается при первом различии
