---
title: "Используйте подсказки React DOM для загрузки ресурсов"
impact: HIGH
impactDescription: "ускоряет загрузку критически важных ресурсов"
tags: rendering, preload, preconnect, prefetch, resource-hints
---

## Используйте подсказки React DOM для загрузки ресурсов

**Impact: HIGH (ускоряет загрузку критически важных ресурсов)**

API React DOM позволяют сообщить браузеру, какие ресурсы понадобятся. В серверных компонентах браузер может начать их загрузку ещё до получения HTML клиентом.

- **`prefetchDNS(href)`** выполняет DNS-запрос для домена, к которому предстоит подключение
- **`preconnect(href)`** устанавливает соединение с сервером (DNS, TCP и TLS)
- **`preload(href, options)`** загружает ресурс, который скоро понадобится (стили, шрифт, скрипт или изображение)
- **`preloadModule(href)`** загружает ES-модуль, который скоро понадобится
- **`preinit(href, options)`** загружает и применяет стили либо выполняет скрипт
- **`preinitModule(href)`** загружает и выполняет ES-модуль

**Example (заранее устанавливайте соединения со сторонними API):**

```tsx
import { preconnect, prefetchDNS } from 'react-dom'

export default function App() {
  prefetchDNS('https://analytics.example.com')
  preconnect('https://api.example.com')

  return <main>{/* content */}</main>
}
```

**Example (предзагружайте важные шрифты и стили):**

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

**Example (предзагружайте модули для маршрутов с раздельной загрузкой кода):**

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

Reference: [React DOM Resource Preloading APIs](https://react.dev/reference/react-dom#resource-preloading-apis)
