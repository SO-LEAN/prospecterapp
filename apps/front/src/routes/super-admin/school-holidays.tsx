import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, notFound } from '@tanstack/react-router'
import { RefreshCw } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { useSynchronizeSchoolHolidays } from '@/features/school-holidays/mutations'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { Button } from '@/shared/ui/button'
import { PageHeader } from '@/shared/ui/page-header'

/** The school holidays that every account's sales calendar shows, which the super administrator takes at once. */
export const Route = createFileRoute('/super-admin/school-holidays')({
  loader: async ({ context: { queryClient } }) => {
    const account = await ensureSharedQueryData(queryClient, accountQuery())
    if (!account._links.synchronizeSchoolHolidays) {
      throw notFound()
    }
  },
  component: SchoolHolidaysPage,
})

function SchoolHolidaysPage() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())
  const synchronize = useSynchronizeSchoolHolidays()

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('superAdministrator.schoolHolidays.title')}
        description={t('superAdministrator.schoolHolidays.description')}
      />
      <Button
        disabled={synchronize.isPending}
        onClick={() => synchronize.mutate({ link: account._links.synchronizeSchoolHolidays })}
      >
        <RefreshCw aria-hidden className={synchronize.isPending ? 'animate-spin' : undefined} />
        {t('superAdministrator.schoolHolidays.synchronize')}
      </Button>
    </div>
  )
}
