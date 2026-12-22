import { useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { timelineKeys } from '@/features/exchanges/queries'
import { useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import { readAgainAfterTheReactions } from '@/shared/api/reactions'
import { type Campaign, campaignKeys, campaignQuery } from './queries'

export function usePrepareCampaign() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('prepare', {
    meta: { silentValidation: true },
    onSuccess: async (campaign) => {
      queryClient.setQueryData(campaignQuery(campaign.id).queryKey, campaign)
      await queryClient.invalidateQueries({ queryKey: campaignKeys.list })
      toast.success(t('campaigns.prepared'))
    },
  })
}

export function useReviseCampaign() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('reviseCampaign', {
    meta: { silentValidation: true },
    onSuccess: async (campaign) => {
      queryClient.setQueryData(campaignQuery(campaign.id).queryKey, campaign)
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: campaignKeys.list }),
        queryClient.invalidateQueries({ queryKey: campaignKeys.messages }),
      ])
      toast.success(t('common.saved'))
    },
  })
}

export function useDiscardCampaign() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('discardCampaign', {
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: campaignKeys.list })
      toast.success(t('campaigns.discarded'))
    },
  })
}

export function useFreezeCampaign() {
  const { t } = useTranslation()
  const recipientsChanged = useRecipientsChanged()

  return useCommand('freezeCampaign', {
    onSuccess: async (campaign) => {
      await recipientsChanged(campaign)
      toast.success(t('campaigns.freeze.done'))
    },
  })
}

export function useAddRecipient() {
  const { t } = useTranslation()
  const recipientsChanged = useRecipientsChanged()

  return useCommand('addRecipient', {
    onSuccess: async (campaign) => {
      await recipientsChanged(campaign)
      toast.success(t('campaigns.recipients.added'))
    },
  })
}

export function useAddRecipientsByTags() {
  const { t } = useTranslation()
  const recipientsChanged = useRecipientsChanged()

  return useCommand('addRecipientsByTags', {
    onSuccess: async (campaign) => {
      await recipientsChanged(campaign)
      toast.success(t('campaigns.recipients.added'))
    },
  })
}

/** The answer holds no campaign, so the campaign is read again. */
export function useRemoveRecipient(campaignId: string) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('removeRecipient', {
    onSuccess: async () => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: campaignQuery(campaignId).queryKey }),
        queryClient.invalidateQueries({ queryKey: campaignKeys.recipients }),
        queryClient.invalidateQueries({ queryKey: campaignKeys.list }),
      ])
      toast.success(t('campaigns.recipients.removed'))
    },
  })
}

export function useStartCampaign() {
  const { t } = useTranslation()
  const recipientsChanged = useRecipientsChanged()

  return useCommand('startCampaign', {
    onSuccess: async (campaign) => {
      await recipientsChanged(campaign)
      toast.success(t('campaigns.start.done'))
    },
  })
}

export function useStopCampaign() {
  const { t } = useTranslation()
  const recipientsChanged = useRecipientsChanged()

  return useCommand('stopCampaign', {
    onSuccess: async (campaign) => {
      await recipientsChanged(campaign)
      toast.success(t('campaigns.stop.done'))
    },
  })
}

/** Campaigns processes the recipient once the reactions to the exchange's facts have run (ADR 0145). */
export function useLogCampaignExchange(campaignId: string) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('noteCampaignExchange', {
    meta: { silentValidation: true },
    onSuccess: () => {
      readAgainAfterTheReactions(
        queryClient,
        campaignQuery(campaignId).queryKey,
        campaignKeys.recipients,
        campaignKeys.list,
        queryKeys.dashboard,
      )
      void queryClient.invalidateQueries({ queryKey: timelineKeys.ofContacts })
      void queryClient.invalidateQueries({ queryKey: timelineKeys.ofOrganizations })
      toast.success(t('campaigns.run.noted'))
    },
  })
}

export function useSetDailyCap() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('setDailyCap', {
    onSuccess: async (campaign) => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: campaignQuery(campaign.id).queryKey }),
        queryClient.invalidateQueries({ queryKey: campaignKeys.list }),
      ])
      toast.success(t('campaigns.dailyCap.saved'))
    },
  })
}

export function useDismissRecipient(campaignId: string) {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('dismissRecipient', {
    meta: { silentValidation: true },
    onSuccess: async () => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: campaignQuery(campaignId).queryKey }),
        queryClient.invalidateQueries({ queryKey: campaignKeys.recipients }),
        queryClient.invalidateQueries({ queryKey: campaignKeys.list }),
      ])
      toast.success(t('campaigns.run.dismissed'))
    },
  })
}

function useRecipientsChanged() {
  const queryClient = useQueryClient()

  return async (campaign: Campaign) => {
    queryClient.setQueryData(campaignQuery(campaign.id).queryKey, campaign)
    await Promise.all([
      queryClient.invalidateQueries({ queryKey: campaignKeys.recipients }),
      queryClient.invalidateQueries({ queryKey: campaignKeys.list }),
    ])
  }
}
