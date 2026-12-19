import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { LogOut } from 'lucide-react'
import { useTranslation } from 'react-i18next'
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
