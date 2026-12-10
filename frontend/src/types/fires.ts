import type { FireStatus } from '@/types/filters'

export interface FireListItem {
  id: number
  case_code: string
  detected_at: string
  status: FireStatus
  municipality: { name: string }
  area_ha: number | null
}
