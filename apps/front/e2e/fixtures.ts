import { type BrowserContext, test as base, expect, type Route, type WebSocketRoute } from '@playwright/test'
import { API_URL, SPA_URL, STATIC_URL } from './stack'

/** The hosts of the local stack: a journey asks nothing else, a service outside it doubled. */
const HOSTS_OF_THE_STACK = new Set([SPA_URL, API_URL, STATIC_URL].map((address) => new URL(address).hostname))
const OPENFREEMAP_STYLES = 'https://tiles.openfreemap.org/styles/**'

const FRANCE = { west: -5, east: 9, south: 41, north: 51 }

function degreesBetween(first: number, last: number) {
  return Array.from({ length: last - first + 1 }, (_, index) => first + index)
}

/**
 * The double of the styles of OpenFreeMap: no tile, a background crossed by the meridians and the parallels of
 * France, drawn from the style itself, so that the map moves visibly when it is zoomed or dragged; credited as
 * OpenFreeMap credits its tiles, so that the map has its button of the credits.
 */
const MAP_STYLE = {
  version: 8,
  sources: {
    graticule: {
      type: 'geojson',
      attribution: 'OpenFreeMap © OpenMapTiles Data from OpenStreetMap',
      data: {
        type: 'FeatureCollection',
        features: [
          ...degreesBetween(FRANCE.west, FRANCE.east).map((longitude) =>
            lineThrough([longitude, FRANCE.south], [longitude, FRANCE.north]),
          ),
          ...degreesBetween(FRANCE.south, FRANCE.north).map((latitude) =>
            lineThrough([FRANCE.west, latitude], [FRANCE.east, latitude]),
          ),
        ],
      },
    },
  },
  layers: [
    { id: 'background', type: 'background', paint: { 'background-color': '#e8ecef' } },
    {
      id: 'graticule',
      type: 'line',
      source: 'graticule',
      paint: { 'line-color': '#8a96a3', 'line-width': 1 },
    },
  ],
}

function lineThrough(...coordinates: [number, number][]) {
  return { type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates } }
}

const escapedHost = (host: string) => host.replaceAll('.', '\\.')

/**
 * Any address on a host other than the stack's. A pattern, not a function: Playwright matches a pattern on its own,
 * but asks the journey's process about each request to match a function, and the SPA's dev server answers hundreds
 * of them per page load.
 */
const OUTSIDE_THE_STACK = new RegExp(
  `^[a-z][a-z0-9+.-]*://(?!(?:${[...HOSTS_OF_THE_STACK].map(escapedHost).join('|')})(?::\\d+)?(?:[/?#]|$))`,
  'i',
)

/** Refuses what a page asks outside the stack, by HTTP or WebSocket, and remembers the host asked. */
async function refuseTheHostsOutsideTheStack(context: BrowserContext, asked: Set<string>) {
  await context.route(OUTSIDE_THE_STACK, (route: Route) => {
    asked.add(new URL(route.request().url()).hostname)
    return route.abort('blockedbyclient')
  })
  await context.routeWebSocket(OUTSIDE_THE_STACK, (webSocket: WebSocketRoute) => {
    asked.add(new URL(webSocket.url()).hostname)
    return webSocket.close()
  })
}

/** The pages of the context ask the stack only, the style of the maps from its double; the hosts refused are kept. */
export async function keepToTheStack(context: BrowserContext, asked = new Set<string>()) {
  await refuseTheHostsOutsideTheStack(context, asked)
  await context.route(OPENFREEMAP_STYLES, (route) => route.fulfill({ json: MAP_STYLE }))
  return asked
}

/**
 * The journeys depend on no service outside the stack: the maps get their style from a double, and a journey whose
 * pages ask another host fails, naming it. A journey doubles a service it needs by its own route, which wins.
 */
export const test = base.extend<{ outsideTheStack: undefined }>({
  outsideTheStack: [
    async ({ context }, use) => {
      const asked = await keepToTheStack(context)
      await use(undefined)
      expect([...asked], 'hosts outside the stack asked by the journey').toEqual([])
    },
    { auto: true },
  ],
})

export { expect }
