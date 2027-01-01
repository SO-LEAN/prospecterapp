import { useQuery } from '@tanstack/react-query'
import { createFileRoute, Outlet, redirect, useNavigate, useRouter } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { useEffect, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { AppShell } from '@/app/layout/app-shell'
import { theBannersReads } from '@/app/layout/banners-reads'
import { CardPage } from '@/app/layout/card-page'
import { SignOutButton } from '@/app/layout/sign-out'
import { CompleteMyProfileForm } from '@/features/account/components/complete-my-profile-form'
import { MyProfileBeingPrepared } from '@/features/account/components/my-profile-being-prepared'
import { SecondFactorToAdd } from '@/features/account/components/second-factor-to-add'
import { hasAProfileToComplete, isMyProfileBeingPrepared, speakMyLanguage } from '@/features/account/me'
import type { Account } from '@/features/account/mutations'
import { accountQuery, authenticatorAppQuery, myAccountBeingPreparedQuery } from '@/features/account/queries'
import { BookingSuspendedBanner } from '@/features/booking/components/booking-suspended-banner'
import { ReconnectBanner } from '@/features/connectors/components/reconnect-banner'
import { ContactSummary } from '@/features/contacts/components/contact-summary'
import { ErasureReminders } from '@/features/contacts-to-attach/components/erasure-reminders'
import { NewBookings } from '@/features/exchanges/bookings/new-bookings'
import { OpenedExchange } from '@/features/exchanges/components/opened-exchange'
import { ExchangeReminders } from '@/features/exchanges/reminders/components/exchange-reminders'
import { ToDoReminders } from '@/features/exchanges/reminders/components/to-do-reminders'
import { exchangesToProcessQuery } from '@/features/exchanges/to-process/queries'
import { ExchangeOpportunities } from '@/features/opportunities/components/exchange-opportunities'
import { OpenAnOpportunityFromTheExchange } from '@/features/opportunities/components/open-from-the-exchange'
import { myPlatformsQuery } from '@/features/platforms/queries'
import { remindersQuery } from '@/features/settings/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useImpersonation } from '@/shared/auth/impersonation'
import { session } from '@/shared/auth/session'
import { readMySalesCalendarAround } from '@/shared/hooks/use-sales-calendar'
import { openedExchangeSearch } from '@/shared/lib/route-params'
import { PageError } from '@/shared/ui/feedback/page-error'

/** The sidebar shows no platform when they fail to load. */
const noPlatformToShow = () => undefined

/** There is no account yet while the member's profile is being prepared. The page waits for it. */
const noAccountWhileMyProfileIsPrepared = (error: unknown) => {
  if (isMyProfileBeingPrepared(error)) {
    return undefined
  }
  throw error
}

/**
 * Every page below requires a signed-in member. Anonymous visitors sign in, then come back. A member whose profile
 * is being prepared waits for it. A member whose account requires a second factor adds it first. A member whose
 * profile has no name then completes it. Any page opens the exchange its address names in the exchange's panel.
 */
export const Route = createFileRoute('/_app')({
  validateSearch: zodValidator(openedExchangeSearch),
  beforeLoad: async ({ location }) => {
    if (!(await session.accessToken())) {
      throw redirect({ to: '/auth/sign-in', search: { returnTo: location.href } })
    }
  },
  loader: async ({ context: { queryClient } }) => {
    await Promise.all([
      ensureSharedQueryData(queryClient, accountQuery())
        .then(speakMyLanguage)
        .catch(noAccountWhileMyProfileIsPrepared),
      theBannersReads(queryClient),
      ensureSharedQueryData(queryClient, { ...myPlatformsQuery(), retry: false }).catch(noPlatformToShow),
      readMySalesCalendarAround(queryClient, new Date()),
    ])
  },
  component: SignedIn,
  errorComponent: ({ error }) => (
    <PageError error={error}>
      <SignOutButton />
    </PageError>
  ),
})

function SignedIn() {
  const { data: account, error } = useQuery(myAccountBeingPreparedQuery())

  if (!account) {
    if (error && !isMyProfileBeingPrepared(error)) {
      throw error
    }
    return (
      <MyProfileBeingPrepared>
        <SignOutButton />
      </MyProfileBeingPrepared>
    )
  }

  return <WithTheSecondFactorTheAccountRequires account={account} />
}

/**
 * While my account requires a second factor, I go further once my authenticator app is on: the API refuses anything
 * else until then, my profile's completion included. Until the user pool says whether it is, nothing shows, and the
 * page's error shows when it cannot say. The super administrator in my place is not me, and passes.
 */
function WithTheSecondFactorTheAccountRequires({ account }: { account: Account }) {
  const impersonating = useImpersonation((state) => state.member !== null)
  const checked = account.twoFactorRequired && !impersonating
  const { data: isOn, error } = useQuery({ ...authenticatorAppQuery(), enabled: checked })
  useReadAgainOnceTheAppIsOn(checked && isOn === false)

  if (error) {
    throw error
  }
  if (checked && isOn === undefined) {
    return null
  }

  if (checked && !isOn) {
    return (
      <SecondFactorToAdd>
        <SignOutButton />
      </SecondFactorToAdd>
    )
  }

  return <WithMyProfileCompleted account={account} />
}

/**
 * While I was stopped, the API refused what the page reads. Once my app is on, the page reads it again. A member who
 * was never stopped reads nothing twice.
 */
function useReadAgainOnceTheAppIsOn(stopped: boolean) {
  const router = useRouter()
  const wasStopped = useRef(false)

  useEffect(() => {
    if (stopped) {
      wasStopped.current = true
    } else if (wasStopped.current) {
      wasStopped.current = false
      void router.invalidate()
    }
  }, [stopped, router])
}

/** A newcomer completes their profile before they reach Prospecter, once their account lets them in. */
function WithMyProfileCompleted({ account }: { account: Account }) {
  if (hasAProfileToComplete(account)) {
    return <CompleteMyProfile account={account} />
  }

  return <MyApplication />
}

function MyApplication() {
  return (
    <AppShell>
      <ReconnectBanner />
      <BookingSuspendedBanner />
      <Outlet />
      <OpenedExchange
        contactSummary={(contactId) => <ContactSummary contactId={contactId} />}
        opportunitiesOf={(exchange) => (
          <>
            <ExchangeOpportunities opportunities={exchange.opportunities} />
            <OpenAnOpportunityFromTheExchange exchange={exchange} />
          </>
        )}
      />
      <MyReminders />
      <NewBookings />
    </AppShell>
  )
}

/** My exchanges' and to-dos' reminders, on any page, as my settings ask. There are none until the settings are read. */
function MyReminders() {
  const { data: reminders } = useQuery(remindersQuery())

  return reminders?.enabled ? (
    <>
      <ExchangeReminders settings={reminders} />
      <ToDoReminders settings={reminders} />
      <ErasureRemindersOfMyContactsToAttach />
    </>
  ) : null
}

function CompleteMyProfile({ account }: { account: Account }) {
  const { t } = useTranslation()
  const navigate = useNavigate()

  return (
    <CardPage title={t('completeMyProfile.title')} description={t('completeMyProfile.subtitle')}>
      <CompleteMyProfileForm
        account={account}
        onCompleted={() => void navigate({ to: '/', replace: true })}
      />
    </CardPage>
  )
}

/** The contacts I hold and must attach. They come from what I have to process. A reminder comes before their erasure (ADR 0146). */
function ErasureRemindersOfMyContactsToAttach() {
  const { data } = useQuery(exchangesToProcessQuery())

  return <ErasureReminders contacts={data?.contactsToAttach ?? []} />
}
