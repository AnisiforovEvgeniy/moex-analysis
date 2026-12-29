---
title: "Используйте useRef для временных значений"
impact: MEDIUM
impactDescription: "устраняет лишние рендеры при частых обновлениях"
tags: rerender, useref, state, performance
---

## Используйте useRef для временных значений

Если значение часто меняется и его обновления не должны вызывать рендер, храните его в `useRef`. Это подходит для координат мыши, интервалов и временных флагов. Используйте `useState` для данных интерфейса, а ссылки для временных значений, связанных с DOM. Обновление ссылки не запускает рендер.

**Incorrect (рендер при каждом обновлении):**

```tsx
function Tracker() {
  const [lastX, setLastX] = useState(0)

  useEffect(() => {
    const onMove = (e: MouseEvent) => setLastX(e.clientX)
    window.addEventListener('mousemove', onMove)
    return () => window.removeEventListener('mousemove', onMove)
  }, [])

  return (
    <div
      style={{
        position: 'fixed',
        top: 0,
        left: lastX,
        width: 8,
        height: 8,
        background: 'black',
      }}
    />
  )
}
```

**Correct (отслеживание без повторного рендера):**

```tsx
function Tracker() {
  const lastXRef = useRef(0)
  const dotRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const onMove = (e: MouseEvent) => {
      lastXRef.current = e.clientX
      const node = dotRef.current
      if (node) {
        node.style.transform = `translateX(${e.clientX}px)`
      }
    }
    window.addEventListener('mousemove', onMove)
    return () => window.removeEventListener('mousemove', onMove)
  }, [])

  return (
    <div
      ref={dotRef}
      style={{
        position: 'fixed',
        top: 0,
        left: 0,
        width: 8,
        height: 8,
        background: 'black',
        transform: 'translateX(0px)',
      }}
    />
  )
}
```
