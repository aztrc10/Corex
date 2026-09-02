import { apiClient } from '@/shared/services/apiClient'

export interface Ping {
  ok: boolean
  service: string
  db: 'up' | 'down'
  timestamp: string
}

/** GET /api/ping — raw liveness payload (not wrapped in the resource envelope). */
export const ping = () => apiClient.get<Ping>('/ping')
