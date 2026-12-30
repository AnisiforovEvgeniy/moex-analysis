import { infiniteQueryOptions, queryOptions } from '@tanstack/react-query'
import type { DividendFilters, DividendFilterOptions, DividendPage } from './dividends.types'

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

export function dividendQueryOptions(filters: DividendFilters, firstPage: number, pageSize: number) {
  return infiniteQueryOptions({
    queryKey: ['dividends', filters, firstPage, pageSize] as const,
    initialPageParam: firstPage,
    queryFn: ({ signal, pageParam, queryKey: [, requestFilters, , requestPageSize] }) => {
      const query = new URLSearchParams({ per_page: String(requestPageSize), page: String(pageParam) })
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
    getNextPageParam: ({ meta }) =>
      meta.current_page < meta.last_page ? meta.current_page + 1 : undefined,
    placeholderData: (data, previous) => {
      const previousFilters = previous?.queryKey[1]
      return previousFilters?.ticker === filters.ticker
        && previousFilters?.shareType === filters.shareType
        && JSON.stringify(previousFilters?.sorts) === JSON.stringify(filters.sorts)
        && previous?.queryKey[3] === pageSize
        ? data
        : undefined
    },
    staleTime: 60_000,
    retry: 1,
  })
}
