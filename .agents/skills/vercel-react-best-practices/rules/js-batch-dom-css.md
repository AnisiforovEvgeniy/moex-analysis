---
title: "Избегайте повторных принудительных пересчётов макета"
impact: MEDIUM
impactDescription: "устраняет синхронные пересчёты и снижает нагрузку на браузер"
tags: javascript, dom, css, performance, reflow, layout-thrashing
---

## Избегайте повторных принудительных пересчётов макета

Группируйте изменения стилей отдельно от чтения геометрии. Чтение `offsetWidth`, вызов `getBoundingClientRect()` или `getComputedStyle()` между изменениями стилей вынуждает браузер синхронно пересчитывать макет.

**Допустимо: браузер группирует изменения стилей**
```typescript
function updateElementStyles(element: HTMLElement) {
  // Each line invalidates style, but browser batches the recalculation
  element.style.width = '100px'
  element.style.height = '200px'
  element.style.backgroundColor = 'blue'
  element.style.border = '1px solid black'
}
```

**Incorrect (чередование чтения и записи вызывает повторные пересчёты):**
```typescript
function layoutThrashing(element: HTMLElement) {
  element.style.width = '100px'
  const width = element.offsetWidth  // Forces reflow
  element.style.height = '200px'
  const height = element.offsetHeight  // Forces another reflow
}
```

**Correct (сначала все записи, затем одно чтение):**
```typescript
function updateElementStyles(element: HTMLElement) {
  // Batch all writes together
  element.style.width = '100px'
  element.style.height = '200px'
  element.style.backgroundColor = 'blue'
  element.style.border = '1px solid black'
  
  // Read after all writes are done (single reflow)
  const { width, height } = element.getBoundingClientRect()
}
```

**Correct (сначала все чтения, затем записи):**
```typescript
function avoidThrashing(element: HTMLElement) {
  // Read phase - all layout queries first
  const rect1 = element.getBoundingClientRect()
  const offsetWidth = element.offsetWidth
  const offsetHeight = element.offsetHeight
  
  // Write phase - all style changes after
  element.style.width = '100px'
  element.style.height = '200px'
}
```

**Предпочтительный вариант с CSS-классами**
```css
.highlighted-box {
  width: 100px;
  height: 200px;
  background-color: blue;
  border: 1px solid black;
}
```
```typescript
function updateElementStyles(element: HTMLElement) {
  element.classList.add('highlighted-box')
  
  const { width, height } = element.getBoundingClientRect()
}
```

**Пример для React**
```tsx
// Incorrect: interleaving style changes with layout queries
function Box({ isHighlighted }: { isHighlighted: boolean }) {
  const ref = useRef<HTMLDivElement>(null)
  
  useEffect(() => {
    if (ref.current && isHighlighted) {
      ref.current.style.width = '100px'
      const width = ref.current.offsetWidth // Forces layout
      ref.current.style.height = '200px'
    }
  }, [isHighlighted])
  
  return <div ref={ref}>Content</div>
}

// Correct: toggle class
function Box({ isHighlighted }: { isHighlighted: boolean }) {
  return (
    <div className={isHighlighted ? 'highlighted-box' : ''}>
      Content
    </div>
  )
}
```

По возможности используйте CSS-классы. Браузер кеширует файлы стилей, а отдельные классы помогают разделить оформление и логику и упрощают поддержку.

Подробнее об операциях, вызывающих пересчёт макета, см. в [подборке примеров](https://gist.github.com/paulirish/5d52fb081b3570c81e3a) и [CSS Triggers](https://csstriggers.com/).
