import 'maplibre-gl/dist/maplibre-gl.css'
import './map-view.css'
import type { TFunction } from 'i18next'
import { setWorkerUrl } from 'maplibre-gl'
import bundledWorkerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?url'
import { type ReactNode, type RefObject, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import MapGL, { type MapRef, Marker, type MarkerEvent, NavigationControl, Popup } from 'react-map-gl/maplibre'
import { useResolvedTheme } from '@/shared/stores/preferences'
import type { MapMarker } from './geo-map'
import { MarkerPin } from './marker-pin'

const openFreeMapStyles = {
  light: 'https://tiles.openfreemap.org/styles/positron',
  dark: 'https://tiles.openfreemap.org/styles/dark',
}

setWorkerUrl(bundledWorkerUrl)

const MARKER_HEIGHT = 48
const WHOLE_FRANCE = { longitude: 2.35, latitude: 46.6, zoom: 4.5 }

const preventTheMapFromClosingThePopup = (event: MarkerEvent<MouseEvent>) =>
  event.originalEvent.stopPropagation()

/** The texts that MapLibre shows or announces on our maps, keyed by MapLibre's ids (its `src/ui/default_locale.ts`). */
function mapLibreTextsIn(t: TFunction) {
  return {
    'Map.Title': t('map.title'),
    'NavigationControl.ZoomIn': t('map.zoomIn'),
    'NavigationControl.ZoomOut': t('map.zoomOut'),
    'AttributionControl.ToggleAttribution': t('map.toggleAttribution'),
    'Popup.Close': t('common.close'),
    'CooperativeGesturesHandler.WindowsHelpText': t('map.gestures.zoomWithCtrl'),
    'CooperativeGesturesHandler.MacHelpText': t('map.gestures.zoomWithCommand'),
    'CooperativeGesturesHandler.MobileHelpText': t('map.gestures.moveWithTwoFingers'),
  }
}

type Props = { markers: MapMarker[]; zoom?: number; renderPopup?: (marker: MapMarker) => ReactNode }

/** The view that shows every marker: around the only one, or the bounds of them all, or else the whole of France. */
function framingOf(markers: MapMarker[], zoom: number) {
  if (markers.length <= 1) {
    const [first] = markers
    return first ? { longitude: first.longitude, latitude: first.latitude, zoom } : WHOLE_FRANCE
  }
  const longitudes = markers.map((marker) => marker.longitude)
  const latitudes = markers.map((marker) => marker.latitude)
  return {
    bounds: [
      [Math.min(...longitudes), Math.min(...latitudes)],
      [Math.max(...longitudes), Math.max(...latitudes)],
    ] as [[number, number], [number, number]],
    fitBoundsOptions: { padding: 48, maxZoom: 14 },
  }
}

/** What the markers' framing depends on: who they are, and where. */
const placesOf = (markers: MapMarker[]) =>
  markers.map(({ id, longitude, latitude }) => `${id}@${longitude},${latitude}`).join(' ')

/** The map frames its markers when it opens. Once they change, it frames them again. */
function useFramedOn(markers: MapMarker[], zoom: number, mapRef: RefObject<MapRef | null>) {
  const framedOn = useRef(placesOf(markers))

  useEffect(() => {
    const places = placesOf(markers)
    if (places === framedOn.current) return
    framedOn.current = places
    frame(mapRef.current, framingOf(markers, zoom))
  })
}

function frame(map: MapRef | null, framing: ReturnType<typeof framingOf>) {
  if ('bounds' in framing) {
    map?.fitBounds(framing.bounds, framing.fitBoundsOptions)
  } else {
    map?.easeTo({ center: [framing.longitude, framing.latitude], zoom: framing.zoom })
  }
}

const isAmong = (markers: MapMarker[], { id }: MapMarker) => markers.some((marker) => marker.id === id)

export default function MapView({ markers, zoom = 13, renderPopup }: Props) {
  const { t } = useTranslation()
  const theme = useResolvedTheme()
  const [selected, setSelected] = useState<MapMarker | null>(null)
  if (selected && !isAmong(markers, selected)) {
    setSelected(null)
  }
  const mapRef = useRef<MapRef>(null)

  const makeRoomForThePopupAbove = (marker: MapMarker) =>
    mapRef.current?.easeTo({
      center: [marker.longitude, marker.latitude],
      offset: [0, mapRef.current.getContainer().clientHeight / 2 - MARKER_HEIGHT],
      duration: 400,
    })

  const select = (marker: MapMarker) => {
    setSelected(marker)
    makeRoomForThePopupAbove(marker)
  }

  const initialViewState = framingOf(markers, zoom)
  useFramedOn(markers, zoom, mapRef)

  return (
    <MapGL
      ref={mapRef}
      initialViewState={initialViewState}
      mapStyle={openFreeMapStyles[theme]}
      style={{ width: '100%', height: '100%' }}
      attributionControl={{ compact: true }}
      cooperativeGestures
      locale={mapLibreTextsIn(t)}
    >
      <NavigationControl position="top-right" showCompass={false} />
      {markers.map((marker) => (
        <Marker
          key={marker.id}
          longitude={marker.longitude}
          latitude={marker.latitude}
          anchor="bottom"
          onClick={(event) => {
            preventTheMapFromClosingThePopup(event)
            if (renderPopup) {
              select(marker)
            }
          }}
        >
          <button
            type="button"
            title={marker.label}
            aria-label={marker.label}
            disabled={!renderPopup}
            className="group grid place-items-center outline-none"
          >
            <MarkerPin label={marker.label} imageUrl={marker.imageUrl} />
            <span className="-mt-1 size-2 rotate-45 bg-primary" />
          </button>
        </Marker>
      ))}
      {selected && renderPopup && (
        <Popup
          longitude={selected.longitude}
          latitude={selected.latitude}
          anchor="bottom"
          offset={MARKER_HEIGHT}
          maxWidth="none"
          onClose={() => setSelected(null)}
        >
          {renderPopup(selected)}
        </Popup>
      )}
    </MapGL>
  )
}
