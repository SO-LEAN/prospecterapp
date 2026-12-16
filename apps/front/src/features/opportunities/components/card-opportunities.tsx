import { useQuery } from '@tanstack/react-query'
import { Plus } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { organizationOpportunitiesQuery } from '../queries'
import { OpenOpportunityDialog, type Proposed } from './open-opportunity-dialog'
import { OpportunitiesSection } from './opportunities-section'

type Props = {
  organization: { id: string; name: string }
  /** The link that opens an opportunity with the organization, while the card offers it. */
  openOpportunity: Link | undefined
}

/** The section of an organization's card that lists its opportunities, and opens one with it. */
export function OrganizationOpportunities({ organization, openOpportunity }: Props) {
  const { data } = useQuery(organizationOpportunitiesQuery(organization.id))

  if (!data) return null

  return (
    <OpportunitiesSection
      opportunities={data.items}
      action={
        openOpportunity && (
          <OpenAnOpportunity link={openOpportunity} proposed={{ organizations: [organization] }} />
        )
      }
    />
  )
}

/** « Ouvrir une opportunité », and the dialog it opens with what the card proposes. */
function OpenAnOpportunity({ link, proposed }: { link: Link; proposed: Proposed }) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)

  return (
    <>
      <Button type="button" variant="outline" size="sm" onClick={() => setOpen(true)}>
        <Plus aria-hidden /> {t('opportunities.open')}
      </Button>
      <OpenOpportunityDialog link={link} proposed={proposed} open={open} onClose={() => setOpen(false)} />
    </>
  )
}
