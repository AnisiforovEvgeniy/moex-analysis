---
title: "Загружайте данные параллельно с помощью композиции компонентов"
impact: CRITICAL
impactDescription: "устраняет последовательные ожидания на сервере"
tags: server, rsc, parallel-fetching, composition
---

## Загружайте данные параллельно с помощью композиции компонентов

Внутри дерева React Server Components могут выполняться последовательно. Используйте композицию, чтобы запросы данных выполнялись параллельно.

**Incorrect (Sidebar ожидает завершения запроса Page):**

```tsx
export default async function Page() {
  const header = await fetchHeader()
  return (
    <div>
      <div>{header}</div>
      <Sidebar />
    </div>
  )
}

async function Sidebar() {
  const items = await fetchSidebarItems()
  return <nav>{items.map(renderItem)}</nav>
}
```

**Correct (оба запроса выполняются одновременно):**

```tsx
async function Header() {
  const data = await fetchHeader()
  return <div>{data}</div>
}

async function Sidebar() {
  const items = await fetchSidebarItems()
  return <nav>{items.map(renderItem)}</nav>
}

export default function Page() {
  return (
    <div>
      <Header />
      <Sidebar />
    </div>
  )
}
```

**Вариант со свойством children**

```tsx
async function Header() {
  const data = await fetchHeader()
  return <div>{data}</div>
}

async function Sidebar() {
  const items = await fetchSidebarItems()
  return <nav>{items.map(renderItem)}</nav>
}

function Layout({ children }: { children: ReactNode }) {
  return (
    <div>
      <Header />
      {children}
    </div>
  )
}

export default function Page() {
  return (
    <Layout>
      <Sidebar />
    </Layout>
  )
}
```
