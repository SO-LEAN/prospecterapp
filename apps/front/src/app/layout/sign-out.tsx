import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { LogOut } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { useSignTheMemberOutEverywhere } from '@/features/account/mutations'
import { useImpersonation } from '@/shared/auth/impersonation'
import { session } from '@/shared/auth/session'
import { Button } from '@/shared/ui/button'
import { forgetTheCardsViewed } from './recently-viewed'

/** Where a member signs out. They sign out of the app alone and keep their AIs signed in, or sign out everywhere, their AIs included. */
type SignOutScope = 'thisApp' | 'everywhere'

const signOutOf: Record<SignOutScope, () => Promise<void>> = {
  thisApp: () => session.signOut(),
  everywhere: () => session.signOutEverywhere(),
}

/**
 * Signs the member out, forgets what the tab read, the cards it viewed and the member whose place it took, and opens
 * the sign-in screen.
 */
export function useSignOut(scope: SignOutScope = 'thisApp') {
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  return async () => {
    await signOutOf[scope]()
    useImpersonation.getState().stop()
    queryClient.clear()
    forgetTheCardsViewed()
    await navigate({ to: '/auth/sign-in', search: { returnTo: '/' } })
  }
}

/** Signs me out everywhere, or else, in a member's place, signs the member out everywhere and keeps me in their place. */
export function useSignOutEverywhere() {
  const signMeOut = useSignOut('everywhere')
  const signTheMemberOut = useSignTheMemberOutEverywhere()
  const inAMembersPlace = useImpersonation((state) => state.member !== null)

  return inAMembersPlace ? () => signTheMemberOut.mutate() : signMeOut
}

/** Signs out from a page outside the shell, which has no user menu. */
export function SignOutButton() {
  const { t } = useTranslation()
  const signOut = useSignOut()

  return (
    <Button variant="outline" onClick={() => void signOut()}>
      <LogOut aria-hidden /> {t('nav.signOut')}
    </Button>
  )
}
