import { Table as AntTable, type TableProps, type TableRef } from 'antd'
import type { Ref } from 'react'
import styles from './Table.module.css'

export default function Table<Row extends object>({ className, ...props }: TableProps<Row> & { ref?: Ref<TableRef> }) {
  return <AntTable<Row> {...props} className={[styles.root, className].filter(Boolean).join(' ')} />
}
