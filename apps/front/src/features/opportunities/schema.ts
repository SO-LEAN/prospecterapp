import { z } from 'zod'
import type { components } from '@/shared/api/schema'
import { orNull, text } from '@/shared/forms/text'
import { i18n } from '@/shared/i18n'
import { CENTS_IN_A_EURO } from '@/shared/lib/format'
import type { Opportunity } from './queries'

type LossInput = components['schemas']['LossInput']
export type LossReason = NonNullable<LossInput['reason']>

/** The reasons a member gives for a loss, in the order the form offers them. */
export const LOSS_REASONS = [
  'price',
  'timing',
  'anotherCandidateChosen',
  'projectAbandoned',
  'other',
] as const satisfies readonly LossReason[]

const MAX_COMMENT = 500

/** Mirrors the API's `LossInput`: a known reason, and a comment of 500 characters at most, which may be left blank. */
export const lossSchema = z.object({
  reason: z.enum(LOSS_REASONS, { error: () => i18n.t('refusals.lossWithoutReason') }),
  comment: text(MAX_COMMENT),
})

export type LossValues = z.input<typeof lossSchema>

export const toLossInput = (values: LossValues): LossInput => ({
  reason: values.reason,
  comment: orNull(values.comment),
})

type RevisionInput = components['schemas']['OpportunityRevisionInput']
type Revised = Pick<
  Opportunity,
  'name' | 'endClient' | 'interlocutor' | 'dailyRate' | 'startsOn' | 'days' | 'notes'
>

/** Blank, or a whole number of days, one at least. */
const days = z
  .string()
  .refine((value) => value === '' || (Number.isInteger(Number(value)) && Number(value) >= 1), {
    error: () => i18n.t('refusals.invalidDuration'),
  })

/** Blank, or an amount in euros of one cent at least. */
const euros = z.string().refine((value) => value === '' || Number(value) * CENTS_IN_A_EURO >= 1, {
  error: () => i18n.t('refusals.invalidDailyRate'),
})

/** The name the member gives an opportunity they open, and the organization they open it with. */
export const openingSchema = z.object({
  name: z
    .string()
    .trim()
    .min(1, { error: () => i18n.t('refusals.opportunityWithoutName') }),
  organizationId: z.string(),
})

export type OpeningValues = z.input<typeof openingSchema>

export const openingFields = ['name', 'organizationId'] as const

const MAX_NOTES = 5000

/**
 * Mirrors the API's `OpportunityRevisionInput` for what the form corrects: a name, a daily rate in euros, a start day,
 * a duration in days and notes of 5,000 characters at most. Each of them but the name is left blank to take it off.
 */
export const revisionSchema = z.object({
  name: z
    .string()
    .trim()
    .min(1, { error: () => i18n.t('refusals.opportunityWithoutName') }),
  dailyRate: euros,
  startsOn: z.string(),
  days,
  notes: text(MAX_NOTES),
})

export type RevisionValues = z.input<typeof revisionSchema>

export const revisionFields = ['name', 'dailyRate', 'startsOn', 'days', 'notes'] as const

/** The opportunity as it is, in the form's words: its daily rate in euros. */
export const revisionOf = (opportunity: Revised): RevisionValues => ({
  name: opportunity.name,
  dailyRate: typeof opportunity.dailyRate === 'number' ? String(opportunity.dailyRate / CENTS_IN_A_EURO) : '',
  startsOn: opportunity.startsOn ?? '',
  days: typeof opportunity.days === 'number' ? String(opportunity.days) : '',
  notes: opportunity.notes ?? '',
})

const numberOrNull = (value: string) => (value === '' ? null : Number(value))

/**
 * The revision to send. The API takes off what a revision leaves out, so it sends back the end client and the
 * interlocutor the opportunity names.
 */
export const toRevisionInput = (values: RevisionValues, opportunity: Revised): RevisionInput => ({
  name: values.name,
  endClientId: opportunity.endClient?.id ?? null,
  interlocutorId: opportunity.interlocutor?.id ?? null,
  dailyRate: values.dailyRate === '' ? null : Math.round(Number(values.dailyRate) * CENTS_IN_A_EURO),
  startsOn: orNull(values.startsOn),
  days: numberOrNull(values.days),
  notes: orNull(values.notes),
})
