---
title: "Храните обработчики событий в ref"
impact: LOW
impactDescription: "стабильные подписки"
tags: advanced, hooks, refs, event-handlers, optimization
---

## Храните обработчики событий в ref

Храните колбэк в ref, когда эффект использует его, а изменение колбэка не должно создавать новую подписку.

**Incorrect (повторная подписка при каждом рендере):**

```tsx
function useWindowEvent(event: string, handler: (e) => void) {
  useEffect(() => {
    window.addEventListener(event, handler)
    return () => window.removeEventListener(event, handler)
  }, [event, handler])
}
```

**Correct (стабильная подписка):**

```tsx
function useWindowEvent(event: string, handler: (e) => void) {
  const handlerRef = useRef(handler)
  useEffect(() => {
    handlerRef.current = handler
  }, [handler])

  useEffect(() => {
    const listener = (e) => handlerRef.current(e)
    window.addEventListener(event, listener)
    return () => window.removeEventListener(event, listener)
  }, [event])
}
```

**Другой вариант для новых версий React: `useEffectEvent`**

```tsx
import { useEffectEvent } from 'react'

function useWindowEvent(event: string, handler: (e) => void) {
  const onEvent = useEffectEvent(handler)

  useEffect(() => {
    window.addEventListener(event, onEvent)
    return () => window.removeEventListener(event, onEvent)
  }, [event])
}
```

Через `useEffectEvent` тот же приём записывается проще: обработчик внутри подписки всегда выполняет актуальную версию колбэка.
