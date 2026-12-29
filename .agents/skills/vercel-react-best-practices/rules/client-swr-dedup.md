---
title: "Используйте SWR для дедупликации запросов"
impact: MEDIUM-HIGH
impactDescription: "автоматическое устранение повторов"
tags: client, swr, deduplication, data-fetching
---

## Используйте SWR для дедупликации запросов

SWR объединяет одинаковые запросы, кеширует ответы и проверяет их актуальность для разных экземпляров компонента.

**Incorrect (каждый экземпляр делает свой запрос):**

```tsx
function UserList() {
  const [users, setUsers] = useState([])
  useEffect(() => {
    fetch('/api/users')
      .then(r => r.json())
      .then(setUsers)
  }, [])
}
```

**Correct (несколько экземпляров используют один запрос):**

```tsx
import useSWR from 'swr'

function UserList() {
  const { data: users } = useSWR('/api/users', fetcher)
}
```

**Для неизменяемых данных**

```tsx
import { useImmutableSWR } from '@/lib/swr'

function StaticContent() {
  const { data } = useImmutableSWR('/api/config', fetcher)
}
```

**Для операций изменения**

```tsx
import { useSWRMutation } from 'swr/mutation'

function UpdateButton() {
  const { trigger } = useSWRMutation('/api/user', updateUser)
  return <button onClick={() => trigger()}>Update</button>
}
```

Reference: [https://swr.vercel.app](https://swr.vercel.app)
