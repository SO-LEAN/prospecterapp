import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Link, perform } from '@/shared/api/commands'
import { readTheExchangesAgain } from '@/shared/api/exchanges'
import { queryKeys } from '@/shared/api/keys'
import { readAgainAfterTheReactions } from '@/shared/api/reactions'

/** The organization that offers to attach the contact (`addContact`), or the one to create (`startProspecting`). */
type Attachment = { contactId: string } & (
  | { addContact: Link }
  | { startProspecting: Link | undefined; corporateName: string; email: string }
)

/**
 * Attaches a contact to one of my organizations that offers it. It may first create the organization for them, then
 * attaches the contact only when the new organization links `addContact`. The gesture's reactions move their exchanges
 * and to-dos with them (ADR 0146). What shows them is read again once the reactions have run.
 */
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

/** Creates the organization, then gives its `addContact` link, when it offers to attach a contact. */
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
 * Transfers a contact to attach to a colleague, who holds them from then on with the to-dos still to do (ADR 0146).
 * The page no longer says when they are erased: that is the colleague's concern. The to-dos move once the reactions
 * have run.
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
