import { useSuspenseQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatMoment } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { type OrganizationToFollowUp, whoToFollowUpQuery } from '../queries'

/** The lines « À relancer » shows before « Voir tout », as « À traiter » does. */
const FIRST_LINES = 5

/**
 * « À relancer » on « Aujourd’hui »: the organizations I let cool down. Each line says why, a missed call or how long
 * it has been quiet, and leads to the organization's page. It shows the first five, then unfolds the others in place.
 */
export function ToFollowUpCard() {
  const { t } = useTranslation()
  const title = useId()
  const { data } = useSuspenseQuery(whoToFollowUpQuery())
  const [unfolded, setUnfolded] = useState(false)
  const shown = unfolded ? data.items : data.items.slice(0, FIRST_LINES)

  return (
    <Card role="region" aria-labelledby={title}>
      <CardHeader>
        <CardTitle id={title}>{t('toFollowUp.title')}</CardTitle>
        <CardDescription>{t('toFollowUp.description', { count: data.quietForDays })}</CardDescription>
        {data.items.length > 0 && (
          <CardAction>
            <Badge variant="secondary" className="tabular-nums">
              <span aria-hidden>{data.items.length}</span>
              <span className="sr-only">{t('toFollowUp.count', { count: data.items.length })}</span>
            </Badge>
          </CardAction>
        )}
      </CardHeader>
      <CardContent>
        {data.items.length === 0 ? (
          <p className="text-muted-foreground text-sm">
            {t('toFollowUp.nobody', { count: data.quietForDays })}
          </p>
        ) : (
          <ul className="divide-y">
            {shown.map((organization) => (
              <li key={organization.id} className="flex items-baseline justify-between gap-4 py-2 text-sm">
                <Link
                  to="/organizations/$organizationId"
                  params={{ organizationId: organization.id }}
                  className="font-medium hover:underline"
                >
                  {organization.name}
                </Link>
                <WhyToFollowUp organization={organization} />
              </li>
            ))}
          </ul>
        )}
        {data.items.length > FIRST_LINES && (
          <Button variant="ghost" size="sm" className="mt-2" onClick={() => setUnfolded((was) => !was)}>
            {unfolded ? t('toProcess.fold') : t('toProcess.seeAll', { count: data.items.length })}
          </Button>
        )}
      </CardContent>
    </Card>
  )
}

/** Why the organization is to follow up: the missed call and its moment, or how long it has been quiet. */
function WhyToFollowUp({ organization }: { organization: OrganizationToFollowUp }) {
  const { t } = useTranslation()

  return (
    <span className="text-muted-foreground">
      {organization.reason === 'missedCall' && organization.missedCallAt
        ? t('toFollowUp.missedCall', { moment: formatMoment(organization.missedCallAt) })
        : t('toFollowUp.quiet', { count: organization.quietDays ?? 0 })}
    </span>
  )
}
