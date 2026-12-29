---
title: "Используйте пассивные обработчики для плавной прокрутки"
impact: MEDIUM
impactDescription: "устраняет задержку прокрутки из-за обработчиков"
tags: client, event-listeners, scrolling, performance, touch, wheel
---

## Используйте пассивные обработчики для плавной прокрутки

Передавайте `{ passive: true }` обработчикам касаний и колеса, чтобы прокрутка начиналась сразу. Обычно браузер ждёт окончания обработчика, чтобы узнать, вызовет ли тот `preventDefault()`.

**Incorrect:**

```typescript
useEffect(() => {
  const handleTouch = (e: TouchEvent) => console.log(e.touches[0].clientX)
  const handleWheel = (e: WheelEvent) => console.log(e.deltaY)
  
  document.addEventListener('touchstart', handleTouch)
  document.addEventListener('wheel', handleWheel)
  
  return () => {
    document.removeEventListener('touchstart', handleTouch)
    document.removeEventListener('wheel', handleWheel)
  }
}, [])
```

**Correct:**

```typescript
useEffect(() => {
  const handleTouch = (e: TouchEvent) => console.log(e.touches[0].clientX)
  const handleWheel = (e: WheelEvent) => console.log(e.deltaY)
  
  document.addEventListener('touchstart', handleTouch, { passive: true })
  document.addEventListener('wheel', handleWheel, { passive: true })
  
  return () => {
    document.removeEventListener('touchstart', handleTouch)
    document.removeEventListener('wheel', handleWheel)
  }
}, [])
```

**Пассивный режим подходит** для аналитики, журналирования и обработчиков без вызова `preventDefault()`.

**Активный обработчик нужен** для собственных жестов, масштабирования или другой логики, вызывающей `preventDefault()`.
