import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { effectScope } from 'vue'
import { useGeolocation } from '../useGeolocation'

const position = {
  coords: { longitude: 3.72, latitude: 51.05, accuracy: 20 },
} as GeolocationPosition

function setup() {
  const scope = effectScope()

  return { ...scope.run(useGeolocation)!, stopScope: () => scope.stop() }
}

describe('useGeolocation', () => {
  const watchPosition = vi.fn<Geolocation['watchPosition']>()
  const clearWatch = vi.fn<Geolocation['clearWatch']>()

  beforeEach(() => {
    vi.resetAllMocks()
    watchPosition.mockReturnValue(7)
    Object.defineProperty(navigator, 'geolocation', {
      configurable: true,
      value: { watchPosition, clearWatch },
    })
  })

  afterEach(() => {
    Reflect.deleteProperty(navigator, 'geolocation')
  })

  it('asks the browser for the position only after the first click', () => {
    const { status, toggle } = setup()

    expect(watchPosition).not.toHaveBeenCalled()

    toggle()

    expect(watchPosition).toHaveBeenCalledOnce()
    expect(status.value).toBe('locating')
  })

  it('keeps the position that the browser reports', () => {
    const { status, position: current, toggle } = setup()

    toggle()
    watchPosition.mock.calls[0]?.[0](position)

    expect(status.value).toBe('active')
    expect(current.value).toEqual({ longitude: 3.72, latitude: 51.05, accuracy: 20 })
  })

  it('stops following and forgets the position on the second click', () => {
    const { status, position: current, toggle } = setup()

    toggle()
    watchPosition.mock.calls[0]?.[0](position)
    toggle()

    expect(clearWatch).toHaveBeenCalledWith(7)
    expect(status.value).toBe('idle')
    expect(current.value).toBeNull()
  })

  it('explains when the visitor refuses the permission', () => {
    const { status, error, toggle } = setup()

    toggle()
    watchPosition.mock.calls[0]?.[1]?.({ code: 1 } as GeolocationPositionError)

    expect(status.value).toBe('error')
    expect(error.value).toContain('geen toestemming')
    expect(clearWatch).toHaveBeenCalledWith(7)
  })

  it('reports a browser without geolocation', () => {
    Reflect.deleteProperty(navigator, 'geolocation')
    const { status, error, toggle } = setup()

    toggle()

    expect(status.value).toBe('error')
    expect(error.value).toBe('Je browser kan je locatie niet bepalen.')
  })

  it('stops following when the page closes', () => {
    const { toggle, stopScope } = setup()

    toggle()
    stopScope()

    expect(clearWatch).toHaveBeenCalledWith(7)
  })
})
