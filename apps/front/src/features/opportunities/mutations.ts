import { type QueryClient, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'
import { queryKeys } from '@/shared/api/keys'
import { OPPORTUNITY, PIPELINE } from './queries'

/** The pipeline is read again, and the gesture stays pending until it is: the card never shows its former place. */
const readThePipelineAgain = (queryClient: QueryClient) =>
  queryClient.invalidateQueries({ queryKey: PIPELINE })

export function useMoveOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('moveOpportunity', { onSuccess: () => readThePipelineAgain(queryClient) })
}

export function useLoseOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('loseOpportunity', { onSuccess: () => readThePipelineAgain(queryClient) })
}

/** A corrected opportunity changes its sheet, and its card when its name or its daily rate changed. */
export function useReviseOpportunity() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('reviseOpportunity', {
    meta: { silentValidation: true },
    onSuccess: async () => {
      await Promise.all([
        readThePipelineAgain(queryClient),
        queryClient.invalidateQueries({ queryKey: OPPORTUNITY }),
      ])
      toast.success(t('pipeline.sheet.corrected'))
    },
  })
}

export function useWinOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('winOpportunity', { onSuccess: () => readThePipelineAgain(queryClient) })
}

/**
 * An exchange linked to an opportunity, or unlinked from it, changes both: the opportunity's timeline and the
 * exchange's list of opportunities are read again.
 */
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
