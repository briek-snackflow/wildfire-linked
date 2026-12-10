import Feature from 'ol/Feature'
import type { Coordinate } from 'ol/coordinate'
import Point from 'ol/geom/Point'
import { circular } from 'ol/geom/Polygon'
import VectorLayer from 'ol/layer/Vector'
import { fromLonLat } from 'ol/proj'
import VectorSource from 'ol/source/Vector'
import { Circle, Fill, Stroke, Style } from 'ol/style'
import type { UserPosition } from '@/types/map'

const LOCATION_COLOR = '#2563eb'

const ACCURACY_STYLE = new Style({
  fill: new Fill({ color: 'rgb(37 99 235 / 12%)' }),
  stroke: new Stroke({ color: 'rgb(37 99 235 / 35%)', width: 1 }),
})

const POINT_STYLE = new Style({
  image: new Circle({
    radius: 8,
    fill: new Fill({ color: LOCATION_COLOR }),
    stroke: new Stroke({ color: '#ffffff', width: 3 }),
  }),
})

export function createLocationLayer(): VectorLayer<VectorSource> {
  return new VectorLayer({
    source: new VectorSource(),
    style: (feature) =>
      feature.getGeometry()?.getType() === 'Point' ? POINT_STYLE : ACCURACY_STYLE,
    zIndex: 10,
  })
}

export function positionToCoordinate({ longitude, latitude }: UserPosition): Coordinate {
  return fromLonLat([longitude, latitude])
}

export function locationFeatures(position: UserPosition): Feature[] {
  const { longitude, latitude, accuracy } = position
  const area = circular([longitude, latitude], accuracy, 64).transform('EPSG:4326', 'EPSG:3857')

  return [new Feature(area), new Feature(new Point(positionToCoordinate(position)))]
}
