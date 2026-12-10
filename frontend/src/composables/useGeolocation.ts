import { onScopeDispose, ref } from 'vue'
import { LOCATION_ERRORS, LOCATION_OPTIONS, LOCATION_UNSUPPORTED } from '@/constants/map'
import type { LocationStatus, UserPosition } from '@/types/map'

export function useGeolocation() {
  const status = ref<LocationStatus>('idle')
  const position = ref<UserPosition | null>(null)
  const error = ref<string | null>(null)
  let watchId: number | null = null

  function clearWatch(): void {
    if (watchId !== null) {
      navigator.geolocation.clearWatch(watchId)
      watchId = null
    }
  }

  function fail(message: string): void {
    clearWatch()
    position.value = null
    error.value = message
    status.value = 'error'
  }

  function onPosition({ coords }: GeolocationPosition): void {
    const { longitude, latitude, accuracy } = coords
    position.value = { longitude, latitude, accuracy }
    status.value = 'active'
  }

  function onError({ code }: GeolocationPositionError): void {
    fail(LOCATION_ERRORS[code] ?? LOCATION_UNSUPPORTED)
  }

  function start(): void {
    if (!('geolocation' in navigator)) {
      fail(LOCATION_UNSUPPORTED)
      return
    }

    error.value = null
    status.value = 'locating'
    watchId = navigator.geolocation.watchPosition(onPosition, onError, LOCATION_OPTIONS)
  }

  function stop(): void {
    clearWatch()
    position.value = null
    error.value = null
    status.value = 'idle'
  }

  function toggle(): void {
    if (status.value === 'active' || status.value === 'locating') {
      stop()
    } else {
      start()
    }
  }

  onScopeDispose(clearWatch)

  return { status, position, error, toggle, stop }
}
