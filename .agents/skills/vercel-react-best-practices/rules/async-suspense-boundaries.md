---
title: "Выбирайте границы Suspense по содержимому"
impact: HIGH
impactDescription: "ускоряет первую отрисовку"
tags: async, suspense, streaming, layout-shift
---

## Выбирайте границы Suspense по содержимому

Оберните часть интерфейса в Suspense, чтобы показать каркас страницы, пока асинхронный компонент загружает данные для своего JSX.

**Incorrect (обёртка ждёт загрузки данных):**

```tsx
async function Page() {
  const data = await fetchData() // Blocks entire page
  
  return (
    <div>
      <div>Sidebar</div>
      <div>Header</div>
      <div>
        <DataDisplay data={data} />
      </div>
      <div>Footer</div>
    </div>
  )
}
```

Весь макет ждёт данных, хотя они нужны только центральной части.

**Correct (обёртка появляется сразу, данные поступают по мере готовности):**

```tsx
function Page() {
  return (
    <div>
      <div>Sidebar</div>
      <div>Header</div>
      <div>
        <Suspense fallback={<Skeleton />}>
          <DataDisplay />
        </Suspense>
      </div>
      <div>Footer</div>
    </div>
  )
}

async function DataDisplay() {
  const data = await fetchData() // Only blocks this component
  return <div>{data.content}</div>
}
```

Sidebar, Header и Footer отображаются сразу. Только DataDisplay ждёт данных.

**Alternative (один промис для нескольких компонентов):**

```tsx
function Page() {
  // Start fetch immediately, but don't await
  const dataPromise = fetchData()
  
  return (
    <div>
      <div>Sidebar</div>
      <div>Header</div>
      <Suspense fallback={<Skeleton />}>
        <DataDisplay dataPromise={dataPromise} />
        <DataSummary dataPromise={dataPromise} />
      </Suspense>
      <div>Footer</div>
    </div>
  )
}

function DataDisplay({ dataPromise }: { dataPromise: Promise<Data> }) {
  const data = use(dataPromise) // Unwraps the promise
  return <div>{data.content}</div>
}

function DataSummary({ dataPromise }: { dataPromise: Promise<Data> }) {
  const data = use(dataPromise) // Reuses the same promise
  return <div>{data.summary}</div>
}
```

Оба компонента используют один промис и один запрос. Макет отображается сразу, а компоненты ждут общего результата.

**Когда этот приём не подходит**

- Данные определяют расположение элементов макета
- Контент первого экрана важен для SEO
- Короткие быстрые запросы, для которых расходы на Suspense не оправданы
- Требуется избежать сдвига макета при замене индикатора содержимым

**Компромисс:** более быстрая первая отрисовка может привести к сдвигу макета. Ориентируйтесь на требования интерфейса.
