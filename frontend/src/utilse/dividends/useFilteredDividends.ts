import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import type { TableProps, TableRef } from 'antd'
import { useLayoutEffect, useRef, useState } from 'react'
import { dividendFilterQueryOptions, dividendQueryOptions } from '../../api/dividends'
import type { DividendFilters, DividendRow } from '../../api/dividends.types'
import { pageSizeOptions, readDividendFilters, readDividendPageSize, saveDividendFilters, saveDividendPageSize } from './dividendPreferences'
import { getDividendFilterOptions, shareTypeOptions } from './getDividendFilterOptions'
import { defaultDividendSorts, getDividendSortKey, parseDividendSort } from './dividendSort'

export function useFilteredDividends() {
  const [{ filters, page, firstPage, pageSize }, setSelection] = useState(() => ({
    filters: readDividendFilters(),
    page: 1,
    firstPage: 1,
    pageSize: readDividendPageSize(),
  }))
  const tableRef = useRef<TableRef>(null)
  const { data: options, isLoadingError: optionsError } = useQuery({
    ...dividendFilterQueryOptions,
    select: getDividendFilterOptions,
  })
  const companies = options?.companies.filter(({ kind }) => !filters.shareType || kind === filters.shareType)
  const ticker = companies?.some(({ value }) => value === filters.ticker) === false ? undefined : filters.ticker
  const activeFilters = { ...filters, ticker }
  const dividends = useInfiniteQuery(dividendQueryOptions(activeFilters, firstPage, pageSize))
  const pages = dividends.data?.pages ?? []
  const currentPage = pages.find(({ meta }) => meta.current_page === page)
  const total = (currentPage ?? pages[0])?.meta.total ?? 0

  useLayoutEffect(() => {
    tableRef.current?.scrollTo({ top: 0 })
  }, [page, filters, pageSize])

  function updateFilters(changes: DividendFilters) {
    const nextFilters = { ...activeFilters, ...changes }
    setSelection((current) => ({ ...current, filters: nextFilters, page: 1, firstPage: 1 }))
    saveDividendFilters(nextFilters)
  }

  function setTicker(ticker: string | undefined) {
    updateFilters({ ticker })
  }

  function setShareType(value: string | undefined) {
    const shareType = shareTypeOptions.find((option) => option.value === value)?.value
    const compatibleTicker = !shareType || options?.companies.some((company) => company.value === ticker && company.kind === shareType)
    updateFilters({ shareType, ticker: compatibleTicker ? ticker : undefined })
  }

  function changePage(nextPage: number, nextPageSize = pageSize) {
    if (nextPageSize !== pageSize) {
      setSelection((current) => ({ ...current, page: 1, firstPage: 1, pageSize: nextPageSize }))
      saveDividendPageSize(nextPageSize)
      return
    }
    if (page === nextPage) return

    if (!dividends.isPlaceholderData && pages.some(({ meta }) => meta.current_page === nextPage)) {
      setSelection((current) => ({ ...current, page: nextPage }))
      return
    }

    if (!dividends.isFetching && !dividends.isPlaceholderData && dividends.hasNextPage
      && nextPage === (pages.at(-1)?.meta.current_page ?? 0) + 1) {
      setSelection((current) => ({ ...current, page: nextPage }))
      void dividends.fetchNextPage({ cancelRefetch: false })
      return
    }

    setSelection((current) => ({ ...current, page: nextPage, firstPage: nextPage }))
  }

  const onTableChange: NonNullable<TableProps<DividendRow>['onChange']> = (_, __, sorter, { action }) => {
    if (action !== 'sort') return

    const selected = (Array.isArray(sorter) ? sorter : [sorter]).flatMap(({ columnKey, order }) => {
      const [field, year] = String(columnKey).split(':')
      const direction = order === 'ascend' ? 'asc' : order === 'descend' ? 'desc' : undefined
      return parseDividendSort(field, direction, year) ?? []
    })

    const pending = new Map(selected.map((sort) => [getDividendSortKey(sort), sort]))
    const sorts = (filters.sorts ?? []).flatMap((sort) => {
      const key = getDividendSortKey(sort)
      const current = pending.get(key)
      pending.delete(key)
      return current ?? []
    })
    sorts.push(...pending.values())
    updateFilters({ sorts: sorts.length ? sorts : defaultDividendSorts })
  }

  return {
    filters: activeFilters,
    periods: options?.periods ?? [],
    companies: companies ?? [],
    shareTypeOptions,
    setShareType,
    setTicker,
    rows: currentPage?.data ?? [],
    loading: dividends.isPending || (dividends.isFetching && currentPage === undefined),
    error: dividends.error?.message,
    optionsError,
    total,
    pagination: {
      current: page,
      total,
      pageSize,
      pageSizeOptions,
      showSizeChanger: {
        'aria-label': 'Строк на странице',
        getPopupContainer: (trigger: HTMLElement) => trigger.ownerDocument.body,
        popupMatchSelectWidth: true,
        showSearch: false,
      },
      locale: { items_per_page: 'строк' },
      onChange: changePage,
    },
    tableRef,
    onTableChange,
  }
}
