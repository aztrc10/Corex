import axios, { type AxiosError, type InternalAxiosRequestConfig } from 'axios'

import type { ApiResourceResponse, ValidationErrors } from 'types/api'
import { extractApiError, isSessionRejected } from '@/shared/utils/http'
import { authTokenStorage, sessionNoticeStorage } from './storage'

type ApiErrorBody = ApiResourceResponse<unknown> & { errors?: ValidationErrors }

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || '/api'

export const apiClient = axios.create({
  baseURL: apiBaseUrl,
  timeout: 15000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

apiClient.interceptors.request.use((config: InternalAxiosRequestConfig) => {
  const token = authTokenStorage.get()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error: AxiosError<ApiErrorBody>) => {
    if (isSessionRejected(error)) {
      authTokenStorage.clear()

      if (!window.location.pathname.startsWith('/auth/')) {
        sessionNoticeStorage.set(extractApiError(error))
        const redirect = encodeURIComponent(`${window.location.pathname}${window.location.search}`)
        window.location.href = `/auth/login?redirect=${redirect}`
      }
    }

    return Promise.reject(error)
  },
)
