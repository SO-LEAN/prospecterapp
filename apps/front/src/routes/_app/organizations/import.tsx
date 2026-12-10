import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { accountQuery } from '@/features/account/queries'
import { ImportPreview } from '@/features/organizations/components/import-preview'
import { PageHeader } from '@/shared/ui/page-header'

/**
 * The import opens while my account offers to start prospecting (ADR 0250), as « Nouvelle organisation » does. This
 * page previews a file's organizations, then creates those to create once the member validates the import.
 */
export const Route = createFileRoute('/_app/organizations/import')({
  component: ImportOrganizations,
})

function ImportOrganizations() {
  const { t } = useTranslation()
  const { data: account } = useSuspenseQuery(accountQuery())

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <PageHeader title={t('organizations.import.title')} description={t('organizations.import.subtitle')} />
      {account._links.startProspecting ? (
        <ImportPreview startProspecting={account._links.startProspecting} />
      ) : (
        <p className="text-muted-foreground text-sm">{t('organizations.import.mayNot')}</p>
      )}
    </div>
  )
}
