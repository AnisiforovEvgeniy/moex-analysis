---
title: "Используйте CSS content-visibility для длинных списков"
impact: HIGH
impactDescription: "ускоряет начальную отрисовку"
tags: rendering, css, content-visibility, long-lists
---

## Используйте CSS content-visibility для длинных списков

Задайте `content-visibility: auto`, чтобы отложить отрисовку элементов вне экрана.

**CSS:**

```css
.message-item {
  content-visibility: auto;
  contain-intrinsic-size: 0 80px;
}
```

**Example:**

```tsx
function MessageList({ messages }: { messages: Message[] }) {
  return (
    <div className="overflow-y-auto h-screen">
      {messages.map(msg => (
        <div key={msg.id} className="message-item">
          <Avatar user={msg.author} />
          <div>{msg.content}</div>
        </div>
      ))}
    </div>
  )
}
```

Для списка из 1000 сообщений браузер пропускает расчёт макета и отрисовку примерно 990 невидимых элементов. В примере начальная отрисовка ускоряется в 10 раз.
