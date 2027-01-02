import { lazy, Suspense } from 'react'
import { BrowserRouter, Link, Navigate, Route, Routes } from 'react-router'
import DividendsPage from './pages/DividendsPage'
import layout from './theme/pageLayout.module.css'

const CompanyPage = lazy(() => import('./pages/CompanyPage/CompanyPage'))
const DividendPipelinePage = lazy(() => import('./pages/DividendPipelinePage/DividendPipelinePage'))

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<Navigate to="/dividends" replace />} />
        <Route path="/dividends" element={<DividendsPage />} />
        <Route
          path="/dividend-pipeline"
          element={<Suspense fallback={<main className={layout.page}>Загружаю схему выплат…</main>}><DividendPipelinePage /></Suspense>}
        />
        <Route
          path="/companies/:ticker"
          element={<Suspense fallback={<main className={layout.page}>Загружаю карточку компании…</main>}><CompanyPage /></Suspense>}
        />
        <Route
          path="*"
          element={
            <main className={layout.page}>
              <h1 className={layout.heading}>Страница не найдена</h1>
              <p><Link to="/dividends">Открыть дивиденды</Link></p>
            </main>
          }
        />
      </Routes>
    </BrowserRouter>
  )
}
