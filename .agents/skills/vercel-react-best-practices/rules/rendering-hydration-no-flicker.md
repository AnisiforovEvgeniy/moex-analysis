---
title: "Предотвращайте расхождения при гидратации без мерцания"
impact: MEDIUM
impactDescription: "устраняет мерцание и ошибки гидратации"
tags: rendering, ssr, hydration, localStorage, flicker
---

## Предотвращайте расхождения при гидратации без мерцания

Если содержимое зависит от клиентского хранилища (localStorage, cookie), вставьте синхронный скрипт, который обновит DOM до гидратации React. Это позволяет сохранить SSR и избежать мерцания после гидратации.

**Incorrect (нарушает работу SSR):**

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

**Incorrect (заметное мерцание):**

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

**Correct (без мерцания и расхождений при гидратации):**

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
