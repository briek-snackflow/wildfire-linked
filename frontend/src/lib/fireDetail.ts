import { api } from '@/lib/api'
import type { FireDetail } from '@/types/fireDetail'

// Haalt één brand op. Bestaat de brand niet (404), dan krijg je null.
export async function fetchFireDetail(id: number): Promise<FireDetail | null> {
  const response = await api(`/fire-cases/${id}`)

  if (response.status === 404) {
    return null
  }

  if (!response.ok) {
    throw new Error('De brand kon niet geladen worden.')
  }

  return (await response.json()).data
}
