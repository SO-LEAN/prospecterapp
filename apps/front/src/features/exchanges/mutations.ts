import { type QueryClient, useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { type Link, perform, performWithItsResponse, useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import { readAgainAfterTheReactions } from '@/shared/api/reactions'
import { readTheTemperaturesAgain } from '@/shared/api/temperatures'
import { attachFile } from './attachments'
import {
  type ExchangeDetail,
  type ExchangeInput,
  exchangeQuery,
  type GoogleSync,
  googleSyncKey,
  googleSyncQuery,
  NOTED_BY_HAND,
  type OrganizationExchangeInput,
  organizationTimelineQuery,
  organizationUpcomingQuery,
  timelineKeys,
  timelineQuery,
  upcomingQuery,
} from './queries'

/** The API returns the new exchange's address in `Location`. */
const notedIn = (response: Response) => response.headers.get('Location')?.split('/').pop() ?? ''

export function useLogExchange() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useMutation({
    meta: { silentValidation: true },
    mutationFn: async ({
      link,
      body,
    }: {
      contactId: string
      link: Link | undefined
      body: ExchangeInput
    }) => {
      const { answer, response } = await performWithItsResponse('noteExchange', {
        link,
        body: { ...body, ...NOTED_BY_HAND },
      })
      return { timeline: answer, noted: notedIn(response) }
    },
    onSuccess: ({ timeline }, { contactId }) => {
      queryClient.setQueryData(timelineQuery(contactId).queryKey, {
        pages: [timeline],
        pageParams: [undefined],
      })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.ofOrganizations })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myCalendar })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myDay })
      readTheFiguresAgain(queryClient)
      readTheTemperaturesAgain(queryClient)
      toast.success(t('exchanges.noted'))
    },
  })
}

export function useLogOrganizationExchange() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useMutation({
    meta: { silentValidation: true },
    mutationFn: async ({
      link,
      body,
    }: {
      organizationId: string
      link: Link | undefined
      body: OrganizationExchangeInput
    }) => {
      const { answer, response } = await performWithItsResponse('noteOrganizationExchange', {
        link,
        body: { ...body, exchange: { ...body.exchange, ...NOTED_BY_HAND } },
      })
      return { timeline: answer, noted: notedIn(response) }
    },
    onSuccess: ({ timeline }, { organizationId }) => {
      void queryClient.invalidateQueries({ queryKey: timelineKeys.ofContacts, refetchType: 'none' })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.ofOrganizations, refetchType: 'none' })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myCalendar })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myDay })
      queryClient.setQueryData(organizationTimelineQuery(organizationId).queryKey, {
        pages: [timeline],
        pageParams: [undefined],
      })
      readTheFiguresAgain(queryClient)
      readTheTemperaturesAgain(queryClient)
      toast.success(t('exchanges.noted'))
    },
  })
}

export function usePlanExchange(contactId: string) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('planExchange', {
    meta: { silentValidation: true },
    onSuccess: (upcoming) => {
      queryClient.setQueryData(upcomingQuery(contactId).queryKey, {
        pages: [upcoming],
        pageParams: [undefined],
      })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.upcomingOfOrganizations })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myPlanned })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myCalendar })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myDay })
      toast.success(t('exchanges.planned'))
    },
  })
}

export function usePlanOrganizationExchange(organizationId: string) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('planOrganizationExchange', {
    meta: { silentValidation: true },
    onSuccess: (upcoming) => {
      void queryClient.invalidateQueries({ queryKey: timelineKeys.upcomingOfContacts })
      void queryClient.invalidateQueries({
        queryKey: timelineKeys.upcomingOfOrganizations,
        refetchType: 'none',
      })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myPlanned })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myCalendar })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.myDay })
      queryClient.setQueryData(organizationUpcomingQuery(organizationId).queryKey, {
        pages: [upcoming],
        pageParams: [undefined],
      })
      toast.success(t('exchanges.planned'))
    },
  })
}

function readTheFiguresAgain(queryClient: QueryClient) {
  readAgainAfterTheReactions(queryClient, queryKeys.dashboard)
}

/** The recipient that the erased exchange processed needs handling again (ADR 0152). */
function readTheCampaignsAgain(queryClient: QueryClient) {
  readAgainAfterTheReactions(
    queryClient,
    queryKeys.campaign,
    queryKeys.campaignRecipients,
    queryKeys.campaignList,
  )
}

/** A corrected or erased exchange may be in several timelines: contacts' and organizations', past or upcoming. */
export function readTheTimelinesAgain(queryClient: QueryClient) {
  void queryClient.invalidateQueries({ queryKey: timelineKeys.ofContacts })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.ofOrganizations })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.toRedact })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.upcomingOfContacts })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.upcomingOfOrganizations })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.myPlanned })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.myCalendar })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.myDay })
  void queryClient.invalidateQueries({ queryKey: timelineKeys.toProcess })
  readAgainAfterTheReactions(queryClient, googleSyncKey)
}

function useShowTheCorrection() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return (exchange: ExchangeDetail) => {
    queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
    readTheTimelinesAgain(queryClient)
    readTheFiguresAgain(queryClient)
    readTheTemperaturesAgain(queryClient)
    toast.success(t('exchanges.detail.correctionSaved'))
  }
}

export function useCorrectExchange() {
  const showTheCorrection = useShowTheCorrection()

  return useCommand('correctExchange', {
    meta: { silentValidation: true },
    onSuccess: showTheCorrection,
  })
}

export function useCorrectExchangeText() {
  const showTheCorrection = useShowTheCorrection()

  return useCommand('correctText', {
    meta: { silentValidation: true },
    onSuccess: showTheCorrection,
  })
}

export function useCorrectExchangeVenue() {
  const showTheCorrection = useShowTheCorrection()

  return useCommand('correctVenue', {
    meta: { silentValidation: true },
    onSuccess: showTheCorrection,
  })
}

export function useEraseExchange(exchangeId: string) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('eraseExchange', {
    onSuccess: () => {
      queryClient.removeQueries({ queryKey: exchangeQuery(exchangeId).queryKey })
      readTheTimelinesAgain(queryClient)
      readTheFiguresAgain(queryClient)
      readTheCampaignsAgain(queryClient)
      readTheTemperaturesAgain(queryClient)
      toast.success(t('exchanges.detail.erased'))
    },
  })
}

/** Each file follows the `attachFile` link of the answer before it. A refused file stops the others. */
export function useAttachFiles() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useMutation({
    mutationFn: async ({ exchangeId, files }: { exchangeId: string; files: File[] }) => {
      let exchange = await queryClient.ensureQueryData(exchangeQuery(exchangeId))
      if (!exchange._links.attachFile) {
        return false
      }
      for (const file of files) {
        exchange = await attachFile(exchange._links.attachFile, file)
        queryClient.setQueryData(exchangeQuery(exchangeId).queryKey, exchange)
      }
      return true
    },
    onSuccess: (attached, { files }) => {
      if (attached) {
        readTheTimelinesAgain(queryClient)
        toast.success(t('exchanges.attachments.attached', { count: files.length }))
      }
    },
  })
}

export function attachTheFiles(attach: ReturnType<typeof useAttachFiles>, exchangeId: string, files: File[]) {
  if (files.length > 0) {
    attach.mutate({ exchangeId, files })
  }
}

export function useRemoveAttachment() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('removeAttachment', {
    onSuccess: (exchange: ExchangeDetail) => {
      queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
      readTheTimelinesAgain(queryClient)
      toast.success(t('exchanges.attachments.removed'))
    },
  })
}

export const CATCH_UP_PERIODS = ['last12Months', 'last24Months', 'last36Months', 'wholeMailbox'] as const
export type CatchUpPeriod = (typeof CATCH_UP_PERIODS)[number]

export type CatchUpCorrespondent = { reimportGmail: Link } & (
  | { contactId: string }
  | { organizationId: string }
)

/**
 * The catch-up answers at once, and the import logs the e-mails a moment later. A received e-mail is a held exchange,
 * so the temperatures change too.
 */
export function useCatchUpGmail() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useMutation({
    mutationFn: async ({
      correspondent,
      period,
    }: {
      correspondent: CatchUpCorrespondent
      period: CatchUpPeriod
    }) => {
      const link = correspondent.reimportGmail
      const body = { period }
      await ('contactId' in correspondent
        ? perform('reimportContactGmail', { link, body })
        : perform('reimportOrganizationGmail', { link, body }))
    },
    onSuccess: (_nothing, { correspondent, period }) => {
      readAgainAfterTheReactions(
        queryClient,
        ...('contactId' in correspondent
          ? [timelineQuery(correspondent.contactId).queryKey, timelineKeys.ofOrganizations]
          : [organizationTimelineQuery(correspondent.organizationId).queryKey]),
      )
      readTheFiguresAgain(queryClient)
      readTheTemperaturesAgain(queryClient)
      toast.success(t(`exchanges.catchUpGmail.started.${period}`))
    },
  })
}

export function useRetryGooglePush(exchangeId: string) {
  const queryClient = useQueryClient()

  return useCommand('retryGooglePush', {
    onSuccess: (sync: GoogleSync) => queryClient.setQueryData(googleSyncQuery(exchangeId).queryKey, sync),
  })
}

export function useMarkExchangeDone() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('markDone', {
    meta: { silentValidation: true },
    onSuccess: (exchange: ExchangeDetail) => {
      queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
      readTheTimelinesAgain(queryClient)
      readTheFiguresAgain(queryClient)
      readTheTemperaturesAgain(queryClient)
      toast.success(t('exchanges.handling.markedDone'))
    },
  })
}

export function useMoveExchange() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('move', {
    meta: { silentValidation: true },
    onSuccess: (exchange: ExchangeDetail) => {
      queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
      readTheTimelinesAgain(queryClient)
      toast.success(t('exchanges.handling.moved'))
    },
  })
}

/**
 * The gesture runs once the toast that can take it back is gone, and its sheet may be closed by then. So what follows
 * the gesture is in the mutation's options, which run even once its component is gone.
 */
function useShowTheHandling() {
  const queryClient = useQueryClient()

  return (exchange: ExchangeDetail) => {
    queryClient.setQueryData(exchangeQuery(exchange.id).queryKey, exchange)
    readTheTimelinesAgain(queryClient)
    readTheFiguresAgain(queryClient)
  }
}

export function useMarkExchangeMissed() {
  return useCommand('markMissed', { onSuccess: useShowTheHandling() })
}

export function useCancelExchange() {
  return useCommand('cancelExchange', { onSuccess: useShowTheHandling() })
}
