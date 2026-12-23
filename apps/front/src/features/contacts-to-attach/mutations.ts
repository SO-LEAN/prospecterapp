import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Link, perform } from '@/shared/api/commands'
import { readTheExchangesAgain } from '@/shared/api/exchanges'
import { queryKeys } from '@/shared/api/keys'
import { readAgainAfterTheReactions } from '@/shared/api/reactions'

type Attachment = { contactId: string } & (
  | { addContact: Link }
  | { startProspecting: Link | undefined; corporateName: string; email: string }
)

/** The gesture's reactions move the contact's exchanges and to-dos with them (ADR 0146). */
export function useAttach(onAttached: () => void) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (attachment: Attachment) => {
      const addContact =
        'addContact' in attachment ? attachment.addContact : await createdToAttachTo(attachment)
      if (addContact === undefined) return
      await perform('addContact', { link: addContact, body: { personId: attachment.contactId } })
    },
    onSuccess: () => {
      toast.success(t('common.saved'))
      onAttached()
      readTheExchangesAgain(queryClient)
      readAgainAfterTheReactions(
        queryClient,
        queryKeys.exchangesToProcess,
        queryKeys.contact,
        queryKeys.organizationsOfContact,
        queryKeys.organizationContacts,
        queryKeys.organizationList,
      )
    },
  })
}

async function createdToAttachTo({
  startProspecting,
  corporateName,
  email,
}: {
  startProspecting: Link | undefined
  corporateName: string
  email: string
}): Promise<Link | undefined> {
  const organization = await perform('startProspecting', {
    link: startProspecting,
    body: {
      legalIdentity: { corporateName, form: null, type: null, siret: null },
      contactDetails: { email, phoneNumber: null, language: null, links: [], website: null },
      address: null,
      observations: null,
      holdingId: null,
    },
  })
  return organization._links.addContact
}

/**
 * The colleague holds the contact from then on, with the to-dos still to do (ADR 0146). The to-dos move once the
 * reactions have run.
 */
export function useTransfer(onTransferred: () => void) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ transfer, colleagueId }: { transfer: Link; colleagueId: string }) =>
      perform('transferContact', { link: transfer, body: { colleagueId } }),
    onSuccess: () => {
      toast.success(t('toAttach.transferred'))
      onTransferred()
      readAgainAfterTheReactions(
        queryClient,
        queryKeys.contact,
        queryKeys.exchangesToProcess,
        queryKeys.myCalendar,
      )
    },
  })
}
