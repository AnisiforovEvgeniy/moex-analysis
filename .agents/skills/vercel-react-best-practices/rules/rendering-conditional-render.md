---
title: "Явно задавайте обе ветки условного рендера"
impact: LOW
impactDescription: "предотвращает вывод 0 и NaN"
tags: rendering, conditional, jsx, falsy-values
---

## Явно задавайте обе ветки условного рендера

Используйте тернарный оператор (`? :`) вместо `&&`, если условие может принимать `0`, `NaN` или другое ложное значение, которое React отображает.

**Incorrect (при нулевом счётчике выводится «0»):**

```tsx
function Badge({ count }: { count: number }) {
  return (
    <div>
      {count && <span className="badge">{count}</span>}
    </div>
  )
}

// When count = 0, renders: <div>0</div>
// When count = 5, renders: <div><span class="badge">5</span></div>
```

**Correct (при нулевом счётчике ничего не выводится):**

```tsx
function Badge({ count }: { count: number }) {
  return (
    <div>
      {count > 0 ? <span className="badge">{count}</span> : null}
    </div>
  )
}

// When count = 0, renders: <div></div>
// When count = 5, renders: <div><span class="badge">5</span></div>
```
