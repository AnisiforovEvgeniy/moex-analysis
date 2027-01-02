import { Tooltip as AntTooltip, type TooltipProps } from 'antd'
import styles from './Tooltip.module.css'

export default function Tooltip({ children, title }: Pick<TooltipProps, 'children' | 'title'>) {
  return (
    <AntTooltip
      title={title}
      trigger={['hover', 'focus']}
      color="var(--moex-surface)"
      classNames={{ root: styles.root, container: styles.container }}
    >
      {children}
    </AntTooltip>
  )
}
