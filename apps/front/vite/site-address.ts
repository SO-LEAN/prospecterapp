import type { Plugin } from 'vite'

/**
 * The address index.html gives the site card's tags in the build. One build serves every instance (ADR 0066): its
 * release writes the instance's address in place of this one (script/release), and the dev server writes the stack's.
 */
export const SITE_ADDRESS_OF_THE_BUILD = 'https://prospecter.invalid'

const HTTPS_DEFAULT_PORT = 443

/**
 * The dev server's index.html gives the site card's tags the stack's address. That address holds the stack's port when
 * the stack has its own.
 */
export function siteAddressOfTheStack(port: number): Plugin {
  const stackAddress = `https://prospecter.localhost${port === HTTPS_DEFAULT_PORT ? '' : `:${port}`}`
  return {
    name: 'site-address-of-the-stack',
    apply: 'serve',
    transformIndexHtml: (html) => html.replaceAll(SITE_ADDRESS_OF_THE_BUILD, stackAddress),
  }
}
