---
title: "Размещайте логику взаимодействия в обработчиках событий"
impact: MEDIUM
impactDescription: "предотвращает лишние запуски эффектов и повторение побочных действий"
tags: rerender, useEffect, events, side-effects, dependencies
---

## Размещайте логику взаимодействия в обработчиках событий

Если побочное действие вызвано отправкой формы, щелчком или перетаскиванием, выполняйте его в обработчике этого события. Связка состояния с эффектом может запустить действие повторно при посторонних изменениях.

**Incorrect (событие представлено состоянием и эффектом):**

```tsx
function Form() {
  const [submitted, setSubmitted] = useState(false)
  const theme = useContext(ThemeContext)

  useEffect(() => {
    if (submitted) {
      post('/api/register')
      showToast('Registered', theme)
    }
  }, [submitted, theme])

  return <button onClick={() => setSubmitted(true)}>Submit</button>
}
```

**Correct (действие в обработчике):**

```tsx
function Form() {
  const theme = useContext(ThemeContext)

  function handleSubmit() {
    post('/api/register')
    showToast('Registered', theme)
  }

  return <button onClick={handleSubmit}>Submit</button>
}
```

Reference: [Should this code move to an event handler?](https://react.dev/learn/removing-effect-dependencies#should-this-code-move-to-an-event-handler)
