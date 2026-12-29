---
title: "Оставляйте простые выражения с примитивным результатом вне useMemo"
impact: LOW-MEDIUM
impactDescription: "предотвращает лишние вычисления при каждом рендере"
tags: rerender, useMemo, optimization
---

## Оставляйте простые выражения с примитивным результатом вне useMemo

Если выражение состоит из нескольких логических или арифметических операций и возвращает логическое значение, число или строку, не оборачивайте его в `useMemo`.
Вызов `useMemo` и сравнение зависимостей могут стоить дороже самого вычисления.

**Incorrect:**

```tsx
function Header({ user, notifications }: Props) {
  const isLoading = useMemo(() => {
    return user.isLoading || notifications.isLoading
  }, [user.isLoading, notifications.isLoading])

  if (isLoading) return <Skeleton />
  // return some markup
}
```

**Correct:**

```tsx
function Header({ user, notifications }: Props) {
  const isLoading = user.isLoading || notifications.isLoading

  if (isLoading) return <Skeleton />
  // return some markup
}
```
