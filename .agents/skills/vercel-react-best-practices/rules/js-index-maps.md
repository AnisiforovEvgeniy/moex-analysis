---
title: "Стройте индекс для повторного поиска"
impact: LOW-MEDIUM
impactDescription: "с миллиона до двух тысяч операций"
tags: javascript, map, indexing, optimization, performance
---

## Стройте индекс для повторного поиска

При многократном поиске по одному ключу через `.find()` используйте Map.

**Incorrect (O(n) на поиск):**

```typescript
function processOrders(orders: Order[], users: User[]) {
  return orders.map(order => ({
    ...order,
    user: users.find(u => u.id === order.userId)
  }))
}
```

**Correct (O(1) на поиск):**

```typescript
function processOrders(orders: Order[], users: User[]) {
  const userById = new Map(users.map(u => [u.id, u]))

  return orders.map(order => ({
    ...order,
    user: userById.get(order.userId)
  }))
}
```

Построение Map один раз занимает O(n), затем каждый поиск занимает в среднем O(1).
Для 1000 заказов и 1000 пользователей это около двух тысяч операций вместо миллиона.
