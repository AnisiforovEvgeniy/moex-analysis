export type SelectProps = {
  id: string
  label: string
  className?: string
  allLabel: string
  options: { value: string; label: string }[]
  value?: string
  onChange: (value: string | undefined) => void
  searchable?: boolean
}
