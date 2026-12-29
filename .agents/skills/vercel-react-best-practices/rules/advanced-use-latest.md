---
title: "Используйте useEffectEvent для доступа к актуальному колбэку"
impact: LOW
impactDescription: "предотвращает повторные запуски эффекта"
tags: advanced, hooks, useEffectEvent, refs, optimization
---

## Используйте useEffectEvent для доступа к актуальному колбэку

Читайте последние значения в колбэке без добавления их в зависимости. Это позволяет избежать устаревших замыканий и повторного выполнения эффекта.

**Incorrect (эффект выполняется при каждом изменении колбэка):**

```tsx
function SearchInput({ onSearch }: { onSearch: (q: string) => void }) {
  const [query, setQuery] = useState('')

  useEffect(() => {
    const timeout = setTimeout(() => onSearch(query), 300)
    return () => clearTimeout(timeout)
  }, [query, onSearch])
}
```

**Correct (с помощью useEffectEvent из React):**

```tsx
import { useEffectEvent } from 'react';

function SearchInput({ onSearch }: { onSearch: (q: string) => void }) {
  const [query, setQuery] = useState('')
  const onSearchEvent = useEffectEvent(onSearch)

  useEffect(() => {
    const timeout = setTimeout(() => onSearchEvent(query), 300)
    return () => clearTimeout(timeout)
  }, [query])
}
```
