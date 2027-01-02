import type { DividendPayment } from '../../api/dividends.types'
import { formatDate } from '../../utilse/formatDate'
import { formatGapDays } from '../../utilse/formatGapDays'
import styles from './DividendPipelinePage.module.css'

const yieldFormat = new Intl.NumberFormat('ru-RU', { style: 'percent', maximumFractionDigits: 2 })

type DividendGapHistoryProps = {
  payments: DividendPayment[]
  sampleSize: number
}

export default function DividendGapHistory({ payments, sampleSize }: DividendGapHistoryProps) {
  const byYear = new Map<string, DividendPayment[]>()
  for (const payment of payments) {
    const paymentYear = (payment.exDate ?? payment.recordDate).slice(0, 4)
    const entries = byYear.get(paymentYear)
    if (entries) entries.push(payment)
    else byYear.set(paymentYear, [payment])
  }

  return (
    <>
      <strong className={styles.gapHistoryTitle}>История дивидендных гэпов</strong>
      <p className={styles.gapHistoryNote}>Закрывшихся гэпов: {sampleSize}</p>
      <div className={styles.gapHistory}>
        {[...byYear].sort(([a], [b]) => b.localeCompare(a)).map(([paymentYear, entries]) => (
          <div key={paymentYear}>
            <h4>{paymentYear} год</h4>
            <ul>
              {entries.map((payment) => {
                const { id, yieldPercent, exDate, gapStatus, sessionsToClose } = payment
                const gap = formatGapDays(payment)
                return (
                  <li key={id}>
                    Дивиденды {yieldPercent === null ? '—' : yieldFormat.format(yieldPercent / 100)}
                    {' · отсечка '}{exDate ? formatDate(exDate) : '—'}
                    {' · '}{gapStatus === 'closed' && sessionsToClose !== null
                      ? `закрытие за ${sessionsToClose} торг. дн.`
                      : gapStatus === 'no_gap' ? 'без гэпа' : gap.label === '—' ? gap.title : gap.label}
                  </li>
                )
              })}
            </ul>
          </div>
        ))}
      </div>
    </>
  )
}
