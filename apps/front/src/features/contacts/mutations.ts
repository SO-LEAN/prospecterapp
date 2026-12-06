import { useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'
import { readTheExchangesAgain } from '@/shared/api/exchanges'
import { queryKeys } from '@/shared/api/keys'
import { readAgainAfterTheReactions } from '@/shared/api/reactions'
import { type Contact, contactQuery } from './queries'

/** The contacts listed elsewhere (the list, the organizations' contacts) show what changed. */
function useRefreshTheLists() {
  const queryClient = useQueryClient()

  return () => {
    void queryClient.invalidateQueries({ queryKey: queryKeys.contactList })
    void queryClient.invalidateQueries({ queryKey: queryKeys.organizationContacts })
  }
}

/** Every intention returns the fresh contact. It goes straight into the detail cache. */
function useStoreContact() {
  const queryClient = useQueryClient()
  const refreshTheLists = useRefreshTheLists()
  const { t } = useTranslation()

  return (contact: Contact | undefined) => {
    if (!contact) {
      return
    }
    queryClient.setQueryData(contactQuery(contact.id).queryKey, contact)
    refreshTheLists()
    toast.success(t('common.saved'))
  }
}

const formIntention = { meta: { silentValidation: true } }

export function useRenameContact() {
  return useCommand('renameContact', {
    ...formIntention,
    onSuccess: useStoreContact(),
  })
}

export function useChangeTitle() {
  return useCommand('changeContactTitle', {
    ...formIntention,
    onSuccess: useStoreContact(),
  })
}

export function useChangeJobTitle() {
  return useCommand('changeContactJobTitle', {
    ...formIntention,
    onSuccess: useStoreContact(),
  })
}

/** The reactions to the gesture set the contact's automatic tags from how it is reached (ADR 0141). */
export function useChangeContactDetailsOfContact() {
  const queryClient = useQueryClient()
  const store = useStoreContact()

  return useCommand('changeContactDetailsOfContact', {
    ...formIntention,
    onSuccess: (contact) => {
      store(contact)
      readAgainAfterTheReactions(queryClient, queryKeys.contactTags, queryKeys.contactList)
    },
  })
}

/** The other contact stays flagged until the gesture's reaction runs. So it is read again after the reaction. */
export function useDismissPossibleDuplicateOfContact() {
  const queryClient = useQueryClient()
  const store = useStoreContact()

  return useCommand('dismissPossibleDuplicateOfContact', {
    onSuccess: (contact) => {
      store(contact)
      readAgainAfterTheReactions(queryClient, queryKeys.contact)
    },
  })
}

/** The picture goes as a file, in a form with a single `file` field (`fileBody`). */
export function useChangeContactPicture() {
  return useCommand('changeContactPicture', { onSuccess: useStoreContact() })
}

export function useForgetContact(contactId: string) {
  const queryClient = useQueryClient()

  return useCommand('forgetContact', {
    onSuccess: () => {
      queryClient.removeQueries({ queryKey: contactQuery(contactId).queryKey })
      readAgainAfterTheReactions(
        queryClient,
        queryKeys.contactList,
        queryKeys.organizationContacts,
        queryKeys.organization,
        queryKeys.organizationList,
        queryKeys.dashboard,
      )
      readTheExchangesAgain(queryClient)
    },
  })
}
