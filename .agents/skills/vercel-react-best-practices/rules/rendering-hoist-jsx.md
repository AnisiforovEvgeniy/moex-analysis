---
title: "Выносите статические элементы JSX"
impact: LOW
impactDescription: "предотвращает повторное создание"
tags: rendering, jsx, static, optimization
---

## Выносите статические элементы JSX

Вынесите статический JSX за пределы компонента, чтобы использовать один экземпляр элемента.

**Incorrect (элемент создаётся заново при каждом рендере):**

```tsx
function LoadingSkeleton() {
  return <div className="animate-pulse h-20 bg-gray-200" />
}

function Container() {
  return (
    <div>
      {loading && <LoadingSkeleton />}
    </div>
  )
}
```

**Correct (повторно используется тот же элемент):**

```tsx
const loadingSkeleton = (
  <div className="animate-pulse h-20 bg-gray-200" />
)

function Container() {
  return (
    <div>
      {loading && loadingSkeleton}
    </div>
  )
}
```

Это особенно удобно для крупных статических узлов SVG, создание которых при каждом рендере может быть дорогим.

**Примечание.** Если включён [React Compiler](https://react.dev/learn/react-compiler), компилятор сам выносит статические элементы JSX и оптимизирует повторные рендеры компонентов. Вручную выносить элементы не требуется.
