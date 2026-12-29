---
title: "Используйте useDeferredValue для дорогого рендеринга производных данных"
impact: MEDIUM
impactDescription: "сохраняет отзывчивость ввода во время ресурсоёмкого вычисления"
tags: rerender, useDeferredValue, optimization, concurrent
---

## Используйте useDeferredValue для дорогого рендеринга производных данных

Если ввод пользователя запускает тяжёлое вычисление или рендеринг, используйте `useDeferredValue`. Отложенное значение обновляется с задержкой. React сначала обрабатывает ввод и отображает дорогой результат, когда освобождаются ресурсы.

**Incorrect (ввод запаздывает во время фильтрации):**

```tsx
function Search({ items }: { items: Item[] }) {
  const [query, setQuery] = useState('')
  const filtered = items.filter(item => fuzzyMatch(item, query))

  return (
    <>
      <input value={query} onChange={e => setQuery(e.target.value)} />
      <ResultsList results={filtered} />
    </>
  )
}
```

**Correct (ввод обрабатывается сразу, результаты появляются по готовности):**

```tsx
function Search({ items }: { items: Item[] }) {
  const [query, setQuery] = useState('')
  const deferredQuery = useDeferredValue(query)
  const filtered = useMemo(
    () => items.filter(item => fuzzyMatch(item, deferredQuery)),
    [items, deferredQuery]
  )
  const isStale = query !== deferredQuery

  return (
    <>
      <input value={query} onChange={e => setQuery(e.target.value)} />
      <div style={{ opacity: isStale ? 0.7 : 1 }}>
        <ResultsList results={filtered} />
      </div>
    </>
  )
}
```

**Когда применять**

- Фильтрация и поиск в больших списках
- Ресурсоёмкие диаграммы и графики, которые реагируют на ввод
- Производные данные, которые заметно задерживают рендеринг

**Примечание.** Оберните вычисление в `useMemo` и включите отложенное значение в зависимости. Иначе вычисление будет выполняться при каждом рендере.

Reference: [React useDeferredValue](https://react.dev/reference/react/useDeferredValue)
