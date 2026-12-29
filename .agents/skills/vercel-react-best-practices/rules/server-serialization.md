---
title: "Минимизируйте сериализацию на границе RSC"
impact: HIGH
impactDescription: "уменьшает объём передаваемых данных"
tags: server, rsc, serialization, props
---

## Минимизируйте сериализацию на границе RSC

На границе серверных и клиентских компонентов React сериализует все свойства объектов в строки и включает их в HTML-ответ и последующие запросы RSC. Объём сериализованных данных напрямую влияет на вес страницы и время загрузки. Передавайте только поля, используемые клиентом.

**Incorrect (сериализуются все 50 полей):**

```tsx
async function Page() {
  const user = await fetchUser()  // 50 fields
  return <Profile user={user} />
}

'use client'
function Profile({ user }: { user: User }) {
  return <div>{user.name}</div>  // uses 1 field
}
```

**Correct (сериализуется только одно поле):**

```tsx
async function Page() {
  const user = await fetchUser()
  return <Profile name={user.name} />
}

'use client'
function Profile({ name }: { name: string }) {
  return <div>{name}</div>
}
```
