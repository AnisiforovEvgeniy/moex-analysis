---
title: "Загружайте модули по условию"
impact: HIGH
impactDescription: "большие наборы данных загружаются по необходимости"
tags: bundle, conditional-loading, lazy-loading
---

## Загружайте модули по условию

Загружайте объёмные данные и модули при включении соответствующей функции.

**Example (отложенная загрузка кадров анимации):**

```tsx
function AnimationPlayer({ enabled, setEnabled }: { enabled: boolean; setEnabled: React.Dispatch<React.SetStateAction<boolean>> }) {
  const [frames, setFrames] = useState<Frame[] | null>(null)

  useEffect(() => {
    if (enabled && !frames && typeof window !== 'undefined') {
      import('./animation-frames.js')
        .then(mod => setFrames(mod.frames))
        .catch(() => setEnabled(false))
    }
  }, [enabled, frames, setEnabled])

  if (!frames) return <Skeleton />
  return <Canvas frames={frames} />
}
```

Проверка `typeof window !== 'undefined'` исключает модуль из SSR-сборки, уменьшая её размер и время сборки.
