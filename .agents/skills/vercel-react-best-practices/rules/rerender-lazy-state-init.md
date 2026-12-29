---
title: "Используйте ленивую инициализацию состояния"
impact: MEDIUM
impactDescription: "предотвращает лишние вычисления при каждом рендере"
tags: react, hooks, useState, performance, initialization
---

## Используйте ленивую инициализацию состояния

Передавайте в `useState` функцию, если начальное значение дорого вычислять. Иначе выражение вычисляется при каждом рендере, хотя его результат нужен только один раз.

**Incorrect (вычисляется при каждом рендере):**

```tsx
function FilteredList({ items }: { items: Item[] }) {
  // buildSearchIndex() runs on EVERY render, even after initialization
  const [searchIndex, setSearchIndex] = useState(buildSearchIndex(items))
  const [query, setQuery] = useState('')
  
  // When query changes, buildSearchIndex runs again unnecessarily
  return <SearchResults index={searchIndex} query={query} />
}

function UserProfile() {
  // JSON.parse runs on every render
  const [settings, setSettings] = useState(
    JSON.parse(localStorage.getItem('settings') || '{}')
  )
  
  return <SettingsForm settings={settings} onChange={setSettings} />
}
```

**Correct (вычисляется только один раз):**

```tsx
function FilteredList({ items }: { items: Item[] }) {
  // buildSearchIndex() runs ONLY on initial render
  const [searchIndex, setSearchIndex] = useState(() => buildSearchIndex(items))
  const [query, setQuery] = useState('')
  
  return <SearchResults index={searchIndex} query={query} />
}

function UserProfile() {
  // JSON.parse runs only on initial render
  const [settings, setSettings] = useState(() => {
    const stored = localStorage.getItem('settings')
    return stored ? JSON.parse(stored) : {}
  })
  
  return <SettingsForm settings={settings} onChange={setSettings} />
}
```

Ленивая инициализация подходит для чтения localStorage/sessionStorage или DOM, построения индексов и ассоциативных массивов, а также для ресурсоёмких преобразований.

Для примитивов (`useState(0)`), прямых ссылок (`useState(props.value)`) и простых литералов (`useState({})`) функция не требуется.
