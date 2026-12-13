import { z } from 'zod'
import type { components } from '@/shared/api/schema'
import { orNull, text } from '@/shared/forms/text'
import { i18n } from '@/shared/i18n'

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
