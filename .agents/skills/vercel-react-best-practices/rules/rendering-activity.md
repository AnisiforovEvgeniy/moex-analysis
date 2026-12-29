---
title: "Используйте Activity для скрытия и показа"
impact: MEDIUM
impactDescription: "сохраняет состояние и DOM"
tags: rendering, activity, visibility, state-preservation
---

## Используйте Activity для скрытия и показа

Используйте React-компонент `<Activity>`, чтобы сохранять состояние и DOM тяжёлых компонентов при частом переключении видимости.

**Usage:**

```tsx
import { Activity } from 'react'

function Dropdown({ isOpen }: Props) {
  return (
    <Activity mode={isOpen ? 'visible' : 'hidden'}>
      <ExpensiveMenu />
    </Activity>
  )
}
```

Это позволяет избежать дорогостоящих повторных рендеров и потери состояния.
