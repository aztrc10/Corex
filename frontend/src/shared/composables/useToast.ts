import { defineStore } from 'pinia'
import { uid } from '@/shared/utils/uid'

export type ToastVariant = 'success' | 'danger' | 'info'

export interface Toast {
  id: string
  variant: ToastVariant
  message: string
  durationMs: number
}

const DEFAULT_DURATION: Record<ToastVariant, number> = {
  success: 5000,
  danger: 8000,
  info: 5000,
}

export const useToastStore = defineStore('toast', {
  state: () => ({
    toasts: [] as Toast[],
  }),
  actions: {
    add(variant: ToastVariant, message: string, durationMs?: number) {
      const toast: Toast = {
        id: uid('toast'),
        variant,
        message,
        durationMs: durationMs ?? DEFAULT_DURATION[variant],
      }
      this.toasts = [...this.toasts, toast]
      return toast.id
    },
    remove(id: string) {
      this.toasts = this.toasts.filter((t) => t.id !== id)
    },
  },
})

/** Convenience helper — import this instead of the store directly. */
export function useToast() {
  const store = useToastStore()
  return {
    success: (message: string, durationMs?: number) => store.add('success', message, durationMs),
    error: (message: string, durationMs?: number) => store.add('danger', message, durationMs),
    info: (message: string, durationMs?: number) => store.add('info', message, durationMs),
  }
}
