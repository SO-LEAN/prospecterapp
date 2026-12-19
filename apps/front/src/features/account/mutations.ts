import { type QueryClient, useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Link, perform, useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import type { components } from '@/shared/api/schema'
import { useImpersonation } from '@/shared/auth/impersonation'
import { session } from '@/shared/auth/session'
import { accountQuery, authenticatorAppQuery, signInQuery } from './queries'

export type Account = components['schemas']['AccountResource']
type PersonNameInput = components['schemas']['PersonNameInput']
type PersonContactDetailsInput = components['schemas']['PersonContactDetailsInput']

const refreshTheDashboardShowingMyOrganization = (queryClient: QueryClient) =>
  queryClient.invalidateQueries({ queryKey: queryKeys.dashboard })

function useStoreAccount() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return (account: Account | undefined) => {
    if (!account) {
      return
    }
    queryClient.setQueryData(accountQuery().queryKey, account)
    void refreshTheDashboardShowingMyOrganization(queryClient)
    toast.success(t('common.saved'))
  }
}

const formIntention = { meta: { silentValidation: true } }

export function useChangeMyName() {
  return useCommand('changeMyName', { ...formIntention, onSuccess: useStoreAccount() })
}

/** What a member gives to complete their profile, on their account: their name and their profile's email. */
export type MyProfile = { account: Account; name: PersonNameInput; contactDetails: PersonContactDetailsInput }

/**
 * Completes the signed-in member's profile through their account's intents, each one its own use case. The email
 * comes first, because the API may refuse it (another member already has it). The name comes next, by the link the
 * account answers: once it is stored, the application shows.
 */
export function useCompleteMyProfile() {
  const queryClient = useQueryClient()

  return useMutation({
    ...formIntention,
    mutationFn: async ({ account, name, contactDetails }: MyProfile) => {
      const withMyContactDetails = await perform('changeMyContactDetails', {
        link: account._links.changeMyContactDetails,
        body: contactDetails,
      })
      return perform('changeMyName', { link: withMyContactDetails._links.changeMyName, body: name })
    },
    onSuccess: (account) => queryClient.setQueryData(accountQuery().queryKey, account),
  })
}

/** Changes my login email through the API. In a member's place, the banner then names the member by the new one. */
export function useChangeMyLoginEmail() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('changeMyLoginEmail', {
    ...formIntention,
    onSuccess: (signIn) => {
      queryClient.setQueryData(signInQuery().queryKey, signIn)
      useImpersonation.getState().loginEmailChanged(signIn.loginEmail)
      toast.success(t('common.saved'))
    },
  })
}

export function useChangeMyContactDetails() {
  return useCommand('changeMyContactDetails', { ...formIntention, onSuccess: useStoreAccount() })
}

export function useReviseMyOrganizationIdentity() {
  return useCommand('reviseMyOrganizationIdentity', { ...formIntention, onSuccess: useStoreAccount() })
}

export function useRelocateMyOrganization() {
  return useCommand('relocateMyOrganization', { ...formIntention, onSuccess: useStoreAccount() })
}

export function useChangeMyPicture() {
  return useCommand('changeMyPicture', { onSuccess: useStoreAccount() })
}

export function useChangeMyOrganizationLogo() {
  return useCommand('changeMyOrganizationLogo', { onSuccess: useStoreAccount() })
}

export function useRemoveMyOrganizationLogo() {
  return useCommand('removeMyOrganizationLogo', { onSuccess: useStoreAccount() })
}

/** The password a member signs in with now, and the one they choose instead. */
export type PasswordChange = { currentPassword: string; password: string }

/** Starts adding an authenticator app to my sign-in: the user pool gives its secret. */
export function useAssociateAuthenticatorApp() {
  return useMutation({ mutationFn: (loginEmail: string) => session.associateAuthenticatorApp(loginEmail) })
}

/** Turns my authenticator app on with its first code. My settings then read that it is on. */
export function useTurnAuthenticatorAppOn() {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (code: string) => session.turnAuthenticatorAppOn(code),
    meta: { silentErrors: true },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: authenticatorAppQuery().queryKey })
      toast.success(t('account.authenticatorApp.turnedOn'))
    },
  })
}

/** Turns my authenticator app off. My settings then read that it is off. */
export function useTurnAuthenticatorAppOff() {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: () => session.turnAuthenticatorAppOff(),
    meta: { silentErrors: true },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: authenticatorAppQuery().queryKey })
      toast.success(t('account.authenticatorApp.turnedOff'))
    },
  })
}

/**
 * Sets a new password for the member whose place the super administrator takes, through the API, without the current
 * one (ADR 0232, 0262).
 */
export function useSetTheMembersPassword() {
  const { t } = useTranslation()

  return useCommand('setMyPassword', { ...formIntention, onSuccess: () => toast.success(t('common.saved')) })
}

/**
 * Turns off the authenticator app of the member whose place the super administrator takes, through the API, then reads
 * their sign-in again (ADR 0232, 0262).
 */
export function useTurnTheMembersAuthenticatorAppOff(link: Link | undefined) {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: () => perform('turnMyAuthenticatorAppOff', { link }),
    meta: { silentErrors: true },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: signInQuery().queryKey })
      toast.success(t('account.authenticatorApp.turnedOff'))
    },
  })
}

/**
 * Signs out everywhere the member whose place the super administrator takes, through the API. The super administrator
 * stays signed in, in the member's place (ADR 0232, 0262).
 */
export function useSignTheMemberOutEverywhere() {
  const { t } = useTranslation()
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async () => {
      const signIn = await queryClient.ensureQueryData(signInQuery())
      await perform('signMeOutEverywhere', { link: signIn._links.signMeOutEverywhere })
      return signIn.loginEmail
    },
    onSuccess: (loginEmail) => toast.success(t('impersonation.signedOutEverywhere', { loginEmail })),
  })
}

/** Changes the member's password on the user pool, which checks the current one. The form shows every failure. */
export function useChangeMyPassword() {
  const { t } = useTranslation()

  return useMutation({
    mutationFn: ({ currentPassword, password }: PasswordChange) =>
      session.changePassword(currentPassword, password),
    meta: { silentErrors: true },
    onSuccess: () => toast.success(t('common.saved')),
  })
}
