import { dividendYearSortFields, type DividendSort } from '../../api/dividends.types'

export const defaultDividendSorts: DividendSort[] = [{ field: 'paymentStreak', direction: 'desc' }]

export function parseDividendSort(field: unknown, direction: unknown, year?: unknown): DividendSort | undefined {
  if (direction !== 'asc' && direction !== 'desc') return undefined
  if (field === 'ticker' || field === 'company' || field === 'paymentStreak') return { field, direction }

  const yearField = dividendYearSortFields.find((column) => column === field)
  if (yearField && typeof year === 'string' && /^[1-9]\d{3}$/.test(year)) {
    return { field: yearField, direction, year }
  }

  return undefined
}

export function getDividendSortKey({ field, year }: Pick<DividendSort, 'field' | 'year'>): string {
  return year ? field + ':' + year : field
}
