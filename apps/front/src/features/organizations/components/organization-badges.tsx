import { Badge } from '@/shared/ui/badge'
import { CreatedByAnAIBadge } from '@/shared/ui/created-by-an-ai-badge'
import { TemperatureBadge } from '@/shared/ui/temperature-badge'
import type { Organization } from '../queries'

/**
 * Under an organization's name: how warm the relation is, its legal form, its type, and « IA » when an AI started
 * prospecting it.
 */
export function OrganizationBadges({
  organization,
}: {
  organization: Pick<Organization, 'legalIdentity' | 'createdByAnAI' | 'temperature'>
}) {
  const { form, type } = organization.legalIdentity

  return (
    <span className="flex flex-wrap items-center gap-2">
      <TemperatureBadge temperature={organization.temperature} className="text-sm" />
      {form && <Badge variant="secondary">{form}</Badge>}
      {type && <Badge variant="outline">{type}</Badge>}
      {organization.createdByAnAI && <CreatedByAnAIBadge />}
    </span>
  )
}
