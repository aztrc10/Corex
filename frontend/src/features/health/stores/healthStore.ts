import { defineStore } from 'pinia'

import { extractApiError } from '@/shared/utils/http'
import * as healthService from '@/features/health/services/healthService'
import type { Ping } from '@/features/health/services/healthService'

type Status = 'idle' | 'loading' | 'ok' | 'error'

export const useHealthStore = defineStore('health', {
  state: () => ({
    status: 'idle' as Status,
    data: null as Ping | null,
    error: '',
  }),
  actions: {
    async check() {
      this.status = 'loading'
      this.error = ''
      try {
        const { data } = await healthService.ping()
        this.data = data
        this.status = 'ok'
      } catch (error) {
        this.error = extractApiError(error, 'No se pudo contactar la API.')
        this.status = 'error'
      }
    },
  },
})
