import { vi } from 'vitest'

// Doet de backend na: elk adres dat eindigt op een sleutel krijgt het antwoord dat erbij hoort.
// Elke vraag krijgt een nieuw Response, want een Response kan je maar één keer lezen.
export function fakeApi(answers: Record<string, unknown>, status = 200) {
  const fetchMock = vi.fn<typeof fetch>().mockImplementation(async (input) => {
    const url = String(input)
    const key = Object.keys(answers).find((path) => url.endsWith(path))

    return key && status === 200
      ? Response.json({ data: answers[key] })
      : new Response(null, { status: key ? status : 404 })
  })

  vi.stubGlobal('fetch', fetchMock)

  return fetchMock
}

// De keuzelijsten zoals GET /api/v1/lookups/* ze geeft.
export const LOOKUPS = {
  '/lookups/provinces': [
    { id: 'antwerpen', name: 'Antwerpen' },
    { id: 'limburg', name: 'Limburg' },
  ],
  '/lookups/municipalities': [
    { id: 'genk', name: 'Genk', region: 'flanders', province_id: 'limburg' },
    { id: 'mol', name: 'Mol', region: 'flanders', province_id: 'antwerpen' },
    {
      id: 'watermaal-bosvoorde',
      name: 'Watermaal-Bosvoorde',
      region: 'brussels',
      province_id: null,
    },
  ],
  '/lookups/causes': [
    { id: 'menselijk', label: 'Menselijk', parent_id: null },
    { id: 'sigaret', label: 'Sigaret', parent_id: 'menselijk' },
  ],
  '/lookups/vegetations': [
    { id: 'bos', name: 'Bos' },
    { id: 'heide', name: 'Heide' },
  ],
}
