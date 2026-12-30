import type { DividendFilterOptions, ShareType } from '../../api/dividends.types'

export const shareTypeOptions: { value: ShareType; label: string }[] = [
  { value: 'common_share', label: 'Обыкновенные' },
  { value: 'preferred_share', label: 'Привилегированные' },
]

export function getDividendFilterOptions({ years, hasUndated, companies: issuers }: DividendFilterOptions) {
  const nameCounts = new Map<string, number>()
  for (const { companyShortName } of issuers) {
    nameCounts.set(companyShortName, (nameCounts.get(companyShortName) ?? 0) + 1)
  }

  const companies = issuers.map(({ ticker, companyShortName, kind }) => ({
    value: ticker,
    label: (nameCounts.get(companyShortName) ?? 0) > 1 ? companyShortName + ' (' + ticker + ')' : companyShortName,
    kind,
  })).sort((a, b) => a.label.localeCompare(b.label, 'ru'))

  return { periods: hasUndated ? [...years, 'undated'] : years, companies }
}
