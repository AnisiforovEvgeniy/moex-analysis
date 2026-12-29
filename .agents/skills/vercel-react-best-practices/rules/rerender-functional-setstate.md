---
title: "Используйте функциональную форму setState"
impact: MEDIUM
impactDescription: "предотвращает устаревание замыканий и лишнее пересоздание обработчиков"
tags: react, hooks, useState, useCallback, callbacks, closures
---

## Используйте функциональную форму setState

Если новое состояние зависит от текущего, передавайте в setState функцию обновления. Она получает актуальное состояние, избавляет от лишних зависимостей и позволяет сохранить стабильную ссылку на обработчик.

**Incorrect (состояние требуется в списке зависимостей):**

```tsx
function TodoList() {
  const [items, setItems] = useState(initialItems)
  
  // Callback must depend on items, recreated on every items change
  const addItems = useCallback((newItems: Item[]) => {
    setItems([...items, ...newItems])
  }, [items])  // ❌ items dependency causes recreations
  
  // Risk of stale closure if dependency is forgotten
  const removeItem = useCallback((id: string) => {
    setItems(items.filter(item => item.id !== id))
  }, [])  // ❌ Missing items dependency - will use stale items!
  
  return <ItemsEditor items={items} onAdd={addItems} onRemove={removeItem} />
}
```

Первый обработчик создаётся заново при каждом изменении `items`, что может вызвать лишний рендер дочерних компонентов. Во втором замыкании остаётся начальное значение `items`.

**Correct (стабильные обработчики с актуальным состоянием):**

```tsx
function TodoList() {
  const [items, setItems] = useState(initialItems)
  
  // Stable callback, never recreated
  const addItems = useCallback((newItems: Item[]) => {
    setItems(curr => [...curr, ...newItems])
  }, [])  // ✅ No dependencies needed
  
  // Always uses latest state, no stale closure risk
  const removeItem = useCallback((id: string) => {
    setItems(curr => curr.filter(item => item.id !== id))
  }, [])  // ✅ Safe and stable
  
  return <ItemsEditor items={items} onAdd={addItems} onRemove={removeItem} />
}
```

**Преимущества:**

1. **Стабильные ссылки.** При изменении состояния обработчики сохраняются.
2. **Актуальное замыкание.** Функция получает последнее значение состояния.
3. **Меньше зависимостей.** Массивы зависимостей проще, риск утечек памяти ниже.
4. **Предотвращение ошибок.** Устраняется распространённая причина ошибок, связанных с замыканиями в React.

**Когда использовать функциональную форму**

- В любом вызове setState, который зависит от текущего значения
- Внутри useCallback или useMemo, если требуется состояние
- В обработчиках событий, работающих с состоянием
- В асинхронных операциях, обновляющих состояние

**Когда подходит прямая запись**

- Присваивается фиксированное значение, например `setCount(0)`
- Значение определяется только свойствами или аргументами, например `setName(newName)`
- Новое значение независимо от предыдущего

**Примечание.** [React Compiler](https://react.dev/learn/react-compiler) может автоматически оптимизировать некоторые случаи. Функциональная форма по-прежнему рекомендуется для корректной работы и защиты от устаревших замыканий.
