import type { DividendPayment, GapStatus } from '../api/dividends.types'
import { formatDate } from './formatDate'

const unavailableLabels: Partial<Record<GapStatus, string>> = {
  announced: 'Выплата объявлена, фактического гэпа пока нет',
  insufficient_data: 'Недостаточно котировок',
  missing_purchase_date: 'Последний день покупки неизвестен',
  missing_ex_session: 'Нет котировок первой сессии после отсечки',
}

export function formatGapDays(payment: DividendPayment) {
  const { gapStatus, sessionsToClose, gapClosedDate, pricesThrough } = payment

  if (gapStatus === 'closed' && sessionsToClose !== null) {
    return {
      label: sessionsToClose + ' дн.',
      tone: sessionsToClose <= 7 ? 'quick' : sessionsToClose <= 20 ? 'medium' : 'slow',
      title: 'Торговых сессий до закрытия: ' + sessionsToClose
        + (gapClosedDate ? '. Закрыт ' + formatDate(gapClosedDate) : ''),
    }
  }

  if (gapStatus === 'open') {
    return {
      label: 'Не закрыт',
      tone: 'open',
      title: pricesThrough ? 'Не закрыт к ' + formatDate(pricesThrough) : 'Не закрыт в доступной истории',
    }
  }

  if (gapStatus === 'no_gap') {
    return { label: '0 дн.', tone: 'quick', title: 'Цена открылась на уровне последнего закрытия до отсечки или выше' }
  }

  return { label: '—', tone: 'neutral', title: unavailableLabels[gapStatus] ?? 'Нет данных' }
}
