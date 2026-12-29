---
title: "Используйте after() для действий после отправки ответа"
impact: MEDIUM
impactDescription: "сокращает время ответа"
tags: server, async, logging, analytics, side-effects
---

## Используйте after() для действий после отправки ответа

В Next.js планируйте через `after()` действия, которые должны выполниться после отправки ответа. Запись журналов, аналитика и другие побочные действия тогда не задерживают ответ.

**Incorrect (задерживает ответ):**

```tsx
import { logUserAction } from '@/app/utils'

export async function POST(request: Request) {
  // Perform mutation
  await updateDatabase(request)
  
  // Logging blocks the response
  const userAgent = request.headers.get('user-agent') || 'unknown'
  await logUserAction({ userAgent })
  
  return new Response(JSON.stringify({ status: 'success' }), {
    status: 200,
    headers: { 'Content-Type': 'application/json' }
  })
}
```

**Correct (без блокировки):**

```tsx
import { after } from 'next/server'
import { headers, cookies } from 'next/headers'
import { logUserAction } from '@/app/utils'

export async function POST(request: Request) {
  // Perform mutation
  await updateDatabase(request)
  
  // Log after response is sent
  after(async () => {
    const userAgent = (await headers()).get('user-agent') || 'unknown'
    const sessionCookie = (await cookies()).get('session-id')?.value || 'anonymous'
    
    logUserAction({ sessionCookie, userAgent })
  })
  
  return new Response(JSON.stringify({ status: 'success' }), {
    status: 200,
    headers: { 'Content-Type': 'application/json' }
  })
}
```

Ответ отправляется сразу, а запись в журнал выполняется в фоне.

**Примеры применения**

- Сбор аналитики
- Ведение журнала аудита
- Отправка уведомлений
- Инвалидация кеша
- Очистка ресурсов

**Особенности выполнения**

- `after()` выполняется и при ошибке ответа или перенаправлении
- Работает в Server Actions, Route Handlers и Server Components

Reference: [https://nextjs.org/docs/app/api-reference/functions/after](https://nextjs.org/docs/app/api-reference/functions/after)
