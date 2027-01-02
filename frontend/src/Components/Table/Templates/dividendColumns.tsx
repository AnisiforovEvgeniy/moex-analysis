import { Button, Popover } from 'antd'
import type { TableColumnsType } from 'antd'
import type { CSSProperties, ReactNode } from 'react'
import { Link } from 'react-router'
import type { DividendPayment, DividendRow, DividendSort } from '../../../api/dividends.types'
import { formatDate } from '../../../utilse/formatDate'
import { formatGapDays } from '../../../utilse/formatGapDays'
import { getDividendSortKey } from '../../../utilse/dividends/dividendSort'
import styles from './dividendColumns.module.css'

const percents = new Intl.NumberFormat('ru-RU', {
  style: 'percent',
  maximumFractionDigits: 2,
})

const amountFormat = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 4 })
const undatedWidth = 170

const tickerWidth = 86
const companyWidth = 150
const paymentStreakWidth = 155
const metrics = [
  { title: '%', field: 'yieldPercent', width: 80 },
  { title: 'Дата отсечки', field: 'exDate', width: 126 },
  { title: 'Дни', field: 'sessionsToClose', width: 108 },
] as const

export function getDividendScrollWidth(periods: string[]): number {
  const yearWidth = metrics.reduce((sum, metric) => sum + metric.width, 0)
  return tickerWidth + companyWidth + paymentStreakWidth
    + periods.reduce((width, period) => width + (period === 'undated' ? undatedWidth : yearWidth), 0)
}

function renderPayment(payment: DividendPayment, field: typeof metrics[number]['field']): ReactNode {
  if (field === 'yieldPercent') {
    const amount = amountFormat.format(payment.amount) + ' ' + (payment.currency === 'RUB' ? '₽' : payment.currency)
    const priceNote = payment.gapStatus === 'announced' && payment.pricesThrough !== null
      ? '. Доходность по цене закрытия за ' + formatDate(payment.pricesThrough)
      : ''
    return (
      <span title={'Дивиденд на акцию: ' + amount + priceNote}>
        {payment.yieldPercent === null ? '—' : percents.format(payment.yieldPercent / 100)}
      </span>
    )
  }

  if (field === 'exDate') {
    if (payment.gapStatus === 'announced') {
      return <span title="Объявленная дата закрытия реестра">{formatDate(payment.recordDate)}</span>
    }
    return payment.exDate === null
      ? <span title={'Реестр закрыт ' + formatDate(payment.recordDate)}>—</span>
      : formatDate(payment.exDate)
  }

  const gap = formatGapDays(payment)
  return <span className={styles.gap} data-tone={gap.tone} title={gap.title}>{gap.label}</span>
}

function renderPeriod(payments: DividendPayment[] | undefined, field: typeof metrics[number]['field']) {
  const cellSize = { '--payment-count': Math.max(1, payments?.length ?? 0) } as CSSProperties

  return (
    <div className={styles.paymentSizer} style={cellSize}>
      <div className={styles.paymentStack}>
        {payments?.length
          ? payments.map((payment) => (
              <div key={payment.id} className={styles.payment}>{renderPayment(payment, field)}</div>
            ))
          : <span className={styles.empty} aria-label="Нет выплаты">—</span>}
      </div>
    </div>
  )
}

function renderUndated(payments: DividendPayment[] | undefined) {
  if (!payments?.length) return '—'

  return (
    <Popover
      trigger="click"
      title="Даты закрытия реестра"
      content={
        <ul className={styles.undatedList}>
          {payments.map((payment) => (
            <li key={payment.id}>
              <span>{formatDate(payment.recordDate)}</span>
              {renderPayment(payment, 'yieldPercent')}
            </li>
          ))}
        </ul>
      }
    >
      <Button type="link" size="small" aria-label={'Выплат без даты отсечки: ' + payments.length}>
        {payments.length}
      </Button>
    </Popover>
  )
}

export function DividendGapLegend() {
  return (
    <ul className={styles.legend} aria-label="Цвета закрытия гэпа в торговых сессиях">
      <li><span data-tone="quick" /> 0–7</li>
      <li><span data-tone="medium" /> 8–20</li>
      <li><span data-tone="slow" /> 21 и больше</li>
      <li><span data-tone="open" /> Не закрыт</li>
    </ul>
  )
}

export function getDividendColumns(periods: string[], sorts: DividendSort[]): TableColumnsType<DividendRow> {
  function sortable(title: string, key: string) {
    const index = sorts.findIndex((sort) => getDividendSortKey(sort) === key)
    const direction = sorts[index]?.direction

    return {
      key,
      title: index >= 0 && sorts.length > 1
        ? <span>{title}<sup className={styles.sortPriority} aria-label={'Приоритет ' + (index + 1)}>{index + 1}</sup></span>
        : title,
      sorter: { multiple: index < 0 ? 0 : sorts.length - index },
      sortOrder: direction === 'asc' ? 'ascend' as const : direction === 'desc' ? 'descend' as const : null,
    }
  }

  return [
    {
      ...sortable('Тикер', 'ticker'),
      dataIndex: 'ticker',
      width: tickerWidth,
      align: 'center',
      className: styles.tickerCell,
      render: (ticker: string) => <span className={styles.ticker}>{ticker}</span>,
    },
    {
      ...sortable('Компания', 'company'),
      dataIndex: 'companyShortName',
      width: companyWidth,
      align: 'center',
      fixed: 'left',
      className: styles.companyCell,
      ellipsis: true,
      render: (company: string, row) => (
        <Link className={styles.companyLink} to={'/companies/' + encodeURIComponent(row.ticker)}>{company}</Link>
      ),
    },
    {
      ...sortable('Лет с выплатой', 'paymentStreak'),
      width: paymentStreakWidth,
      align: 'center',
      className: styles.streakCell,
      sortDirections: ['descend', 'ascend'],
      showSorterTooltip: { title: 'Последняя непрерывная серия по годам закрытия реестра' },
      onCell: ({ paymentStreak: { years } }) => ({
        className: years > 4 ? styles.streakGreen : years >= 3 ? styles.streakOrange : styles.streakRed,
      }),
      render: (_, { paymentStreak: { years, from, through } }) => (
        <span title={years === 0 ? 'В базе нет записей о выплатах'
          : 'Годы закрытия реестра: ' + (from === through ? through : from + '–' + through)}>
          {years}
        </span>
      ),
    },
    ...periods.map((period): TableColumnsType<DividendRow>[number] => {
      if (period === 'undated') {
        return {
          title: 'Без отсечки',
          key: period,
          width: undatedWidth,
          align: 'center',
          className: styles.undated,
          render: (_, row) => renderUndated(row.payments[period]),
        }
      }

      return {
        title: period,
        key: period,
        align: 'center',
        className: styles.period,
        children: metrics.map(({ title, field, width }) => ({
          ...sortable(title, field + ':' + period),
          align: 'center',
          width,
          className: field === 'sessionsToClose' ? styles.matrixCell + ' ' + styles.periodEnd : styles.matrixCell,
              showSorterTooltip: { title: 'Сортировать по последней выплате за этот год' },
          render: (_, row) => renderPeriod(row.payments[period], field),
        })),
      }
    }),
  ]
}
