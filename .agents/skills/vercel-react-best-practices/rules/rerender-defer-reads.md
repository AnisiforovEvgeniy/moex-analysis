---
title: "Читайте состояние в момент использования"
impact: MEDIUM
impactDescription: "устраняет лишние подписки"
tags: rerender, searchParams, localStorage, optimization
---

## Читайте состояние в момент использования

Если динамическое состояние (searchParams, localStorage) читается только в обработчиках, подписка на его изменения не нужна.

**Incorrect (подписка на все изменения searchParams):**

```tsx
function ShareButton({ chatId }: { chatId: string }) {
  const searchParams = useSearchParams()

  const handleShare = () => {
    const ref = searchParams.get('ref')
    shareChat(chatId, { ref })
  }

  return <button onClick={handleShare}>Share</button>
}
```

**Correct (чтение по требованию без подписки):**

```tsx
function ShareButton({ chatId }: { chatId: string }) {
  const handleShare = () => {
    const params = new URLSearchParams(window.location.search)
    const ref = params.get('ref')
    shareChat(chatId, { ref })
  }

  return <button onClick={handleShare}>Share</button>
}
```
