// Toast utility for Vue 3
// This can be replaced with a Vue-compatible toast library like vue-toastification

export function useToast() {
  return {
    toast: (message, type = 'info') => {
      // Simple console log for now - replace with actual toast implementation
      console.log(`[${type.toUpperCase()}] ${message}`)
    }
  }
}

export const toast = {
  success: (message) => console.log(`[SUCCESS] ${message}`),
  error: (message) => console.error(`[ERROR] ${message}`),
  info: (message) => console.info(`[INFO] ${message}`),
  warning: (message) => console.warn(`[WARNING] ${message}`),
}

