---
title: "Выносите создание RegExp из повторяющегося кода"
impact: LOW-MEDIUM
impactDescription: "исключает повторное создание"
tags: javascript, regexp, optimization, memoization
---

## Выносите создание RegExp из повторяющегося кода

Создавайте RegExp вне рендера: вынесите выражение на уровень модуля или мемоизируйте через `useMemo()`.

**Incorrect (новое регулярное выражение при каждом рендере):**

```tsx
function Highlighter({ text, query }: Props) {
  const regex = new RegExp(`(${query})`, 'gi')
  const parts = text.split(regex)
  return <>{parts.map((part, i) => ...)}</>
}
```

**Correct (мемоизация или создание на уровне модуля):**

```tsx
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

function Highlighter({ text, query }: Props) {
  const regex = useMemo(
    () => new RegExp(`(${escapeRegex(query)})`, 'gi'),
    [query]
  )
  const parts = text.split(regex)
  return <>{parts.map((part, i) => ...)}</>
}
```

**Учтите изменяемое состояние глобальных выражений**

У глобального выражения (`/g`) есть изменяемое свойство `lastIndex`:

```typescript
const regex = /foo/g
regex.test('foo')  // true, lastIndex = 3
regex.test('foo')  // false, lastIndex = 0
```
