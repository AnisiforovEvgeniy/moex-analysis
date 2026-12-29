---
title: "Разделяйте независимые вычисления внутри хука"
impact: MEDIUM
impactDescription: "исключает повторное выполнение независимых шагов"
tags: rerender, useMemo, useEffect, dependencies, optimization
---

## Разделяйте независимые вычисления внутри хука

Если хук решает несколько независимых задач с разными зависимостями, разделите их на отдельные хуки. Иначе изменение любой зависимости повторно запустит все задачи.

**Incorrect (изменение `sortOrder` повторно запускает фильтрацию):**

```tsx
const sortedProducts = useMemo(() => {
  const filtered = products.filter((p) => p.category === category)
  const sorted = filtered.toSorted((a, b) =>
    sortOrder === "asc" ? a.price - b.price : b.price - a.price
  )
  return sorted
}, [products, category, sortOrder])
```

**Correct (фильтрация повторяется только при изменении товаров или категории):**

```tsx
const filteredProducts = useMemo(
  () => products.filter((p) => p.category === category),
  [products, category]
)

const sortedProducts = useMemo(
  () =>
    filteredProducts.toSorted((a, b) =>
      sortOrder === "asc" ? a.price - b.price : b.price - a.price
    ),
  [filteredProducts, sortOrder]
)
```

Приём применим и к `useEffect`, объединяющему независимые побочные действия.

**Incorrect (изменение любой зависимости запускает оба эффекта):**

```tsx
useEffect(() => {
  analytics.trackPageView(pathname)
  document.title = `${pageTitle} | My App`
}, [pathname, pageTitle])
```

**Correct (эффекты запускаются независимо):**

```tsx
useEffect(() => {
  analytics.trackPageView(pathname)
}, [pathname])

useEffect(() => {
  document.title = `${pageTitle} | My App`
}, [pageTitle])
```

**Примечание.** [React Compiler](https://react.dev/learn/react-compiler) автоматически оптимизирует отслеживание зависимостей и может обработать часть таких случаев.
