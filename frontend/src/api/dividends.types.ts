export type GapStatus =
  | 'announced'
  | 'closed'
  | 'open'
  | 'no_gap'
  | 'insufficient_data'
  | 'missing_purchase_date'
  | 'missing_ex_session'

export type DividendPayment = {
  id: string
  exDate: string | null
  recordDate: string
  yieldPercent: number | null
  amount: number
  currency: string
  gapStatus: GapStatus
  gapClosedDate: string | null
  sessionsToClose: number | null
  pricesThrough: string | null
}

export type DividendRow = {
  ticker: string
  companyShortName: string
  paymentStreak: { years: number; from: number | null; through: number | null }
  payments: Partial<Record<string, DividendPayment[]>>
}

export type DividendPage = {
  data: DividendRow[]
  meta: { current_page: number; last_page: number; total: number }
}

export const dividendYearSortFields = ['yieldPercent', 'exDate', 'sessionsToClose'] as const

export type DividendSort = { direction: 'asc' | 'desc' } & (
  | { field: 'ticker' | 'company' | 'paymentStreak'; year?: never }
  | { field: typeof dividendYearSortFields[number]; year: string }
)

export type ShareType = 'common_share' | 'preferred_share'

export type DividendFilters = { ticker?: string; sorts?: DividendSort[]; shareType?: ShareType }

export type DividendFilterOptions = {
  years: string[]
  hasUndated: boolean
  companies: { ticker: string; company: string; companyShortName: string; kind: string }[]
}
