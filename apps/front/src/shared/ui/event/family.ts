import { cn } from '@/shared/lib/utils'
import type { Channel } from './channel'
import type { ExchangeStatus } from './status-mark'

/** The written channels share one tint and differ by their icon. */
export type ExchangeFamily = 'call' | 'meeting' | 'video' | 'written'

export const FAMILY_OF_CHANNEL: Record<Channel, ExchangeFamily> = {
  call: 'call',
  meeting: 'meeting',
  videoCall: 'video',
  email: 'written',
  sms: 'written',
  linkedIn: 'written',
  malt: 'written',
  other: 'written',
}

export const LATE_EDGE = 'border-l-4 border-l-destructive'

export const TEXT_TINTS: Record<ExchangeFamily, string> = {
  call: 'text-event-call',
  meeting: 'text-event-meeting',
  video: 'text-event-video',
  written: 'text-event-written',
}

export const SOLID_TINTS: Record<ExchangeFamily, string> = {
  call: 'bg-event-call text-primary-foreground',
  meeting: 'bg-event-meeting text-primary-foreground',
  video: 'bg-event-video text-primary-foreground',
  written: 'bg-event-written text-primary-foreground',
}

export const SOFT_TINTS: Record<ExchangeFamily, string> = {
  call: 'bg-event-call-soft text-event-call',
  meeting: 'bg-event-meeting-soft text-event-meeting',
  video: 'bg-event-video-soft text-event-video',
  written: 'bg-event-written-soft text-event-written',
}

/** The colour says the channel, the material says the status. */
export const STATUS_MATERIALS: Record<ExchangeStatus, (family: ExchangeFamily) => string> = {
  planned: (family) => SOLID_TINTS[family],
  done: (family) => SOFT_TINTS[family],
  missed: (family) => cn('missed-hatching border-l-2 border-destructive', TEXT_TINTS[family]),
  cancelled: () => 'border border-dashed border-muted-foreground/60 text-muted-foreground line-through',
}
