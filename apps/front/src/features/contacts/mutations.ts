import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { api, fetchClient } from '@/shared/api/client'
import { readTheExchangesAgain } from '@/shared/api/exchanges'
import { queryKeys } from '@/shared/api/keys'
import { readAgainAfterTheReactions } from '@/shared/api/reactions'
import { fileBody } from '@/shared/api/upload'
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
  return api.useMutation('patch', '/api/contacts/{id}/name', {
    ...formIntention,
    onSuccess: useStoreContact(),
  })
}

export function useChangeTitle() {
  return api.useMutation('patch', '/api/contacts/{id}/title', {
    ...formIntention,
    onSuccess: useStoreContact(),
  })
}

export function useChangeJobTitle() {
  return api.useMutation('patch', '/api/contacts/{id}/job-title', {
    ...formIntention,
    onSuccess: useStoreContact(),
  })
}

/** The reactions to the gesture set the contact's automatic tags from how it is reached (ADR 0141). */
export function useChangeContactDetailsOfContact() {
  const queryClient = useQueryClient()
  const store = useStoreContact()

  return api.useMutation('patch', '/api/contacts/{id}/contact-details', {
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

  return api.useMutation('delete', '/api/contacts/{id}/possible-duplicates/{duplicateId}', {
    onSuccess: (contact) => {
      store(contact)
      readAgainAfterTheReactions(queryClient, queryKeys.contact)
    },
  })
}

export function useChangeContactPicture(id: string) {
  return useMutation({
    mutationFn: async (file: File) => {
      const { data, error } = await fetchClient.POST('/api/contacts/{id}/picture', {
        params: { path: { id } },
        ...fileBody(file),
      })
      if (error || !data) {
        throw error
      }
      return data
    },
    onSuccess: useStoreContact(),
  })
}

export function useForgetContact() {
  const queryClient = useQueryClient()

  return api.useMutation('delete', '/api/contacts/{id}', {
    onSuccess: (_nothing, { params }) => {
      queryClient.removeQueries({ queryKey: contactQuery(params.path.id).queryKey })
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
