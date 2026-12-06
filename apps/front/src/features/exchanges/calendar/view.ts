import { A_PHONE } from '@/shared/hooks/use-matches-media'
import type { View } from './dates'

/** A phone opens the calendar as a list. A wider screen opens it on its month. */
export function defaultView(): View {
  return window.matchMedia(A_PHONE).matches ? 'agenda' : 'month'
}
