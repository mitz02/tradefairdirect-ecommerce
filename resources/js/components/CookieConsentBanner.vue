<script setup>
import { ref, onMounted, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { 
  getCookieConsent, 
  setCookieConsent, 
  hasConsent,
  COOKIE_CATEGORIES 
} from '@/utils/cookieConsent'

// Component state
const showBanner = ref(false)
const showManageModal = ref(false)
const preferences = ref({
  essential: true, // Always true, cannot be disabled
  analytics: false,
  marketing: false,
})

// Check if banner should be shown
onMounted(() => {
  // Check if user has already given consent
  const consent = getCookieConsent()
  
  if (!consent) {
    // No consent given yet - show banner
    showBanner.value = true
  } else {
    // Consent already given - load preferences
    preferences.value = {
      essential: true,
      analytics: consent.analytics || false,
      marketing: consent.marketing || false,
    }
  }

  // Listen for requests to show manage modal (e.g., from cookie policy page)
  window.addEventListener('showCookiePreferences', () => {
    openManageModal()
  })
})

// Accept all cookies
const acceptAll = () => {
  setCookieConsent({
    accepted: true,
    analytics: true,
    marketing: true,
  })
  showBanner.value = false
  showManageModal.value = false
  
  // Initialize analytics and marketing scripts
  initializeScripts()
}

// Reject non-essential cookies
const rejectNonEssential = () => {
  setCookieConsent({
    accepted: true,
    analytics: false,
    marketing: false,
  })
  showBanner.value = false
  showManageModal.value = false
  
  // Clear non-essential cookies
  clearNonEssentialCookies()
}

// Save custom preferences
const savePreferences = () => {
  setCookieConsent({
    accepted: true,
    analytics: preferences.value.analytics,
    marketing: preferences.value.marketing,
  })
  showBanner.value = false
  showManageModal.value = false
  
  // Initialize scripts based on preferences
  initializeScripts()
  
  // Clear cookies if preferences changed
  clearNonEssentialCookies()
}

// Open manage cookies modal
const openManageModal = () => {
  const consent = getCookieConsent()
  if (consent) {
    preferences.value = {
      essential: true,
      analytics: consent.analytics || false,
      marketing: consent.marketing || false,
    }
  }
  showManageModal.value = true
}

// Close manage modal
const closeManageModal = () => {
  showManageModal.value = false
}

// Initialize analytics and marketing scripts
const initializeScripts = async () => {
  // This will be handled by the cookie consent utility
  const { initializeAnalytics, initializeMarketing } = await import('@/utils/cookieConsent')
  initializeAnalytics()
  initializeMarketing()
}

// Clear non-essential cookies
const clearNonEssentialCookies = async () => {
  const { clearNonEssentialCookies: clearCookies } = await import('@/utils/cookieConsent')
  clearCookies()
}
</script>

<template>
  <!-- Cookie Consent Banner -->
  <Transition
    enter-active-class="transition-all duration-300 ease-out"
    enter-from-class="opacity-0 translate-y-full"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition-all duration-300 ease-in"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 translate-y-full"
  >
    <div
      v-if="showBanner"
      class="fixed bottom-0 left-0 right-0 z-[9999] bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 shadow-2xl"
    >
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex flex-col lg:flex-row items-start lg:items-center gap-4">
          <!-- Cookie Icon and Message -->
          <div class="flex-1">
            <div class="flex items-start gap-3">
              <div class="flex-shrink-0 mt-1">
                <div class="w-10 h-10 rounded-full bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                  <i class="bi bi-cookie text-orange-600 dark:text-orange-400 text-xl"></i>
                </div>
              </div>
              <div class="flex-1">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">
                  We Value Your Privacy
                </h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                  We use cookies to enhance your browsing experience, serve personalized content, and analyze our traffic. 
                  By clicking "Accept All", you consent to our use of cookies. 
                  <Link href="/cookie-policy" class="text-orange-600 dark:text-orange-400 hover:underline font-medium">
                    Learn more
                  </Link>
                </p>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
            <button
              @click="openManageModal"
              class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors whitespace-nowrap"
            >
              Manage Preferences
            </button>
            <button
              @click="rejectNonEssential"
              class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors whitespace-nowrap"
            >
              Reject All
            </button>
            <button
              @click="acceptAll"
              class="px-6 py-2 text-sm font-bold text-white bg-gradient-to-r from-orange-500 to-red-500 rounded-lg hover:from-orange-600 hover:to-red-600 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 whitespace-nowrap"
            >
              Accept All
            </button>
          </div>
        </div>
      </div>
    </div>
  </Transition>

  <!-- Manage Cookies Modal -->
  <Transition
    enter-active-class="transition-opacity duration-300"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition-opacity duration-300"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0"
  >
    <div
      v-if="showManageModal"
      class="fixed inset-0 z-[10000] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4"
      @click.self="closeManageModal"
    >
      <div
        class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto"
        @click.stop
      >
        <div class="p-6 lg:p-8">
          <!-- Header -->
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-full bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                <i class="bi bi-cookie text-orange-600 dark:text-orange-400 text-2xl"></i>
              </div>
              <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Cookie Preferences
              </h2>
            </div>
            <button
              @click="closeManageModal"
              class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors"
            >
              <i class="bi bi-x-lg text-xl"></i>
            </button>
          </div>

          <!-- Description -->
          <p class="text-gray-600 dark:text-gray-400 mb-6 leading-relaxed">
            We use cookies to improve your experience on our site. You can choose which types of cookies you're comfortable with. 
            Essential cookies are required for the site to function properly and cannot be disabled.
          </p>

          <!-- Cookie Categories -->
          <div class="space-y-4 mb-6">
            <!-- Essential Cookies -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="bi bi-shield-check text-green-600 dark:text-green-400"></i>
                  </div>
                  <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Essential Cookies</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Always Active</p>
                  </div>
                </div>
                <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 text-xs font-semibold rounded-full">
                  Required
                </span>
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400 ml-11">
                These cookies are necessary for the website to function and cannot be switched off. 
                They include session management, security, and shopping cart functionality.
              </p>
            </div>

            <!-- Analytics Cookies -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="bi bi-graph-up text-blue-600 dark:text-blue-400"></i>
                  </div>
                  <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Analytics Cookies</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Help us improve our website</p>
                  </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                  <input
                    type="checkbox"
                    v-model="preferences.analytics"
                    class="sr-only peer"
                  />
                  <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-orange-300 dark:peer-focus:ring-orange-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-orange-500"></div>
                </label>
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400 ml-11">
                These cookies help us understand how visitors interact with our website by collecting and reporting information anonymously. 
                This helps us improve our website's performance and user experience.
              </p>
            </div>

            <!-- Marketing Cookies -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
              <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <i class="bi bi-megaphone text-purple-600 dark:text-purple-400"></i>
                  </div>
                  <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Marketing Cookies</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Personalized recommendations</p>
                  </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                  <input
                    type="checkbox"
                    v-model="preferences.marketing"
                    class="sr-only peer"
                  />
                  <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-orange-300 dark:peer-focus:ring-orange-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-orange-500"></div>
                </label>
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400 ml-11">
                These cookies are used to deliver personalized advertisements and track the effectiveness of our marketing campaigns. 
                They may also be used to provide you with relevant content based on your interests.
              </p>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
            <button
              @click="closeManageModal"
              class="flex-1 px-6 py-3 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
            >
              Cancel
            </button>
            <button
              @click="savePreferences"
              class="flex-1 px-6 py-3 text-sm font-bold text-white bg-gradient-to-r from-orange-500 to-red-500 rounded-lg hover:from-orange-600 hover:to-red-600 transition-all shadow-lg hover:shadow-xl"
            >
              Save Preferences
            </button>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
/* Ensure banner is always on top */
.z-\[9999\] {
  z-index: 9999;
}

.z-\[10000\] {
  z-index: 10000;
}
</style>

