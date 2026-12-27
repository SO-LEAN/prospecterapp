import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'

interface Request {
  uri: string
  headers: Record<string, { value: string }>
}

interface Answer {
  statusCode?: number
  uri?: string
}

type Handler = (event: { request: Request }) => Answer

/** The origins the function chose, as CloudFront's `cf` module records them. */
const chosenOrigins: string[] = []

const cloudfront = {
  selectRequestOriginById(origin: string): void {
    chosenOrigins.push(origin)
  },
}

const A_BROWSER = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/140.0 Safari/537.36'

/** The function as Terraform writes it for an instance (cloudfront.tf), run as CloudFront runs it. */
function releaseFunctionOf(servesTheDocuments: boolean, knowsTheApi = true): Handler {
  chosenOrigins.length = 0
  const template = readFileSync('infra/functions/release.js.tftpl', 'utf8')
  const values: Record<string, string> = {
    version: '0123456789ab',
    config: '{}',
    origin_secret_digest: '',
    serves_the_documents: String(servesTheDocuments),
    knows_the_api: String(knowsTheApi),
  }
  const code = template
    .replace("import crypto from 'crypto'", '')
    .replace("import cf from 'cloudfront'", '')
    .replace(/\$\{(\w+)\}/g, (_placeholder, name: string) => values[name] ?? '')
  return new Function('cf', `${code}\nreturn handler`)(cloudfront) as Handler
}

function asked(uri: string, userAgent = A_BROWSER): { request: Request } {
  return { request: { uri, headers: { 'user-agent': { value: userAgent } } } }
}

describe('the function choosing the release of the front', () => {
  it('answers a document of a folder by its index.html, on an instance that serves the documents', () => {
    const answer = releaseFunctionOf(true)(asked('/docs/event-storming/booking/'))

    expect(answer.uri).toBe('/releases/0123456789ab/docs/event-storming/booking/index.html')
  })

  it('does not find a document on an instance that does not serve them', () => {
    const answer = releaseFunctionOf(false)(asked('/docs/event-storming/booking/'))

    expect(answer.statusCode).toBe(404)
  })

  it('does not find a document asked by the path of its release either', () => {
    const answer = releaseFunctionOf(false)(
      asked('/releases/0123456789ab/docs/event-storming/booking/model.json'),
    )

    expect(answer.statusCode).toBe(404)
  })

  it('still answers a page of the SPA by its index.html', () => {
    const answer = releaseFunctionOf(false)(asked('/organizations'))

    expect(answer.uri).toBe('/releases/0123456789ab/index.html')
  })

  it("answers a booking page's public link by the index.html to a browser", () => {
    const answer = releaseFunctionOf(false)(asked('/booking/Xk3t9QzP'))

    expect(answer.uri).toBe('/releases/0123456789ab/index.html')
    expect(chosenOrigins).toEqual([])
  })

  it.each([
    'LinkedInBot/1.0 (compatible; Mozilla/5.0; Apache-HttpClient +http://www.linkedin.com)',
    'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
    'Twitterbot/1.0',
    'Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)',
    'WhatsApp/2.23.20.0',
    'Mozilla/5.0 (compatible; Discordbot/2.0; +https://discordapp.com)',
    'TelegramBot (like TwitterBot)',
    'Mozilla/5.0 (Windows NT 6.1; WOW64) SkypeUriPreview Preview/0.5',
    'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
  ])("sends %s to the API on a booking page's public link, by the same path", (robot) => {
    const answer = releaseFunctionOf(false)(asked('/booking/Xk3t9QzP', robot))

    expect(answer.uri).toBe('/booking/Xk3t9QzP')
    expect(chosenOrigins).toEqual(['api'])
  })

  it('answers a robot by the index.html on an instance whose API is not published yet', () => {
    const answer = releaseFunctionOf(false, false)(asked('/booking/Xk3t9QzP', 'LinkedInBot/1.0'))

    expect(answer.uri).toBe('/releases/0123456789ab/index.html')
    expect(chosenOrigins).toEqual([])
  })

  it("answers a robot elsewhere by the index.html, which holds the site card's tags", () => {
    const answer = releaseFunctionOf(false)(asked('/organizations', 'LinkedInBot/1.0'))

    expect(answer.uri).toBe('/releases/0123456789ab/index.html')
    expect(chosenOrigins).toEqual([])
  })

  it('answers a robot by the index.html under a booking link', () => {
    const answer = releaseFunctionOf(false)(asked('/booking/Xk3t9QzP/confirmation', 'LinkedInBot/1.0'))

    expect(answer.uri).toBe('/releases/0123456789ab/index.html')
    expect(chosenOrigins).toEqual([])
  })

  it('answers a request without a user agent by the index.html', () => {
    const answer = releaseFunctionOf(false)({ request: { uri: '/booking/Xk3t9QzP', headers: {} } })

    expect(answer.uri).toBe('/releases/0123456789ab/index.html')
  })
})
