---
title: "Объявляйте компоненты вне других компонентов"
impact: HIGH
impactDescription: "предотвращает повторное монтирование при каждом рендере"
tags: rerender, components, remount, performance
---

## Объявляйте компоненты вне других компонентов

**Impact: HIGH (предотвращает повторное монтирование при каждом рендере)**

Если объявить компонент внутри другого компонента, при каждом рендере создаётся новый тип. React заново монтирует компонент, удаляя прежнее состояние и DOM.

Часто так пытаются получить доступ к переменным родителя. Передавайте их дочернему компоненту через свойства.

**Incorrect (повторное монтирование при каждом рендере):**

```tsx
function UserProfile({ user, theme }) {
  // Defined inside to access `theme` - BAD
  const Avatar = () => (
    <img
      src={user.avatarUrl}
      className={theme === 'dark' ? 'avatar-dark' : 'avatar-light'}
    />
  )

  // Defined inside to access `user` - BAD
  const Stats = () => (
    <div>
      <span>{user.followers} followers</span>
      <span>{user.posts} posts</span>
    </div>
  )

  return (
    <div>
      <Avatar />
      <Stats />
    </div>
  )
}
```

При каждом рендере `UserProfile` функции `Avatar` и `Stats` задают новые типы компонентов. React размонтирует прежние экземпляры и создаёт новые, теряя внутреннее состояние, повторно запуская эффекты и пересоздавая узлы DOM.

**Correct (передача через свойства):**

```tsx
function Avatar({ src, theme }: { src: string; theme: string }) {
  return (
    <img
      src={src}
      className={theme === 'dark' ? 'avatar-dark' : 'avatar-light'}
    />
  )
}

function Stats({ followers, posts }: { followers: number; posts: number }) {
  return (
    <div>
      <span>{followers} followers</span>
      <span>{posts} posts</span>
    </div>
  )
}

function UserProfile({ user, theme }) {
  return (
    <div>
      <Avatar src={user.avatarUrl} theme={theme} />
      <Stats followers={user.followers} posts={user.posts} />
    </div>
  )
}
```

**Признаки ошибки**
- Поле ввода теряет фокус при каждом нажатии клавиши
- Анимация неожиданно начинается сначала
- Очистка и запуск `useEffect` повторяются при каждом рендере родителя
- Внутри компонента сбрасывается положение прокрутки
