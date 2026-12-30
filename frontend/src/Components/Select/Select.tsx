import { Select as AntSelect } from 'antd'
import type { SelectProps } from './Select.types'
import styles from './Select.module.css'

const allOptionValue = 'all'

export default function Select({
  id,
  label,
  className,
  allLabel,
  options,
  value,
  onChange,
  searchable = false,
}: SelectProps) {
  return (
    <div className={[styles.root, className].filter(Boolean).join(' ')}>
      <label htmlFor={id} className={styles.label}>{label}</label>
      <AntSelect<string>
        id={id}
        value={value ?? allOptionValue}
        disabled={options.length === 0}
        showSearch={searchable ? { optionFilterProp: 'label' } : false}
        options={[{ value: allOptionValue, label: allLabel }, ...options]}
        onChange={(next) => onChange(next === allOptionValue ? undefined : next)}
      />
    </div>
  )
}
