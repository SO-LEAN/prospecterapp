import { readFileSync } from 'node:fs'
import type { IndexHtmlTransformHook } from 'vite'
import { describe, expect, it } from 'vitest'
import { siteAddressOfTheStack } from './site-address'

/** The index.html the dev server of a stack published on this port serves. */
function indexServedOn(port: number): Document {
  const transform = siteAddressOfTheStack(port).transformIndexHtml as IndexHtmlTransformHook
  const html = transform.call(undefined as never, readFileSync('index.html', 'utf8'), {
    path: '/',
    filename: 'index.html',
  }) as string
  return new DOMParser().parseFromString(html, 'text/html')
}

function contentOf(page: Document, property: string): string | null | undefined {
  return page.querySelector(`meta[property="${property}"]`)?.getAttribute('content')
}

describe("the site card's tags on a local stack", () => {
  it("give the main checkout's stack address", () => {
    const page = indexServedOn(443)

    expect(contentOf(page, 'og:url')).toBe('https://prospecter.localhost/')
    expect(contentOf(page, 'og:image')).toBe('https://prospecter.localhost/site-card.png')
  })

  it("give a worktree's stack address, with its port", () => {
    const page = indexServedOn(8443)

    expect(contentOf(page, 'og:url')).toBe('https://prospecter.localhost:8443/')
    expect(contentOf(page, 'og:image')).toBe('https://prospecter.localhost:8443/site-card.png')
  })

  it('describe the site card, its picture and its size', () => {
    const page = indexServedOn(443)

    expect(contentOf(page, 'og:title')).toBe('Prospecter')
    expect(contentOf(page, 'og:description')).toBe(
      'Vos prospects, vos échanges et vos rendez-vous, au même endroit.',
    )
    expect(contentOf(page, 'og:type')).toBe('website')
    expect(contentOf(page, 'og:site_name')).toBe('Prospecter')
    expect(contentOf(page, 'og:locale')).toBe('fr_FR')
    expect(contentOf(page, 'og:image:width')).toBe('1200')
    expect(contentOf(page, 'og:image:height')).toBe('630')
    expect(contentOf(page, 'og:image:alt')).toBe(
      'Prospecter : vos prospects, vos échanges et vos rendez-vous, au même endroit.',
    )
    expect(page.querySelector('meta[name="twitter:card"]')?.getAttribute('content')).toBe(
      'summary_large_image',
    )
  })
})
