import { defineStore } from 'pinia'

import { extractApiError } from '@/shared/utils/http'
import { dashboardService } from '@/features/Dashboard/services/dashboardService'
import type { AdminOverview, UserOverview } from '@/features/Dashboard/types/dashboard'

export const useDashboardStore = defineStore('dashboard', {
  state: () => ({
    userOverview: null as UserOverview | null,
    adminOverview: null as AdminOverview | null,
    loadingOverview: false,
    error: '',
  }),
  actions: {
    async fetchUserOverview() {
      this.loadingOverview = true
      this.error = ''
      try {
        const { data } = await dashboardService.getUserOverview()
        this.userOverview = data.data ?? null
      } catch (error) {
        this.error = extractApiError(error, 'No se pudo cargar tu resumen.')
      } finally {
        this.loadingOverview = false
      }
    },
    async fetchAdminOverview() {
      this.loadingOverview = true
      this.error = ''
      try {
        const { data } = await dashboardService.getAdminOverview()
        this.adminOverview = data.data ?? null
      } catch (error) {
        this.error = extractApiError(error, 'No se pudo cargar el resumen del administrador.')
      } finally {
        this.loadingOverview = false
      }
    },
  },
})
