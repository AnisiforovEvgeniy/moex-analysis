import { queryOptions } from '@tanstack/react-query'
import type { CompanyProfit } from './companies.types'

export function companyProfitQueryOptions(ticker: string) {
  return queryOptions({
    queryKey: ['company-profit', ticker],
    queryFn: async ({ signal }): Promise<CompanyProfit> => {
      const response = await fetch('/api/v1/companies/' + encodeURIComponent(ticker) + '/profit', {
        headers: { Accept: 'application/json' },
        signal,
      })

      if (response.status === 404) throw new Error('Компания не найдена.')
      if (!response.ok) throw new Error('Не удалось загрузить данные компании.')

      return response.json()
    },
    staleTime: 5 * 60_000,
    retry: false,
  })
}
