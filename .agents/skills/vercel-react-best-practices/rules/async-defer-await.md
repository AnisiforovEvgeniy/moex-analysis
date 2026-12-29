---
title: "Откладывайте await до использования результата"
impact: HIGH
impactDescription: "позволяет другим веткам выполняться без ожидания"
tags: async, await, conditional, optimization
---

## Откладывайте await до использования результата

Перемещайте `await` в ту ветку, которой нужен результат. Тогда остальные ветки смогут завершиться сразу.

**Incorrect (ожидают обе ветки):**

```typescript
async function handleRequest(userId: string, skipProcessing: boolean) {
  const userData = await fetchUserData(userId)
  
  if (skipProcessing) {
    // Returns immediately but still waited for userData
    return { skipped: true }
  }
  
  // Only this branch uses userData
  return processUserData(userData)
}
```

**Correct (ожидание только там, где нужен результат):**

```typescript
async function handleRequest(userId: string, skipProcessing: boolean) {
  if (skipProcessing) {
    // Returns immediately without waiting
    return { skipped: true }
  }
  
  // Fetch only when needed
  const userData = await fetchUserData(userId)
  return processUserData(userData)
}
```

**Ещё один пример с ранним возвратом**

```typescript
// Incorrect: always fetches permissions
async function updateResource(resourceId: string, userId: string) {
  const permissions = await fetchPermissions(userId)
  const resource = await getResource(resourceId)
  
  if (!resource) {
    return { error: 'Not found' }
  }
  
  if (!permissions.canEdit) {
    return { error: 'Forbidden' }
  }
  
  return await updateResourceData(resource, permissions)
}

// Correct: fetches only when needed
async function updateResource(resourceId: string, userId: string) {
  const resource = await getResource(resourceId)
  
  if (!resource) {
    return { error: 'Not found' }
  }
  
  const permissions = await fetchPermissions(userId)
  
  if (!permissions.canEdit) {
    return { error: 'Forbidden' }
  }
  
  return await updateResourceData(resource, permissions)
}
```

Оптимизация особенно полезна, если ветка с ранним выходом выполняется часто или отложенная операция дорого обходится.

Для сочетания `await getFlag()` и простой синхронной проверки (`flag && someCondition`) см. [Проверяйте простые условия перед асинхронными флагами](./async-cheap-condition-before-await.md).
