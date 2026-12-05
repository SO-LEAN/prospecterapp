import type { QueryClient } from '@tanstack/react-query'
import { parseTemplate } from 'url-template'
import { fetchClient } from './client'
import { ensureSharedQueryData } from './ensure-shared-query-data'
import { myAccountQuery } from './my-account'
import type { components } from './schema'
import { dataOf } from './slices'

type Schemas = components['schemas']

/** The records my account gives a template for, with the shape the contract gives each. */
type Records = {
  organization: Schemas['OrganizationResource']
  contact: Schemas['ContactResource']
  campaign: Schemas['CampaignResource']
}

/** The values a record's template takes: its id, and what its query reads, such as the reader's time zone. */
type Values = Record<string, string>

/** My account gives no template for the record: my roles do not let me read it. */
export class NotOfferedByMyAccount extends Error {
  constructor(record: keyof Records) {
    super(`My account gives no ${record} template`)
  }
}

type Reading = { client: QueryClient; signal: AbortSignal }

/**
 * Reads a record at the address my account's template gives, filled with its values (ADR 0251). The SPA never builds
 * the address: the contract gives the shape, the template gives the path.
 */
export async function readRecord<Name extends keyof Records>(
  name: Name,
  values: Values,
  { client, signal }: Reading,
): Promise<Records[Name]> {
  const account = await ensureSharedQueryData(client, myAccountQuery())
  const template = account._links[name]
  if (template === undefined) {
    throw new NotOfferedByMyAccount(name)
  }
  return dataOf<Records[Name]>(await readAt(parseTemplate(template.href).expand(values), signal))
}

/**
 * Reads a path a template gave. openapi-fetch types its paths as the contract's literal keys, and a filled template is
 * none of them: the caller types the answer.
 */
function readAt(path: string, signal: AbortSignal) {
  return fetchClient.GET(path as never, { signal } as never)
}
