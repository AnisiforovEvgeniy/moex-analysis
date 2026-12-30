import { Chart as HighchartsChart, type ChartOptions } from '@highcharts/react'
import { ColumnSeries } from '@highcharts/react/series/Column'
import type { ChartProps } from './Chart.types'
import styles from './Chart.module.css'

const numberFormat = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 2 })

export default function Chart({ type, seriesName, points, unit }: ChartProps) {
  const options: ChartOptions = {
    chart: { type, backgroundColor: 'transparent', height: 340, animation: false },
    title: { text: undefined },
    xAxis: {
      categories: points.map(({ label }) => label),
      lineColor: '#aebfc3',
      tickColor: '#aebfc3',
    },
    yAxis: {
      title: { text: unit },
      gridLineColor: '#e2ebed',
      plotLines: [{ value: 0, width: 1, color: '#829da3', zIndex: 2 }],
    },
    legend: { enabled: false },
    tooltip: { valueSuffix: ' ' + unit },
    lang: { decimalPoint: ',', thousandsSep: ' ' },
  }

  return (
    <figure className={styles.figure} aria-label={seriesName}>
      <HighchartsChart options={options}>
        {type === 'column' && (
          <ColumnSeries
            name={seriesName}
            data={points.map(({ value }) => value)}
            color="#08796d"
            options={{ negativeColor: '#bb5461', animation: false }}
          />
        )}
      </HighchartsChart>
      <dl className={styles.values}>
        {points.map(({ label, value }) => (
          <div key={label} className={styles.point}>
            <dt>{label}</dt>
            <dd>{value === null ? '—' : numberFormat.format(value) + ' ' + unit}</dd>
          </div>
        ))}
      </dl>
    </figure>
  )
}
