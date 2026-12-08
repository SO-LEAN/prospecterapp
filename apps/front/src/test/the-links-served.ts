import type { Middleware } from 'openapi-fetch'

type Link = { href: string; method: string }

/**
 * Sent without a link on purpose: the identification, a read sent by POST so that its clues stay out of a logged URL;
 * the booking a visitor takes on a public booking page; a person's sign-up and its confirmation, before any account;
 * the code Google sends back after `connectGoogle` or `reconnect`; and preparing an upload, one step of attaching a
 * file, which `attachFile` offers (ADR 0224).
 */
const SENT_WITHOUT_A_LINK = [
  /^POST \/api\/identifications$/,
  /^POST \/api\/booking-pages\/[^/]+\/appointments$/,
  /^POST \/api\/sign-ups(\/[^/]+\/confirmation)?$/,
  /^POST \/api\/me\/connections\/google$/,
  /^POST \/api\/uploads$/,
]

function isALink(value: object): value is Link {
  return (
    'href' in value && typeof value.href === 'string' && 'method' in value && typeof value.method === 'string'
  )
}

/** Every link an answer carries, at any depth: its own, its items', its embedded resources'. */
function linksIn(body: unknown): Link[] {
  if (typeof body !== 'object' || body === null) return []
  if (isALink(body)) return [body]
  return Object.values(body).flatMap(linksIn)
}

/** A link's path. The SPA may add a query to it, such as the revision it changes. */
function pathOf(href: string, base: string) {
  return new URL(href, base).pathname
}

async function bodyOf(response: Response): Promise<unknown> {
  return response.headers.get('Content-Type')?.includes('json') ? response.clone().json() : null
}

export function watchTheLinksServed() {
  const served = new Set<string>()
  const sentWithoutTheirLink: string[] = []
  const middleware: Middleware = {
    onRequest({ request }) {
      const command = `${request.method} ${pathOf(request.url, request.url)}`
      if (request.method === 'GET' || served.has(command)) return
      if (SENT_WITHOUT_A_LINK.some((sent) => sent.test(command))) return
      sentWithoutTheirLink.push(command)
    },
    async onResponse({ request, response }) {
      for (const link of linksIn(await bodyOf(response)))
        served.add(`${link.method} ${pathOf(link.href, request.url)}`)
    },
  }
  return {
    middleware,
    commandsSentWithoutTheirLink: () => [...sentWithoutTheirLink],
    forget: () => {
      served.clear()
      sentWithoutTheirLink.length = 0
    },
  }
}
