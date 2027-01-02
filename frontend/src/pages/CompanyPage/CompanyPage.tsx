import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { companyProfitQueryOptions } from '../../api/companies'
import type { CompanyProfitStatus } from '../../api/companies.types'
import Chart from '../../Components/Chart/Chart'
import layout from '../../theme/pageLayout.module.css'
import styles from './CompanyPage.module.css'

const statusMessages: Partial<Record<CompanyProfitStatus, string>> = {
  missing: 'В базе пока нет открытых данных о годовой чистой прибыли.',
  restricted: 'Отчётность в источнике закрыта для текущего доступа.',
  unavailable: 'Источник отчётности сейчас недоступен.',
}

export default function CompanyPage() {
  const { ticker = '' } = useParams<{ ticker: string }>()
  const { data, isPending, error } = useQuery(companyProfitQueryOptions(ticker))
  const message = data && statusMessages[data.status]

  return (
    <main className={layout.page}>
      <header className={styles.header}>
        <Link to="/dividends">← Дивиденды</Link>
        <h1 className={layout.heading}>{data?.companyShortName ?? ticker}</h1>
        <span className={styles.ticker}>{ticker}</span>
      </header>
      <section className={styles.panel} aria-labelledby="profit-heading" aria-busy={isPending}>
        <div className={styles.panelHeader}>
          <div>
            <h2 id="profit-heading">Чистая прибыль</h2>
            <p>Годовая отчётность по МСФО</p>
          </div>
          {data?.status === 'available' && <a href={data.sourceUrl} target="_blank" rel="noreferrer">Источник отчётности</a>}
        </div>

        {isPending && <p role="status" className={styles.notice}>Загружаю отчётность…</p>}
        {error && <p role="alert" className={styles.notice}>— {error.message}</p>}
        {message && <p role="status" className={styles.notice}>— {message}</p>}
        {data && (
          <Chart
            type="column"
            seriesName="Чистая прибыль"
            unit="млрд ₽"
            points={data.points.map(({ year, netProfitRub }) => ({
              label: String(year),
              value: netProfitRub === null ? null : netProfitRub / 1e9,
            }))}
          />
        )}
      </section>
    </main>
  )
}
