import { Link } from '@tanstack/react-router'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link as CommandLink } from '@/shared/api/commands'
import { isProblem, messageOf } from '@/shared/api/problem'
import { i18n } from '@/shared/i18n'
import { Alert, AlertDescription } from '@/shared/ui/alert'
import { Button } from '@/shared/ui/button'
import { FileDropZone } from '@/shared/ui/file-drop-zone'
import {
  type Identification,
  type OrganizationClues,
  organizationCluesOf,
  useIdentifyNow,
  useOrganizationsIdentification,
} from '../identification'
import { AT_MOST_ROWS, type ImportedRow, type ImportRead, readImport } from '../import'
import { useImportOrganization } from '../mutations'
import type { Organization } from '../queries'
import { type StartProspectingValues, toStartProspectingInput } from '../schema'

/**
 * A CSV file dropped, and the preview of its lines: those already in my base, those to create. Nothing is created
 * until the member validates the import. Each file dropped starts a new preview.
 */
export function ImportPreview({ startProspecting }: { startProspecting: CommandLink }) {
  const { t } = useTranslation()
  const [read, setRead] = useState<ImportRead | null>(null)
  const [filesDropped, setFilesDropped] = useState(0)

  const readTheFile = async ([file]: File[]) => {
    if (file) {
      setRead(readImport(await file.arrayBuffer()))
      setFilesDropped((dropped) => dropped + 1)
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
      {read?.kind === 'rows' && (
        <Preview key={filesDropped} rows={read.rows} startProspecting={startProspecting} />
      )}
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

function Preview({ rows, startProspecting }: { rows: ImportedRow[]; startProspecting: CommandLink }) {
  const { t } = useTranslation()
  const importable = rows.filter(({ error }) => error === null)
  const identifications = useOrganizationsIdentification(
    importable.map(({ organization }) => cluesOf(organization)),
  )
  const identificationOfLine = new Map(importable.map(({ line }, index) => [line, identifications[index]]))
  const { outcomes, importing, validate } = useTheImport(importable, startProspecting)

  return (
    <div className="space-y-4">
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
                <RowState
                  row={row}
                  identification={identificationOfLine.get(row.line)}
                  outcome={outcomes?.get(row.line)}
                />
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      {outcomes ? (
        <Summary rows={rows} outcomes={[...outcomes.values()]} />
      ) : (
        <Button disabled={importing || identifications.includes(undefined)} onClick={() => void validate()}>
          {importing ? t('organizations.import.importing') : t('organizations.import.validate')}
        </Button>
      )}
    </div>
  )
}

/** An organization a line links to: the one it created, or one the account may already know. */
type NamedOrganization = { id: string; name: string }

/**
 * What the import did with a line: created its organization, ignored it since the account may already know it, or met
 * the API's refusal.
 */
type Outcome =
  | { kind: 'created'; organization: NamedOrganization }
  | { kind: 'ignored'; identification: Identification | undefined }
  | { kind: 'refused'; reason: string }

/**
 * Imports the lines that pass the form's schema, once the member validates the import. The lines go to the API one
 * after the other, so that a file of a thousand lines never runs a thousand functions at once. Once the last line is
 * done, each line's number maps to what the import did with it.
 */
function useTheImport(importable: ImportedRow[], startProspecting: CommandLink) {
  const [outcomes, setOutcomes] = useState<Map<number, Outcome> | null>(null)
  const [importing, setImporting] = useState(false)
  const importOrganization = useImportOrganization()
  const identifyNow = useIdentifyNow()
  const create = (organization: StartProspectingValues) =>
    importOrganization.mutateAsync({ link: startProspecting, body: toStartProspectingInput(organization) })

  const validate = async () => {
    setImporting(true)
    const reached = new Map<number, Outcome>()
    for (const { line, organization } of importable) {
      reached.set(line, await outcomeOf(organization, identifyNow, create))
    }
    setOutcomes(reached)
  }

  return { outcomes, importing, validate }
}

/**
 * A line is identified again just before its creation, and created only if its organization is still new: a line
 * above it in the file may have created it since the preview.
 */
async function outcomeOf(
  organization: StartProspectingValues,
  identifyNow: (clues: OrganizationClues) => Promise<Identification | undefined>,
  create: (organization: StartProspectingValues) => Promise<Organization>,
): Promise<Outcome> {
  try {
    const identification = await identifyNow(cluesOf(organization))
    if (identification?.status !== 'new') {
      return { kind: 'ignored', identification }
    }
    return { kind: 'created', organization: await create(organization) }
  } catch (refusal) {
    return { kind: 'refused', reason: isProblem(refusal) ? messageOf(refusal) : i18n.t('errors.network') }
  }
}

function Summary({ rows, outcomes }: { rows: ImportedRow[]; outcomes: Outcome[] }) {
  const { t } = useTranslation()
  const countOf = (kind: Outcome['kind']) => outcomes.filter((outcome) => outcome.kind === kind).length

  return (
    <p role="status">
      {t('organizations.import.summary', {
        created: t('organizations.import.created', { count: countOf('created') }),
        ignored: t('organizations.import.ignored', { count: countOf('ignored') }),
        inError: t('organizations.import.inError', {
          count: rows.filter(({ error }) => error !== null).length + countOf('refused'),
        }),
      })}
    </p>
  )
}

function RowState({
  row,
  identification,
  outcome,
}: {
  row: ImportedRow
  identification: Identification | undefined
  outcome: Outcome | undefined
}) {
  const { t } = useTranslation()

  if (row.error) {
    return <RowInError reason={t('organizations.import.errorOf', row.error)} />
  }
  if (outcome?.kind === 'refused') {
    return <RowInError reason={outcome.reason} />
  }
  if (outcome?.kind === 'created') {
    return <Created organization={outcome.organization} />
  }
  if (outcome?.kind === 'ignored') {
    return <StateOf identification={outcome.identification} />
  }

  return <StateOf identification={identification} />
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

function Created({ organization }: { organization: NamedOrganization }) {
  const { t } = useTranslation()

  return (
    <span className="flex flex-wrap items-baseline gap-x-2">
      <span className="font-medium text-success">{t('organizations.import.states.created')}</span>
      <OrganizationLink organization={organization} />
    </span>
  )
}

/** A line that the creation would refuse, or refused, with why. */
function RowInError({ reason }: { reason: string }) {
  const { t } = useTranslation()

  return (
    <span className="flex flex-col">
      <span className="font-medium text-destructive">{t('organizations.import.states.inError')}</span>
      <span className="text-muted-foreground">{reason}</span>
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
        <OrganizationLink key={candidate.id} organization={candidate} />
      ))}
    </span>
  )
}

function OrganizationLink({ organization }: { organization: NamedOrganization }) {
  return (
    <Link
      to="/organizations/$organizationId"
      params={{ organizationId: organization.id }}
      className="text-primary underline-offset-4 hover:underline"
    >
      {organization.name}
    </Link>
  )
}
