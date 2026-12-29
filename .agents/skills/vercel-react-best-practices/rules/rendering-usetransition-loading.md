---
title: "Используйте useTransition для отслеживания загрузки"
impact: LOW
impactDescription: "сокращает число повторных рендеров и упрощает код"
tags: rendering, transitions, useTransition, loading, state
---

## Используйте useTransition для отслеживания загрузки

Используйте `useTransition` вместо ручного управления загрузкой через `useState`. Хук предоставляет состояние `isPending` и управляет переходами автоматически.

**Incorrect (ручное управление состоянием загрузки):**

```tsx
function SearchResults() {
  const [query, setQuery] = useState('')
  const [results, setResults] = useState([])
  const [isLoading, setIsLoading] = useState(false)

  const handleSearch = async (value: string) => {
    setIsLoading(true)
    setQuery(value)
    const data = await fetchResults(value)
    setResults(data)
    setIsLoading(false)
  }

  return (
    <>
      <input onChange={(e) => handleSearch(e.target.value)} />
      {isLoading && <Spinner />}
      <ResultsList results={results} />
    </>
  )
}
```

**Correct (useTransition со встроенным состоянием ожидания):**

```tsx
import { useTransition, useState } from 'react'

function SearchResults() {
  const [query, setQuery] = useState('')
  const [results, setResults] = useState([])
  const [isPending, startTransition] = useTransition()

  const handleSearch = (value: string) => {
    setQuery(value) // Update input immediately
    
    startTransition(async () => {
      // Fetch and update results
      const data = await fetchResults(value)
      setResults(data)
    })
  }

  return (
    <>
      <input onChange={(e) => handleSearch(e.target.value)} />
      {isPending && <Spinner />}
      <ResultsList results={results} />
    </>
  )
}
```

**Преимущества:**

- **Автоматическое состояние ожидания.** Вызовы `setIsLoading(true/false)` не требуются.
- **Обработка ошибок.** Состояние ожидания сбрасывается, даже если при переходе возникло исключение.
- **Отзывчивость.** Во время обновления интерфейс продолжает реагировать на ввод.
- **Прерывание.** Новый переход автоматически отменяет ожидающие переходы.

Reference: [useTransition](https://react.dev/reference/react/useTransition)
