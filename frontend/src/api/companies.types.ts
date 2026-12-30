export type CompanyProfitStatus = 'available' | 'missing' | 'restricted' | 'unavailable'

export type CompanyProfit = {
  ticker: string
  companyShortName: string
  sourceUrl: string
  status: CompanyProfitStatus
  points: { year: number; netProfitRub: number | null }[]
}
