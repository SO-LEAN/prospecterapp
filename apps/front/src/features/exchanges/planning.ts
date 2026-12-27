import type { DefaultValues } from 'react-hook-form'
import { z } from 'zod'
import { orNull, text } from '@/shared/forms/text'
import { i18n } from '@/shared/i18n'
import { type Moment, PLANNED_CHANNELS, type PlannedExchangeInput } from './queries'
import { ITSELF, localMoment } from './schema'
import { isTheLinkAWebAddress, linkRefused, venueFields, venueOf } from './venue'

const MAX_TEXT = 5000
const QUARTER_MS = 15 * 60_000
const SHORTEST = 5
/** In minutes (ADR 0111). */
export const LONGEST = 8 * 60
/** In minutes. */
export const USUAL_DURATION = 30

/** In minutes. */
export const QUICK_DURATIONS = [15, 30, 60, 120] as const

export const nextQuarterHour = (now: Date) =>
  new Date(Math.ceil((now.getTime() + 1) / QUARTER_MS) * QUARTER_MS)

const momentOf = (values: { date: string; time: string }) => new Date(`${values.date}T${values.time}`)

export const planSchema = z
  .object({
    channel: z.enum(PLANNED_CHANNELS, { error: () => i18n.t('exchanges.chooseChannel') }),
    date: z.string().min(1, { error: () => i18n.t('validation.required') }),
    time: z.string().min(1, { error: () => i18n.t('validation.required') }),
    durationInMinutes: z
      .number({ error: () => i18n.t('exchanges.chooseDuration') })
      .int()
      .min(SHORTEST, { error: () => i18n.t('exchanges.chooseDuration') })
      .max(LONGEST, { error: () => i18n.t('exchanges.chooseDuration') }),
    text: text(MAX_TEXT),
    ...venueFields,
    meetLink: z.boolean(),
    personId: z.string(),
  })
  .refine((values) => momentOf(values).getTime() > Date.now(), {
    path: ['time'],
    error: () => i18n.t('exchanges.inThePast'),
  })
  .refine(isTheLinkAWebAddress, linkRefused)

export type PlanValues = z.input<typeof planSchema>

export const planFields = [
  'channel',
  'date',
  'time',
  'durationInMinutes',
  'text',
  'place',
  'link',
  'personId',
] as const

/** The API checks the duration's bounds, and names the field `duration` when it refuses it. */
export const moveSchema = z
  .object({
    date: z.string().min(1, { error: () => i18n.t('validation.required') }),
    time: z.string().min(1, { error: () => i18n.t('validation.required') }),
    duration: z.number({ error: () => i18n.t('exchanges.chooseDuration') }),
  })
  .refine((values) => momentOf(values).getTime() > Date.now(), {
    path: ['time'],
    error: () => i18n.t('exchanges.inThePast'),
  })

export type MoveValues = z.input<typeof moveSchema>

export const moveFields = ['date', 'time', 'duration'] as const

/** The API keeps the duration it is not sent. */
export const toMoment = (values: MoveValues, currentDuration?: number | null): Moment => ({
  occurredAt: momentOf(values).toISOString(),
  durationInMinutes: values.duration === currentDuration ? null : values.duration,
})

/** In the browser's time zone. */
export const dateAndTimeOf = (moment: Date) => {
  const [date = '', time = ''] = localMoment(moment).split('T')
  return { date, time }
}

export type Slot = { startsAt: Date; durationInMinutes: number }

export const newPlan = (
  now: Date,
  proposedPlace = '',
  slot: Slot = { startsAt: nextQuarterHour(now), durationInMinutes: USUAL_DURATION },
): DefaultValues<PlanValues> => ({
  ...dateAndTimeOf(slot.startsAt),
  durationInMinutes: slot.durationInMinutes,
  text: '',
  place: proposedPlace,
  link: '',
  meetLink: true,
  personId: ITSELF,
})

export const slotOf = (values: Partial<PlanValues>) => {
  if (!values.date || !values.time) {
    return null
  }
  const minutes = Number(values.durationInMinutes)
  const startsAt = momentOf({ date: values.date, time: values.time })

  return Number.isNaN(startsAt.getTime()) || !(minutes >= SHORTEST && minutes <= LONGEST)
    ? null
    : { startsAt: startsAt.toISOString(), durationInMinutes: minutes }
}

export const isAMeetLinkOffered = (values: Pick<PlanValues, 'channel' | 'link'>, googleConnected: boolean) =>
  googleConnected && values.channel === 'videoCall' && values.link.trim() === ''

export const toPlannedExchange = (values: PlanValues, googleConnected: boolean): PlannedExchangeInput => ({
  channel: values.channel,
  occurredAt: momentOf(values).toISOString(),
  durationInMinutes: Number(values.durationInMinutes),
  text: orNull(values.text),
  ...venueOf(values),
  linkRequested: values.meetLink && isAMeetLinkOffered(values, googleConnected),
})

export const endOf = (startsAt: string, durationInMinutes: number) =>
  new Date(new Date(startsAt).getTime() + durationInMinutes * 60_000).toISOString()
