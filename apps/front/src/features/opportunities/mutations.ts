import { type QueryClient, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import { readTheTemperaturesAgain } from '@/shared/api/temperatures'
import { OPPORTUNITY, OPPORTUNITY_HISTORY, OPPORTUNITY_LISTS, PIPELINE } from './queries'

/** The gesture stays pending until the pipeline is read again, so the card never shows its former place. */
const readThePipelineAgain = (queryClient: QueryClient) =>
  queryClient.invalidateQueries({ queryKey: PIPELINE })

/**
 * An opportunity opened, closed or given another interlocutor warms or cools its organization and its interlocutor.
 */
const readThePipelineAndTheTemperaturesAgain = (queryClient: QueryClient) => {
  readTheTemperaturesAgain(queryClient)
  return readThePipelineAgain(queryClient)
}

export function useMoveOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('moveOpportunity', { onSuccess: () => readThePipelineAgain(queryClient) })
}

export function useLoseOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('loseOpportunity', {
    onSuccess: () => readThePipelineAndTheTemperaturesAgain(queryClient),
  })
}

export function useReviseOpportunity() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('reviseOpportunity', {
    meta: { silentValidation: true },
    onSuccess: async () => {
      await Promise.all([
        readThePipelineAndTheTemperaturesAgain(queryClient),
        queryClient.invalidateQueries({ queryKey: OPPORTUNITY }),
      ])
      toast.success(t('pipeline.sheet.corrected'))
    },
  })
}

export function useWinOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('winOpportunity', {
    onSuccess: () => readThePipelineAndTheTemperaturesAgain(queryClient),
  })
}

export function useEraseOpportunity() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('eraseOpportunity', {
    onSuccess: async () => {
      await Promise.all([
        readThePipelineAndTheTemperaturesAgain(queryClient),
        ...[...OPPORTUNITY_LISTS, OPPORTUNITY_HISTORY, queryKeys.exchange].map((queryKey) =>
          queryClient.invalidateQueries({ queryKey }),
        ),
      ])
      toast.success(t('pipeline.sheet.erased'))
    },
  })
}

function useChangeTheExchangesOf<C extends 'linkExchange' | 'unlinkExchange'>(command: C) {
  const queryClient = useQueryClient()

  return useCommand(command, {
    onSuccess: () =>
      Promise.all([
        queryClient.invalidateQueries({ queryKey: OPPORTUNITY }),
        queryClient.invalidateQueries({ queryKey: queryKeys.exchange }),
      ]),
  })
}

export const useLinkExchange = () => useChangeTheExchangesOf('linkExchange')

export const useUnlinkExchange = () => useChangeTheExchangesOf('unlinkExchange')

export function useOpenOpportunity() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('openOpportunity', {
    meta: { silentValidation: true },
    onSuccess: async (opportunity) => {
      await Promise.all([
        readThePipelineAndTheTemperaturesAgain(queryClient),
        ...OPPORTUNITY_LISTS.map((queryKey) => queryClient.invalidateQueries({ queryKey })),
        queryClient.invalidateQueries({ queryKey: queryKeys.exchange }),
      ])
      toast.success(t('opportunities.opened', { name: opportunity.name }))
    },
  })
}
