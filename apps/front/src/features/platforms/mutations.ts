import { useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'
import type { components } from '@/shared/api/schema'
import { myPlatformsQuery } from './queries'

export type Platforms = components['schemas']['PlatformsResource']
export type Platform = Platforms['platforms'][number]

/**
 * Saves my whole list at each change, and confirms it with a toast. The sidebar shows the list the API answers. The
 * form shows a refused address on its field.
 */
export function useChangeMyPlatforms() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()

  return useCommand('changeMyPlatforms', {
    meta: { silentValidation: true },
    onSuccess: (platforms) => {
      queryClient.setQueryData(myPlatformsQuery().queryKey, platforms)
      toast.success(t('common.saved'))
    },
  })
}
