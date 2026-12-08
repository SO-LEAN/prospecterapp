import { Link } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { FileDropZone } from '@/shared/ui/file-drop-zone'
import { type Identification, organizationCluesOf, useOrganizationsIdentification } from '../identification'
import { AT_MOST_ROWS, type ImportedRow, type ImportRead, type RowError, readImport } from '../import'
import type { StartProspectingValues } from '../schema'

/**
 * A CSV file dropped, and the preview of its lines: those already in my base, those to create. Nothing is created: the
 * page only asks the API which organizations it already knows.
 */
export function ImportPreview() {
  const { t } = useTranslation()
  const [read, setRead] = useState<ImportRead | null>(null)

  const readTheFile = async ([file]: File[]) => {
    if (file) {
      setRead(readImport(await file.arrayBuffer()))
    }
  }

  return (
    <div className="space-y-6">
      <FileDropZone
        onFiles={(files) => void readTheFile(files)}
        invitation={t('organizations.import.invitation')}
        choose={t('organizations.import.choose')}
        hint={t('organizations.import.columns')}
      />
      {read?.kind === 'rows' && <Preview rows={read.rows} />}
      {(read?.kind === 'unreadable' || read?.kind === 'tooManyRows') && (
        <Alert variant="destructive">
          <AlertDescription>
            {t(`organizations.import.${read.kind}`, { count: AT_MOST_ROWS })}
          </AlertDescription>
        </Alert>
      )}
    </div>
  )
}

function Preview({ rows }: { rows: ImportedRow[] }) {
  const { t } = useTranslation()
  const importable = rows.filter(({ error }) => error === null)
  const identifications = useOrganizationsIdentification(
    importable.map(({ organization }) => cluesOf(organization)),
  )
  const identificationOfLine = new Map(importable.map(({ line }, index) => [line, identifications[index]]))

  return (
    <table className="w-full text-sm">
      <thead>
        <tr className="text-left text-muted-foreground">
          <th scope="col" className="py-1 font-normal">
            {t('organizations.import.line')}
          </th>
          <th scope="col" className="py-1 font-normal">
            {t('fields.corporateName')}
          </th>
          <th scope="col" className="py-1 font-normal">
            {t('fields.city')}
          </th>
          <th scope="col" className="py-1 font-normal">
            {t('fields.email')}
          </th>
          <th scope="col" className="py-1 font-normal">
            {t('organizations.import.state')}
          </th>
        </tr>
      </thead>
      <tbody>
        {rows.map((row) => (
          <tr key={row.line} className="border-t">
            <td className="py-2 tabular-nums">{row.line}</td>
            <td className="py-2">{row.organization.legalIdentity.corporateName}</td>
            <td className="py-2">{row.organization.address.city}</td>
            <td className="py-2">{row.organization.contactDetails.email}</td>
            <td className="py-2">
              {row.error ? (
                <RowInError error={row.error} />
              ) : (
                <StateOf identification={identificationOfLine.get(row.line)} />
              )}
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}

/** The clues that a line gives to identify its organization, as the creation form gives them. */
const cluesOf = ({ legalIdentity, contactDetails, address }: StartProspectingValues) =>
  organizationCluesOf({
    name: legalIdentity.corporateName,
    siret: legalIdentity.siret,
    email: contactDetails.email,
    links: contactDetails.links,
    website: contactDetails.website,
    city: address.city,
  })

/** A line that the creation would refuse: it is not identified, and it will not be sent. */
function RowInError({ error }: { error: RowError }) {
  const { t } = useTranslation()

  return (
    <span className="flex flex-col">
      <span className="font-medium text-destructive">{t('organizations.import.states.inError')}</span>
      <span className="text-muted-foreground">{t('organizations.import.errorOf', error)}</span>
    </span>
  )
}

function StateOf({ identification }: { identification: Identification | undefined }) {
  const { t } = useTranslation()

  if (!identification) {
    return <span className="text-muted-foreground">{t('organizations.import.states.checking')}</span>
  }
  if (identification.status === 'new') {
    return <span>{t('organizations.import.states.new')}</span>
  }

  return (
    <span className="flex flex-wrap items-baseline gap-x-2">
      <span className="font-medium text-warning">
        {t(`organizations.import.states.${identification.status}`)}
      </span>
      {identification.candidates.map((candidate) => (
        <Link
          key={candidate.id}
          to="/organizations/$organizationId"
          params={{ organizationId: candidate.id }}
          className="text-primary underline-offset-4 hover:underline"
        >
          {candidate.name}
        </Link>
      ))}
    </span>
  )
}
