import { useTranslation } from 'react-i18next'
import { toast } from 'sonner'
import { useCommand } from '@/shared/api/commands'

/** Takes the school holidays from the National Education at once, for every account. */
export function useSynchronizeSchoolHolidays() {
  const { t } = useTranslation()

  return useCommand('synchronizeSchoolHolidays', {
    onSuccess: () => {
      toast.success(t('superAdministrator.schoolHolidays.synchronized'))
    },
  })
}
