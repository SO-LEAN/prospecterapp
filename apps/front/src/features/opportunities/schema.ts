import { z } from 'zod'
import type { components } from '@/shared/api/schema'
import { orNull, text } from '@/shared/forms/text'
import { i18n } from '@/shared/i18n'
import { CENTS_IN_A_EURO } from '@/shared/lib/format'
import type { Opportunity } from './queries'

type LossInput = components['schemas']['LossInput']
export type LossReason = NonNullable<LossInput['reason']>

export const LOSS_REASONS = [
  'price',
  'timing',
  'anotherCandidateChosen',
  'projectAbandoned',
  'other',
] as const satisfies readonly LossReason[]

const MAX_COMMENT = 500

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

const days = z
  .string()
  .refine((value) => value === '' || (Number.isInteger(Number(value)) && Number(value) >= 1), {
    error: () => i18n.t('refusals.invalidDuration'),
  })

const euros = z.string().refine((value) => value === '' || Number(value) * CENTS_IN_A_EURO >= 1, {
  error: () => i18n.t('refusals.invalidDailyRate'),
})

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

export const revisionOf = (opportunity: Revised): RevisionValues => ({
  name: opportunity.name,
  dailyRate: typeof opportunity.dailyRate === 'number' ? String(opportunity.dailyRate / CENTS_IN_A_EURO) : '',
  startsOn: opportunity.startsOn ?? '',
  days: typeof opportunity.days === 'number' ? String(opportunity.days) : '',
  notes: opportunity.notes ?? '',
})

const numberOrNull = (value: string) => (value === '' ? null : Number(value))

/**
 * The API takes off what a revision leaves out, so the revision sends back the end client and the interlocutor the
 * opportunity names.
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
