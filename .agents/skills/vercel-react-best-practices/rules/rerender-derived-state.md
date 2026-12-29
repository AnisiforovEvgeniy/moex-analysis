---
title: "Подписывайтесь на производное состояние"
impact: MEDIUM
impactDescription: "снижает частоту рендеринга"
tags: rerender, derived-state, media-query, optimization
---

## Подписывайтесь на производное состояние

Подпишитесь на производное логическое значение вместо непрерывно меняющейся величины, чтобы уменьшить число повторных рендеров.

**Incorrect (рендер при изменении на каждый пиксель):**

```tsx
function Sidebar() {
  const width = useWindowWidth()  // updates continuously
  const isMobile = width < 768
  return <nav className={isMobile ? 'mobile' : 'desktop'} />
}
```

**Correct (рендер только при изменении логического значения):**

```tsx
function Sidebar() {
  const isMobile = useMediaQuery('(max-width: 767px)')
  return <nav className={isMobile ? 'mobile' : 'desktop'} />
}
```
