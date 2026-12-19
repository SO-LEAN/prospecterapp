import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { UserRoundCog } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { useImpersonation } from '@/shared/auth/impersonation'
import { Button } from '@/shared/ui/button'

/**
 * While the super administrator takes a member's place, a pink banner stays above Prospecter, and the shell moves its
 * sticky header and sidebar below it. The banner names the member, and its button leaves their place: what the tab
 * read as the member is forgotten, and the super administrator's mode opens again.
 */
export function ImpersonationBanner() {
  const { t } = useTranslation()
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const member = useImpersonation((state) => state.member)
  const stop = useImpersonation((state) => state.stop)
  if (!member) return null

  const leave = async () => {
    stop()
    queryClient.clear()
    await navigate({ to: '/super-admin' })
  }

  return (
    <section
      aria-label={t('impersonation.banner')}
      className="sticky top-0 z-40 h-11 bg-super-administrator text-super-administrator-foreground"
    >
      <div className="mx-auto flex h-full w-full max-w-400 items-center gap-3 px-4 md:px-8">
        <UserRoundCog aria-hidden className="size-5 shrink-0" />
        <p className="min-w-0 truncate font-semibold">
          {t('impersonation.inThePlaceOf', { loginEmail: member.loginEmail })}
        </p>
        <Button
          variant="outline"
          size="sm"
          className="ml-auto border-super-administrator-foreground/60 bg-transparent text-super-administrator-foreground hover:bg-super-administrator-foreground/15 hover:text-super-administrator-foreground"
          onClick={() => void leave()}
        >
          {t('impersonation.leave')}
        </Button>
      </div>
    </section>
  )
}
