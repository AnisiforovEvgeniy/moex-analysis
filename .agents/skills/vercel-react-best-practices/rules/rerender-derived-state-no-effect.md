---
title: "Вычисляйте производное состояние при рендеринге"
impact: MEDIUM
impactDescription: "устраняет лишние рендеры и расхождения состояния"
tags: rerender, derived-state, useEffect, state
---

## Вычисляйте производное состояние при рендеринге

Если значение вычисляется из текущих свойств или состояния, вычисляйте его при рендеринге. Хранение копии в состоянии и её обновление через эффект приводят к лишним рендерам и рассинхронизации. Для обработки изменений свойств используйте производные значения или сброс по ключу.

**Incorrect (избыточные состояние и эффект):**

```tsx
function Form() {
  const [firstName, setFirstName] = useState('First')
  const [lastName, setLastName] = useState('Last')
  const [fullName, setFullName] = useState('')

  useEffect(() => {
    setFullName(firstName + ' ' + lastName)
  }, [firstName, lastName])

  return <p>{fullName}</p>
}
```

**Correct (вычисление при рендеринге):**

```tsx
function Form() {
  const [firstName, setFirstName] = useState('First')
  const [lastName, setLastName] = useState('Last')
  const fullName = firstName + ' ' + lastName

  return <p>{fullName}</p>
}
```

References: [You Might Not Need an Effect](https://react.dev/learn/you-might-not-need-an-effect)
