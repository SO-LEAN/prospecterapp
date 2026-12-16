import { useInfiniteQuery } from '@tanstack/react-query'
import { Inbox } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { formatDay } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { ContinuousList } from '@/shared/ui/continuous-list'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { useSignUpDecision } from '../mutations'
import { type SignUpList, type SignUpReview, signUpSlicesQuery } from '../queries'
import { AttachmentToAnAccount } from './attachment-to-an-account'

const ROWS = 'ul > li'

/** A list of sign-ups, each with what the person declared and the decisions its links offer. */
export function SignUpReviews({ list }: { list: SignUpList }) {
  const { t } = useTranslation()
  const slices = useInfiniteQuery(signUpSlicesQuery(list))

  if (slices.error) return <ErrorState error={slices.error} reset={() => void slices.refetch()} />
  if (!slices.data) return <PageSkeleton />

  const signUps = slices.data.pages.flatMap((slice) => slice.items)
  if (signUps.length === 0) {
    return (
      <EmptyState
        icon={Inbox}
        title={
          list === 'refused'
            ? t('superAdministrator.signUps.noneRefused')
            : t('superAdministrator.signUps.none')
        }
      />
    )
  }

  return (
    <ContinuousList slices={slices} loaded={signUps.length} rows={ROWS}>
      <ul className="divide-y rounded-xl border bg-card">
        {signUps.map((signUp) => (
          <SignUpLine key={signUp.id} signUp={signUp} />
        ))}
      </ul>
    </ContinuousList>
  )
}

function SignUpLine({ signUp }: { signUp: SignUpReview }) {
  const { t } = useTranslation()
  const { corporateName, form } = signUp.organization
  const name = corporateName ?? t('superAdministrator.signUps.unnamed')

  return (
    <li aria-label={name} className="flex flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4">
      <div className="min-w-0 flex-1 space-y-1">
        <p className="flex flex-wrap items-center gap-2">
          <span className="font-semibold">{name}</span>
          {form && <span className="text-muted-foreground text-sm">{form}</span>}
          <Badge variant="outline">{t(`superAdministrator.signUps.status.${signUp.status}`)}</Badge>
        </p>
        <p className="text-muted-foreground text-sm">
          {signUp.email ?? t('superAdministrator.signUps.unknownEmail')}
          {' · '}
          {t('superAdministrator.signUps.signedUpOn', { day: formatDay(new Date(signUp.signedUpAt)) })}
          {' · '}
          {t('superAdministrator.signUps.attempts', { count: signUp.attempts })}
        </p>
      </div>
      <Decisions signUp={signUp} name={name} />
    </li>
  )
}

/** Accepting comes first, the only decision that opens an account. Attaching to an account follows it. */
function Decisions({ signUp, name }: { signUp: SignUpReview; name: string }) {
  const { t } = useTranslation()
  const accept = useSignUpDecision('acceptSignUp')
  const refuse = useSignUpDecision('refuseSignUp')
  const freeze = useSignUpDecision('freezeSignUp')
  const deciding = accept.isPending || refuse.isPending || freeze.isPending
  const { accept: toAccept, attach: toAttach, refuse: toRefuse, freeze: toFreeze } = signUp._links

  return (
    <div className="flex flex-wrap gap-2">
      {toAccept && (
        <Button disabled={deciding} onClick={() => accept.mutate({ link: toAccept })}>
          {t('superAdministrator.signUps.accept')}
        </Button>
      )}
      {toAttach && <AttachmentToAnAccount name={name} link={toAttach} disabled={deciding} />}
      {toRefuse && (
        <Button variant="outline" disabled={deciding} onClick={() => refuse.mutate({ link: toRefuse })}>
          {t('superAdministrator.signUps.refuse')}
        </Button>
      )}
      {toFreeze && (
        <Button variant="outline" disabled={deciding} onClick={() => freeze.mutate({ link: toFreeze })}>
          {t('superAdministrator.signUps.freeze')}
        </Button>
      )}
    </div>
  )
}
