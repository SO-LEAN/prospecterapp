import { useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { api } from '@/shared/api/client'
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

  return api.useMutation('patch', '/api/me/platforms', {
    meta: { silentValidation: true },
    onSuccess: (platforms) => {
      queryClient.setQueryData(myPlatformsQuery().queryKey, platforms)
      toast.success(t('common.saved'))
    },
  })
}
