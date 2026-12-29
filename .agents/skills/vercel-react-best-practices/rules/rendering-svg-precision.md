---
title: "Оптимизируйте точность координат SVG"
impact: LOW
impactDescription: "уменьшает размер файла"
tags: rendering, svg, optimization, svgo
---

## Оптимизируйте точность координат SVG

Уменьшайте точность координат, чтобы сократить размер SVG. Подходящая точность зависит от размера viewBox.

**Incorrect (избыточная точность):**

```svg
<path d="M 10.293847 20.847362 L 30.938472 40.192837" />
```

**Correct (один знак после запятой):**

```svg
<path d="M 10.3 20.8 L 30.9 40.2" />
```

**Автоматизация с помощью SVGO**

```bash
npx svgo --precision=1 --multipass icon.svg
```
