export type ChartPoint = {
  label: string
  value: number | null
}

export type ChartProps = {
  type: 'column'
  seriesName: string
  points: ChartPoint[]
  unit: string
}
