import { A_PHONE } from '@/shared/hooks/use-matches-media'
import type { View } from './dates'

export function defaultView(): View {
  return window.matchMedia(A_PHONE).matches ? 'agenda' : 'month'
}
