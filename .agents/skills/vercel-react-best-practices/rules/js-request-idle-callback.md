---
title: "Переносите второстепенную работу в requestIdleCallback"
impact: MEDIUM
impactDescription: "интерфейс остаётся отзывчивым во время фоновых задач"
tags: javascript, performance, idle, scheduling, analytics
---

## Переносите второстепенную работу в requestIdleCallback

**Impact: MEDIUM (интерфейс остаётся отзывчивым во время фоновых задач)**

Используйте `requestIdleCallback()` для задач, которые могут дождаться свободного времени браузера. Основной поток остаётся доступным для действий пользователя и анимаций, что уменьшает рывки интерфейса.

**Incorrect (основной поток занят во время взаимодействия):**

```typescript
function handleSearch(query: string) {
  const results = searchItems(query)
  setResults(results)

  // These block the main thread immediately
  analytics.track('search', { query })
  saveToRecentSearches(query)
  prefetchTopResults(results.slice(0, 3))
}
```

**Correct (второстепенная работа ждёт свободного времени):**

```typescript
function handleSearch(query: string) {
  const results = searchItems(query)
  setResults(results)

  // Defer non-critical work to idle periods
  requestIdleCallback(() => {
    analytics.track('search', { query })
  })

  requestIdleCallback(() => {
    saveToRecentSearches(query)
  })

  requestIdleCallback(() => {
    prefetchTopResults(results.slice(0, 3))
  })
}
```

**Тайм-аут для обязательной работы**

```typescript
// Ensure analytics fires within 2 seconds even if browser stays busy
requestIdleCallback(
  () => analytics.track('page_view', { path: location.pathname }),
  { timeout: 2000 }
)
```

**Разбиение большой задачи на части**

```typescript
function processLargeDataset(items: Item[]) {
  let index = 0

  function processChunk(deadline: IdleDeadline) {
    // Process items while we have idle time (aim for <50ms chunks)
    while (index < items.length && deadline.timeRemaining() > 0) {
      processItem(items[index])
      index++
    }

    // Schedule next chunk if more items remain
    if (index < items.length) {
      requestIdleCallback(processChunk)
    }
  }

  requestIdleCallback(processChunk)
}
```

**Запасной вариант для браузеров без поддержки**

```typescript
const scheduleIdleWork = window.requestIdleCallback ?? ((cb: () => void) => setTimeout(cb, 1))

scheduleIdleWork(() => {
  // Non-critical work
})
```

**Когда применять**

- Аналитика и телеметрия
- Сохранение состояния в localStorage или IndexedDB
- Предзагрузка ресурсов для вероятных следующих действий
- Несрочные преобразования данных
- Отложенная инициализация второстепенных функций

**Когда приём не подходит**

- Действия пользователя, требующие немедленного отклика
- Обновление интерфейса, которого ждёт пользователь
- Операции с жёсткими требованиями ко времени
