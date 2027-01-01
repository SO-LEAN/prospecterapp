import { i18n } from '@/shared/i18n'
import { currentLocale } from '@/shared/i18n/language'
import { countryCodeOf } from '@/shared/lib/countries'
import { readCsv } from '@/shared/lib/csv'
import { emptyStartProspecting, type StartProspectingValues, startProspectingSchema } from './schema'

export type RowError = { column: string; message: string }

export type ImportedRow = { line: number; organization: StartProspectingValues; error: RowError | null }

export type ImportRead =
  { kind: 'rows'; rows: ImportedRow[] } | { kind: 'unreadable' } | { kind: 'tooManyRows' }

/** The preview asks the API about each line, so the lines are bounded. */
export const AT_MOST_ROWS = 1_000

/** A spreadsheet numbers its lines from 1, and the first line names the columns. */
const FIRST_ROW_LINE = 2

type Label =
  | 'corporateName'
  | 'form'
  | 'type'
  | 'siret'
  | 'email'
  | 'phoneNumber'
  | 'language'
  | 'links'
  | 'website'
  | 'street'
  | 'postalCode'
  | 'city'
  | 'country'
  | 'observations'

type Fill = (organization: StartProspectingValues, written: string) => void

const COLUMNS: Record<Label, Fill> = {
  corporateName: (organization, written) => {
    organization.legalIdentity.corporateName = written
  },
  form: (organization, written) => {
    organization.legalIdentity.form = written
  },
  type: (organization, written) => {
    organization.legalIdentity.type = written
  },
  siret: (organization, written) => {
    organization.legalIdentity.siret = written
  },
  email: (organization, written) => {
    organization.contactDetails.email = written
  },
  phoneNumber: (organization, written) => {
    organization.contactDetails.phoneNumber = written
  },
  language: (organization, written) => {
    organization.contactDetails.language = countryCodeOf(written)
  },
  links: (organization, written) => {
    organization.contactDetails.links = linksIn(written)
  },
  website: (organization, written) => {
    organization.contactDetails.website = written
  },
  street: (organization, written) => {
    organization.address.street = written
  },
  postalCode: (organization, written) => {
    organization.address.postalCode = written
  },
  city: (organization, written) => {
    organization.address.city = written
  },
  country: (organization, written) => {
    organization.address.country = countryCodeOf(written)
  },
  observations: (organization, written) => {
    organization.observations = written
  },
}

const LABELS = Object.keys(COLUMNS) as Label[]

const COUNTRY_LABELS: Label[] = ['language', 'country']

type Cell = { label: Label; written: string }

export function readImport(bytes: ArrayBuffer): ImportRead {
  const [header = [], ...lines] = readCsv(textOf(bytes))
  const columns = columnsNamedIn(header)
  if (lines.length === 0 || !columns.some(({ label }) => label === 'corporateName')) {
    return { kind: 'unreadable' }
  }
  if (lines.length > AT_MOST_ROWS) {
    return { kind: 'tooManyRows' }
  }

  return {
    kind: 'rows',
    rows: lines.map((fields, index) =>
      rowOf(
        FIRST_ROW_LINE + index,
        columns.map(({ label, at }) => ({ label, written: (fields[at] ?? '').trim() })),
      ),
    ),
  }
}

/** A French spreadsheet saves its CSV files in Windows-1252 by default. */
function textOf(bytes: ArrayBuffer): string {
  try {
    return new TextDecoder('utf-8', { fatal: true }).decode(bytes)
  } catch {
    return new TextDecoder('windows-1252').decode(bytes)
  }
}

function columnsNamedIn(header: string[]) {
  const named = header.map(labelOf)

  return LABELS.map((label) => ({ label, at: named.indexOf(labelOf(labelText(label))) })).filter(
    ({ at }) => at >= 0,
  )
}

function rowOf(line: number, cells: Cell[]): ImportedRow {
  const organization = emptyStartProspecting()
  for (const { label, written } of cells) {
    COLUMNS[label](organization, written)
  }

  return { line, organization, error: errorOf(organization, cells) }
}

function errorOf(organization: StartProspectingValues, cells: Cell[]): RowError | null {
  if (organization.legalIdentity.corporateName === '') {
    return { column: labelText('corporateName'), message: i18n.t('validation.required') }
  }
  const unknownCountry = cells.find(isAnUnknownCountry)
  if (unknownCountry) {
    return {
      column: labelText(unknownCountry.label),
      message: i18n.t('organizations.import.unknownCountry', { country: unknownCountry.written }),
    }
  }
  const [issue] = startProspectingSchema.safeParse(organization).error?.issues ?? []

  return issue ? { column: columnLabelAt(issue.path), message: issue.message } : null
}

const isAnUnknownCountry = ({ label, written }: Cell) =>
  COUNTRY_LABELS.includes(label) && written !== '' && countryCodeOf(written) === null

function columnLabelAt(path: PropertyKey[]): string {
  const label = LABELS.find((label) => path.includes(label))

  return label ? labelText(label) : ''
}

const labelText = (label: Label) => i18n.t(`fields.${label}`)

const labelOf = (written: string) => written.trim().toLocaleLowerCase(currentLocale())

const linksIn = (written: string) => written.split(/\s+/).filter((link) => link !== '')
