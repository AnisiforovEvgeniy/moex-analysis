---
title: "Проверяйте права доступа в Server Actions так же, как в маршрутах API"
impact: CRITICAL
impactDescription: "предотвращает несанкционированное изменение данных"
tags: server, server-actions, authentication, security, authorization
---

## Проверяйте права доступа в Server Actions так же, как в маршрутах API

**Impact: CRITICAL (предотвращает несанкционированное изменение данных)**

Server Actions (функции с `"use server"`) доступны как публичные эндпоинты. Проверяйте личность и права пользователя **внутри** каждого действия. Проверок на уровне middleware, макета или страницы недостаточно, поскольку действие можно вызвать напрямую.

Документация Next.js рекомендует применять к Server Actions те же меры безопасности, что и к публичным API, и проверять право пользователя на каждое изменение данных.

**Incorrect (отсутствует проверка подлинности):**

```typescript
'use server'

export async function deleteUser(userId: string) {
  // Anyone can call this! No auth check
  await db.user.delete({ where: { id: userId } })
  return { success: true }
}
```

**Correct (проверка подлинности внутри действия):**

```typescript
'use server'

import { verifySession } from '@/lib/auth'
import { unauthorized } from '@/lib/errors'

export async function deleteUser(userId: string) {
  // Always check auth inside the action
  const session = await verifySession()
  
  if (!session) {
    throw unauthorized('Must be logged in')
  }
  
  // Check authorization too
  if (session.user.role !== 'admin' && session.user.id !== userId) {
    throw unauthorized('Cannot delete other users')
  }
  
  await db.user.delete({ where: { id: userId } })
  return { success: true }
}
```

**С проверкой входных данных**

```typescript
'use server'

import { verifySession } from '@/lib/auth'
import { z } from 'zod'

const updateProfileSchema = z.object({
  userId: z.string().uuid(),
  name: z.string().min(1).max(100),
  email: z.string().email()
})

export async function updateProfile(data: unknown) {
  // Validate input first
  const validated = updateProfileSchema.parse(data)
  
  // Then authenticate
  const session = await verifySession()
  if (!session) {
    throw new Error('Unauthorized')
  }
  
  // Then authorize
  if (session.user.id !== validated.userId) {
    throw new Error('Can only update own profile')
  }
  
  // Finally perform the mutation
  await db.user.update({
    where: { id: validated.userId },
    data: {
      name: validated.name,
      email: validated.email
    }
  })
  
  return { success: true }
}
```

Reference: [https://nextjs.org/docs/app/guides/authentication](https://nextjs.org/docs/app/guides/authentication)
