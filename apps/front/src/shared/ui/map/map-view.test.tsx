import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { type ReactNode, type Ref, useImperativeHandle } from 'react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { MapMarker } from './geo-map'
import MapView from './map-view'

/** What the view asks of MapLibre's map, which jsdom cannot draw. */
const theMap = vi.hoisted(() => ({
  fitBounds: vi.fn(),
  easeTo: vi.fn(),
  getContainer: () => ({ clientHeight: 400 }),
}))

vi.mock('maplibre-gl', () => ({ setWorkerUrl: () => {} }))
/** The worker's file is outside the folder Vite serves when the tests run in the mutation's sandbox. */
vi.mock('maplibre-gl/dist/maplibre-gl-worker.mjs?url', () => ({ default: '/maplibre-gl-worker.mjs' }))
vi.mock('@/shared/stores/preferences', () => ({ useResolvedTheme: () => 'light' }))

/** The map holds its markers and its popup as they are, each marker clickable. */
vi.mock('react-map-gl/maplibre', () => ({
  default: function MapGL({ ref, children }: { ref: Ref<typeof theMap>; children: ReactNode }) {
    useImperativeHandle(ref, () => theMap)
    return <div>{children}</div>
  },
  Marker: ({
    children,
    onClick,
  }: {
    children: ReactNode
    onClick: (event: { originalEvent: { stopPropagation: () => void } }) => void
  }) => (
    // biome-ignore lint/a11y/noStaticElementInteractions: the marker's button inside takes the click
    // biome-ignore lint/a11y/useKeyWithClickEvents: the marker's button inside takes the keys
    <div onClick={(event) => onClick({ originalEvent: event })}>{children}</div>
  ),
  Popup: ({ children }: { children: ReactNode }) => <div role="dialog">{children}</div>,
  NavigationControl: () => null,
}))

const marker = (id: string, label: string, longitude: number, latitude: number): MapMarker => ({
  id,
  label,
  longitude,
  latitude,
})

const filon = marker('filon', 'Filon Audit', 7.3585, 48.0794)
const safran = marker('safran', 'Safran SA', 2.3522, 48.8566)
const acme = marker('acme', 'ACME', 4.8357, 45.764)

const popup = (marker: MapMarker) => <p>{`L’aperçu de ${marker.label}`}</p>

beforeEach(() => {
  theMap.fitBounds.mockReset()
  theMap.easeTo.mockReset()
})

describe('the map view', () => {
  it('frames the map on its markers once they change', () => {
    const { rerender } = render(<MapView markers={[filon]} />)

    rerender(<MapView markers={[safran, acme]} />)

    expect(theMap.fitBounds).toHaveBeenCalledWith(
      [
        [2.3522, 45.764],
        [4.8357, 48.8566],
      ],
      { padding: 48, maxZoom: 14 },
    )
  })

  it('centers the map on its only marker, at a readable zoom', () => {
    const { rerender } = render(<MapView markers={[filon]} />)

    rerender(<MapView markers={[safran]} />)

    expect(theMap.easeTo).toHaveBeenCalledWith({ center: [2.3522, 48.8566], zoom: 13 })
  })

  it('frames the map again once a marker moves', () => {
    const { rerender } = render(<MapView markers={[safran]} />)

    rerender(<MapView markers={[{ ...safran, longitude: 2.4, latitude: 48.9 }]} />)

    expect(theMap.easeTo).toHaveBeenCalledWith({ center: [2.4, 48.9], zoom: 13 })
  })

  it('frames the map again only once its markers change, so that the map stays where it was moved', () => {
    const { rerender } = render(<MapView markers={[filon]} />)
    rerender(<MapView markers={[safran, acme]} />)

    rerender(<MapView markers={[{ ...safran }, { ...acme }]} />)

    expect(theMap.fitBounds).toHaveBeenCalledOnce()
  })

  it('closes the popup once its marker leaves the map', async () => {
    const { rerender } = render(<MapView markers={[filon, safran]} renderPopup={popup} />)
    await userEvent.click(screen.getByRole('button', { name: 'Filon Audit' }))

    rerender(<MapView markers={[safran]} renderPopup={popup} />)

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('keeps the popup open while its marker stays on the map', async () => {
    const { rerender } = render(<MapView markers={[filon, safran]} renderPopup={popup} />)
    await userEvent.click(screen.getByRole('button', { name: 'Filon Audit' }))

    rerender(<MapView markers={[filon, acme]} renderPopup={popup} />)

    expect(screen.getByRole('dialog')).toHaveTextContent('L’aperçu de Filon Audit')
  })
})
