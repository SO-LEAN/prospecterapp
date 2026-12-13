import type { OpportunityFigures } from '@/features/dashboard/queries'

/** The figures of an account that has closed no opportunity yet, as the dashboard serves them. */
export const NO_OPPORTUNITY_FIGURES: OpportunityFigures = {
  won: 0,
  lost: 0,
  conversionRate: null,
  stages: [
    { stage: 'discovery', passages: 0, averageDays: null },
    { stage: 'qualification', passages: 0, averageDays: null },
    { stage: 'proposal', passages: 0, averageDays: null },
    { stage: 'clientInterviews', passages: 0, averageDays: null },
    { stage: 'negotiation', passages: 0, averageDays: null },
  ],
  lossReasons: [],
}
