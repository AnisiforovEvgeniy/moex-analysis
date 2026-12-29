---
title: "Используйте toSorted() для сортировки без мутации"
impact: MEDIUM-HIGH
impactDescription: "предотвращает ошибки из-за изменения состояния React"
tags: javascript, arrays, immutability, react, state, mutation
---

## Используйте toSorted() для сортировки без мутации

Метод `.sort()` сортирует массив на месте, что может нарушить работу состояния и props React. Метод `.toSorted()` возвращает новый отсортированный массив.

**Incorrect (изменяется исходный массив):**

```typescript
function UserList({ users }: { users: User[] }) {
  // Mutates the users prop array!
  const sorted = useMemo(
    () => users.sort((a, b) => a.name.localeCompare(b.name)),
    [users]
  )
  return <div>{sorted.map(renderUser)}</div>
}
```

**Correct (создаётся новый массив):**

```typescript
function UserList({ users }: { users: User[] }) {
  // Creates new sorted array, original unchanged
  const sorted = useMemo(
    () => users.toSorted((a, b) => a.name.localeCompare(b.name)),
    [users]
  )
  return <div>{sorted.map(renderUser)}</div>
}
```

**Почему это важно для React**

1. React предполагает, что props и состояние доступны только для чтения. Их мутация нарушает эту модель.
2. Изменение массивов внутри замыканий, например в эффектах или колбэках, может приводить к неожиданным результатам.

**Поддержка и вариант для старых браузеров**

Метод `.toSorted()` поддерживают современные среды: Chrome 110+, Safari 16+, Firefox 115+, Node.js 20+. В более старых средах сначала создайте копию с помощью spread:

```typescript
// Fallback for older browsers
const sorted = [...items].sort((a, b) => a.value - b.value)
```

**Другие методы без изменения исходного массива**

- `.toSorted()` - сортировка копии
- `.toReversed()` - обратный порядок в копии
- `.toSpliced()` - вставка или удаление с созданием копии
- `.with()` - замена элемента в копии
