---
title: "Объединяйте проходы по массиву"
impact: LOW-MEDIUM
impactDescription: "сокращает число итераций"
tags: javascript, arrays, loops, performance
---

## Объединяйте проходы по массиву

Цепочка `.filter()` или `.map()` обходит массив несколько раз. Соберите результаты за один проход.

**Incorrect (три прохода):**

```typescript
const admins = users.filter(u => u.isAdmin)
const testers = users.filter(u => u.isTester)
const inactive = users.filter(u => !u.isActive)
```

**Correct (один проход):**

```typescript
const admins: User[] = []
const testers: User[] = []
const inactive: User[] = []

for (const user of users) {
  if (user.isAdmin) admins.push(user)
  if (user.isTester) testers.push(user)
  if (!user.isActive) inactive.push(user)
}
```
