import type { DividendFilters, DividendSort, ShareType } from '../../api/dividends.types'
import { defaultDividendSorts, parseDividendSort } from './dividendSort'
import { shareTypeOptions } from './getDividendFilterOptions'

export const pageSizeOptions = [10, 25, 50, 100]

const defaultPageSize = 25
const defaultShareType: ShareType = 'common_share'
const pageSizeStorageKey = 'moex.dividends.pageSize'
const filtersStorageKey = 'moex.dividends.filters'
const pipelineShareTypeStorageKey = 'moex.dividendPipeline.shareType'

function readPreference(key: string): string | null {
  try {
    return window.localStorage.getItem(key)
  } catch {
    return null
  }
}

function writePreference(key: string, value: string) {
  try {
    window.localStorage.setItem(key, value)
  } catch {
    // The table still works when browser storage is unavailable.
  }
}

export function readDividendPageSize(): number {
  const size = Number(readPreference(pageSizeStorageKey))
  return pageSizeOptions.includes(size) ? size : defaultPageSize
}

export function saveDividendPageSize(size: number) {
  writePreference(pageSizeStorageKey, String(size))
}

export function readPipelineShareType(): ShareType | undefined {
  const saved = readPreference(pipelineShareTypeStorageKey)
  if (saved === '') return undefined
  return shareTypeOptions.find(({ value }) => value === saved)?.value ?? defaultShareType
}

export function savePipelineShareType(shareType: ShareType | undefined) {
  writePreference(pipelineShareTypeStorageKey, shareType ?? '')
}

function readSort(value: unknown): DividendSort | undefined {
  if (value === null) return undefined

  if (typeof value === 'object' && value !== null && 'field' in value && 'direction' in value) {
    return parseDividendSort(value.field, value.direction, 'year' in value ? value.year : undefined)
  }

  return undefined
}

export function readDividendFilters(): DividendFilters {
  let saved: unknown

  try {
    saved = JSON.parse(readPreference(filtersStorageKey) ?? 'null')
  } catch {
    return { sorts: defaultDividendSorts, shareType: defaultShareType }
  }

  if (typeof saved !== 'object' || saved === null) {
    return { sorts: defaultDividendSorts, shareType: defaultShareType }
  }

  const { ticker, sorts, sort, shareType } = saved as Partial<Record<keyof DividendFilters | 'sort', unknown>>
  const legacySort = readSort(sort)
  const savedSorts = Array.isArray(sorts)
    ? sorts.flatMap((entry) => readSort(entry) ?? [])
    : legacySort && !(legacySort.field === 'ticker' && legacySort.direction === 'asc') ? [legacySort] : []
  return {
    ticker: typeof ticker === 'string' && /^[A-Z0-9][A-Z0-9._-]{0,35}$/.test(ticker) ? ticker : undefined,
    sorts: savedSorts.length ? savedSorts : defaultDividendSorts,
    shareType: shareType === null ? undefined : (shareType === 'preferred_share' ? shareType : defaultShareType),
  }
}

export function saveDividendFilters({ ticker, sorts, shareType }: DividendFilters) {
  writePreference(filtersStorageKey, JSON.stringify({
    ticker: ticker ?? null,
    sorts: sorts ?? defaultDividendSorts,
    shareType: shareType ?? null,
  }))
}
