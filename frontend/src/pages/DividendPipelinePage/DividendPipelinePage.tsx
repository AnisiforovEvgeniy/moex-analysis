import {
  Controls, Handle, MarkerType, Position, ReactFlow, useNodesState,
  type Edge, type Node, type NodeChangeset, type NodeProps, type ReactFlowInstance, type XYPosition,
} from '@xyflow/react'
import '@xyflow/react/dist/style.css'
import { useQuery } from '@tanstack/react-query'
import { useMemo, useRef, useState } from 'react'
import { Link } from 'react-router'
import { upcomingDividendsQueryOptions, type UpcomingDividend } from '../../api/dividends'
import Select from '../../Components/Select/Select'
import Tooltip from '../../Components/Tooltip/Tooltip'
import { readPipelineShareType, savePipelineShareType } from '../../utilse/dividends/dividendPreferences'
import { shareTypeOptions } from '../../utilse/dividends/getDividendFilterOptions'
import layout from '../../theme/pageLayout.module.css'
import { formatDate } from '../../utilse/formatDate'
import DividendGapHistory from './DividendGapHistory'
import styles from './DividendPipelinePage.module.css'

type PipelineEvent = Omit<UpcomingDividend, 'companyShortName' | 'recordDate'> & {
  company: string
  date: string
}

type CardNode = Node<PipelineEvent & { incoming?: Position; outgoing?: Position }, 'dividend'>
type Slot = { row: number; column: number }

const year = 2027
const amountFormat = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 4 })
const percentFormat = new Intl.NumberFormat('ru-RU', { style: 'percent', maximumFractionDigits: 2 })
const columns = 6
const cardWidth = 224
const liveCardHeight = 196
const rowGap = 34
const columnGap = 34
const inset = 24
const edgeColor = '#527e76'
const defaultViewport = { x: 0, y: 0, zoom: 1 }
const rowWidth = columns * cardWidth + (columns - 1) * columnGap + 2 * inset
const positionStorageKey = 'moex.dividendPipeline.positions.v2'

function DividendCard({ data }: NodeProps<CardNode>) {
  const {
    ticker, company, date, yieldPercent, amount, priceDate,
    gapHistory = [], gapSampleSize, sourceUrl, incoming, outgoing,
  } = data
  const priceNote = priceDate ? 'По цене закрытия от ' + formatDate(priceDate) : undefined

  return (
    <article className={styles.card}>
      {incoming && <Handle className={styles.handle} type="target" position={incoming} />}
      <h3 className={styles.company}>
        <span className={styles.ticker}>{ticker}</span>
        <span>{company}</span>
      </h3>
      <div className={styles.metrics}>
        <dl className={styles.dateMetric}>
          <dt>{amount === undefined ? 'Дата отсечки' : 'Дата закрытия реестра'}</dt>
          <dd><time dateTime={date}>{formatDate(date)}</time></dd>
        </dl>
        {amount !== undefined && (
          <dl className={styles.amount}>
            <dt>Дивиденд на акцию</dt>
            <dd>{amountFormat.format(amount)}</dd>
          </dl>
        )}
        <dl>
          <dt title={priceNote}>Див. доходность</dt>
          <dd className={styles.yield} title={priceNote}>{yieldPercent === null ? '—' : percentFormat.format(yieldPercent / 100)}</dd>
        </dl>
        {gapHistory.length > 0 && (
          <Tooltip title={() => (
            <DividendGapHistory payments={gapHistory} sampleSize={gapSampleSize} />
          )}>
            <div className={styles.gapTrigger + ' nodrag nopan'} tabIndex={0}>
              Срок закрытия гэпа
            </div>
          </Tooltip>
        )}
      </div>
      {sourceUrl && <a className={styles.sourceLink + ' nodrag nopan'} href={sourceUrl} target="_blank" rel="noreferrer">Источник выплаты</a>}
      {outgoing && <Handle className={styles.handle} type="source" position={outgoing} />}
    </article>
  )
}

const nodeTypes = { dividend: DividendCard }

function connectionSide(from: Slot, to: Slot | undefined) {
  if (!to) return undefined
  if (from.row === to.row) return to.column > from.column ? Position.Right : Position.Left
  return Math.min(from.row, to.row) % 2 === 0 ? Position.Right : Position.Left
}

function getSlot(index: number, columnCount: number): Slot {
  const row = Math.floor(index / columnCount)
  const offset = index % columnCount
  return { row, column: row % 2 === 0 ? offset : columnCount - 1 - offset }
}

function getPosition({ column, row }: Slot, cardHeight: number): XYPosition {
  return {
    x: inset + column * (cardWidth + columnGap),
    y: inset + row * (cardHeight + rowGap),
  }
}

function createGraph(events: PipelineEvent[], cardHeight: number) {
  const slots = events.map((_, index) => getSlot(index, columns))

  const defaultNodes: CardNode[] = events.map((event, index) => {
    const slot = slots[index]
    return {
      id: event.ticker + '-' + event.date,
      type: 'dividend',
      position: getPosition(slot, cardHeight),
      style: { width: cardWidth, height: cardHeight },
      data: {
        ...event,
        incoming: connectionSide(slot, slots[index - 1]),
        outgoing: connectionSide(slot, slots[index + 1]),
      },
    }
  })

  const edges: Edge[] = defaultNodes.slice(1).map(({ id }, index) => ({
    id: 'to-' + id,
    source: defaultNodes[index].id,
    target: id,
    type: 'smoothstep',
    selectable: false,
    pathOptions: { offset: 14, borderRadius: 10 },
    markerEnd: { type: MarkerType.ArrowClosed, color: edgeColor, width: 14, height: 14 },
    style: { stroke: edgeColor, strokeWidth: 2.25 },
  }))

  return { defaultNodes, edges }
}

function readPositions(defaultNodes: CardNode[], key: string): Record<string, XYPosition> {
  try {
    const saved: unknown = JSON.parse(localStorage.getItem(key) ?? '{}')
    if (!saved || typeof saved !== 'object') return {}

    return Object.fromEntries(defaultNodes.flatMap(({ id }) => {
      const position = (saved as Record<string, unknown>)[id]
      if (!position || typeof position !== 'object'
        || !('x' in position) || typeof position.x !== 'number' || !Number.isFinite(position.x)
        || !('y' in position) || typeof position.y !== 'number' || !Number.isFinite(position.y)) return []

      return [[id, { x: position.x, y: position.y }] as const]
    }))
  } catch {
    return {}
  }
}

function savePositions(key: string, positions: Record<string, XYPosition>) {
  try {
    localStorage.setItem(key, JSON.stringify(positions))
  } catch {
    // The cards can still be moved when storage is unavailable.
  }
}

function DividendFlow({ events, shareType }: { events: PipelineEvent[]; shareType?: string }) {
  const storageKey = positionStorageKey + '.live-' + year + (shareType ? '.' + shareType : '')
  const { defaultNodes, edges } = useMemo(() => createGraph(events, liveCardHeight), [events])
  const flow = useRef<ReactFlowInstance<CardNode> | null>(null)
  const canvas = useRef<HTMLDivElement>(null)
  const [initialPositions] = useState(() => readPositions(defaultNodes, storageKey))
  const positions = useRef(initialPositions)
  const [initialNodes] = useState(() => defaultNodes.map((node) => ({
    ...node,
    position: initialPositions[node.id] ?? node.position,
  })))
  const [nodes, setNodes, onNodesChange] = useNodesState<CardNode>(initialNodes)

  function changeNodes(changes: NodeChangeset<CardNode>) {
    onNodesChange(changes)
    const moved = changes.getByType('position').flatMap((change) => (
      change.position && !change.dragging ? [[change.id, change.position] as const] : []
    ))
    if (moved.length === 0) return

    positions.current = { ...positions.current, ...Object.fromEntries(moved) }
    savePositions(storageKey, positions.current)
  }

  function showFirstRow(instance: ReactFlowInstance<CardNode>, duration = 0) {
    const width = canvas.current?.clientWidth ?? rowWidth
    const zoom = width >= 960 ? Math.min(1, width / rowWidth) : 1
    void instance.setViewport({ ...defaultViewport, zoom }, { duration })
  }

  function resetLayout() {
    setNodes(defaultNodes)
    positions.current = {}
    savePositions(storageKey, positions.current)
    if (flow.current) showFirstRow(flow.current, 180)
  }

  return (
    <>
      <div className={styles.flowToolbar}>
        <p>Перетаскивай карточки. Чтобы перемещаться по схеме, тяни за фон.</p>
        <button type="button" className={styles.resetButton} onClick={resetLayout}>Сбросить раскладку</button>
      </div>
      <div ref={canvas} className={styles.flow}>
        <ReactFlow
          nodes={nodes}
          edges={edges}
          nodeTypes={nodeTypes}
          onNodesChange={changeNodes}
          onInit={(instance) => {
            flow.current = instance
            showFirstRow(instance)
          }}
          defaultViewport={defaultViewport}
          minZoom={0.1}
          maxZoom={1.6}
          nodesConnectable={false}
          edgesFocusable={false}
          deleteKeyCode={null}
          zoomOnScroll={false}
          zoomOnDoubleClick={false}
          preventScrolling={false}
          ariaLabelConfig={{
            'controls.zoomIn.ariaLabel': 'Приблизить',
            'controls.zoomOut.ariaLabel': 'Отдалить',
            'controls.fitView.ariaLabel': 'Показать всю цепочку',
          }}
          proOptions={{ hideAttribution: true }}
        >
          <Controls position="bottom-right" showInteractive={false} aria-label="Масштаб цепочки" />
        </ReactFlow>
      </div>
    </>
  )
}

export default function DividendPipelinePage() {
  const [shareType, setShareType] = useState(readPipelineShareType)
  const { data, isPending, isError } = useQuery(upcomingDividendsQueryOptions(year))
  const dividends = data?.data ?? []
  const events = (shareType ? dividends.filter((dividend) => dividend.kind === shareType) : dividends)
    .map(({ companyShortName, recordDate, ...dividend }) => ({
      ...dividend, company: companyShortName, date: recordDate,
    }))

  function changeShareType(value: string | undefined) {
    const next = shareTypeOptions.find((option) => option.value === value)?.value
    setShareType(next)
    savePipelineShareType(next)
  }

  return (
    <main className={layout.page}>
      <header className={styles.header}>
        <Link className={styles.backLink} to="/dividends">← Дивиденды</Link>
        <h1 className={layout.heading}>Дивидендный конвейер</h1>
      </header>

      <section className={styles.panel} aria-labelledby="pipeline-heading">
        <div className={styles.panelHeader}>
          <h2 id="pipeline-heading">Цепочка отсечек · {year}</h2>
          <Select
            id="pipeline-share-type"
            label="Тип акции"
            className={styles.shareTypeFilter}
            allLabel="Все типы"
            options={shareTypeOptions}
            value={shareType}
            onChange={changeShareType}
          />
        </div>
        {events.length > 0 && (
          <p className={styles.dataNote}>
            Объявленные отсечки. Доходность рассчитана по последней сохранённой цене закрытия.
          </p>
        )}
        {events.length > 0 && <DividendFlow key={JSON.stringify([shareType, events])} events={events} shareType={shareType} />}
        {isPending && <p className={styles.empty} role="status">Загружаю объявленные отсечки…</p>}
        {isError && <p className={styles.empty} role="alert">Не удалось загрузить объявленные отсечки.</p>}
        {events.length === 0 && !isPending && !isError && (
          <p className={styles.empty} role="status">
            {dividends.length > 0 ? 'Нет объявленных отсечек для выбранного типа акций.' : 'Пока нет данных о выплатах.'}
          </p>
        )}
      </section>
    </main>
  )
}
