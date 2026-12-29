# Рекомендации по работе с React

**Версия 1.0.1**  
Vercel Engineering  
Январь 2026
Адаптация на русский язык от bondarenko_o

> **Примечание.**  
> Руководство предназначено прежде всего для агентов и языковых моделей,  
> которые создают, поддерживают и перерабатывают код React и Next.js.  
> Разработчики также могут им пользоваться. Рекомендации помогают  
> последовательно применять правила при автоматизированной работе с кодом.

---

## Аннотация

Руководство по оптимизации производительности приложений React и Next.js для ИИ-агентов и языковых моделей. Более 40 правил разбиты на восемь категорий по степени влияния, от устранения последовательных задержек и уменьшения сборки до точечных оптимизаций. Каждое правило содержит объяснение, примеры ошибочного и рекомендуемого кода и конкретные показатели влияния, на которые можно ориентироваться при рефакторинге и генерации кода.

---

## Содержание

1. [Устранение последовательных задержек](#1-eliminating-waterfalls) — **CRITICAL**
   - 1.1 [Проверяйте простые условия перед асинхронными флагами](#11-check-cheap-conditions-before-async-flags)
   - 1.2 [Откладывайте await до использования результата](#12-defer-await-until-needed)
   - 1.3 [Параллельное выполнение с учётом зависимостей](#13-dependency-based-parallelization)
   - 1.4 [Устраняйте цепочки ожиданий в обработчиках API](#14-prevent-waterfall-chains-in-api-routes)
   - 1.5 [Используйте Promise.all() для независимых операций](#15-promiseall-for-independent-operations)
   - 1.6 [Выбирайте границы Suspense по содержимому](#16-strategic-suspense-boundaries)
2. [Оптимизация размера сборки](#2-bundle-size-optimization) — **CRITICAL**
   - 2.1 [Избегайте импорта через файлы массового реэкспорта](#21-avoid-barrel-file-imports)
   - 2.2 [Загружайте модули по условию](#22-conditional-module-loading)
   - 2.3 [Откладывайте загрузку второстепенных сторонних библиотек](#23-defer-non-critical-third-party-libraries)
   - 2.4 [Используйте динамический импорт тяжёлых компонентов](#24-dynamic-imports-for-heavy-components)
   - 2.5 [Используйте пути, доступные статическому анализу](#25-prefer-statically-analyzable-paths)
   - 2.6 [Предзагружайте ресурсы с учётом намерений пользователя](#26-preload-based-on-user-intent)
3. [Производительность сервера](#3-server-side-performance) — **HIGH**
   - 3.1 [Проверяйте права доступа в Server Actions так же, как в маршрутах API](#31-authenticate-server-actions-like-api-routes)
   - 3.2 [Избегайте повторной сериализации свойств RSC](#32-avoid-duplicate-serialization-in-rsc-props)
   - 3.3 [Изолируйте данные запроса от общего состояния модуля](#33-avoid-shared-module-state-for-request-data)
   - 3.4 [Используйте LRU-кеш между запросами](#34-cross-request-lru-caching)
   - 3.5 [Выносите загрузку статических ресурсов на уровень модуля](#35-hoist-static-io-to-module-level)
   - 3.6 [Минимизируйте сериализацию на границе RSC](#36-minimize-serialization-at-rsc-boundaries)
   - 3.7 [Загружайте данные параллельно с помощью композиции компонентов](#37-parallel-data-fetching-with-component-composition)
   - 3.8 [Распараллеливайте вложенные запросы данных](#38-parallel-nested-data-fetching)
   - 3.9 [Устраняйте повторные операции в пределах запроса с помощью React.cache()](#39-per-request-deduplication-with-reactcache)
   - 3.10 [Используйте after() для действий после отправки ответа](#310-use-after-for-non-blocking-operations)
4. [Загрузка данных на клиенте](#4-client-side-data-fetching) — **MEDIUM-HIGH**
   - 4.1 [Устраняйте повторные глобальные подписки](#41-deduplicate-global-event-listeners)
   - 4.2 [Используйте пассивные обработчики для плавной прокрутки](#42-use-passive-event-listeners-for-scrolling-performance)
   - 4.3 [Используйте SWR для дедупликации запросов](#43-use-swr-for-automatic-deduplication)
   - 4.4 [Версионируйте данные localStorage и храните только нужные поля](#44-version-and-minimize-localstorage-data)
5. [Оптимизация повторного рендеринга](#5-re-render-optimization) — **MEDIUM**
   - 5.1 [Вычисляйте производное состояние при рендеринге](#51-calculate-derived-state-during-rendering)
   - 5.2 [Читайте состояние в момент использования](#52-defer-state-reads-to-usage-point)
   - 5.3 [Оставляйте простые выражения с примитивным результатом вне useMemo](#53-do-not-wrap-a-simple-expression-with-a-primitive-result-type-in-usememo)
   - 5.4 [Объявляйте компоненты вне других компонентов](#54-dont-define-components-inside-components)
   - 5.5 [Вынесите непримитивное значение параметра по умолчанию в константу за пределами мемоизированного компонента](#55-extract-default-non-primitive-parameter-value-from-memoized-component-to-constant)
   - 5.6 [Выносите дорогие вычисления в мемоизированные компоненты](#56-extract-to-memoized-components)
   - 5.7 [Уточняйте зависимости эффектов](#57-narrow-effect-dependencies)
   - 5.8 [Размещайте логику взаимодействия в обработчиках событий](#58-put-interaction-logic-in-event-handlers)
   - 5.9 [Разделяйте независимые вычисления внутри хука](#59-split-combined-hook-computations)
   - 5.10 [Подписывайтесь на производное состояние](#510-subscribe-to-derived-state)
   - 5.11 [Используйте функциональную форму setState](#511-use-functional-setstate-updates)
   - 5.12 [Используйте ленивую инициализацию состояния](#512-use-lazy-state-initialization)
   - 5.13 [Используйте переходы для несрочных обновлений](#513-use-transitions-for-non-urgent-updates)
   - 5.14 [Используйте useDeferredValue для дорогого рендеринга производных данных](#514-use-usedeferredvalue-for-expensive-derived-renders)
   - 5.15 [Используйте useRef для временных значений](#515-use-useref-for-transient-values)
6. [Производительность отрисовки](#6-rendering-performance) — **MEDIUM**
   - 6.1 [Анимируйте обёртку SVG](#61-animate-svg-wrapper-instead-of-svg-element)
   - 6.2 [Используйте CSS content-visibility для длинных списков](#62-css-content-visibility-for-long-lists)
   - 6.3 [Выносите статические элементы JSX](#63-hoist-static-jsx-elements)
   - 6.4 [Оптимизируйте точность координат SVG](#64-optimize-svg-precision)
   - 6.5 [Предотвращайте расхождения при гидратации без мерцания](#65-prevent-hydration-mismatch-without-flickering)
   - 6.6 [Подавляйте предупреждения об ожидаемых расхождениях при гидратации](#66-suppress-expected-hydration-mismatches)
   - 6.7 [Используйте Activity для скрытия и показа](#67-use-activity-component-for-showhide)
   - 6.8 [Используйте defer или async в тегах script](#68-use-defer-or-async-on-script-tags)
   - 6.9 [Явно задавайте обе ветки условного рендера](#69-use-explicit-conditional-rendering)
   - 6.10 [Используйте подсказки React DOM для загрузки ресурсов](#610-use-react-dom-resource-hints)
   - 6.11 [Используйте useTransition для отслеживания загрузки](#611-use-usetransition-over-manual-loading-states)
7. [Производительность JavaScript](#7-javascript-performance) — **LOW-MEDIUM**
   - 7.1 [Избегайте повторных принудительных пересчётов макета](#71-avoid-layout-thrashing)
   - 7.2 [Стройте индекс для повторного поиска](#72-build-index-maps-for-repeated-lookups)
   - 7.3 [Кешируйте обращения к свойствам в циклах](#73-cache-property-access-in-loops)
   - 7.4 [Кешируйте результаты повторных вызовов](#74-cache-repeated-function-calls)
   - 7.5 [Кешируйте обращения к хранилищам](#75-cache-storage-api-calls)
   - 7.6 [Объединяйте проходы по массиву](#76-combine-multiple-array-iterations)
   - 7.7 [Переносите второстепенную работу в requestIdleCallback](#77-defer-non-critical-work-with-requestidlecallback)
   - 7.8 [Сначала сравнивайте длины массивов](#78-early-length-check-for-array-comparisons)
   - 7.9 [Завершайте функцию, когда результат известен](#79-early-return-from-functions)
   - 7.10 [Выносите создание RegExp из повторяющегося кода](#710-hoist-regexp-creation)
   - 7.11 [Объединяйте преобразование и фильтрацию в flatMap](#711-use-flatmap-to-map-and-filter-in-one-pass)
   - 7.12 [Ищите минимум и максимум за один проход](#712-use-loop-for-minmax-instead-of-sort)
   - 7.13 [Используйте Set и Map для поиска за O(1)](#713-use-setmap-for-o1-lookups)
   - 7.14 [Используйте toSorted() для сортировки без мутации](#714-use-tosorted-instead-of-sort-for-immutability)
8. [Дополнительные приёмы](#8-advanced-patterns) — **LOW**
   - 8.1 [Исключайте события эффектов из массивов зависимостей](#81-do-not-put-effect-events-in-dependency-arrays)
   - 8.2 [Инициализируйте приложение один раз за загрузку](#82-initialize-app-once-not-per-mount)
   - 8.3 [Храните обработчики событий в ref](#83-store-event-handlers-in-refs)
   - 8.4 [Используйте useEffectEvent для доступа к актуальному колбэку](#84-useeffectevent-for-stable-callback-refs)

---

<a id="1-eliminating-waterfalls"></a>

## 1. Устранение последовательных задержек

**Влияние: CRITICAL**

Цепочки ожиданий особенно сильно замедляют приложение. Каждый последовательный await добавляет полную сетевую задержку. Устранение таких цепочек даёт наибольший выигрыш.

<a id="11-check-cheap-conditions-before-async-flags"></a>

### 1.1 Проверяйте простые условия перед асинхронными флагами

**Влияние: HIGH (устраняет асинхронную работу при невыполненном синхронном условии)**

Если ветке нужны и `await` для флага или удалённого значения, и **быстрая синхронная** проверка (локальные props, метаданные запроса, уже загруженное состояние), выполните **сначала** быструю проверку. Иначе придётся ждать даже тогда, когда составное условие заведомо ложно.

Это частный случай правила [Откладывайте await до использования результата](./async-defer-await.md) для проверок вида `flag && cheapCondition`.

**Неверно:**

```typescript
const someFlag = await getFlag()

if (someFlag && someCondition) {
  // ...
}
```

**Верно:**

```typescript
if (someCondition) {
  const someFlag = await getFlag()
  if (someFlag) {
    // ...
  }
}
```

Если `getFlag` обращается к сети, сервису флагов, `React.cache` или БД, пропуск вызова при ложном `someCondition` экономит время при первом обращении.

Сохраните исходный порядок, если `someCondition` вычисляется долго, зависит от флага или важна последовательность побочных эффектов.

<a id="12-defer-await-until-needed"></a>

### 1.2 Откладывайте await до использования результата

**Влияние: HIGH (позволяет другим веткам выполняться без ожидания)**

Перемещайте `await` в ту ветку, которой нужен результат. Тогда остальные ветки смогут завершиться сразу.

**Неверно: ожидают обе ветки**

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

**Верно: ожидание только там, где нужен результат**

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

**Ещё один пример оптимизации с ранним выходом**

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

<a id="13-dependency-based-parallelization"></a>

### 1.3 Параллельное выполнение с учётом зависимостей

**Влияние: CRITICAL (ускорение в 2–10 раз)**

Для операций с частичными зависимостями используйте `better-all`: библиотека запускает каждую задачу, как только готовы её входные данные.

**Неверно: профиль без необходимости ждёт конфигурацию**

```typescript
const [user, config] = await Promise.all([
  fetchUser(),
  fetchConfig()
])
const profile = await fetchProfile(user.id)
```

**Верно: профиль и конфигурация загружаются параллельно**

```typescript
import { all } from 'better-all'

const { user, config, profile } = await all({
  async user() { return fetchUser() },
  async config() { return fetchConfig() },
  async profile() {
    return fetchProfile((await this.$.user).id)
  }
})
```

**Вариант без дополнительных библиотек**

```typescript
const userPromise = fetchUser()
const profilePromise = userPromise.then(user => fetchProfile(user.id))

const [user, config, profile] = await Promise.all([
  userPromise,
  fetchConfig(),
  profilePromise
])
```

Можно заранее создать все промисы и в конце дождаться их через `Promise.all()`.

Источник: [https://github.com/shuding/better-all](https://github.com/shuding/better-all)

<a id="14-prevent-waterfall-chains-in-api-routes"></a>

### 1.4 Устраняйте цепочки ожиданий в обработчиках API

**Влияние: CRITICAL (ускорение в 2–10 раз)**

В обработчиках API и Server Actions запускайте независимые операции сразу, даже если результат понадобится позже.

**Неверно: конфигурация ждёт авторизации, а данные ждут обе операции**

```typescript
export async function GET(request: Request) {
  const session = await auth()
  const config = await fetchConfig()
  const data = await fetchData(session.user.id)
  return Response.json({ data, config })
}
```

**Верно: авторизация и загрузка конфигурации начинаются сразу**

```typescript
export async function GET(request: Request) {
  const sessionPromise = auth()
  const configPromise = fetchConfig()
  const session = await sessionPromise
  const [config, data] = await Promise.all([
    configPromise,
    fetchData(session.user.id)
  ])
  return Response.json({ data, config })
}
```

Для более сложных связей используйте `better-all`, чтобы автоматически выполнять максимум операций параллельно (см. «Параллельное выполнение с учётом зависимостей»).

<a id="15-promiseall-for-independent-operations"></a>

### 1.5 Используйте Promise.all() для независимых операций

**Влияние: CRITICAL (ускорение в 2–10 раз)**

Если результаты асинхронных операций не зависят друг от друга, выполняйте их одновременно через `Promise.all()`.

**Неверно: последовательно, три цикла запроса и ответа**

```typescript
const user = await fetchUser()
const posts = await fetchPosts()
const comments = await fetchComments()
```

**Верно: параллельно, один цикл запроса и ответа**

```typescript
const [user, posts, comments] = await Promise.all([
  fetchUser(),
  fetchPosts(),
  fetchComments()
])
```

<a id="16-strategic-suspense-boundaries"></a>

### 1.6 Выбирайте границы Suspense по содержимому

**Влияние: HIGH (ускоряет первую отрисовку)**

Оберните часть интерфейса в Suspense, чтобы показать каркас страницы, пока асинхронный компонент загружает данные для своего JSX.

**Неверно: обёртка ждёт загрузки данных**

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

**Верно: обёртка появляется сразу, данные поступают по мере готовности**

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

**Другой вариант: один промис для нескольких компонентов**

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

---

<a id="2-bundle-size-optimization"></a>

## 2. Оптимизация размера сборки

**Влияние: CRITICAL**

Уменьшение начального пакета улучшает показатели Time to Interactive и Largest Contentful Paint.

<a id="21-avoid-barrel-file-imports"></a>

### 2.1 Избегайте импорта через файлы массового реэкспорта

**Влияние: CRITICAL (импорт занимает 200–800 мс и замедляет сборку)**

Импортируйте непосредственно из исходных файлов, чтобы не загружать тысячи ненужных модулей. Файл массового реэкспорта (barrel file) служит общей точкой входа и экспортирует другие модули, например `index.js` с `export * from './module'`.

В библиотеках значков и компонентов точка входа может содержать **до 10 000 реэкспортов**. Один только импорт многих React-пакетов занимает **200–800 мс**. Это замедляет разработку и холодный старт в продакшене.

**Ограничения tree shaking.** Сборщик не оптимизирует внешнюю библиотеку, исключённую из сборки. Если включить её для tree shaking, анализ всего графа модулей существенно замедлит сборку.

**Неверно: импортируется вся библиотека**

```tsx
import { Check, X, Menu } from 'lucide-react'
// Loads 1,583 modules, takes ~2.8s extra in dev
// Runtime cost: 200-800ms on every cold start

import { Button, TextField } from '@mui/material'
// Loads 2,225 modules, takes ~4.2s extra in dev
```

**Рекомендуемый вариант для Next.js 13.5 и новее**

```tsx
// Keep the standard imports - Next.js transforms them to direct imports
import { Check, X, Menu } from 'lucide-react'
// Full TypeScript support, no manual path wrangling
```

Так сохраняются проверка типов TypeScript и автодополнение редактора без затрат на массовый реэкспорт.

**Прямой импорт для проектов без Next.js**

```tsx
import Button from '@mui/material/Button'
import TextField from '@mui/material/TextField'
// Loads only what you use
```

> **Особенность TypeScript.** Некоторые библиотеки, в частности `lucide-react`, не поставляют `.d.ts` для вложенных путей импорта. Импорт из `lucide-react/dist/esm/icons/check` получает неявный тип `any` и вызывает ошибку при `strict` или `noImplicitAny`. По возможности используйте `optimizePackageImports` или проверьте наличие типов для вложенного пути.

В приведённых измерениях оптимизации ускорили запуск среды разработки на 15–70%, сборку на 28%, холодный старт на 40%, а также заметно ускорили HMR.

Примеры библиотек: `lucide-react`, `@mui/material`, `@mui/icons-material`, `@tabler/icons-react`, `react-icons`, `@headlessui/react`, `@radix-ui/react-*`, `lodash`, `ramda`, `date-fns`, `rxjs`, `react-use`.

Источник: [https://vercel.com/blog/how-we-optimized-package-imports-in-next-js](https://vercel.com/blog/how-we-optimized-package-imports-in-next-js)

<a id="22-conditional-module-loading"></a>

### 2.2 Загружайте модули по условию

**Влияние: HIGH (большие наборы данных загружаются по необходимости)**

Загружайте объёмные данные и модули при включении соответствующей функции.

**Пример: отложенная загрузка кадров анимации**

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

<a id="23-defer-non-critical-third-party-libraries"></a>

### 2.3 Откладывайте загрузку второстепенных сторонних библиотек

**Влияние: MEDIUM (загрузка после гидратации)**

Аналитика, журналы и мониторинг ошибок не нужны для первого взаимодействия с интерфейсом. Загружайте их после гидратации.

**Неверно: увеличивает начальную загрузку**

```tsx
import { Analytics } from '@vercel/analytics/react'

export default function RootLayout({ children }) {
  return (
    <html>
      <body>
        {children}
        <Analytics />
      </body>
    </html>
  )
}
```

**Верно: загрузка после гидратации**

```tsx
import dynamic from 'next/dynamic'

const Analytics = dynamic(
  () => import('@vercel/analytics/react').then(m => m.Analytics),
  { ssr: false }
)

export default function RootLayout({ children }) {
  return (
    <html>
      <body>
        {children}
        <Analytics />
      </body>
    </html>
  )
}
```

<a id="24-dynamic-imports-for-heavy-components"></a>

### 2.4 Используйте динамический импорт тяжёлых компонентов

**Влияние: CRITICAL (напрямую влияет на TTI и LCP)**

Используйте `next/dynamic` для отложенной загрузки крупных компонентов, которые не нужны при первом рендере.

**Неверно: Monaco добавляет около 300 КБ к основному блоку**

```tsx
import { MonacoEditor } from './monaco-editor'

function CodePanel({ code }: { code: string }) {
  return <MonacoEditor value={code} />
}
```

**Верно: Monaco загружается по требованию**

```tsx
import dynamic from 'next/dynamic'

const MonacoEditor = dynamic(
  () => import('./monaco-editor').then(m => m.MonacoEditor),
  { ssr: false }
)

function CodePanel({ code }: { code: string }) {
  return <MonacoEditor value={code} />
}
```

<a id="25-prefer-statically-analyzable-paths"></a>

### 2.5 Используйте пути, доступные статическому анализу

**Влияние: HIGH (предотвращает случайное включение лишних файлов в сборку и трассировку)**

Сборщик лучше определяет зависимости, когда пути импорта и файловой системы известны на этапе сборки. Сложные вычисления путей вынуждают его включать множество потенциальных файлов, выдавать предупреждения или расширять набор файлов при трассировке.

Используйте явные таблицы соответствий или строковые литералы. Это касается как выбора модулей через `import()`, так и чтения файлов серверным кодом или скриптами сборки.

Если анализ захватывает слишком много файлов, последствия ощутимы:

- Увеличивается размер серверных пакетов

- Сборка длится дольше

- Увеличивается время холодного старта

- Растёт потребление памяти

**Неверно: сборщик не может определить возможные импорты**

```ts
const PAGE_MODULES = {
  home: './pages/home',
  settings: './pages/settings',
} as const

const Page = await import(PAGE_MODULES[pageName])
```

**Верно: явная таблица разрешённых модулей**

```ts
const PAGE_MODULES = {
  home: () => import('./pages/home'),
  settings: () => import('./pages/settings'),
} as const

const Page = await PAGE_MODULES[pageName]()
```

**Неверно: даже перечисление из двух значений скрывает конечный путь от статического анализа**

```ts
const baseDir = path.join(process.cwd(), 'content/' + contentKind)
```

**Верно: укажите каждый конечный путь литералом в месте вызова**

```ts
const baseDir =
  kind === ContentKind.Blog
    ? path.join(process.cwd(), 'content/blog')
    : path.join(process.cwd(), 'content/docs')
```

В серверном коде Next.js это влияет и на трассировку выходных файлов. Выражение `path.join(process.cwd(), someVar)` может расширить набор включённых файлов: Next.js статически анализирует обращения к `import`, `require` и `fs`.

Источник: [https://nextjs.org/docs/app/api-reference/config/next-config-js/output](https://nextjs.org/docs/app/api-reference/config/next-config-js/output), [https://nextjs.org/learn/seo/dynamic-imports](https://nextjs.org/learn/seo/dynamic-imports), [https://vite.dev/guide/features.html](https://vite.dev/guide/features.html), [https://esbuild.github.io/api/](https://esbuild.github.io/api/), [https://www.npmjs.com/package/@rollup/plugin-dynamic-import-vars](https://www.npmjs.com/package/@rollup/plugin-dynamic-import-vars), [https://webpack.js.org/guides/dependency-management/](https://webpack.js.org/guides/dependency-management/)

<a id="26-preload-based-on-user-intent"></a>

### 2.6 Предзагружайте ресурсы с учётом намерений пользователя

**Влияние: MEDIUM (сокращает ощутимую задержку)**

Начинайте загрузку тяжёлых пакетов незадолго до использования, чтобы сократить ожидание пользователя.

**Пример: предзагрузка при наведении или получении фокуса**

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

**Пример: предзагрузка при включённом флаге функции**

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

---

<a id="3-server-side-performance"></a>

## 3. Производительность сервера

**Влияние: HIGH**

Оптимизация серверного рендеринга и загрузки данных устраняет цепочки ожиданий на сервере и сокращает время ответа.

<a id="31-authenticate-server-actions-like-api-routes"></a>

### 3.1 Проверяйте права доступа в Server Actions так же, как в маршрутах API

**Влияние: CRITICAL (предотвращает несанкционированное изменение данных)**

Server Actions (функции с `"use server"`) доступны как публичные эндпоинты. Проверяйте личность и права пользователя **внутри** каждого действия. Проверок на уровне middleware, макета или страницы недостаточно, поскольку действие можно вызвать напрямую.

Документация Next.js рекомендует применять к Server Actions те же меры безопасности, что и к публичным API, и проверять право пользователя на каждое изменение данных.

**Неверно: отсутствует проверка подлинности**

```typescript
'use server'

export async function deleteUser(userId: string) {
  // Anyone can call this! No auth check
  await db.user.delete({ where: { id: userId } })
  return { success: true }
}
```

**Верно: проверка подлинности внутри действия**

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

Источник: [https://nextjs.org/docs/app/guides/authentication](https://nextjs.org/docs/app/guides/authentication)

<a id="32-avoid-duplicate-serialization-in-rsc-props"></a>

### 3.2 Избегайте повторной сериализации свойств RSC

**Влияние: LOW (уменьшает объём передаваемых данных)**

При передаче данных из RSC клиенту сериализатор распознаёт дубликаты по ссылке на объект. Одну ссылку он сериализует один раз, а новую ссылку сериализует заново. Выполняйте преобразования (`.toSorted()`, `.filter()`, `.map()`) на клиенте.

**Неверно: массив дублируется**

```tsx
// RSC: sends 6 strings (2 arrays × 3 items)
<ClientList usernames={usernames} usernamesOrdered={usernames.toSorted()} />
```

**Верно: передаются три строки**

```tsx
// RSC: send once
<ClientList usernames={usernames} />

// Client: transform there
'use client'
const sorted = useMemo(() => [...usernames].sort(), [usernames])
```

**Дедупликация вложенных данных**

```tsx
// string[] - duplicates everything
usernames={['a','b']} sorted={usernames.toSorted()} // sends 4 strings

// object[] - duplicates array structure only
users={[{id:1},{id:2}]} sorted={users.toSorted()} // sends 2 arrays + 2 unique objects (not 4)
```

Дедупликация работает рекурсивно. Эффект зависит от типа данных.

- `string[]`, `number[]`, `boolean[]` дают **большой эффект**: дублируются и массив, и все примитивы

- `object[]` даёт **небольшой эффект**: дублируется массив, а вложенные объекты распознаются по ссылке

**Операции, нарушающие дедупликацию за счёт создания новых ссылок**

- Массивы: `.toSorted()`, `.filter()`, `.map()`, `.slice()`, `[...arr]`

- Объекты: `{...obj}`, `Object.assign()`, `structuredClone()`, `JSON.parse(JSON.stringify())`

**Другие примеры**

```tsx
// ❌ Bad
<C users={users} active={users.filter(u => u.active)} />
<C product={product} productName={product.name} />

// ✅ Good
<C users={users} />
<C product={product} />
// Do filtering/destructuring in client
```

**Исключение.** Передавайте производные данные, если преобразование дорого или клиенту не нужен оригинал.

<a id="33-avoid-shared-module-state-for-request-data"></a>

### 3.3 Изолируйте данные запроса от общего состояния модуля

**Влияние: HIGH (предотвращает ошибки параллельного выполнения и утечки данных между запросами)**

В React Server Components и клиентских компонентах с SSR не храните данные запроса в изменяемых переменных уровня модуля. Сервер может обрабатывать несколько рендеров одновременно в одном процессе. Если один рендер записывает данные в общее состояние, а другой их читает, возможны гонки и попадание данных одного пользователя в ответ другому.

Считайте память уровня модуля на сервере общей для всего процесса.

**Неверно: данные одного запроса попадают в другой при параллельном рендеринге**

```tsx
let currentUser: User | null = null

export default async function Page() {
  currentUser = await auth()
  return <Dashboard />
}

async function Dashboard() {
  return <div>{currentUser?.name}</div>
}
```

Если два запроса выполняются одновременно, запрос A может записать `currentUser`, а запрос B перезапишет его до завершения рендеринга `Dashboard` для запроса A.

**Верно: хранение данных запроса в его дереве рендеринга**

```tsx
export default async function Page() {
  const user = await auth()
  return <Dashboard user={user} />
}

function Dashboard({ user }: { user: User | null }) {
  return <div>{user?.name}</div>
}
```

Безопасные исключения

- Неизменяемые ресурсы или настройки, загруженные один раз на уровне модуля

- Общие кеши, специально рассчитанные на несколько запросов и использующие корректные ключи

- Единственные экземпляры объектов на весь процесс, если они не хранят изменяемые данные запроса или пользователя

О статических ресурсах и конфигурации см. [Выносите загрузку статических ресурсов на уровень модуля](./server-hoist-static-io.md).

<a id="34-cross-request-lru-caching"></a>

### 3.4 Используйте LRU-кеш между запросами

**Влияние: HIGH (сохраняет результаты между запросами)**

`React.cache()` действует в пределах одного запроса. Если последовательным запросам нужны одни и те же данные, например при нажатии сначала кнопки A, затем B, используйте LRU-кеш.

**Реализация**

```typescript
import { LRUCache } from 'lru-cache'

const cache = new LRUCache<string, any>({
  max: 1000,
  ttl: 5 * 60 * 1000  // 5 minutes
})

export async function getUser(id: string) {
  const cached = cache.get(id)
  if (cached) return cached

  const user = await db.user.findUnique({ where: { id } })
  cache.set(id, user)
  return user
}

// Request 1: DB query, result cached
// Request 2: cache hit, no DB query
```

Применяйте, когда последовательные действия пользователя в течение нескольких секунд вызывают разные эндпоинты, которым нужны одинаковые данные.

**В [Fluid Compute](https://vercel.com/docs/fluid-compute) от Vercel** несколько параллельных запросов могут использовать один экземпляр функции и общий LRU-кеш. Кеш сохраняется между запросами без внешнего хранилища вроде Redis.

**В классической serverless-среде** вызовы изолированы. Для общего кеша разных процессов рассмотрите Redis.

Источник: [https://github.com/isaacs/node-lru-cache](https://github.com/isaacs/node-lru-cache)

<a id="35-hoist-static-io-to-module-level"></a>

### 3.5 Выносите загрузку статических ресурсов на уровень модуля

**Влияние: HIGH (устраняет повторные обращения к файлам и сети при каждом запросе)**

При загрузке шрифтов, логотипов, изображений или конфигурации в обработчиках маршрутов либо серверных функциях выносите ввод-вывод на уровень модуля. Такой код выполняется один раз при первом импорте и устраняет повторное чтение файлов или сетевые запросы при каждом вызове.

**Неверно: файл шрифта читается при каждом запросе**

```typescript
// app/api/og/route.tsx
import { ImageResponse } from 'next/og'

export async function GET(request: Request) {
  // Runs on EVERY request - expensive!
  const fontData = await fetch(
    new URL('./fonts/Inter.ttf', import.meta.url)
  ).then(res => res.arrayBuffer())

  const logoData = await fetch(
    new URL('./images/logo.png', import.meta.url)
  ).then(res => res.arrayBuffer())

  return new ImageResponse(
    <div style={{ fontFamily: 'Inter' }}>
      <img src={logoData} />
      Hello World
    </div>,
    { fonts: [{ name: 'Inter', data: fontData }] }
  )
}
```

**Верно: однократная загрузка при инициализации модуля**

```typescript
// app/api/og/route.tsx
import { ImageResponse } from 'next/og'

// Module-level: runs ONCE when module is first imported
const fontData = fetch(
  new URL('./fonts/Inter.ttf', import.meta.url)
).then(res => res.arrayBuffer())

const logoData = fetch(
  new URL('./images/logo.png', import.meta.url)
).then(res => res.arrayBuffer())

export async function GET(request: Request) {
  // Await the already-started promises
  const [font, logo] = await Promise.all([fontData, logoData])

  return new ImageResponse(
    <div style={{ fontFamily: 'Inter' }}>
      <img src={logo} />
      Hello World
    </div>,
    { fonts: [{ name: 'Inter', data: font }] }
  )
}
```

**Верно: синхронные операции fs на уровне модуля**

```typescript
// app/api/og/route.tsx
import { ImageResponse } from 'next/og'
import { readFileSync } from 'fs'
import { join } from 'path'

// Synchronous read at module level - blocks only during module init
const fontData = readFileSync(
  join(process.cwd(), 'public/fonts/Inter.ttf')
)

const logoData = readFileSync(
  join(process.cwd(), 'public/images/logo.png')
)

export async function GET(request: Request) {
  return new ImageResponse(
    <div style={{ fontFamily: 'Inter' }}>
      <img src={logoData} />
      Hello World
    </div>,
    { fonts: [{ name: 'Inter', data: fontData }] }
  )
}
```

**Неверно: конфигурация читается при каждом вызове**

```typescript
import fs from 'node:fs/promises'

export async function processRequest(data: Data) {
  const config = JSON.parse(
    await fs.readFile('./config.json', 'utf-8')
  )
  const template = await fs.readFile('./template.html', 'utf-8')

  return render(template, data, config)
}
```

**Верно: конфигурация и шаблон вынесены на уровень модуля**

```typescript
import fs from 'node:fs/promises'

const configPromise = fs
  .readFile('./config.json', 'utf-8')
  .then(JSON.parse)
const templatePromise = fs.readFile('./template.html', 'utf-8')

export async function processRequest(data: Data) {
  const [config, template] = await Promise.all([
    configPromise,
    templatePromise,
  ])

  return render(template, data, config)
}
```

Когда применять этот приём

- Загрузка шрифтов для генерации изображений Open Graph

- Загрузка статических логотипов, иконок и водяных знаков

- Чтение конфигурации, которая не меняется во время работы

- Загрузка шаблонов писем и других статических шаблонов

- Любой статический ресурс, одинаковый для всех запросов

Когда приём не подходит

- Ресурс зависит от запроса или пользователя

- Файлы могут меняться во время работы (используйте кеш с TTL)

- Загруженные файлы занимают слишком много памяти

- Конфиденциальные данные не должны оставаться в памяти

В [Fluid Compute](https://vercel.com/docs/fluid-compute) от Vercel несколько параллельных запросов используют один экземпляр функции. Статические ресурсы остаются в памяти между запросами без дополнительных затрат на холодный запуск.

В классической serverless-среде код модуля выполняется при каждом холодном запуске. Последующие вызовы используют загруженные ресурсы до завершения работы экземпляра.

<a id="36-minimize-serialization-at-rsc-boundaries"></a>

### 3.6 Минимизируйте сериализацию на границе RSC

**Влияние: HIGH (уменьшает объём передаваемых данных)**

На границе серверных и клиентских компонентов React сериализует все свойства объектов в строки и включает их в HTML-ответ и последующие запросы RSC. Объём сериализованных данных напрямую влияет на вес страницы и время загрузки. Передавайте только поля, используемые клиентом.

**Неверно: сериализуются все 50 полей**

```tsx
async function Page() {
  const user = await fetchUser()  // 50 fields
  return <Profile user={user} />
}

'use client'
function Profile({ user }: { user: User }) {
  return <div>{user.name}</div>  // uses 1 field
}
```

**Верно: сериализуется только одно поле**

```tsx
async function Page() {
  const user = await fetchUser()
  return <Profile name={user.name} />
}

'use client'
function Profile({ name }: { name: string }) {
  return <div>{name}</div>
}
```

<a id="37-parallel-data-fetching-with-component-composition"></a>

### 3.7 Загружайте данные параллельно с помощью композиции компонентов

**Влияние: CRITICAL (устраняет последовательные ожидания на сервере)**

Внутри дерева React Server Components могут выполняться последовательно. Используйте композицию, чтобы запросы данных выполнялись параллельно.

**Неверно: Sidebar ожидает завершения запроса Page**

```tsx
export default async function Page() {
  const header = await fetchHeader()
  return (
    <div>
      <div>{header}</div>
      <Sidebar />
    </div>
  )
}

async function Sidebar() {
  const items = await fetchSidebarItems()
  return <nav>{items.map(renderItem)}</nav>
}
```

**Верно: оба запроса выполняются одновременно**

```tsx
async function Header() {
  const data = await fetchHeader()
  return <div>{data}</div>
}

async function Sidebar() {
  const items = await fetchSidebarItems()
  return <nav>{items.map(renderItem)}</nav>
}

export default function Page() {
  return (
    <div>
      <Header />
      <Sidebar />
    </div>
  )
}
```

**Вариант со свойством children**

```tsx
async function Header() {
  const data = await fetchHeader()
  return <div>{data}</div>
}

async function Sidebar() {
  const items = await fetchSidebarItems()
  return <nav>{items.map(renderItem)}</nav>
}

function Layout({ children }: { children: ReactNode }) {
  return (
    <div>
      <Header />
      {children}
    </div>
  )
}

export default function Page() {
  return (
    <Layout>
      <Sidebar />
    </Layout>
  )
}
```

<a id="38-parallel-nested-data-fetching"></a>

### 3.8 Распараллеливайте вложенные запросы данных

**Влияние: CRITICAL (устраняет последовательные ожидания на сервере)**

При параллельной загрузке вложенных данных связывайте зависимые запросы внутри промиса каждого элемента. Тогда один медленный элемент не задержит остальные.

**Неверно: один медленный элемент задерживает все вложенные запросы**

```tsx
const chats = await Promise.all(
  chatIds.map(id => getChat(id))
)

const chatAuthors = await Promise.all(
  chats.map(chat => getUser(chat.author))
)
```

Если один из ста вызовов `getChat(id)` выполняется медленно, загрузка авторов остальных 99 чатов задерживается, хотя данные для неё уже готовы.

**Верно: каждый элемент запускает собственный вложенный запрос**

```tsx
const chatAuthors = await Promise.all(
  chatIds.map(id => getChat(id).then(chat => getUser(chat.author)))
)
```

Каждый элемент независимо выполняет цепочку `getChat` → `getUser`. Медленный чат не задерживает загрузку авторов остальных чатов.

<a id="39-per-request-deduplication-with-reactcache"></a>

### 3.9 Устраняйте повторные операции в пределах запроса с помощью React.cache()

**Влияние: MEDIUM (устраняет дублирование в пределах запроса)**

Применяйте `React.cache()` для устранения повторных серверных операций. Наибольшую пользу это приносит при аутентификации и запросах к базе данных.

**Применение:**

```typescript
import { cache } from 'react'

export const getCurrentUser = cache(async () => {
  const session = await auth()
  if (!session?.user?.id) return null
  return await db.user.findUnique({
    where: { id: session.user.id }
  })
})
```

В пределах одного запроса несколько вызовов `getCurrentUser()` выполнят запрос к базе только один раз.

**Избегайте создания объекта непосредственно в аргументах**

`React.cache()` сравнивает аргументы поверхностно с помощью `Object.is`. Если при каждом вызове создавать объект заново, ссылка будет другой и результат из кеша использоваться не будет.

**Неверно: промах при каждом обращении к кешу**

```typescript
const getUser = cache(async (params: { uid: number }) => {
  return await db.user.findUnique({ where: { id: params.uid } })
})

// Each call creates new object, never hits cache
getUser({ uid: 1 })
getUser({ uid: 1 })  // Cache miss, runs query again
```

**Верно: попадание в кеш**

```typescript
const params = { uid: 1 }
getUser(params)  // Query runs
getUser(params)  // Cache hit (same reference)
```

Если нужен объект, передавайте одну и ту же ссылку.

**Особенность Next.js**

В Next.js API `fetch` дополнен мемоизацией запросов. Одинаковые URL и параметры позволяют объединить вызовы в пределах одного запроса, поэтому для них `React.cache()` не требуется. Для других асинхронных задач `React.cache()` по-прежнему нужен.

- Запросы к базе данных (Prisma, Drizzle и другие)

- Ресурсоёмкие вычисления

- Проверки подлинности

- Операции с файловой системой

- Другие асинхронные операции без fetch

Используйте `React.cache()`, чтобы устранять повторы этих операций в дереве компонентов.

Источник: [https://react.dev/reference/react/cache](https://react.dev/reference/react/cache)

<a id="310-use-after-for-non-blocking-operations"></a>

### 3.10 Используйте after() для действий после отправки ответа

**Влияние: MEDIUM (сокращает время ответа)**

В Next.js планируйте через `after()` действия, которые должны выполниться после отправки ответа. Запись журналов, аналитика и другие побочные действия тогда не задерживают ответ.

**Неверно: задерживает ответ**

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

**Верно: без блокировки**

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

Источник: [https://nextjs.org/docs/app/api-reference/functions/after](https://nextjs.org/docs/app/api-reference/functions/after)

---

<a id="4-client-side-data-fetching"></a>

## 4. Загрузка данных на клиенте

**Влияние: MEDIUM-HIGH**

Автоматическая дедупликация и эффективная загрузка данных сокращают число повторных сетевых запросов.

<a id="41-deduplicate-global-event-listeners"></a>

### 4.1 Устраняйте повторные глобальные подписки

**Влияние: LOW (один обработчик для N компонентов)**

Используйте `useSWRSubscription()`, чтобы экземпляры компонента совместно использовали глобальный обработчик события.

**Неверно: N экземпляров регистрируют N обработчиков**

```tsx
function useKeyboardShortcut(key: string, callback: () => void) {
  useEffect(() => {
    const handler = (e: KeyboardEvent) => {
      if (e.metaKey && e.key === key) {
        callback()
      }
    }
    window.addEventListener('keydown', handler)
    return () => window.removeEventListener('keydown', handler)
  }, [key, callback])
}
```

При нескольких вызовах хука `useKeyboardShortcut` каждый экземпляр регистрирует отдельный обработчик.

**Верно: один обработчик для N экземпляров**

```tsx
import useSWRSubscription from 'swr/subscription'

// Module-level Map to track callbacks per key
const keyCallbacks = new Map<string, Set<() => void>>()

function useKeyboardShortcut(key: string, callback: () => void) {
  // Register this callback in the Map
  useEffect(() => {
    if (!keyCallbacks.has(key)) {
      keyCallbacks.set(key, new Set())
    }
    keyCallbacks.get(key)!.add(callback)

    return () => {
      const set = keyCallbacks.get(key)
      if (set) {
        set.delete(callback)
        if (set.size === 0) {
          keyCallbacks.delete(key)
        }
      }
    }
  }, [key, callback])

  useSWRSubscription('global-keydown', () => {
    const handler = (e: KeyboardEvent) => {
      if (e.metaKey && keyCallbacks.has(e.key)) {
        keyCallbacks.get(e.key)!.forEach(cb => cb())
      }
    }
    window.addEventListener('keydown', handler)
    return () => window.removeEventListener('keydown', handler)
  })
}

function Profile() {
  // Multiple shortcuts will share the same listener
  useKeyboardShortcut('p', () => { /* ... */ }) 
  useKeyboardShortcut('k', () => { /* ... */ })
  // ...
}
```

<a id="42-use-passive-event-listeners-for-scrolling-performance"></a>

### 4.2 Используйте пассивные обработчики для плавной прокрутки

**Влияние: MEDIUM (устраняет задержку прокрутки из-за обработчиков)**

Передавайте `{ passive: true }` обработчикам касаний и колеса, чтобы прокрутка начиналась сразу. Обычно браузер ждёт окончания обработчика, чтобы узнать, вызовет ли тот `preventDefault()`.

**Неверно:**

```typescript
useEffect(() => {
  const handleTouch = (e: TouchEvent) => console.log(e.touches[0].clientX)
  const handleWheel = (e: WheelEvent) => console.log(e.deltaY)
  
  document.addEventListener('touchstart', handleTouch)
  document.addEventListener('wheel', handleWheel)
  
  return () => {
    document.removeEventListener('touchstart', handleTouch)
    document.removeEventListener('wheel', handleWheel)
  }
}, [])
```

**Верно:**

```typescript
useEffect(() => {
  const handleTouch = (e: TouchEvent) => console.log(e.touches[0].clientX)
  const handleWheel = (e: WheelEvent) => console.log(e.deltaY)
  
  document.addEventListener('touchstart', handleTouch, { passive: true })
  document.addEventListener('wheel', handleWheel, { passive: true })
  
  return () => {
    document.removeEventListener('touchstart', handleTouch)
    document.removeEventListener('wheel', handleWheel)
  }
}, [])
```

**Пассивный режим подходит** для аналитики, журналирования и обработчиков без вызова `preventDefault()`.

**Активный обработчик нужен** для собственных жестов, масштабирования или другой логики, вызывающей `preventDefault()`.

<a id="43-use-swr-for-automatic-deduplication"></a>

### 4.3 Используйте SWR для дедупликации запросов

**Влияние: MEDIUM-HIGH (автоматическое устранение повторов)**

SWR объединяет одинаковые запросы, кеширует ответы и проверяет их актуальность для разных экземпляров компонента.

**Неверно: каждый экземпляр делает свой запрос**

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

**Верно: несколько экземпляров используют один запрос**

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

Источник: [https://swr.vercel.app](https://swr.vercel.app)

<a id="44-version-and-minimize-localstorage-data"></a>

### 4.4 Версионируйте данные localStorage и храните только нужные поля

**Влияние: MEDIUM (предотвращает конфликты схем и экономит место)**

Добавьте версию в префикс ключа и сохраняйте только необходимые поля. Так можно избежать конфликтов схем и случайной записи конфиденциальных данных.

**Неверно:**

```typescript
// No version, stores everything, no error handling
localStorage.setItem('userConfig', JSON.stringify(fullUserObject))
const data = localStorage.getItem('userConfig')
```

**Верно:**

```typescript
const VERSION = 'v2'

function saveConfig(config: { theme: string; language: string }) {
  try {
    localStorage.setItem(`userConfig:${VERSION}`, JSON.stringify(config))
  } catch {
    // Throws in incognito/private browsing, quota exceeded, or disabled
  }
}

function loadConfig() {
  try {
    const data = localStorage.getItem(`userConfig:${VERSION}`)
    return data ? JSON.parse(data) : null
  } catch {
    return null
  }
}

// Migration from v1 to v2
function migrate() {
  try {
    const v1 = localStorage.getItem('userConfig:v1')
    if (v1) {
      const old = JSON.parse(v1)
      saveConfig({ theme: old.darkMode ? 'dark' : 'light', language: old.lang })
      localStorage.removeItem('userConfig:v1')
    }
  } catch {}
}
```

**Сохраняйте только нужные поля ответа сервера**

```typescript
// User object has 20+ fields, only store what UI needs
function cachePrefs(user: FullUser) {
  try {
    localStorage.setItem('prefs:v1', JSON.stringify({
      theme: user.preferences.theme,
      notifications: user.preferences.notifications
    }))
  } catch {}
}
```

**Обрабатывайте исключения через try-catch.** `getItem()` и `setItem()` могут выбрасывать исключения в приватном режиме Safari или Firefox, при исчерпании квоты или отключённом хранилище.

**Результат:** версии упрощают изменение схемы, а выбор полей сокращает объём данных и защищает от случайной записи токенов, персональных данных и внутренних флагов.

---

<a id="5-re-render-optimization"></a>

## 5. Оптимизация повторного рендеринга

**Влияние: MEDIUM**

Сокращение лишних рендеров уменьшает объём вычислений и улучшает отзывчивость интерфейса.

<a id="51-calculate-derived-state-during-rendering"></a>

### 5.1 Вычисляйте производное состояние при рендеринге

**Влияние: MEDIUM (устраняет лишние рендеры и расхождения состояния)**

Если значение вычисляется из текущих свойств или состояния, вычисляйте его при рендеринге. Хранение копии в состоянии и её обновление через эффект приводят к лишним рендерам и рассинхронизации. Для обработки изменений свойств используйте производные значения или сброс по ключу.

**Неверно: избыточные состояние и эффект**

```tsx
function Form() {
  const [firstName, setFirstName] = useState('First')
  const [lastName, setLastName] = useState('Last')
  const [fullName, setFullName] = useState('')

  useEffect(() => {
    setFullName(firstName + ' ' + lastName)
  }, [firstName, lastName])

  return <p>{fullName}</p>
}
```

**Верно: вычисление при рендеринге**

```tsx
function Form() {
  const [firstName, setFirstName] = useState('First')
  const [lastName, setLastName] = useState('Last')
  const fullName = firstName + ' ' + lastName

  return <p>{fullName}</p>
}
```

Источник: [https://react.dev/learn/you-might-not-need-an-effect](https://react.dev/learn/you-might-not-need-an-effect)

<a id="52-defer-state-reads-to-usage-point"></a>

### 5.2 Читайте состояние в момент использования

**Влияние: MEDIUM (устраняет лишние подписки)**

Если динамическое состояние (searchParams, localStorage) читается только в обработчиках, подписка на его изменения не нужна.

**Неверно: подписка на все изменения searchParams**

```tsx
function ShareButton({ chatId }: { chatId: string }) {
  const searchParams = useSearchParams()

  const handleShare = () => {
    const ref = searchParams.get('ref')
    shareChat(chatId, { ref })
  }

  return <button onClick={handleShare}>Share</button>
}
```

**Верно: чтение по требованию без подписки**

```tsx
function ShareButton({ chatId }: { chatId: string }) {
  const handleShare = () => {
    const params = new URLSearchParams(window.location.search)
    const ref = params.get('ref')
    shareChat(chatId, { ref })
  }

  return <button onClick={handleShare}>Share</button>
}
```

<a id="53-do-not-wrap-a-simple-expression-with-a-primitive-result-type-in-usememo"></a>

### 5.3 Оставляйте простые выражения с примитивным результатом вне useMemo

**Влияние: LOW-MEDIUM (предотвращает лишние вычисления при каждом рендере)**

Если выражение состоит из нескольких логических или арифметических операций и возвращает логическое значение, число или строку, не оборачивайте его в `useMemo`.

Вызов `useMemo` и сравнение зависимостей могут стоить дороже самого вычисления.

**Неверно:**

```tsx
function Header({ user, notifications }: Props) {
  const isLoading = useMemo(() => {
    return user.isLoading || notifications.isLoading
  }, [user.isLoading, notifications.isLoading])

  if (isLoading) return <Skeleton />
  // return some markup
}
```

**Верно:**

```tsx
function Header({ user, notifications }: Props) {
  const isLoading = user.isLoading || notifications.isLoading

  if (isLoading) return <Skeleton />
  // return some markup
}
```

<a id="54-dont-define-components-inside-components"></a>

### 5.4 Объявляйте компоненты вне других компонентов

**Влияние: HIGH (предотвращает повторное монтирование при каждом рендере)**

Если объявить компонент внутри другого компонента, при каждом рендере создаётся новый тип. React заново монтирует компонент, удаляя прежнее состояние и DOM.

Часто так пытаются получить доступ к переменным родителя. Передавайте их дочернему компоненту через свойства.

**Неверно: повторное монтирование при каждом рендере**

```tsx
function UserProfile({ user, theme }) {
  // Defined inside to access `theme` - BAD
  const Avatar = () => (
    <img
      src={user.avatarUrl}
      className={theme === 'dark' ? 'avatar-dark' : 'avatar-light'}
    />
  )

  // Defined inside to access `user` - BAD
  const Stats = () => (
    <div>
      <span>{user.followers} followers</span>
      <span>{user.posts} posts</span>
    </div>
  )

  return (
    <div>
      <Avatar />
      <Stats />
    </div>
  )
}
```

При каждом рендере `UserProfile` функции `Avatar` и `Stats` задают новые типы компонентов. React размонтирует прежние экземпляры и создаёт новые, теряя внутреннее состояние, повторно запуская эффекты и пересоздавая узлы DOM.

**Верно: передача через свойства**

```tsx
function Avatar({ src, theme }: { src: string; theme: string }) {
  return (
    <img
      src={src}
      className={theme === 'dark' ? 'avatar-dark' : 'avatar-light'}
    />
  )
}

function Stats({ followers, posts }: { followers: number; posts: number }) {
  return (
    <div>
      <span>{followers} followers</span>
      <span>{posts} posts</span>
    </div>
  )
}

function UserProfile({ user, theme }) {
  return (
    <div>
      <Avatar src={user.avatarUrl} theme={theme} />
      <Stats followers={user.followers} posts={user.posts} />
    </div>
  )
}
```

**Признаки ошибки**

- Поле ввода теряет фокус при каждом нажатии клавиши

- Анимация неожиданно начинается сначала

- Очистка и запуск `useEffect` повторяются при каждом рендере родителя

- Внутри компонента сбрасывается положение прокрутки

<a id="55-extract-default-non-primitive-parameter-value-from-memoized-component-to-constant"></a>

### 5.5 Вынесите непримитивное значение параметра по умолчанию в константу за пределами мемоизированного компонента

**Влияние: MEDIUM (постоянное значение по умолчанию восстанавливает мемоизацию)**

Если у мемоизированного компонента необязательный параметр по умолчанию получает массив, функцию или объект, вызов без этого параметра нарушает мемоизацию. При каждом рендере создаётся новый экземпляр, который не проходит проверку строгого равенства в `memo()`.

Чтобы сохранить мемоизацию, вынесите значение по умолчанию в константу.

**Неверно: значение `onClick` меняется при каждом рендере**

```tsx
const UserAvatar = memo(function UserAvatar({ onClick = () => {} }: { onClick?: () => void }) {
  // ...
})

// Used without optional onClick
<UserAvatar />
```

**Верно: стабильное значение по умолчанию**

```tsx
const NOOP = () => {};

const UserAvatar = memo(function UserAvatar({ onClick = NOOP }: { onClick?: () => void }) {
  // ...
})

// Used without optional onClick
<UserAvatar />
```

<a id="56-extract-to-memoized-components"></a>

### 5.6 Выносите дорогие вычисления в мемоизированные компоненты

**Влияние: MEDIUM (позволяет завершить рендер до начала вычислений)**

Вынесите дорогостоящую работу в мемоизированный компонент, чтобы родитель мог завершить рендер до вычислений.

**Неверно: аватар вычисляется даже во время загрузки**

```tsx
function Profile({ user, loading }: Props) {
  const avatar = useMemo(() => {
    const id = computeAvatarId(user)
    return <Avatar id={id} />
  }, [user])

  if (loading) return <Skeleton />
  return <div>{avatar}</div>
}
```

**Верно: вычисление пропускается во время загрузки**

```tsx
const UserAvatar = memo(function UserAvatar({ user }: { user: User }) {
  const id = useMemo(() => computeAvatarId(user), [user])
  return <Avatar id={id} />
})

function Profile({ user, loading }: Props) {
  if (loading) return <Skeleton />
  return (
    <div>
      <UserAvatar user={user} />
    </div>
  )
}
```

**Примечание.** Если включён [React Compiler](https://react.dev/learn/react-compiler), он автоматически оптимизирует повторные рендеры. Ручная мемоизация через `memo()` и `useMemo()` не требуется.

<a id="57-narrow-effect-dependencies"></a>

### 5.7 Уточняйте зависимости эффектов

**Влияние: LOW (сокращает число повторных запусков эффекта)**

Указывайте примитивные значения вместо объектов в зависимостях эффекта.

**Неверно: повторный запуск при изменении любого поля пользователя**

```tsx
useEffect(() => {
  console.log(user.id)
}, [user])
```

**Верно: повторный запуск только при изменении id**

```tsx
useEffect(() => {
  console.log(user.id)
}, [user.id])
```

**Вычисляйте производное состояние вне эффекта**

```tsx
// Incorrect: runs on width=767, 766, 765...
useEffect(() => {
  if (width < 768) {
    enableMobileMode()
  }
}, [width])

// Correct: runs only on boolean transition
const isMobile = width < 768
useEffect(() => {
  if (isMobile) {
    enableMobileMode()
  }
}, [isMobile])
```

<a id="58-put-interaction-logic-in-event-handlers"></a>

### 5.8 Размещайте логику взаимодействия в обработчиках событий

**Влияние: MEDIUM (предотвращает лишние запуски эффектов и повторение побочных действий)**

Если побочное действие вызвано отправкой формы, щелчком или перетаскиванием, выполняйте его в обработчике этого события. Связка состояния с эффектом может запустить действие повторно при посторонних изменениях.

**Неверно: событие представлено состоянием и эффектом**

```tsx
function Form() {
  const [submitted, setSubmitted] = useState(false)
  const theme = useContext(ThemeContext)

  useEffect(() => {
    if (submitted) {
      post('/api/register')
      showToast('Registered', theme)
    }
  }, [submitted, theme])

  return <button onClick={() => setSubmitted(true)}>Submit</button>
}
```

**Верно: действие в обработчике**

```tsx
function Form() {
  const theme = useContext(ThemeContext)

  function handleSubmit() {
    post('/api/register')
    showToast('Registered', theme)
  }

  return <button onClick={handleSubmit}>Submit</button>
}
```

Источник: [https://react.dev/learn/removing-effect-dependencies#should-this-code-move-to-an-event-handler](https://react.dev/learn/removing-effect-dependencies#should-this-code-move-to-an-event-handler)

<a id="59-split-combined-hook-computations"></a>

### 5.9 Разделяйте независимые вычисления внутри хука

**Влияние: MEDIUM (исключает повторное выполнение независимых шагов)**

Если хук решает несколько независимых задач с разными зависимостями, разделите их на отдельные хуки. Иначе изменение любой зависимости повторно запустит все задачи.

**Неверно: изменение `sortOrder` повторно запускает фильтрацию**

```tsx
const sortedProducts = useMemo(() => {
  const filtered = products.filter((p) => p.category === category)
  const sorted = filtered.toSorted((a, b) =>
    sortOrder === "asc" ? a.price - b.price : b.price - a.price
  )
  return sorted
}, [products, category, sortOrder])
```

**Верно: фильтрация повторяется только при изменении товаров или категории**

```tsx
const filteredProducts = useMemo(
  () => products.filter((p) => p.category === category),
  [products, category]
)

const sortedProducts = useMemo(
  () =>
    filteredProducts.toSorted((a, b) =>
      sortOrder === "asc" ? a.price - b.price : b.price - a.price
    ),
  [filteredProducts, sortOrder]
)
```

Приём применим и к `useEffect`, объединяющему независимые побочные действия.

**Неверно: изменение любой зависимости запускает оба эффекта**

```tsx
useEffect(() => {
  analytics.trackPageView(pathname)
  document.title = `${pageTitle} | My App`
}, [pathname, pageTitle])
```

**Верно: эффекты запускаются независимо**

```tsx
useEffect(() => {
  analytics.trackPageView(pathname)
}, [pathname])

useEffect(() => {
  document.title = `${pageTitle} | My App`
}, [pageTitle])
```

**Примечание.** [React Compiler](https://react.dev/learn/react-compiler) автоматически оптимизирует отслеживание зависимостей и может обработать часть таких случаев.

<a id="510-subscribe-to-derived-state"></a>

### 5.10 Подписывайтесь на производное состояние

**Влияние: MEDIUM (снижает частоту рендеринга)**

Подпишитесь на производное логическое значение вместо непрерывно меняющейся величины, чтобы уменьшить число повторных рендеров.

**Неверно: рендер при изменении на каждый пиксель**

```tsx
function Sidebar() {
  const width = useWindowWidth()  // updates continuously
  const isMobile = width < 768
  return <nav className={isMobile ? 'mobile' : 'desktop'} />
}
```

**Верно: рендер только при изменении логического значения**

```tsx
function Sidebar() {
  const isMobile = useMediaQuery('(max-width: 767px)')
  return <nav className={isMobile ? 'mobile' : 'desktop'} />
}
```

<a id="511-use-functional-setstate-updates"></a>

### 5.11 Используйте функциональную форму setState

**Влияние: MEDIUM (предотвращает устаревание замыканий и лишнее пересоздание обработчиков)**

Если новое состояние зависит от текущего, передавайте в setState функцию обновления. Она получает актуальное состояние, избавляет от лишних зависимостей и позволяет сохранить стабильную ссылку на обработчик.

**Неверно: состояние требуется в списке зависимостей**

```tsx
function TodoList() {
  const [items, setItems] = useState(initialItems)
  
  // Callback must depend on items, recreated on every items change
  const addItems = useCallback((newItems: Item[]) => {
    setItems([...items, ...newItems])
  }, [items])  // ❌ items dependency causes recreations
  
  // Risk of stale closure if dependency is forgotten
  const removeItem = useCallback((id: string) => {
    setItems(items.filter(item => item.id !== id))
  }, [])  // ❌ Missing items dependency - will use stale items!
  
  return <ItemsEditor items={items} onAdd={addItems} onRemove={removeItem} />
}
```

Первый обработчик создаётся заново при каждом изменении `items`, что может вызвать лишний рендер дочерних компонентов. Во втором замыкании остаётся начальное значение `items`.

**Верно: стабильные обработчики с актуальным состоянием**

```tsx
function TodoList() {
  const [items, setItems] = useState(initialItems)
  
  // Stable callback, never recreated
  const addItems = useCallback((newItems: Item[]) => {
    setItems(curr => [...curr, ...newItems])
  }, [])  // ✅ No dependencies needed
  
  // Always uses latest state, no stale closure risk
  const removeItem = useCallback((id: string) => {
    setItems(curr => curr.filter(item => item.id !== id))
  }, [])  // ✅ Safe and stable
  
  return <ItemsEditor items={items} onAdd={addItems} onRemove={removeItem} />
}
```

**Преимущества:**

1. **Стабильные ссылки.** При изменении состояния обработчики сохраняются.

2. **Актуальное замыкание.** Функция получает последнее значение состояния.

3. **Меньше зависимостей.** Массивы зависимостей проще, риск утечек памяти ниже.

4. **Предотвращение ошибок.** Устраняется распространённая причина ошибок, связанных с замыканиями в React.

**Когда использовать функциональную форму**

- В любом вызове setState, который зависит от текущего значения

- Внутри useCallback или useMemo, если требуется состояние

- В обработчиках событий, работающих с состоянием

- В асинхронных операциях, обновляющих состояние

**Когда подходит прямая запись**

- Присваивается фиксированное значение, например `setCount(0)`

- Значение определяется только свойствами или аргументами, например `setName(newName)`

- Новое значение независимо от предыдущего

**Примечание.** [React Compiler](https://react.dev/learn/react-compiler) может автоматически оптимизировать некоторые случаи. Функциональная форма по-прежнему рекомендуется для корректной работы и защиты от устаревших замыканий.

<a id="512-use-lazy-state-initialization"></a>

### 5.12 Используйте ленивую инициализацию состояния

**Влияние: MEDIUM (предотвращает лишние вычисления при каждом рендере)**

Передавайте в `useState` функцию, если начальное значение дорого вычислять. Иначе выражение вычисляется при каждом рендере, хотя его результат нужен только один раз.

**Неверно: вычисляется при каждом рендере**

```tsx
function FilteredList({ items }: { items: Item[] }) {
  // buildSearchIndex() runs on EVERY render, even after initialization
  const [searchIndex, setSearchIndex] = useState(buildSearchIndex(items))
  const [query, setQuery] = useState('')
  
  // When query changes, buildSearchIndex runs again unnecessarily
  return <SearchResults index={searchIndex} query={query} />
}

function UserProfile() {
  // JSON.parse runs on every render
  const [settings, setSettings] = useState(
    JSON.parse(localStorage.getItem('settings') || '{}')
  )
  
  return <SettingsForm settings={settings} onChange={setSettings} />
}
```

**Верно: вычисляется только один раз**

```tsx
function FilteredList({ items }: { items: Item[] }) {
  // buildSearchIndex() runs ONLY on initial render
  const [searchIndex, setSearchIndex] = useState(() => buildSearchIndex(items))
  const [query, setQuery] = useState('')
  
  return <SearchResults index={searchIndex} query={query} />
}

function UserProfile() {
  // JSON.parse runs only on initial render
  const [settings, setSettings] = useState(() => {
    const stored = localStorage.getItem('settings')
    return stored ? JSON.parse(stored) : {}
  })
  
  return <SettingsForm settings={settings} onChange={setSettings} />
}
```

Ленивая инициализация подходит для чтения localStorage/sessionStorage или DOM, построения индексов и ассоциативных массивов, а также для ресурсоёмких преобразований.

Для примитивов (`useState(0)`), прямых ссылок (`useState(props.value)`) и простых литералов (`useState({})`) функция не требуется.

<a id="513-use-transitions-for-non-urgent-updates"></a>

### 5.13 Используйте переходы для несрочных обновлений

**Влияние: MEDIUM (сохраняет отзывчивость интерфейса)**

Помечайте частые несрочные обновления состояния как переходы, чтобы интерфейс оставался отзывчивым.

**Неверно: интерфейс блокируется при каждом событии прокрутки**

```tsx
function ScrollTracker() {
  const [scrollY, setScrollY] = useState(0)
  useEffect(() => {
    const handler = () => setScrollY(window.scrollY)
    window.addEventListener('scroll', handler, { passive: true })
    return () => window.removeEventListener('scroll', handler)
  }, [])
}
```

**Верно: обновления без блокировки**

```tsx
import { startTransition } from 'react'

function ScrollTracker() {
  const [scrollY, setScrollY] = useState(0)
  useEffect(() => {
    const handler = () => {
      startTransition(() => setScrollY(window.scrollY))
    }
    window.addEventListener('scroll', handler, { passive: true })
    return () => window.removeEventListener('scroll', handler)
  }, [])
}
```

<a id="514-use-usedeferredvalue-for-expensive-derived-renders"></a>

### 5.14 Используйте useDeferredValue для дорогого рендеринга производных данных

**Влияние: MEDIUM (сохраняет отзывчивость ввода во время ресурсоёмкого вычисления)**

Если ввод пользователя запускает тяжёлое вычисление или рендеринг, используйте `useDeferredValue`. Отложенное значение обновляется с задержкой. React сначала обрабатывает ввод и отображает дорогой результат, когда освобождаются ресурсы.

**Неверно: ввод запаздывает во время фильтрации**

```tsx
function Search({ items }: { items: Item[] }) {
  const [query, setQuery] = useState('')
  const filtered = items.filter(item => fuzzyMatch(item, query))

  return (
    <>
      <input value={query} onChange={e => setQuery(e.target.value)} />
      <ResultsList results={filtered} />
    </>
  )
}
```

**Верно: ввод обрабатывается сразу, результаты появляются по готовности**

```tsx
function Search({ items }: { items: Item[] }) {
  const [query, setQuery] = useState('')
  const deferredQuery = useDeferredValue(query)
  const filtered = useMemo(
    () => items.filter(item => fuzzyMatch(item, deferredQuery)),
    [items, deferredQuery]
  )
  const isStale = query !== deferredQuery

  return (
    <>
      <input value={query} onChange={e => setQuery(e.target.value)} />
      <div style={{ opacity: isStale ? 0.7 : 1 }}>
        <ResultsList results={filtered} />
      </div>
    </>
  )
}
```

**Когда применять**

- Фильтрация и поиск в больших списках

- Ресурсоёмкие диаграммы и графики, которые реагируют на ввод

- Производные данные, которые заметно задерживают рендеринг

**Примечание.** Оберните вычисление в `useMemo` и включите отложенное значение в зависимости. Иначе вычисление будет выполняться при каждом рендере.

Источник: [https://react.dev/reference/react/useDeferredValue](https://react.dev/reference/react/useDeferredValue)

<a id="515-use-useref-for-transient-values"></a>

### 5.15 Используйте useRef для временных значений

**Влияние: MEDIUM (устраняет лишние рендеры при частых обновлениях)**

Если значение часто меняется и его обновления не должны вызывать рендер, храните его в `useRef`. Это подходит для координат мыши, интервалов и временных флагов. Используйте `useState` для данных интерфейса, а ссылки для временных значений, связанных с DOM. Обновление ссылки не запускает рендер.

**Неверно: рендер при каждом обновлении**

```tsx
function Tracker() {
  const [lastX, setLastX] = useState(0)

  useEffect(() => {
    const onMove = (e: MouseEvent) => setLastX(e.clientX)
    window.addEventListener('mousemove', onMove)
    return () => window.removeEventListener('mousemove', onMove)
  }, [])

  return (
    <div
      style={{
        position: 'fixed',
        top: 0,
        left: lastX,
        width: 8,
        height: 8,
        background: 'black',
      }}
    />
  )
}
```

**Верно: отслеживание без повторного рендера**

```tsx
function Tracker() {
  const lastXRef = useRef(0)
  const dotRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const onMove = (e: MouseEvent) => {
      lastXRef.current = e.clientX
      const node = dotRef.current
      if (node) {
        node.style.transform = `translateX(${e.clientX}px)`
      }
    }
    window.addEventListener('mousemove', onMove)
    return () => window.removeEventListener('mousemove', onMove)
  }, [])

  return (
    <div
      ref={dotRef}
      style={{
        position: 'fixed',
        top: 0,
        left: 0,
        width: 8,
        height: 8,
        background: 'black',
        transform: 'translateX(0px)',
      }}
    />
  )
}
```

---

<a id="6-rendering-performance"></a>

## 6. Производительность отрисовки

**Влияние: MEDIUM**

Оптимизация отрисовки уменьшает объём работы браузера.

<a id="61-animate-svg-wrapper-instead-of-svg-element"></a>

### 6.1 Анимируйте обёртку SVG

**Влияние: LOW (включает аппаратное ускорение)**

Многие браузеры не ускоряют CSS3-анимации самих SVG-элементов. Оберните SVG в `<div>` и анимируйте обёртку.

**Неверно: анимация самого SVG без аппаратного ускорения**

```tsx
function LoadingSpinner() {
  return (
    <svg 
      className="animate-spin"
      width="24" 
      height="24" 
      viewBox="0 0 24 24"
    >
      <circle cx="12" cy="12" r="10" stroke="currentColor" />
    </svg>
  )
}
```

**Верно: анимация обёртки div с аппаратным ускорением**

```tsx
function LoadingSpinner() {
  return (
    <div className="animate-spin">
      <svg 
        width="24" 
        height="24" 
        viewBox="0 0 24 24"
      >
        <circle cx="12" cy="12" r="10" stroke="currentColor" />
      </svg>
    </div>
  )
}
```

Приём применим к CSS-преобразованиям и переходам (`transform`, `opacity`, `translate`, `scale`, `rotate`). Обёртка даёт браузеру возможность задействовать GPU для плавной анимации.

<a id="62-css-content-visibility-for-long-lists"></a>

### 6.2 Используйте CSS content-visibility для длинных списков

**Влияние: HIGH (ускоряет начальную отрисовку)**

Задайте `content-visibility: auto`, чтобы отложить отрисовку элементов вне экрана.

**CSS:**

```css
.message-item {
  content-visibility: auto;
  contain-intrinsic-size: 0 80px;
}
```

**Пример:**

```tsx
function MessageList({ messages }: { messages: Message[] }) {
  return (
    <div className="overflow-y-auto h-screen">
      {messages.map(msg => (
        <div key={msg.id} className="message-item">
          <Avatar user={msg.author} />
          <div>{msg.content}</div>
        </div>
      ))}
    </div>
  )
}
```

Для списка из 1000 сообщений браузер пропускает расчёт макета и отрисовку примерно 990 невидимых элементов. В примере начальная отрисовка ускоряется в 10 раз.

<a id="63-hoist-static-jsx-elements"></a>

### 6.3 Выносите статические элементы JSX

**Влияние: LOW (предотвращает повторное создание)**

Вынесите статический JSX за пределы компонента, чтобы использовать один экземпляр элемента.

**Неверно: элемент создаётся заново при каждом рендере**

```tsx
function LoadingSkeleton() {
  return <div className="animate-pulse h-20 bg-gray-200" />
}

function Container() {
  return (
    <div>
      {loading && <LoadingSkeleton />}
    </div>
  )
}
```

**Верно: повторно используется тот же элемент**

```tsx
const loadingSkeleton = (
  <div className="animate-pulse h-20 bg-gray-200" />
)

function Container() {
  return (
    <div>
      {loading && loadingSkeleton}
    </div>
  )
}
```

Это особенно удобно для крупных статических узлов SVG, создание которых при каждом рендере может быть дорогим.

**Примечание.** Если включён [React Compiler](https://react.dev/learn/react-compiler), компилятор сам выносит статические элементы JSX и оптимизирует повторные рендеры компонентов. Вручную выносить элементы не требуется.

<a id="64-optimize-svg-precision"></a>

### 6.4 Оптимизируйте точность координат SVG

**Влияние: LOW (уменьшает размер файла)**

Уменьшайте точность координат, чтобы сократить размер SVG. Подходящая точность зависит от размера viewBox.

**Неверно: избыточная точность**

```svg
<path d="M 10.293847 20.847362 L 30.938472 40.192837" />
```

**Верно: один знак после запятой**

```svg
<path d="M 10.3 20.8 L 30.9 40.2" />
```

**Автоматизация с помощью SVGO**

```bash
npx svgo --precision=1 --multipass icon.svg
```

<a id="65-prevent-hydration-mismatch-without-flickering"></a>

### 6.5 Предотвращайте расхождения при гидратации без мерцания

**Влияние: MEDIUM (устраняет мерцание и ошибки гидратации)**

Если содержимое зависит от клиентского хранилища (localStorage, cookie), вставьте синхронный скрипт, который обновит DOM до гидратации React. Это позволяет сохранить SSR и избежать мерцания после гидратации.

**Неверно: нарушает работу SSR**

```tsx
function ThemeWrapper({ children }: { children: ReactNode }) {
  // localStorage is not available on server - throws error
  const theme = localStorage.getItem('theme') || 'light'
  
  return (
    <div className={theme}>
      {children}
    </div>
  )
}
```

Серверный рендеринг завершится ошибкой, поскольку на сервере отсутствует `localStorage`.

**Неверно: заметное мерцание**

```tsx
function ThemeWrapper({ children }: { children: ReactNode }) {
  const [theme, setTheme] = useState('light')
  
  useEffect(() => {
    // Runs after hydration - causes visible flash
    const stored = localStorage.getItem('theme')
    if (stored) {
      setTheme(stored)
    }
  }, [])
  
  return (
    <div className={theme}>
      {children}
    </div>
  )
}
```

Сначала компонент отображает значение по умолчанию (`light`), а после гидратации меняет его. Пользователь на мгновение видит неверное содержимое.

**Верно: без мерцания и расхождений при гидратации**

```tsx
function ThemeWrapper({ children }: { children: ReactNode }) {
  return (
    <>
      <div id="theme-wrapper">
        {children}
      </div>
      <script
        dangerouslySetInnerHTML={{
          __html: `
            (function() {
              try {
                var theme = localStorage.getItem('theme') || 'light';
                var el = document.getElementById('theme-wrapper');
                if (el) el.className = theme;
              } catch (e) {}
            })();
          `,
        }}
      />
    </>
  )
}
```

Встроенный скрипт синхронно выполняется до показа элемента, поэтому в DOM уже находится нужное значение. Это устраняет мерцание и расхождения при гидратации.

Этот приём подходит для переключения темы, пользовательских настроек, состояния аутентификации и других клиентских данных, которые нужно отображать сразу.

<a id="66-suppress-expected-hydration-mismatches"></a>

### 6.6 Подавляйте предупреждения об ожидаемых расхождениях при гидратации

**Влияние: LOW-MEDIUM (устраняет лишние предупреждения об известных расхождениях)**

Во фреймворках с SSR, например Next.js, некоторые значения намеренно отличаются на сервере и клиенте. Это могут быть случайные идентификаторы, даты, форматирование с учётом локали или часового пояса. При *ожидаемом* расхождении оберните динамический текст в элемент с `suppressHydrationWarning`. Применяйте атрибут точечно и не скрывайте им ошибки.

**Неверно: предупреждения об известном расхождении**

```tsx
function Timestamp() {
  return <span>{new Date().toLocaleString()}</span>
}
```

**Верно: подавляется только ожидаемое расхождение**

```tsx
function Timestamp() {
  return (
    <span suppressHydrationWarning>
      {new Date().toLocaleString()}
    </span>
  )
}
```

<a id="67-use-activity-component-for-showhide"></a>

### 6.7 Используйте Activity для скрытия и показа

**Влияние: MEDIUM (сохраняет состояние и DOM)**

Используйте React-компонент `<Activity>`, чтобы сохранять состояние и DOM тяжёлых компонентов при частом переключении видимости.

**Применение:**

```tsx
import { Activity } from 'react'

function Dropdown({ isOpen }: Props) {
  return (
    <Activity mode={isOpen ? 'visible' : 'hidden'}>
      <ExpensiveMenu />
    </Activity>
  )
}
```

Это позволяет избежать дорогостоящих повторных рендеров и потери состояния.

<a id="68-use-defer-or-async-on-script-tags"></a>

### 6.8 Используйте defer или async в тегах script

**Влияние: HIGH (устраняет блокировку рендеринга)**

Тег script без `defer` или `async` приостанавливает разбор HTML на время загрузки и выполнения скрипта. Это задерживает первое отображение содержимого и готовность страницы к взаимодействию.

- **`defer`** загружает скрипты параллельно и выполняет их по порядку после разбора HTML

- **`async`** загружает скрипты параллельно и выполняет каждый сразу по готовности без гарантии порядка

Используйте `defer` для скриптов, которые зависят от DOM или других скриптов. Для независимых скриптов, например аналитики, используйте `async`.

**Неверно: блокирует рендеринг**

```tsx
export default function Document() {
  return (
    <html>
      <head>
        <script src="https://example.com/analytics.js" />
        <script src="/scripts/utils.js" />
      </head>
      <body>{/* content */}</body>
    </html>
  )
}
```

**Верно: без блокировки**

```tsx
import Script from 'next/script'

export default function Page() {
  return (
    <>
      <Script src="https://example.com/analytics.js" strategy="afterInteractive" />
      <Script src="/scripts/utils.js" strategy="beforeInteractive" />
    </>
  )
}
```

**Примечание.** В Next.js предпочтителен компонент `next/script` со свойством `strategy`.

Источник: [https://developer.mozilla.org/en-US/docs/Web/HTML/Element/script#defer](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/script#defer)

<a id="69-use-explicit-conditional-rendering"></a>

### 6.9 Явно задавайте обе ветки условного рендера

**Влияние: LOW (предотвращает вывод 0 и NaN)**

Используйте тернарный оператор (`? :`) вместо `&&`, если условие может принимать `0`, `NaN` или другое ложное значение, которое React отображает.

**Неверно: при нулевом счётчике выводится «0»**

```tsx
function Badge({ count }: { count: number }) {
  return (
    <div>
      {count && <span className="badge">{count}</span>}
    </div>
  )
}

// When count = 0, renders: <div>0</div>
// When count = 5, renders: <div><span class="badge">5</span></div>
```

**Верно: при нулевом счётчике ничего не выводится**

```tsx
function Badge({ count }: { count: number }) {
  return (
    <div>
      {count > 0 ? <span className="badge">{count}</span> : null}
    </div>
  )
}

// When count = 0, renders: <div></div>
// When count = 5, renders: <div><span class="badge">5</span></div>
```

<a id="610-use-react-dom-resource-hints"></a>

### 6.10 Используйте подсказки React DOM для загрузки ресурсов

**Влияние: HIGH (ускоряет загрузку критически важных ресурсов)**

API React DOM позволяют сообщить браузеру, какие ресурсы понадобятся. В серверных компонентах браузер может начать их загрузку ещё до получения HTML клиентом.

- **`prefetchDNS(href)`** выполняет DNS-запрос для домена, к которому предстоит подключение

- **`preconnect(href)`** устанавливает соединение с сервером (DNS, TCP и TLS)

- **`preload(href, options)`** загружает ресурс, который скоро понадобится (стили, шрифт, скрипт или изображение)

- **`preloadModule(href)`** загружает ES-модуль, который скоро понадобится

- **`preinit(href, options)`** загружает и применяет стили либо выполняет скрипт

- **`preinitModule(href)`** загружает и выполняет ES-модуль

**Пример: заранее устанавливайте соединения со сторонними API**

```tsx
import { preconnect, prefetchDNS } from 'react-dom'

export default function App() {
  prefetchDNS('https://analytics.example.com')
  preconnect('https://api.example.com')

  return <main>{/* content */}</main>
}
```

**Пример: предзагружайте важные шрифты и стили**

```tsx
import { preload, preinit } from 'react-dom'

export default function RootLayout({ children }) {
  // Preload font file
  preload('/fonts/inter.woff2', { as: 'font', type: 'font/woff2', crossOrigin: 'anonymous' })

  // Fetch and apply critical stylesheet immediately
  preinit('/styles/critical.css', { as: 'style' })

  return (
    <html>
      <body>{children}</body>
    </html>
  )
}
```

**Пример: предзагружайте модули для маршрутов с раздельной загрузкой кода**

```tsx
import { preloadModule, preinitModule } from 'react-dom'

function Navigation() {
  const preloadDashboard = () => {
    preloadModule('/dashboard.js', { as: 'script' })
  }

  return (
    <nav>
      <a href="/dashboard" onMouseEnter={preloadDashboard}>
        Dashboard
      </a>
    </nav>
  )
}
```

**Когда применять каждый API**

| API | Когда использовать |

|-----|----------|

| `prefetchDNS` | Позднее потребуется подключиться к стороннему домену |

| `preconnect` | Предстоит немедленный запрос к API или CDN |

| `preload` | Ресурс нужен для текущей страницы |

| `preloadModule` | JS-модуль понадобится при вероятном следующем переходе |

| `preinit` | Стили или скрипты должны примениться как можно раньше |

| `preinitModule` | ES-модуль должен выполниться как можно раньше |

Источник: [https://react.dev/reference/react-dom#resource-preloading-apis](https://react.dev/reference/react-dom#resource-preloading-apis)

<a id="611-use-usetransition-over-manual-loading-states"></a>

### 6.11 Используйте useTransition для отслеживания загрузки

**Влияние: LOW (сокращает число повторных рендеров и упрощает код)**

Используйте `useTransition` вместо ручного управления загрузкой через `useState`. Хук предоставляет состояние `isPending` и управляет переходами автоматически.

**Неверно: ручное управление состоянием загрузки**

```tsx
function SearchResults() {
  const [query, setQuery] = useState('')
  const [results, setResults] = useState([])
  const [isLoading, setIsLoading] = useState(false)

  const handleSearch = async (value: string) => {
    setIsLoading(true)
    setQuery(value)
    const data = await fetchResults(value)
    setResults(data)
    setIsLoading(false)
  }

  return (
    <>
      <input onChange={(e) => handleSearch(e.target.value)} />
      {isLoading && <Spinner />}
      <ResultsList results={results} />
    </>
  )
}
```

**Верно: useTransition со встроенным состоянием ожидания**

```tsx
import { useTransition, useState } from 'react'

function SearchResults() {
  const [query, setQuery] = useState('')
  const [results, setResults] = useState([])
  const [isPending, startTransition] = useTransition()

  const handleSearch = (value: string) => {
    setQuery(value) // Update input immediately
    
    startTransition(async () => {
      // Fetch and update results
      const data = await fetchResults(value)
      setResults(data)
    })
  }

  return (
    <>
      <input onChange={(e) => handleSearch(e.target.value)} />
      {isPending && <Spinner />}
      <ResultsList results={results} />
    </>
  )
}
```

**Преимущества:**

- **Автоматическое состояние ожидания.** Вызовы `setIsLoading(true/false)` не требуются.

- **Обработка ошибок.** Состояние ожидания сбрасывается, даже если при переходе возникло исключение.

- **Отзывчивость.** Во время обновления интерфейс продолжает реагировать на ввод.

- **Прерывание.** Новый переход автоматически отменяет ожидающие переходы.

Источник: [https://react.dev/reference/react/useTransition](https://react.dev/reference/react/useTransition)

---

<a id="7-javascript-performance"></a>

## 7. Производительность JavaScript

**Влияние: LOW-MEDIUM**

Небольшие оптимизации часто выполняемого кода в сумме могут дать заметный выигрыш.

<a id="71-avoid-layout-thrashing"></a>

### 7.1 Избегайте повторных принудительных пересчётов макета

**Влияние: MEDIUM (устраняет синхронные пересчёты и снижает нагрузку на браузер)**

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

**Неверно: чередование чтения и записи вызывает повторные пересчёты**

```typescript
function layoutThrashing(element: HTMLElement) {
  element.style.width = '100px'
  const width = element.offsetWidth  // Forces reflow
  element.style.height = '200px'
  const height = element.offsetHeight  // Forces another reflow
}
```

**Верно: сначала все записи, затем одно чтение**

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

**Верно: сначала все чтения, затем записи**

```typescript
function updateElementStyles(element: HTMLElement) {
  element.classList.add('highlighted-box')
  
  const { width, height } = element.getBoundingClientRect()
}
```

**Предпочтительный вариант с CSS-классами**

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

<a id="72-build-index-maps-for-repeated-lookups"></a>

### 7.2 Стройте индекс для повторного поиска

**Влияние: LOW-MEDIUM (с миллиона до двух тысяч операций)**

При многократном поиске по одному ключу через `.find()` используйте Map.

**Неверно (O(n) на поиск):**

```typescript
function processOrders(orders: Order[], users: User[]) {
  return orders.map(order => ({
    ...order,
    user: users.find(u => u.id === order.userId)
  }))
}
```

**Верно (O(1) на поиск):**

```typescript
function processOrders(orders: Order[], users: User[]) {
  const userById = new Map(users.map(u => [u.id, u]))

  return orders.map(order => ({
    ...order,
    user: userById.get(order.userId)
  }))
}
```

Построение Map один раз занимает O(n), затем каждый поиск занимает в среднем O(1).

Для 1000 заказов и 1000 пользователей это около двух тысяч операций вместо миллиона.

<a id="73-cache-property-access-in-loops"></a>

### 7.3 Кешируйте обращения к свойствам в циклах

**Влияние: LOW-MEDIUM (сокращает число обращений)**

Сохраняйте значения свойств, которые многократно читаются в часто выполняемом коде.

**Неверно: три обращения на каждую из N итераций**

```typescript
for (let i = 0; i < arr.length; i++) {
  process(obj.config.settings.value)
}
```

**Верно: одно обращение за весь цикл**

```typescript
const value = obj.config.settings.value
const len = arr.length
for (let i = 0; i < len; i++) {
  process(value)
}
```

<a id="74-cache-repeated-function-calls"></a>

### 7.4 Кешируйте результаты повторных вызовов

**Влияние: MEDIUM (устраняет лишние вычисления)**

Если при рендере функция часто вызывается с теми же аргументами, кешируйте результаты в Map на уровне модуля.

**Неверно: повторные вычисления**

```typescript
function ProjectList({ projects }: { projects: Project[] }) {
  return (
    <div>
      {projects.map(project => {
        // slugify() called 100+ times for same project names
        const slug = slugify(project.name)
        
        return <ProjectCard key={project.id} slug={slug} />
      })}
    </div>
  )
}
```

**Верно: результат из кеша**

```typescript
// Module-level cache
const slugifyCache = new Map<string, string>()

function cachedSlugify(text: string): string {
  if (slugifyCache.has(text)) {
    return slugifyCache.get(text)!
  }
  const result = slugify(text)
  slugifyCache.set(text, result)
  return result
}

function ProjectList({ projects }: { projects: Project[] }) {
  return (
    <div>
      {projects.map(project => {
        // Computed only once per unique project name
        const slug = cachedSlugify(project.name)
        
        return <ProjectCard key={project.id} slug={slug} />
      })}
    </div>
  )
}
```

**Упрощённый вариант для функции с одним значением**

```typescript
let isLoggedInCache: boolean | null = null

function isLoggedIn(): boolean {
  if (isLoggedInCache !== null) {
    return isLoggedInCache
  }
  
  isLoggedInCache = document.cookie.includes('auth=')
  return isLoggedInCache
}

// Clear cache when auth changes
function onAuthChange() {
  isLoggedInCache = null
}
```

Map работает также в утилитах и обработчиках событий, где нельзя вызвать React-хук.

Источник: [https://vercel.com/blog/how-we-made-the-vercel-dashboard-twice-as-fast](https://vercel.com/blog/how-we-made-the-vercel-dashboard-twice-as-fast)

<a id="75-cache-storage-api-calls"></a>

### 7.5 Кешируйте обращения к хранилищам

**Влияние: LOW-MEDIUM (сокращает дорогие операции ввода-вывода)**

Обращения к `localStorage`, `sessionStorage` и `document.cookie` синхронны и могут быть дорогими. Кешируйте прочитанные значения в памяти.

**Неверно: чтение хранилища при каждом вызове**

```typescript
function getTheme() {
  return localStorage.getItem('theme') ?? 'light'
}
// Called 10 times = 10 storage reads
```

**Верно: кеш на основе Map**

```typescript
const storageCache = new Map<string, string | null>()

function getLocalStorage(key: string) {
  if (!storageCache.has(key)) {
    storageCache.set(key, localStorage.getItem(key))
  }
  return storageCache.get(key)
}

function setLocalStorage(key: string, value: string) {
  localStorage.setItem(key, value)
  storageCache.set(key, value)  // keep cache in sync
}
```

Map работает также в утилитах и обработчиках событий, где нельзя вызвать React-хук.

**Кеширование cookie**

```typescript
let cookieCache: Record<string, string> | null = null

function getCookie(name: string) {
  if (!cookieCache) {
    cookieCache = Object.fromEntries(
      document.cookie.split('; ').map(c => c.split('='))
    )
  }
  return cookieCache[name]
}
```

**Важно: сбрасывайте кеш при внешних изменениях**

```typescript
window.addEventListener('storage', (e) => {
  if (e.key) storageCache.delete(e.key)
})

document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible') {
    storageCache.clear()
  }
})
```

Если другая вкладка может изменить хранилище или сервер может установить cookie, сбрасывайте кеш:

<a id="76-combine-multiple-array-iterations"></a>

### 7.6 Объединяйте проходы по массиву

**Влияние: LOW-MEDIUM (сокращает число итераций)**

Цепочка `.filter()` или `.map()` обходит массив несколько раз. Соберите результаты за один проход.

**Неверно: три прохода**

```typescript
const admins = users.filter(u => u.isAdmin)
const testers = users.filter(u => u.isTester)
const inactive = users.filter(u => !u.isActive)
```

**Верно: один проход**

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

<a id="77-defer-non-critical-work-with-requestidlecallback"></a>

### 7.7 Переносите второстепенную работу в requestIdleCallback

**Влияние: MEDIUM (интерфейс остаётся отзывчивым во время фоновых задач)**

Используйте `requestIdleCallback()` для задач, которые могут дождаться свободного времени браузера. Основной поток остаётся доступным для действий пользователя и анимаций, что уменьшает рывки интерфейса.

**Неверно: основной поток занят во время взаимодействия**

```typescript
function handleSearch(query: string) {
  const results = searchItems(query)
  setResults(results)

  // These block the main thread immediately
  analytics.track('search', { query })
  saveToRecentSearches(query)
  prefetchTopResults(results.slice(0, 3))
}
```

**Верно: второстепенная работа ждёт свободного времени**

```typescript
function handleSearch(query: string) {
  const results = searchItems(query)
  setResults(results)

  // Defer non-critical work to idle periods
  requestIdleCallback(() => {
    analytics.track('search', { query })
  })

  requestIdleCallback(() => {
    saveToRecentSearches(query)
  })

  requestIdleCallback(() => {
    prefetchTopResults(results.slice(0, 3))
  })
}
```

**Тайм-аут для обязательной работы**

```typescript
// Ensure analytics fires within 2 seconds even if browser stays busy
requestIdleCallback(
  () => analytics.track('page_view', { path: location.pathname }),
  { timeout: 2000 }
)
```

**Разбиение большой задачи на части**

```typescript
function processLargeDataset(items: Item[]) {
  let index = 0

  function processChunk(deadline: IdleDeadline) {
    // Process items while we have idle time (aim for <50ms chunks)
    while (index < items.length && deadline.timeRemaining() > 0) {
      processItem(items[index])
      index++
    }

    // Schedule next chunk if more items remain
    if (index < items.length) {
      requestIdleCallback(processChunk)
    }
  }

  requestIdleCallback(processChunk)
}
```

**Запасной вариант для браузеров без поддержки**

```typescript
const scheduleIdleWork = window.requestIdleCallback ?? ((cb: () => void) => setTimeout(cb, 1))

scheduleIdleWork(() => {
  // Non-critical work
})
```

**Когда применять**

- Аналитика и телеметрия

- Сохранение состояния в localStorage или IndexedDB

- Предзагрузка ресурсов для вероятных следующих действий

- Несрочные преобразования данных

- Отложенная инициализация второстепенных функций

**Когда приём не подходит**

- Действия пользователя, требующие немедленного отклика

- Обновление интерфейса, которого ждёт пользователь

- Операции с жёсткими требованиями ко времени

<a id="78-early-length-check-for-array-comparisons"></a>

### 7.8 Сначала сравнивайте длины массивов

**Влияние: MEDIUM-HIGH (исключает дорогое сравнение при разной длине)**

Перед сортировкой, глубоким сравнением или сериализацией сравните длины массивов. Массивы разной длины заведомо различны.

Приём особенно полезен при частых сравнениях в обработчиках событий и циклах рендера.

**Неверно: дорогое сравнение выполняется всегда**

```typescript
function hasChanges(current: string[], original: string[]) {
  // Always sorts and joins, even when lengths differ
  return current.sort().join() !== original.sort().join()
}
```

Обе сортировки O(n log n) выполняются даже при `current.length` равном 5 и `original.length` равном 100. Дополнительные затраты создают объединение элементов в строки и сравнение строк.

**Верно (сначала проверка длины за O(1)):**

```typescript
function hasChanges(current: string[], original: string[]) {
  // Early return if lengths differ
  if (current.length !== original.length) {
    return true
  }
  // Only sort when lengths match
  const currentSorted = current.toSorted()
  const originalSorted = original.toSorted()
  for (let i = 0; i < currentSorted.length; i++) {
    if (currentSorted[i] !== originalSorted[i]) {
      return true
    }
  }
  return false
}
```

Преимущества такого сравнения:

- Пропускает сортировку и объединение при разной длине массивов

- Экономит память на строки, особенно для больших массивов

- Сохраняет исходные массивы

- Завершается при первом различии

<a id="79-early-return-from-functions"></a>

### 7.9 Завершайте функцию, когда результат известен

**Влияние: LOW-MEDIUM (устраняет лишние вычисления)**

Как только результат определён, верните его и пропустите оставшуюся обработку.

**Неверно: обработка продолжается после получения ответа**

```typescript
function validateUsers(users: User[]) {
  let hasError = false
  let errorMessage = ''
  
  for (const user of users) {
    if (!user.email) {
      hasError = true
      errorMessage = 'Email required'
    }
    if (!user.name) {
      hasError = true
      errorMessage = 'Name required'
    }
    // Continues checking all users even after error found
  }
  
  return hasError ? { valid: false, error: errorMessage } : { valid: true }
}
```

**Верно: возврат при первой ошибке**

```typescript
function validateUsers(users: User[]) {
  for (const user of users) {
    if (!user.email) {
      return { valid: false, error: 'Email required' }
    }
    if (!user.name) {
      return { valid: false, error: 'Name required' }
    }
  }

  return { valid: true }
}
```

<a id="710-hoist-regexp-creation"></a>

### 7.10 Выносите создание RegExp из повторяющегося кода

**Влияние: LOW-MEDIUM (исключает повторное создание)**

Создавайте RegExp вне рендера: вынесите выражение на уровень модуля или мемоизируйте через `useMemo()`.

**Неверно: новое регулярное выражение при каждом рендере**

```tsx
function Highlighter({ text, query }: Props) {
  const regex = new RegExp(`(${query})`, 'gi')
  const parts = text.split(regex)
  return <>{parts.map((part, i) => ...)}</>
}
```

**Верно: мемоизация или создание на уровне модуля**

```tsx
const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

function Highlighter({ text, query }: Props) {
  const regex = useMemo(
    () => new RegExp(`(${escapeRegex(query)})`, 'gi'),
    [query]
  )
  const parts = text.split(regex)
  return <>{parts.map((part, i) => ...)}</>
}
```

**Внимание: глобальное регулярное выражение хранит изменяемое состояние**

```typescript
const regex = /foo/g
regex.test('foo')  // true, lastIndex = 3
regex.test('foo')  // false, lastIndex = 0
```

У глобального выражения (`/g`) есть изменяемое свойство `lastIndex`:

<a id="711-use-flatmap-to-map-and-filter-in-one-pass"></a>

### 7.11 Объединяйте преобразование и фильтрацию в flatMap

**Влияние: LOW-MEDIUM (устраняет промежуточный массив)**

Цепочка `.map().filter(Boolean)` создаёт промежуточный массив и обходит данные дважды. Через `.flatMap()` можно преобразовать и отфильтровать элементы за один проход.

**Неверно: два прохода с промежуточным массивом**

```typescript
const userNames = users
  .map(user => user.isActive ? user.name : null)
  .filter(Boolean)
```

**Верно: один проход без промежуточного массива**

```typescript
const userNames = users.flatMap(user =>
  user.isActive ? [user.name] : []
)
```

**Другие примеры**

```typescript
// Extract valid emails from responses
// Before
const emails = responses
  .map(r => r.success ? r.data.email : null)
  .filter(Boolean)

// After
const emails = responses.flatMap(r =>
  r.success ? [r.data.email] : []
)

// Parse and filter valid numbers
// Before
const numbers = strings
  .map(s => parseInt(s, 10))
  .filter(n => !isNaN(n))

// After
const numbers = strings.flatMap(s => {
  const n = parseInt(s, 10)
  return isNaN(n) ? [] : [n]
})
```

**Когда применять**

- Преобразование элементов с одновременным отбором

- Условное преобразование, при котором для части входных элементов нет результата

- Разбор или проверка данных с пропуском некорректных значений

<a id="712-use-loop-for-minmax-instead-of-sort"></a>

### 7.12 Ищите минимум и максимум за один проход

**Влияние: LOW (O(n) вместо O(n log n))**

Для минимального или максимального элемента достаточно одного прохода. Сортировка выполняет лишнюю работу.

**Неверно (сортировка за O(n log n) для поиска самого нового элемента):**

```typescript
interface Project {
  id: string
  name: string
  updatedAt: number
}

function getLatestProject(projects: Project[]) {
  const sorted = [...projects].sort((a, b) => b.updatedAt - a.updatedAt)
  return sorted[0]
}
```

Ради одного максимального значения сортируется весь массив.

**Неверно (сортировка за O(n log n) для поиска самого старого и самого нового элементов):**

```typescript
function getOldestAndNewest(projects: Project[]) {
  const sorted = [...projects].sort((a, b) => a.updatedAt - b.updatedAt)
  return { oldest: sorted[0], newest: sorted[sorted.length - 1] }
}
```

Для поиска двух предельных значений сортировка также избыточна.

**Верно (один цикл за O(n)):**

```typescript
function getLatestProject(projects: Project[]) {
  if (projects.length === 0) return null
  
  let latest = projects[0]
  
  for (let i = 1; i < projects.length; i++) {
    if (projects[i].updatedAt > latest.updatedAt) {
      latest = projects[i]
    }
  }
  
  return latest
}

function getOldestAndNewest(projects: Project[]) {
  if (projects.length === 0) return { oldest: null, newest: null }
  
  let oldest = projects[0]
  let newest = projects[0]
  
  for (let i = 1; i < projects.length; i++) {
    if (projects[i].updatedAt < oldest.updatedAt) oldest = projects[i]
    if (projects[i].updatedAt > newest.updatedAt) newest = projects[i]
  }
  
  return { oldest, newest }
}
```

Один проход без копирования и сортировки.

**Другой вариант: Math.min/Math.max для небольших массивов**

```typescript
const numbers = [5, 2, 8, 1, 9]
const min = Math.min(...numbers)
const max = Math.max(...numbers)
```

Для малых массивов подходит и этот вариант. Для очень больших он может работать медленнее или завершиться ошибкой из-за ограничений оператора spread. В примере предел составляет около 124 000 элементов в Chrome 143 и 638 000 в Safari 18. Точные значения различаются: см. [эксперимент](https://jsfiddle.net/qw1jabsx/4/). Для предсказуемой работы используйте цикл.

<a id="713-use-setmap-for-o1-lookups"></a>

### 7.13 Используйте Set и Map для поиска за O(1)

**Влияние: LOW-MEDIUM (переход от O(n) к O(1))**

Для повторных проверок вхождения преобразуйте массив в Set или Map.

**Неверно (O(n) на проверку):**

```typescript
const allowedIds = ['a', 'b', 'c', ...]
items.filter(item => allowedIds.includes(item.id))
```

**Верно (O(1) на проверку):**

```typescript
const allowedIds = new Set(['a', 'b', 'c', ...])
items.filter(item => allowedIds.has(item.id))
```

<a id="714-use-tosorted-instead-of-sort-for-immutability"></a>

### 7.14 Используйте toSorted() для сортировки без мутации

**Влияние: MEDIUM-HIGH (предотвращает ошибки из-за изменения состояния React)**

Метод `.sort()` сортирует массив на месте, что может нарушить работу состояния и props React. Метод `.toSorted()` возвращает новый отсортированный массив.

**Неверно: изменяется исходный массив**

```typescript
function UserList({ users }: { users: User[] }) {
  // Mutates the users prop array!
  const sorted = useMemo(
    () => users.sort((a, b) => a.name.localeCompare(b.name)),
    [users]
  )
  return <div>{sorted.map(renderUser)}</div>
}
```

**Верно: создаётся новый массив**

```typescript
function UserList({ users }: { users: User[] }) {
  // Creates new sorted array, original unchanged
  const sorted = useMemo(
    () => users.toSorted((a, b) => a.name.localeCompare(b.name)),
    [users]
  )
  return <div>{sorted.map(renderUser)}</div>
}
```

**Почему это важно для React**

1. React предполагает, что props и состояние доступны только для чтения. Их мутация нарушает эту модель.

2. Изменение массивов внутри замыканий, например в эффектах или колбэках, может приводить к неожиданным результатам.

**Поддержка браузерами: запасной вариант для старых браузеров**

```typescript
// Fallback for older browsers
const sorted = [...items].sort((a, b) => a.value - b.value)
```

Метод `.toSorted()` поддерживают современные среды: Chrome 110+, Safari 16+, Firefox 115+, Node.js 20+. В более старых средах сначала создайте копию с помощью spread:

**Другие методы без изменения исходного массива**

- `.toSorted()` - сортировка копии

- `.toReversed()` - обратный порядок в копии

- `.toSpliced()` - вставка или удаление с созданием копии

- `.with()` - замена элемента в копии

---

<a id="8-advanced-patterns"></a>

## 8. Дополнительные приёмы

**Влияние: LOW**

Приёмы для отдельных случаев, требующие аккуратной реализации.

<a id="81-do-not-put-effect-events-in-dependency-arrays"></a>

### 8.1 Исключайте события эффектов из массивов зависимостей

**Влияние: LOW (устраняет лишние запуски эффекта и ошибки линтера)**

Ссылка на функцию события эффекта намеренно меняется при каждом рендере. Исключите результат `useEffectEvent` из массива зависимостей `useEffect`. В зависимостях оставьте реактивные значения, а событие вызывайте внутри эффекта или в созданных им подписках.

**Неверно: событие эффекта указано в зависимостях**

```tsx
import { useEffect, useEffectEvent } from 'react'

function ChatRoom({ roomId, onConnected }: {
  roomId: string
  onConnected: () => void
}) {
  const handleConnected = useEffectEvent(onConnected)

  useEffect(() => {
    const connection = createConnection(roomId)
    connection.on('connected', handleConnected)
    connection.connect()

    return () => connection.disconnect()
  }, [roomId, handleConnected])
}
```

Если включить событие в зависимости, эффект выполнится при каждом рендере и сработает правило линтера React Hooks.

**Верно: зависимости содержат только реактивные значения**

```tsx
import { useEffect, useEffectEvent } from 'react'

function ChatRoom({ roomId, onConnected }: {
  roomId: string
  onConnected: () => void
}) {
  const handleConnected = useEffectEvent(onConnected)

  useEffect(() => {
    const connection = createConnection(roomId)
    connection.on('connected', handleConnected)
    connection.connect()

    return () => connection.disconnect()
  }, [roomId])
}
```

Источник: [https://react.dev/reference/react/useEffectEvent#effect-event-in-deps](https://react.dev/reference/react/useEffectEvent#effect-event-in-deps)

<a id="82-initialize-app-once-not-per-mount"></a>

### 8.2 Инициализируйте приложение один раз за загрузку

**Влияние: LOW-MEDIUM (устраняет повторную инициализацию при разработке)**

Инициализацию всего приложения, которая нужна один раз за загрузку, вынесите из `useEffect([])` компонента: компонент может смонтироваться повторно и запустить эффект снова. Используйте проверку на уровне модуля или выполните инициализацию в точке входа.

**Неверно: дважды в режиме разработки и повторно при монтировании**

```tsx
function Comp() {
  useEffect(() => {
    loadFromStorage()
    checkAuthToken()
  }, [])

  // ...
}
```

**Верно: один раз за загрузку приложения**

```tsx
let didInit = false

function Comp() {
  useEffect(() => {
    if (didInit) return
    didInit = true
    loadFromStorage()
    checkAuthToken()
  }, [])

  // ...
}
```

Источник: [https://react.dev/learn/you-might-not-need-an-effect#initializing-the-application](https://react.dev/learn/you-might-not-need-an-effect#initializing-the-application)

<a id="83-store-event-handlers-in-refs"></a>

### 8.3 Храните обработчики событий в ref

**Влияние: LOW (стабильные подписки)**

Храните колбэк в ref, когда эффект использует его, а изменение колбэка не должно создавать новую подписку.

**Неверно: повторная подписка при каждом рендере**

```tsx
function useWindowEvent(event: string, handler: (e) => void) {
  useEffect(() => {
    window.addEventListener(event, handler)
    return () => window.removeEventListener(event, handler)
  }, [event, handler])
}
```

**Верно: стабильная подписка**

```tsx
import { useEffectEvent } from 'react'

function useWindowEvent(event: string, handler: (e) => void) {
  const onEvent = useEffectEvent(handler)

  useEffect(() => {
    window.addEventListener(event, onEvent)
    return () => window.removeEventListener(event, onEvent)
  }, [event])
}
```

**Другой вариант для новых версий React: `useEffectEvent`**

Через `useEffectEvent` тот же приём записывается проще: обработчик внутри подписки всегда выполняет актуальную версию колбэка.

<a id="84-useeffectevent-for-stable-callback-refs"></a>

### 8.4 Используйте useEffectEvent для доступа к актуальному колбэку

**Влияние: LOW (предотвращает повторные запуски эффекта)**

Читайте последние значения в колбэке без добавления их в зависимости. Это позволяет избежать устаревших замыканий и повторного выполнения эффекта.

**Неверно: эффект выполняется при каждом изменении колбэка**

```tsx
function SearchInput({ onSearch }: { onSearch: (q: string) => void }) {
  const [query, setQuery] = useState('')

  useEffect(() => {
    const timeout = setTimeout(() => onSearch(query), 300)
    return () => clearTimeout(timeout)
  }, [query, onSearch])
}
```

**Верно: с помощью useEffectEvent из React**

```tsx
import { useEffectEvent } from 'react';

function SearchInput({ onSearch }: { onSearch: (q: string) => void }) {
  const [query, setQuery] = useState('')
  const onSearchEvent = useEffectEvent(onSearch)

  useEffect(() => {
    const timeout = setTimeout(() => onSearchEvent(query), 300)
    return () => clearTimeout(timeout)
  }, [query])
}
```

---

## Источники

1. [https://react.dev](https://react.dev)
2. [https://nextjs.org](https://nextjs.org)
3. [https://swr.vercel.app](https://swr.vercel.app)
4. [https://github.com/shuding/better-all](https://github.com/shuding/better-all)
5. [https://github.com/isaacs/node-lru-cache](https://github.com/isaacs/node-lru-cache)
6. [https://vercel.com/blog/how-we-optimized-package-imports-in-next-js](https://vercel.com/blog/how-we-optimized-package-imports-in-next-js)
7. [https://vercel.com/blog/how-we-made-the-vercel-dashboard-twice-as-fast](https://vercel.com/blog/how-we-made-the-vercel-dashboard-twice-as-fast)
