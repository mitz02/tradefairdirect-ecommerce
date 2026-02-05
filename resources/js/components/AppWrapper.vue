<template>
  <div id="app-wrapper">
    <slot />
    <PageLoader :is-loading="isLoading" />
    <CookieConsentBanner />
    <Toaster 
      position="top-right"
      rich-colors
      :toast-options="{
        classNames: {
          toast: 'toast',
          title: 'toast-title',
          description: 'toast-description',
          actionButton: 'toast-action-button',
          cancelButton: 'toast-cancel-button',
          closeButton: 'toast-close-button',
        }
      }"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import PageLoader from './ui/PageLoader.vue'
import { Toaster, toast } from 'vue-sonner'
import CookieConsentBanner from './CookieConsentBanner.vue'

const isLoading = ref(false)
const page = usePage()

watch(() => page.props?.flash?.error, (error) => {
  if (error) {
    toast.error(error)
  }
}, { immediate: true })

const handleStart = () => {
  isLoading.value = true
  document.body.style.overflow = 'hidden'
}

const handleFinish = () => {
  isLoading.value = false
  document.body.style.overflow = ''
}

const handleError = () => {
  isLoading.value = false
  document.body.style.overflow = ''
}

onMounted(() => {
  router.on('start', handleStart)
  router.on('finish', handleFinish)
  router.on('error', handleError)
  
  // Initialize cookie consent scripts based on user preferences
  import('@/utils/cookieConsent').then(({ initializeAnalytics, initializeMarketing, hasConsent }) => {
    if (hasConsent()) {
      initializeAnalytics()
      initializeMarketing()
    }
  })
})

onBeforeUnmount(() => {
  router.off('start', handleStart)
  router.off('finish', handleFinish)
  router.off('error', handleError)
})
</script>

