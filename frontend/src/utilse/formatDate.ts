export function formatDate(isoDate: string): string {
  return isoDate.replace(/^\d{2}(\d{2})-(\d{2})-(\d{2})$/, '$3.$2.$1')
}
