import { type QueryClient, useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Link, perform, useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import type { components } from '@/shared/api/schema'
import { useImpersonation } from '@/shared/auth/impersonation'
import { session } from '@/shared/auth/session'
import { rememberLanguage } from '@/shared/i18n/language'
import { accountQuery, authenticatorAppQuery, signInQuery } from './queries'

export type Account = components['schemas']['AccountResource']
type PersonNameInput = components['schemas']['PersonNameInput']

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

export type MyProfile = { account: Account; name: PersonNameInput }

export function useCompleteMyProfile() {
  const queryClient = useQueryClient()

  return useMutation({
    ...formIntention,
    mutationFn: ({ account, name }: MyProfile) =>
      perform('changeMyName', { link: account._links.changeMyName, body: name }),
    onSuccess: (account) => queryClient.setQueryData(accountQuery().queryKey, account),
  })
}

/** The toast speaks the language just chosen: the hook's `t` still speaks the one it rendered in. */
export function useChangeMyLanguage() {
  const queryClient = useQueryClient()
  const { i18n } = useTranslation()

  return useCommand('changeMyLanguage', {
    onSuccess: (account) => {
      queryClient.setQueryData(accountQuery().queryKey, account)
      if (account.language) rememberLanguage(account.language)
      toast.success(i18n.t('common.saved'))
    },
  })
}

export function useChangeMyLoginEmail() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('changeMyLoginEmail', {
    ...formIntention,
    onSuccess: (signIn) => {
      queryClient.setQueryData(signInQuery().queryKey, signIn)
      useImpersonation.getState().loginEmailChanged(signIn.loginEmail)
      void queryClient.invalidateQueries({ queryKey: accountQuery().queryKey })
      toast.success(t('common.saved'))
    },
  })
}

export function useRequestMyEmailChange() {
  return useCommand('requestMyEmailChange', formIntention)
}

export function useConfirmMyEmailChange() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('confirmMyEmailChange', {
    ...formIntention,
    onSuccess: (signIn) => {
      queryClient.setQueryData(signInQuery().queryKey, signIn)
      void queryClient.invalidateQueries({ queryKey: accountQuery().queryKey })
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

export function useRequireTwoFactor() {
  return useCommand('requireTwoFactor', { onSuccess: useStoreAccount() })
}

export function useStopRequiringTwoFactor() {
  return useCommand('stopRequiringTwoFactor', { onSuccess: useStoreAccount() })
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

export type PasswordChange = { currentPassword: string; password: string }

export function useAssociateAuthenticatorApp() {
  return useMutation({ mutationFn: (loginEmail: string) => session.associateAuthenticatorApp(loginEmail) })
}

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

export function useSetTheMembersPassword() {
  const { t } = useTranslation()

  return useCommand('setMyPassword', { ...formIntention, onSuccess: () => toast.success(t('common.saved')) })
}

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

export function useChangeMyPassword() {
  const { t } = useTranslation()

  return useMutation({
    mutationFn: ({ currentPassword, password }: PasswordChange) =>
      session.changePassword(currentPassword, password),
    meta: { silentErrors: true },
    onSuccess: () => toast.success(t('common.saved')),
  })
}
