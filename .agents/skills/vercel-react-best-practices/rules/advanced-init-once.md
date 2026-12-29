---
title: "Инициализируйте приложение один раз за загрузку"
impact: LOW-MEDIUM
impactDescription: "устраняет повторную инициализацию при разработке"
tags: initialization, useEffect, app-startup, side-effects
---

## Инициализируйте приложение один раз за загрузку

Инициализацию всего приложения, которая нужна один раз за загрузку, вынесите из `useEffect([])` компонента: компонент может смонтироваться повторно и запустить эффект снова. Используйте проверку на уровне модуля или выполните инициализацию в точке входа.

**Incorrect (дважды в режиме разработки и повторно при монтировании):**

```tsx
function Comp() {
  useEffect(() => {
    loadFromStorage()
    checkAuthToken()
  }, [])

  // ...
}
```

**Correct (один раз за загрузку приложения):**

```tsx
let didInit = false

function Comp() {
  useEffect(() => {
    if (didInit) return
    didInit = true
    loadFromStorage()
    checkAuthToken()
  }, [])

  // ...
}
```

Reference: [Initializing the application](https://react.dev/learn/you-might-not-need-an-effect#initializing-the-application)
