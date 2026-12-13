import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { formatNumber, formatPercent } from '@/shared/lib/format'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import type { OpportunityFigures as Figures } from '../queries'

type Props = { figures: Figures }

type Stage = Figures['stages'][number]
type LossReason = Figures['lossReasons'][number]

/**
 * « Opportunités »: what my opportunities teach, as Reporting counts it. The conversion rate, each stage's average
 * time in the order of the pipeline, and the loss reasons, the most frequent first. The SPA computes none of them.
 */
export function OpportunityFigures({ figures }: Props) {
  const { t } = useTranslation()
  const title = useId()

  return (
    <Card role="region" aria-labelledby={title}>
      <CardHeader>
        <CardTitle id={title}>{t('dashboard.opportunities.title')}</CardTitle>
      </CardHeader>
      <CardContent className="grid gap-4 sm:grid-cols-3">
        <ConversionRate figures={figures} />
        <AverageTimeByStage stages={figures.stages} />
        <LossReasons reasons={figures.lossReasons} />
      </CardContent>
    </Card>
  )
}

function ConversionRate({ figures: { won, lost, conversionRate } }: Props) {
  const { t } = useTranslation()

  if (conversionRate === null || conversionRate === undefined) {
    return <p className="text-muted-foreground text-sm">{t('dashboard.opportunities.nothingClosed')}</p>
  }

  return (
    <p className="text-sm">
      <span className="block font-semibold text-2xl tabular-nums">{formatPercent(conversionRate)}</span>{' '}
      <span className="text-muted-foreground">
        {t('dashboard.opportunities.conversionRate', {
          won: t('dashboard.opportunities.won', { count: won }),
          lost: t('dashboard.opportunities.lost', { count: lost }),
        })}
      </span>
    </p>
  )
}

function AverageTimeByStage({ stages }: { stages: Stage[] }) {
  const { t } = useTranslation()
  const heading = useId()

  return (
    <div className="space-y-1 text-sm">
      <h3 id={heading} className="font-medium">
        {t('dashboard.opportunities.averageTimeByStage')}
      </h3>
      <ul aria-labelledby={heading} className="space-y-0.5 text-muted-foreground">
        {stages.map(({ stage, averageDays }) => (
          <li key={stage}>
            {t('dashboard.opportunities.stageTime', {
              stage: t(`dashboard.opportunities.stages.${stage}`),
              time:
                averageDays === null || averageDays === undefined
                  ? t('dashboard.opportunities.noPassage')
                  : t('dashboard.opportunities.days', {
                      count: averageDays,
                      days: formatNumber(averageDays),
                    }),
            })}
          </li>
        ))}
      </ul>
    </div>
  )
}

function LossReasons({ reasons }: { reasons: LossReason[] }) {
  const { t } = useTranslation()
  const heading = useId()

  return (
    <div className="space-y-1 text-sm">
      <h3 id={heading} className="font-medium">
        {t('dashboard.opportunities.lossReasons')}
      </h3>
      {reasons.length === 0 ? (
        <p className="text-muted-foreground">{t('dashboard.opportunities.nothingLost')}</p>
      ) : (
        <ul aria-labelledby={heading} className="space-y-0.5 text-muted-foreground">
          {reasons.map(({ reason, opportunities }) => (
            <li key={reason}>
              {t('dashboard.opportunities.lossReason', {
                reason: t(`dashboard.opportunities.reasons.${reason}`),
                opportunities: formatNumber(opportunities),
              })}
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
