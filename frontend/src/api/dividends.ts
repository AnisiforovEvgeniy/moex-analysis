import { queryOptions } from '@tanstack/react-query'
import type { DividendFilters, DividendFilterOptions, DividendPage, DividendPayment } from './dividends.types'

async function requestDividends<T>(path: string, signal: AbortSignal): Promise<T> {
  const response = await fetch(path, { headers: { Accept: 'application/json' }, signal })
  if (!response.ok) {
    throw new Error('Не удалось загрузить дивиденды (HTTP ' + response.status + ').')
  }

  return response.json()
}

export const dividendFilterQueryOptions = queryOptions({
  queryKey: ['dividend-filters'],
  queryFn: ({ signal }) => requestDividends<DividendFilterOptions>('/api/v1/dividends/filters', signal),
  staleTime: 60_000,
  retry: 1,
})

export function dividendQueryOptions(filters: DividendFilters, page: number, pageSize: number) {
  return queryOptions({
    queryKey: ['dividends', filters, page, pageSize] as const,
    queryFn: ({ signal, queryKey: [, requestFilters, requestPage, requestPageSize] }) => {
      const query = new URLSearchParams({ per_page: String(requestPageSize), page: String(requestPage) })
      if (requestFilters.ticker !== undefined) query.set('ticker', requestFilters.ticker)
      if (requestFilters.shareType !== undefined) query.set('share_type', requestFilters.shareType)

      requestFilters.sorts?.forEach(({ field, direction, year }, index) => {
        const key = 'sorts[' + index + ']'
        query.set(key + '[field]', field)
        query.set(key + '[direction]', direction)
        if (year) query.set(key + '[year]', year)
      })

      return requestDividends<DividendPage>('/api/v1/dividends/matrix?' + query, signal)
    },

    placeholderData: (data, previous) => {
      const previousFilters = previous?.queryKey[1]
      return previousFilters?.ticker === filters.ticker
        && previousFilters?.shareType === filters.shareType
        && JSON.stringify(previousFilters?.sorts) === JSON.stringify(filters.sorts)
        && previous?.queryKey[3] === pageSize
        ? data && { ...data, data: [] }
        : undefined
    },
    staleTime: 60_000,
    retry: 1,
  })
}

export type UpcomingDividend = {
  id: string
  ticker: string
  companyShortName: string
  kind: string
  recordDate: string
  amount: number
  currency: string
  yieldPercent: number | null
  priceDate: string | null
  medianGapSessions: number | null
  gapSampleSize: number
  gapHistory: DividendPayment[]
  sourceUrl: string
}

export function upcomingDividendsQueryOptions(year: number) {
  return queryOptions({
    queryKey: ['upcoming-dividends', year],
    queryFn: ({ signal }) =>
      requestDividends<{ data: UpcomingDividend[] }>('/api/v1/dividends/upcoming?year=' + year, signal),
    staleTime: 60_000,
    retry: 1,
  })
}
