import { useQuery } from '@tanstack/react-query'
import { Plus } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Button } from '@/shared/ui/button'
import { contactOpportunitiesQuery, type ListedOpportunity, organizationOpportunitiesQuery } from '../queries'
import { OpenOpportunityDialog, type Proposed } from './open-opportunity-dialog'
import { OpportunitiesSection } from './opportunities-section'

type Named = { id: string; name: string }

type OfTheOrganization = {
  organization: Named
  /** The link that opens an opportunity with the organization, while the card offers it. */
  openOpportunity: Link | undefined
}

/** The section of an organization's card that lists its opportunities, and opens one with it. */
export function OrganizationOpportunities({ organization, openOpportunity }: OfTheOrganization) {
  const { data } = useQuery(organizationOpportunitiesQuery(organization.id))

  return (
    <Listed
      opportunities={data?.items}
      openOpportunity={openOpportunity}
      proposed={{ organizations: [organization] }}
    />
  )
}

type OfTheContact = {
  contact: Named
  /** The contact's organizations, one of which the opportunity deals with. */
  organizations: Named[]
  /** The link that opens an opportunity with the contact, while the card offers it. */
  openOpportunity: Link | undefined
}

/**
 * The section of a contact's card that lists the opportunities naming them as their interlocutor, and opens one with
 * them and one of their organizations.
 */
export function ContactOpportunities({ contact, organizations, openOpportunity }: OfTheContact) {
  const { data } = useQuery(contactOpportunitiesQuery(contact.id))

  return (
    <Listed
      opportunities={data?.items}
      openOpportunity={organizations.length > 0 ? openOpportunity : undefined}
      proposed={{ organizations, interlocutor: contact }}
    />
  )
}

type ListedProps = {
  opportunities: ListedOpportunity[] | undefined
  openOpportunity: Link | undefined
  proposed: Proposed
}

/** The opportunities once read, and « Ouvrir une opportunité » while the card offers it. */
function Listed({ opportunities, openOpportunity, proposed }: ListedProps) {
  if (!opportunities) return null

  return (
    <OpportunitiesSection
      opportunities={opportunities}
      action={openOpportunity && <OpenAnOpportunity link={openOpportunity} proposed={proposed} />}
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
