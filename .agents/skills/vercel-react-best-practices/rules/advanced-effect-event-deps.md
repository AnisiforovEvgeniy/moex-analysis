---
title: "Исключайте события эффектов из массивов зависимостей"
impact: LOW
impactDescription: "устраняет лишние запуски эффекта и ошибки линтера"
tags: advanced, hooks, useEffectEvent, dependencies, effects
---

## Исключайте события эффектов из массивов зависимостей

Ссылка на функцию события эффекта намеренно меняется при каждом рендере. Исключите результат `useEffectEvent` из массива зависимостей `useEffect`. В зависимостях оставьте реактивные значения, а событие вызывайте внутри эффекта или в созданных им подписках.

**Incorrect (событие эффекта указано в зависимостях):**

```tsx
import { useEffect, useEffectEvent } from 'react'

function ChatRoom({ roomId, onConnected }: {
  roomId: string
  onConnected: () => void
}) {
  const handleConnected = useEffectEvent(onConnected)

  useEffect(() => {
    const connection = createConnection(roomId)
    connection.on('connected', handleConnected)
    connection.connect()

    return () => connection.disconnect()
  }, [roomId, handleConnected])
}
```

Если включить событие в зависимости, эффект выполнится при каждом рендере и сработает правило линтера React Hooks.

**Correct (зависимости содержат только реактивные значения):**

```tsx
import { useEffect, useEffectEvent } from 'react'

function ChatRoom({ roomId, onConnected }: {
  roomId: string
  onConnected: () => void
}) {
  const handleConnected = useEffectEvent(onConnected)

  useEffect(() => {
    const connection = createConnection(roomId)
    connection.on('connected', handleConnected)
    connection.connect()

    return () => connection.disconnect()
  }, [roomId])
}
```

Reference: [React useEffectEvent: Effect Event in deps](https://react.dev/reference/react/useEffectEvent#effect-event-in-deps)
