---
title: "Объединяйте преобразование и фильтрацию в flatMap"
impact: LOW-MEDIUM
impactDescription: "устраняет промежуточный массив"
tags: javascript, arrays, flatMap, filter, performance
---

## Объединяйте преобразование и фильтрацию в flatMap

**Impact: LOW-MEDIUM (устраняет промежуточный массив)**

Цепочка `.map().filter(Boolean)` создаёт промежуточный массив и обходит данные дважды. Через `.flatMap()` можно преобразовать и отфильтровать элементы за один проход.

**Incorrect (два прохода с промежуточным массивом):**

```typescript
const userNames = users
  .map(user => user.isActive ? user.name : null)
  .filter(Boolean)
```

**Correct (один проход без промежуточного массива):**

```typescript
const userNames = users.flatMap(user =>
  user.isActive ? [user.name] : []
)
```

**Другие примеры**

```typescript
// Extract valid emails from responses
// Before
const emails = responses
  .map(r => r.success ? r.data.email : null)
  .filter(Boolean)

// After
const emails = responses.flatMap(r =>
  r.success ? [r.data.email] : []
)

// Parse and filter valid numbers
// Before
const numbers = strings
  .map(s => parseInt(s, 10))
  .filter(n => !isNaN(n))

// After
const numbers = strings.flatMap(s => {
  const n = parseInt(s, 10)
  return isNaN(n) ? [] : [n]
})
```

**Когда применять**
- Преобразование элементов с одновременным отбором
- Условное преобразование, при котором для части входных элементов нет результата
- Разбор или проверка данных с пропуском некорректных значений
