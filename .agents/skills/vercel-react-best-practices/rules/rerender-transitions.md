---
title: "Используйте переходы для несрочных обновлений"
impact: MEDIUM
impactDescription: "сохраняет отзывчивость интерфейса"
tags: rerender, transitions, startTransition, performance
---

## Используйте переходы для несрочных обновлений

Помечайте частые несрочные обновления состояния как переходы, чтобы интерфейс оставался отзывчивым.

**Incorrect (интерфейс блокируется при каждом событии прокрутки):**

```tsx
function ScrollTracker() {
  const [scrollY, setScrollY] = useState(0)
  useEffect(() => {
    const handler = () => setScrollY(window.scrollY)
    window.addEventListener('scroll', handler, { passive: true })
    return () => window.removeEventListener('scroll', handler)
  }, [])
}
```

**Correct (обновления без блокировки):**

```tsx
import { startTransition } from 'react'

function ScrollTracker() {
  const [scrollY, setScrollY] = useState(0)
  useEffect(() => {
    const handler = () => {
      startTransition(() => setScrollY(window.scrollY))
    }
    window.addEventListener('scroll', handler, { passive: true })
    return () => window.removeEventListener('scroll', handler)
  }, [])
}
```
