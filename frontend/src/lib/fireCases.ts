import GeoJSON from 'ol/format/GeoJSON'
import MultiPolygon from 'ol/geom/MultiPolygon'
import Point from 'ol/geom/Point'
import { circular } from 'ol/geom/Polygon'
import { fromLonLat } from 'ol/proj'
import VectorLayer from 'ol/layer/Vector'
import VectorImageLayer from 'ol/layer/VectorImage'
import Cluster from 'ol/source/Cluster'
import VectorSource from 'ol/source/Vector'
import { createEmpty, extend, isEmpty, type Extent } from 'ol/extent'
import { Circle, Fill, Icon, Stroke, Style, Text } from 'ol/style'
import type Feature from 'ol/Feature'
import type { FeatureLike } from 'ol/Feature'
import {
  FLAME_ANCHOR,
  FLAME_ANCHOR_CENTER,
  FLAME_STATUSES,
  flameDataUri,
} from '@/helpers/map/flame'
import { createXYZ } from 'ol/tilegrid'
import { CLUSTER_DISTANCE, CLUSTER_MAX_ZOOM } from '@/constants/map'
import { api } from '@/lib/api'
import type { FireStatus, SortOption } from '@/types/filters'
import type { FireListItem } from '@/types/fires'

// Wat de backend per brand meestuurt (GET /api/v1/fire-cases/geojson).
export interface FireCaseProperties {
  case_code: string
  detected_at: string
  status: FireStatus
  municipality: string | null
  area_ha: string | null
  has_perimeter: boolean
  // Enkel voor gasten: de straal van de publieke zone. De geometrie is dan het middelpunt, niet de brand.
  radius_m?: number
  ignition_point?: { type: 'Point'; coordinates: [number, number] } | null
}

export interface FireCaseCollection {
  type: 'FeatureCollection'
  features: unknown[]
  // De SPARQL-query waarmee de backend deze branden vond.
  query?: string
}

// Haalt de branden op die aan de filters voldoen (query uit filterQuery in helpers/filters.ts).
export async function fetchFireCases(query = ''): Promise<FireCaseCollection> {
  const response = await api(`/fire-cases/geojson${query}`)

  if (!response.ok) {
    throw new Error('De branden konden niet geladen worden.')
  }

  return response.json()
}

// De branden van de kaart als rijen voor de lijst in het filterpaneel, in de gekozen volgorde.
// Een brand zonder oppervlakte komt bij het sorteren op oppervlakte altijd achteraan.
export function fireListItems(collection: FireCaseCollection, sort: SortOption): FireListItem[] {
  const features = collection.features as { id: number; properties: FireCaseProperties }[]
  const direction = sort.startsWith('-') ? -1 : 1

  const items = features.map(({ id, properties }) => ({
    id,
    case_code: properties.case_code,
    detected_at: properties.detected_at,
    status: properties.status,
    municipality: { name: properties.municipality ?? '' },
    area_ha: properties.area_ha === null ? null : Number(properties.area_ha),
  }))

  return items.sort((a, b) => {
    switch (sort) {
      case 'area_ha':
      case '-area_ha':
        if (a.area_ha === null || b.area_ha === null) {
          return Number(a.area_ha === null) - Number(b.area_ha === null)
        }

        return direction * (a.area_ha - b.area_ha)
      case 'municipality':
      case '-municipality':
        return direction * a.municipality.name.localeCompare(b.municipality.name, 'nl')
      case 'case_code':
      case '-case_code':
        return direction * a.case_code.localeCompare(b.case_code)
      default:
        return direction * a.detected_at.localeCompare(b.detected_at)
    }
  })
}

// Kleuren uit src/styles/config/_colors.scss ($color-primary en $color-primary-dark).
const FIRE_COLOR = '#c2410c'
const FIRE_COLOR_DARK = '#9a3412'
// $color-white, voor de rand en het getal van een cluster.
const CLUSTER_TEXT_COLOR = '#ffffff'

// Een perimeter is een vlak met een rand, een brand zonder perimeter een vlammetje in de kleur van de status.
const perimeterStyle = new Style({
  fill: new Fill({ color: 'rgba(194, 65, 12, 0.35)' }),
  stroke: new Stroke({ color: FIRE_COLOR_DARK, width: 2 }),
})

function statusOf(feature: FeatureLike): FireStatus {
  const status = feature.get('status')

  return FLAME_STATUSES.includes(status) ? status : 'registered'
}

// Het vlammetje komt op het ontstekingspunt, binnen de perimeter, of voor gasten in het midden van de publieke zone.
export function flamePoint(feature: FeatureLike): Point | undefined {
  const flame = feature.get('flame_point')
  const geometry = feature.getGeometry()

  if (flame instanceof Point) return flame
  if (geometry instanceof Point) return geometry

  return geometry instanceof MultiPolygon
    ? new Point(geometry.getInteriorPoints().getFirstCoordinate())
    : undefined
}

function flameStyles(zIndex: number, anchor: [number, number]): Record<FireStatus, Style> {
  return Object.fromEntries(
    FLAME_STATUSES.map((status) => [
      status,
      new Style({
        image: new Icon({ src: flameDataUri(status), anchor }),
        geometry: flamePoint,
        zIndex,
      }),
    ]),
  ) as Record<FireStatus, Style>
}

const normalFlames = flameStyles(0, FLAME_ANCHOR)
const selectedFlames = flameStyles(1, FLAME_ANCHOR)
const normalCenteredFlames = flameStyles(0, FLAME_ANCHOR_CENTER)
const selectedCenteredFlames = flameStyles(1, FLAME_ANCHOR_CENTER)

function ringStyle(displacement: [number, number]): Style {
  return new Style({
    image: new Circle({
      radius: 16,
      fill: new Fill({ color: 'rgba(255, 255, 255, 0.85)' }),
      stroke: new Stroke({ color: FIRE_COLOR_DARK, width: 3 }),
      displacement,
    }),
    geometry: flamePoint,
    zIndex: 1,
  })
}

// Bij een speld staat het vlammetje boven het punt, dus de ring ook. In een zone staat alles in het midden.
const selectionRing = ringStyle([0, 10])
const centeredSelectionRing = ringStyle([0, 0])

// Een brand met een publieke zone (gast): het vlammetje staat in het midden van de cirkel.
function hasPublicArea(feature: FeatureLike): boolean {
  return feature.get('radius_m') !== undefined
}

// Kleinste straal van een zone op het scherm. Kleiner past het vlammetje (14 x 21 px) er niet in,
// dan tonen we de zone niet en zie je enkel het vlammetje. Inzoomen doet de zone verschijnen.
export const PUBLIC_AREA_MIN_PIXELS = 24

// De publieke zone voor gasten: een lichte cirkel met een stippellijn, zodat je ziet dat de brand
// ergens in de cirkel ligt en niet in het midden.
const publicAreaStyle = new Style({
  fill: new Fill({ color: 'rgba(194, 65, 12, 0.15)' }),
  stroke: new Stroke({ color: FIRE_COLOR, width: 2, lineDash: [6, 6] }),
})

// Straal van de zone in pixels: de cirkel is al omgerekend naar EPSG:3857, net als de resolutie.
export function publicAreaFits(feature: FeatureLike, resolution: number): boolean {
  const extent = feature.getGeometry()?.getExtent()

  if (!extent) return false

  return (extent[2]! - extent[0]!) / 2 / resolution >= PUBLIC_AREA_MIN_PIXELS
}

// Zonder resolutie (bv. in een test) tonen we de zone altijd.
export function fireAreaStyle(feature: FeatureLike, resolution?: number): Style | undefined {
  if (hasPublicArea(feature)) {
    return resolution === undefined || publicAreaFits(feature, resolution)
      ? publicAreaStyle
      : undefined
  }
  if (feature.getGeometry()?.getType() === 'MultiPolygon') return perimeterStyle

  return undefined
}

export function fireFlameStyle(feature: FeatureLike): Style {
  const selected = Boolean(feature.get('selected'))

  if (hasPublicArea(feature)) {
    return (selected ? selectedCenteredFlames : normalCenteredFlames)[statusOf(feature)]
  }

  return (selected ? selectedFlames : normalFlames)[statusOf(feature)]
}

export function fireMarkerStyle(feature: FeatureLike): Style | Style[] {
  return feature.get('selected')
    ? [hasPublicArea(feature) ? centeredSelectionRing : selectionRing, fireFlameStyle(feature)]
    : fireFlameStyle(feature)
}

// De branden in een cluster. Een cluster van één brand is gewoon die brand.
export function clusteredFireCases(cluster: FeatureLike): FeatureLike[] {
  return (cluster.get('features') as FeatureLike[] | undefined) ?? []
}

// Het id van de brand als de cluster maar één brand is, anders is er niets om te selecteren.
export function singleFireCaseId(cluster: FeatureLike): number | undefined {
  const fireCases = clusteredFireCases(cluster)
  const id = fireCases.length === 1 ? fireCases[0]!.getId() : undefined

  return typeof id === 'number' ? id : undefined
}

// Een brand telt mee in een cluster op de plek van zijn vlammetje.
export function clusterPoint(feature: FeatureLike): Point | null {
  return flamePoint(feature) ?? null
}

// Meter per pixel (EPSG:3857) bij CLUSTER_MAX_ZOOM. Is de kaart fijner, dan clusteren we niet meer.
const UNCLUSTERED_RESOLUTION = createXYZ().getResolution(CLUSTER_MAX_ZOOM)

// De gewone Cluster groepeert branden die minder dan CLUSTER_DISTANCE pixels uit elkaar liggen, op elk
// zoomniveau. Ook op het grootste zoomniveau zijn dat nog een paar meter, dus branden die dichter bij
// elkaar of op hetzelfde punt liggen, kreeg je nooit uit hun cluster. Verder ingezoomd dan
// CLUSTER_MAX_ZOOM wordt daarom elke brand een cluster van één.
export class FireCaseCluster extends Cluster {
  protected override cluster(): void {
    if (
      !this.source ||
      this.resolution === undefined ||
      this.resolution >= UNCLUSTERED_RESOLUTION
    ) {
      super.cluster()
      return
    }

    for (const fireCase of this.source.getFeatures()) {
      const point = this.geometryFunction(fireCase)

      if (point) this.features.push(this.createCluster([fireCase], point.getExtent()))
    }
  }
}

// Eén stijl per aantal, zodat we niet bij elke render een nieuwe stijl maken.
const clusterStyles = new Map<number, Style>()

function clusterStyle(size: number): Style {
  const cached = clusterStyles.get(size)

  if (cached) return cached

  const style = new Style({
    image: new Circle({
      radius: 15,
      fill: new Fill({ color: FIRE_COLOR }),
      stroke: new Stroke({ color: CLUSTER_TEXT_COLOR, width: 2 }),
    }),
    text: new Text({
      text: size.toString(),
      fill: new Fill({ color: CLUSTER_TEXT_COLOR }),
      font: 'bold 12px sans-serif',
    }),
  })

  clusterStyles.set(size, style)

  return style
}

// Meerdere branden dicht bij elkaar worden een bolletje met het aantal, één brand blijft een vlammetje.
export function fireClusterStyle(cluster: FeatureLike): Style | Style[] {
  const fireCases = clusteredFireCases(cluster)

  if (fireCases.length === 0) return []
  if (fireCases.length > 1) return clusterStyle(fireCases.length)

  return fireMarkerStyle(fireCases[0]!)
}

// De zone waarop de kaart moet inzoomen om de branden van een cluster apart te zien.
// Een cluster van één brand heeft geen zone: die brand selecteer je gewoon.
export function clusterExtent(cluster: FeatureLike): Extent | null {
  const fireCases = clusteredFireCases(cluster)

  if (fireCases.length < 2) return null

  const extent = createEmpty()

  for (const fireCase of fireCases) {
    const geometry = fireCase.getGeometry()

    if (geometry) extend(extent, geometry.getExtent())
  }

  return isEmpty(extent) ? null : extent
}

// Aantal hoekpunten van een cirkel: genoeg om er rond uit te zien.
const CIRCLE_POINTS = 64

// De backend stuurt WGS84 (EPSG:4326), de kaart van OpenLayers rekent in EPSG:3857.
// Een publieke zone (met radius_m) wordt een cirkel. We rekenen die op de bol uit met circular(),
// zodat de straal echt in meter klopt. Een gewone cirkel in EPSG:3857 is in België zo'n 60% te groot.
export function readFireCaseFeatures(collection: FireCaseCollection): Feature[] {
  const features = new GeoJSON().readFeatures(collection, { dataProjection: 'EPSG:4326' })

  for (const feature of features) {
    const radius = feature.get('radius_m')
    const geometry = feature.getGeometry()

    const ignition = feature.get('ignition_point') as FireCaseProperties['ignition_point']

    if (typeof radius === 'number' && geometry instanceof Point) {
      feature.set('flame_point', geometry.clone().transform('EPSG:4326', 'EPSG:3857'), true)
      feature.setGeometry(circular(geometry.getCoordinates(), radius, CIRCLE_POINTS))
    } else if (ignition?.type === 'Point') {
      feature.set('flame_point', new Point(fromLonLat(ignition.coordinates)), true)
    }

    feature.getGeometry()?.transform('EPSG:4326', 'EPSG:3857')
  }

  return features
}

// De perimeters en zones tekenen we als één afbeelding die twee keer zo groot is als het beeld.
// Bij het slepen schuift die afbeelding mee, dus wat net buiten het beeld lag, staat er al volledig.
// Met veel of ingewikkelde perimeters is dat ook vlotter dan elke vorm apart te tekenen.
export const AREA_IMAGE_RATIO = 2

export interface FireCaseLayers {
  source: VectorSource
  areas: VectorImageLayer<VectorSource>
  flames: VectorLayer<FireCaseCluster>
}

// Zonder collectie is de laag leeg, de kaart vult hem zodra de branden geladen zijn.
// De vlammetjes worden clusters als ze dicht bij elkaar liggen. Zit een brand in een cluster van
// meerdere branden, dan verbergen we ook zijn perimeter of zone, zodat enkel het bolletje overblijft.
export function createFireCaseLayers(collection?: FireCaseCollection): FireCaseLayers {
  const source = new VectorSource({
    features: collection ? readFireCaseFeatures(collection) : [],
  })
  const clusters = new FireCaseCluster({
    source,
    distance: CLUSTER_DISTANCE,
    geometryFunction: clusterPoint,
  })
  let hidden = new Set<FeatureLike>()
  const areas = new VectorImageLayer({
    source,
    imageRatio: AREA_IMAGE_RATIO,
    style: (feature, resolution) =>
      hidden.has(feature) ? undefined : fireAreaStyle(feature, resolution),
  })

  // De clusters veranderen bij elke zoom en bij nieuwe branden. Dan zoeken we opnieuw welke
  // branden in een cluster zitten. Enkel als dat echt verandert, tekenen we de perimeters en zones
  // opnieuw; anders zou de kaart bij elke zoomstap alle perimeters voor niets opnieuw tekenen.
  // Bij het clusteren maakt OpenLayers de clusters eerst leeg en vult ze dan opnieuw. Daarom
  // vergelijken we pas daarna (queueMicrotask) met wat er getekend is.
  let drawn = hidden
  let checking = false

  clusters.on('change', () => {
    const next = new Set<FeatureLike>()

    for (const cluster of clusters.getFeatures()) {
      const fireCases = clusteredFireCases(cluster)

      if (fireCases.length > 1) fireCases.forEach((fireCase) => next.add(fireCase))
    }

    hidden = next

    if (checking) return

    checking = true
    queueMicrotask(() => {
      checking = false

      if (hidden.size === drawn.size && [...hidden].every((fireCase) => drawn.has(fireCase))) return

      drawn = hidden
      areas.changed()
    })
  })

  return {
    source,
    areas,
    flames: new VectorLayer({ source: clusters, style: fireClusterStyle }),
  }
}

// Bv. "1 november 2026".
export function formatDate(isoDate: string): string {
  return new Date(isoDate).toLocaleDateString('nl-BE', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}
