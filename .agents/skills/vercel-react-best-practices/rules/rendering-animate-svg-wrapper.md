---
title: "Анимируйте обёртку SVG"
impact: LOW
impactDescription: "включает аппаратное ускорение"
tags: rendering, svg, css, animation, performance
---

## Анимируйте обёртку SVG

Многие браузеры не ускоряют CSS3-анимации самих SVG-элементов. Оберните SVG в `<div>` и анимируйте обёртку.

**Incorrect (анимация самого SVG без аппаратного ускорения):**

```tsx
function LoadingSpinner() {
  return (
    <svg 
      className="animate-spin"
      width="24" 
      height="24" 
      viewBox="0 0 24 24"
    >
      <circle cx="12" cy="12" r="10" stroke="currentColor" />
    </svg>
  )
}
```

**Correct (анимация обёртки div с аппаратным ускорением):**

```tsx
function LoadingSpinner() {
  return (
    <div className="animate-spin">
      <svg 
        width="24" 
        height="24" 
        viewBox="0 0 24 24"
      >
        <circle cx="12" cy="12" r="10" stroke="currentColor" />
      </svg>
    </div>
  )
}
```

Приём применим к CSS-преобразованиям и переходам (`transform`, `opacity`, `translate`, `scale`, `rotate`). Обёртка даёт браузеру возможность задействовать GPU для плавной анимации.
