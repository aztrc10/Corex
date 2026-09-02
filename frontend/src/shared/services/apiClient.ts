import axios, { type AxiosError, type InternalAxiosRequestConfig } from 'axios'

import type { ApiResourceResponse, ValidationErrors } from 'types/api'
import { authTokenStorage } from './storage'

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
    if (error.response?.status === 401) {
      authTokenStorage.clear()

      if (!window.location.pathname.startsWith('/auth/')) {
        const redirect = encodeURIComponent(`${window.location.pathname}${window.location.search}`)
        window.location.href = `/auth/login?redirect=${redirect}`
      }
    }

    return Promise.reject(error)
  },
)
