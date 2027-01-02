import { Link } from 'react-router'
import Table from '../Components/Table/Table'
import Select from '../Components/Select/Select'
import { DividendGapLegend, getDividendColumns, getDividendScrollWidth } from '../Components/Table/Templates/dividendColumns'
import { useFilteredDividends } from '../utilse/dividends/useFilteredDividends'
import layout from '../theme/pageLayout.module.css'
import styles from './DividendsPage.module.css'

export default function DividendsPage() {
  const {
    filters, periods, companies, shareTypeOptions, setShareType, setTicker,
    rows, loading, error, optionsError, total, pagination, tableRef, onTableChange,
  } = useFilteredDividends()

  return (
    <main className={[layout.page, styles.widePage].join(' ')}>
      <header className={styles.header}>
        <div className={styles.titleRow}>
          <h1 className={layout.heading}>Дивиденды</h1>
          <Link className={styles.pipelineLink} to="/dividend-pipeline">Дивидендный конвейер →</Link>
        </div>
        <p className={styles.description}>Данные из базы MOEX</p>
      </header>
      <section className={styles.panel} aria-label="История дивидендов">
        <div className={styles.toolbar}>
          <div className={styles.filters}>
            <Select
              id="dividend-share-type"
              label="Тип акции"
              className={styles.shareTypeFilter}
              allLabel="Все типы"
              options={shareTypeOptions}
              value={filters.shareType}
              onChange={setShareType}
            />
            <Select
              id="dividend-company"
              label="Компания"
              className={styles.companyFilter}
              allLabel="Все компании"
              options={companies}
              value={filters.ticker}
              onChange={setTicker}
              searchable
            />
          </div>
          <DividendGapLegend />
          <p className={styles.count} aria-live="polite">
            {!loading && !error && <>Бумаг в выборке <strong>{total}</strong></>}
          </p>
        </div>
        {optionsError && !error && <p role="alert" className={styles.alert}>Не удалось загрузить варианты фильтров.</p>}
        {error && <p role="alert" className={styles.alert}>{error}</p>}
        <Table
          columns={getDividendColumns(periods, filters.sorts ?? [])}
          dataSource={rows}
          loading={loading}
          locale={{ emptyText: error ? 'Данные недоступны' : 'Дивиденды не найдены' }}
          rowKey="ticker"
          pagination={pagination}
          ref={tableRef}
          onChange={onTableChange}
          scroll={{ x: getDividendScrollWidth(periods), y: 'var(--moex-table-height)' }}
        />
      </section>
    </main>
  )
}
