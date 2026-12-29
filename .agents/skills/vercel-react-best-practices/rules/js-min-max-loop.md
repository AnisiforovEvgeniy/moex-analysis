---
title: "Ищите минимум и максимум за один проход"
impact: LOW
impactDescription: "O(n) вместо O(n log n)"
tags: javascript, arrays, performance, sorting, algorithms
---

## Ищите минимум и максимум за один проход

Для минимального или максимального элемента достаточно одного прохода. Сортировка выполняет лишнюю работу.

**Incorrect (сортировка за O(n log n) для поиска самого нового элемента):**

```typescript
interface Project {
  id: string
  name: string
  updatedAt: number
}

function getLatestProject(projects: Project[]) {
  const sorted = [...projects].sort((a, b) => b.updatedAt - a.updatedAt)
  return sorted[0]
}
```

Ради одного максимального значения сортируется весь массив.

**Incorrect (сортировка за O(n log n) для поиска самого старого и самого нового элементов):**

```typescript
function getOldestAndNewest(projects: Project[]) {
  const sorted = [...projects].sort((a, b) => a.updatedAt - b.updatedAt)
  return { oldest: sorted[0], newest: sorted[sorted.length - 1] }
}
```

Для поиска двух предельных значений сортировка также избыточна.

**Correct (один цикл за O(n)):**

```typescript
function getLatestProject(projects: Project[]) {
  if (projects.length === 0) return null
  
  let latest = projects[0]
  
  for (let i = 1; i < projects.length; i++) {
    if (projects[i].updatedAt > latest.updatedAt) {
      latest = projects[i]
    }
  }
  
  return latest
}

function getOldestAndNewest(projects: Project[]) {
  if (projects.length === 0) return { oldest: null, newest: null }
  
  let oldest = projects[0]
  let newest = projects[0]
  
  for (let i = 1; i < projects.length; i++) {
    if (projects[i].updatedAt < oldest.updatedAt) oldest = projects[i]
    if (projects[i].updatedAt > newest.updatedAt) newest = projects[i]
  }
  
  return { oldest, newest }
}
```

Один проход без копирования и сортировки.

**Alternative (Math.min/Math.max для небольших массивов):**

```typescript
const numbers = [5, 2, 8, 1, 9]
const min = Math.min(...numbers)
const max = Math.max(...numbers)
```

Для малых массивов подходит и этот вариант. Для очень больших он может работать медленнее или завершиться ошибкой из-за ограничений оператора spread. В примере предел составляет около 124 000 элементов в Chrome 143 и 638 000 в Safari 18. Точные значения различаются: см. [эксперимент](https://jsfiddle.net/qw1jabsx/4/). Для предсказуемой работы используйте цикл.
