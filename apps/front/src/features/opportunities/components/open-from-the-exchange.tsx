import { useQueries } from '@tanstack/react-query'
import { Plus } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { ExchangeDetail } from '@/features/exchanges/queries'
import { organizationQuery } from '@/features/organizations/queries'
import { Button } from '@/shared/ui/button'
import { OpenOpportunityDialog, type Proposed } from './open-opportunity-dialog'

/**
 * « Ouvrir une opportunité » on an exchange, while it links that gesture. The dialog proposes the organizations the
 * exchange is kept for, once their names are read, and its contact while they are still a contact of theirs. The
 * opportunity keeps the exchange.
 */
export function OpenAnOpportunityFromTheExchange({ exchange }: { exchange: ExchangeDetail }) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const proposed = useProposedBy(exchange)
  const organizationsRead = proposed.organizations.length === exchange.organizationIds.length

  if (!exchange._links.openOpportunity) return null

  return (
    <>
      <Button
        type="button"
        variant="outline"
        size="sm"
        disabled={!organizationsRead}
        onClick={() => setOpen(true)}
      >
        <Plus aria-hidden /> {t('opportunities.open')}
      </Button>
      {open && (
        <OpenOpportunityDialog
          link={exchange._links.openOpportunity}
          proposed={proposed}
          open
          onClose={() => setOpen(false)}
        />
      )}
    </>
  )
}

/** The organizations the exchange is kept for, by their name once read, and its contact while still present. */
function useProposedBy({ id, organizationIds, interlocutor }: ExchangeDetail): Proposed {
  const organizations = useQueries({
    queries: organizationIds.map((organizationId) => organizationQuery(organizationId)),
  })
  const contact =
    interlocutor.kind === 'person' && interlocutor.presence === 'present' && interlocutor.name
      ? { id: interlocutor.id, name: interlocutor.name }
      : undefined

  return {
    organizations: organizations.flatMap(({ data }) => (data ? [{ id: data.id, name: data.name }] : [])),
    interlocutor: contact,
    exchangeId: id,
  }
}
