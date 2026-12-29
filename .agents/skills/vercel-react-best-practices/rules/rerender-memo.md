---
title: "Выносите дорогие вычисления в мемоизированные компоненты"
impact: MEDIUM
impactDescription: "позволяет завершить рендер до начала вычислений"
tags: rerender, memo, useMemo, optimization
---

## Выносите дорогие вычисления в мемоизированные компоненты

Вынесите дорогостоящую работу в мемоизированный компонент, чтобы родитель мог завершить рендер до вычислений.

**Incorrect (аватар вычисляется даже во время загрузки):**

```tsx
function Profile({ user, loading }: Props) {
  const avatar = useMemo(() => {
    const id = computeAvatarId(user)
    return <Avatar id={id} />
  }, [user])

  if (loading) return <Skeleton />
  return <div>{avatar}</div>
}
```

**Correct (вычисление пропускается во время загрузки):**

```tsx
const UserAvatar = memo(function UserAvatar({ user }: { user: User }) {
  const id = useMemo(() => computeAvatarId(user), [user])
  return <Avatar id={id} />
})

function Profile({ user, loading }: Props) {
  if (loading) return <Skeleton />
  return (
    <div>
      <UserAvatar user={user} />
    </div>
  )
}
```

**Примечание.** Если включён [React Compiler](https://react.dev/learn/react-compiler), он автоматически оптимизирует повторные рендеры. Ручная мемоизация через `memo()` и `useMemo()` не требуется.
