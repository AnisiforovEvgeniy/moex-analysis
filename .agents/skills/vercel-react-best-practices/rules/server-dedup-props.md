---
title: "Избегайте повторной сериализации свойств RSC"
impact: LOW
impactDescription: "уменьшает объём передаваемых данных"
tags: server, rsc, serialization, props, client-components
---

## Избегайте повторной сериализации свойств RSC

**Impact: LOW (уменьшает объём передаваемых данных)**

При передаче данных из RSC клиенту сериализатор распознаёт дубликаты по ссылке на объект. Одну ссылку он сериализует один раз, а новую ссылку сериализует заново. Выполняйте преобразования (`.toSorted()`, `.filter()`, `.map()`) на клиенте.

**Incorrect (массив дублируется):**

```tsx
// RSC: sends 6 strings (2 arrays × 3 items)
<ClientList usernames={usernames} usernamesOrdered={usernames.toSorted()} />
```

**Correct (передаются три строки):**

```tsx
// RSC: send once
<ClientList usernames={usernames} />

// Client: transform there
'use client'
const sorted = useMemo(() => [...usernames].sort(), [usernames])
```

**Дедупликация вложенных данных**

Дедупликация работает рекурсивно. Эффект зависит от типа данных.

- `string[]`, `number[]`, `boolean[]` дают **большой эффект**: дублируются и массив, и все примитивы
- `object[]` даёт **небольшой эффект**: дублируется массив, а вложенные объекты распознаются по ссылке

```tsx
// string[] - duplicates everything
usernames={['a','b']} sorted={usernames.toSorted()} // sends 4 strings

// object[] - duplicates array structure only
users={[{id:1},{id:2}]} sorted={users.toSorted()} // sends 2 arrays + 2 unique objects (not 4)
```

**Операции, создающие новые ссылки и нарушающие дедупликацию**

- Массивы: `.toSorted()`, `.filter()`, `.map()`, `.slice()`, `[...arr]`
- Объекты: `{...obj}`, `Object.assign()`, `structuredClone()`, `JSON.parse(JSON.stringify())`

**Другие примеры**

```tsx
// ❌ Bad
<C users={users} active={users.filter(u => u.active)} />
<C product={product} productName={product.name} />

// ✅ Good
<C users={users} />
<C product={product} />
// Do filtering/destructuring in client
```

**Исключение.** Передавайте производные данные, если преобразование дорого или клиенту не нужен оригинал.
