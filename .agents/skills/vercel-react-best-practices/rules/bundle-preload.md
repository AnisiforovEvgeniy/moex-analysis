---
title: "Предзагружайте ресурсы с учётом намерений пользователя"
impact: MEDIUM
impactDescription: "сокращает ощутимую задержку"
tags: bundle, preload, user-intent, hover
---

## Предзагружайте ресурсы с учётом намерений пользователя

Начинайте загрузку тяжёлых пакетов незадолго до использования, чтобы сократить ожидание пользователя.

**Example (предзагрузка при наведении или получении фокуса):**

```tsx
function EditorButton({ onClick }: { onClick: () => void }) {
  const preload = () => {
    if (typeof window !== 'undefined') {
      void import('./monaco-editor')
    }
  }

  return (
    <button
      onMouseEnter={preload}
      onFocus={preload}
      onClick={onClick}
    >
      Open Editor
    </button>
  )
}
```

**Example (предзагрузка при включённом флаге функции):**

```tsx
function FlagsProvider({ children, flags }: Props) {
  useEffect(() => {
    if (flags.editorEnabled && typeof window !== 'undefined') {
      void import('./monaco-editor').then(mod => mod.init())
    }
  }, [flags.editorEnabled])

  return <FlagsContext.Provider value={flags}>
    {children}
  </FlagsContext.Provider>
}
```

Проверка `typeof window !== 'undefined'` исключает предзагружаемые модули из SSR-сборки, уменьшая её размер и время сборки.
