import { describe, expect, it } from 'vitest'

/** A command written with its path: a typed mutation, or a call of the typed client. */
const WRITTEN_COMMANDS = [
  /useMutation\(\s*'(post|patch|put|delete)',\s*'(\/api\/[^']*)'/g,
  /\.(POST|PATCH|PUT|DELETE)\(\s*'(\/api\/[^']*)'/g,
]

/**
 * Sent without a link on purpose (ADR 0224): the booking a visitor takes on a public booking page, the code Google
 * sends back after `connectGoogle` or `reconnect`, and preparing an upload, one step of attaching a file.
 */
const SENT_WITHOUT_A_LINK = [
  'POST /api/booking-pages/{code}/appointments',
  'POST /api/me/connections/google',
  'POST /api/uploads',
]

/** The sources whose commands still write their paths, until the next steps of #523 move them to their links. */
const NOT_MOVED_YET = [
  '/src/features/account/mutations.ts',
  '/src/features/booking/mutations.ts',
  '/src/features/campaigns/mutations.ts',
  '/src/features/connectors/mutations.ts',
  '/src/features/contacts/mutations.ts',
  '/src/features/contacts-to-attach/mutations.ts',
  '/src/features/exchanges/attachments.ts',
  '/src/features/exchanges/calendar/mutations.ts',
  '/src/features/exchanges/mutations.ts',
  '/src/features/organizations/mutations.ts',
  '/src/features/platforms/mutations.ts',
  '/src/features/settings/mutations.ts',
  '/src/features/tags/mutations.ts',
  '/src/features/to-dos/mutations.ts',
]

/** The SPA's code, without its tests and the contract's types. */
const SOURCES = import.meta.glob<string>(
  ['/src/**/*.{ts,tsx}', '!/src/**/*.test.{ts,tsx}', '!/src/test/**', '!/src/shared/api/schema.d.ts'],
  { query: '?raw', import: 'default', eager: true },
)

/** The commands each source sends to a path it writes, as `POST /api/organizations`. */
function commandsToAWrittenPath(source: string): string[] {
  return WRITTEN_COMMANDS.flatMap((written) =>
    [...source.matchAll(written)].map(([, method, path]) => `${method?.toUpperCase()} ${path}`),
  )
}

describe('a command sent to a path the SPA writes', () => {
  it('is found in a typed mutation', () => {
    expect(commandsToAWrittenPath("api.useMutation('patch', '/api/organizations/{id}/address', {")).toEqual([
      'PATCH /api/organizations/{id}/address',
    ])
  })

  it('is found in a call of the typed client', () => {
    expect(commandsToAWrittenPath("await fetchClient.POST('/api/organizations/{id}/logo', {")).toEqual([
      'POST /api/organizations/{id}/logo',
    ])
  })

  it('is not a read', () => {
    expect(commandsToAWrittenPath("fetchClient.GET('/api/organizations/{id}/contacts', {")).toEqual([])
  })
})

it('the SPA sends every command by its link, never to a path it writes (ADR 0254)', () => {
  const written = Object.entries(SOURCES)
    .filter(([file]) => !NOT_MOVED_YET.includes(file))
    .flatMap(([file, source]) =>
      commandsToAWrittenPath(source)
        .filter((command) => !SENT_WITHOUT_A_LINK.includes(command))
        .map((command) => `${file}: ${command}`),
    )

  expect(written).toEqual([])
})
