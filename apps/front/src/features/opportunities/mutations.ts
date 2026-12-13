import { type QueryClient, useQueryClient } from '@tanstack/react-query'
import { useCommand } from '@/shared/api/commands'
import { PIPELINE } from './queries'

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

export function useWinOpportunity() {
  const queryClient = useQueryClient()

  return useCommand('winOpportunity', { onSuccess: () => readThePipelineAgain(queryClient) })
}
