import { useSuspenseQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { partyName } from '../../queries'
import { sleepingOpportunitiesQuery } from '../queries'

/**
 * « Opportunités qui dorment » on « Aujourd’hui »: the open opportunities nothing happened to for a while. Each line
 * says with whom, at which stage and for how long it sleeps, and opens the opportunity on the pipeline.
 */
export function SleepingOpportunitiesCard() {
  const { t } = useTranslation()
  const title = useId()
  const { data } = useSuspenseQuery(sleepingOpportunitiesQuery())

  return (
    <Card role="region" aria-labelledby={title}>
      <CardHeader>
        <CardTitle id={title}>{t('sleepingOpportunities.title')}</CardTitle>
      </CardHeader>
      <CardContent>
        {data.items.length === 0 ? (
          <p className="text-muted-foreground text-sm">
            {t('sleepingOpportunities.none', { count: data.asleepAfterDays })}
          </p>
        ) : (
          <ul className="divide-y">
            {data.items.map((opportunity) => (
              <li key={opportunity.id} className="flex items-baseline justify-between gap-4 py-2 text-sm">
                <span className="flex flex-col">
                  <Link
                    to="/pipeline"
                    search={{ opportunity: opportunity.id }}
                    className="font-medium hover:underline"
                  >
                    {opportunity.name}
                  </Link>
                  <span className="text-muted-foreground">
                    {t('sleepingOpportunities.where', {
                      organization: partyName(opportunity.organization, t),
                      stage: t(`pipeline.stages.${opportunity.stage}`),
                    })}
                  </span>
                </span>
                <span className="text-muted-foreground">
                  {t('sleepingOpportunities.asleep', { count: opportunity.daysAsleep })}
                </span>
              </li>
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  )
}
