<script setup>
import { ref, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { getCookieConsent, setCookieConsent } from '@/utils/cookieConsent'

const preferences = ref({
  essential: true,
  analytics: false,
  marketing: false,
})

onMounted(() => {
  // Load current preferences
  const consent = getCookieConsent()
  if (consent) {
    preferences.value = {
      essential: true,
      analytics: consent.analytics || false,
      marketing: consent.marketing || false,
    }
  }
})

const savePreferences = () => {
  setCookieConsent({
    accepted: true,
    analytics: preferences.value.analytics,
    marketing: preferences.value.marketing,
  })
  
  // Reload page to apply changes
  window.location.reload()
}
</script>

<template>
  <div class="min-h-screen bg-gray-50 dark:bg-gray-900">
    <Head title="Cookie Policy" />
    
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <!-- Header -->
      <div class="text-center mb-12">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-orange-100 dark:bg-orange-900/30 mb-6">
          <i class="bi bi-cookie text-orange-600 dark:text-orange-400 text-4xl"></i>
        </div>
        <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4">
          Cookie Policy
        </h1>
        <p class="text-lg text-gray-600 dark:text-gray-400">
          Learn how we use cookies and manage your preferences
        </p>
      </div>

      <!-- Cookie Preferences Section -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 lg:p-8 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">
          Manage Your Cookie Preferences
        </h2>
        
        <div class="space-y-6 mb-6">
          <!-- Essential Cookies -->
          <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-5">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                  <i class="bi bi-shield-check text-green-600 dark:text-green-400 text-lg"></i>
                </div>
                <div>
                  <h3 class="font-bold text-gray-900 dark:text-white">Essential Cookies</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Always Active</p>
                </div>
              </div>
              <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 text-xs font-semibold rounded-full">
                Required
              </span>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400 ml-13">
              These cookies are essential for the website to function properly. They enable core functionality 
              such as security, network management, and accessibility. You cannot opt-out of these cookies.
            </p>
            <div class="mt-3 ml-13 text-xs text-gray-500 dark:text-gray-400">
              <strong>Examples:</strong> Session cookies, CSRF tokens, shopping cart data, authentication cookies
            </div>
          </div>

          <!-- Analytics Cookies -->
          <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-5">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                  <i class="bi bi-graph-up text-blue-600 dark:text-blue-400 text-lg"></i>
                </div>
                <div>
                  <h3 class="font-bold text-gray-900 dark:text-white">Analytics Cookies</h3>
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
            <p class="text-sm text-gray-600 dark:text-gray-400 ml-13">
              These cookies allow us to count visits and traffic sources so we can measure and improve the performance 
              of our site. They help us understand which pages are the most and least popular and see how visitors move 
              around the site.
            </p>
            <div class="mt-3 ml-13 text-xs text-gray-500 dark:text-gray-400">
              <strong>Examples:</strong> Google Analytics cookies (_ga, _gid, _gat)
            </div>
          </div>

          <!-- Marketing Cookies -->
          <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-5">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                  <i class="bi bi-megaphone text-purple-600 dark:text-purple-400 text-lg"></i>
                </div>
                <div>
                  <h3 class="font-bold text-gray-900 dark:text-white">Marketing Cookies</h3>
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
            <p class="text-sm text-gray-600 dark:text-gray-400 ml-13">
              These cookies may be set through our site by our advertising partners. They may be used by those companies 
              to build a profile of your interests and show you relevant adverts on other sites.
            </p>
            <div class="mt-3 ml-13 text-xs text-gray-500 dark:text-gray-400">
              <strong>Examples:</strong> Facebook Pixel cookies, advertising tracking cookies
            </div>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
          <Link
            href="/"
            class="flex-1 px-6 py-3 text-center text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
          >
            Back to Home
          </Link>
          <button
            @click="savePreferences"
            class="flex-1 px-6 py-3 text-sm font-bold text-white bg-gradient-to-r from-orange-500 to-red-500 rounded-lg hover:from-orange-600 hover:to-red-600 transition-all shadow-lg hover:shadow-xl"
          >
            Save Preferences
          </button>
        </div>
      </div>

      <!-- Cookie Policy Information -->
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 lg:p-8 space-y-6">
        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
            What Are Cookies?
          </h2>
          <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
            Cookies are small text files that are placed on your computer or mobile device when you visit a website. 
            They are widely used to make websites work more efficiently and provide information to the owners of the site.
          </p>
        </div>

        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
            How We Use Cookies
          </h2>
          <div class="space-y-4">
            <div>
              <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Essential Cookies</h3>
              <p class="text-gray-600 dark:text-gray-400">
                These cookies are necessary for the website to function and cannot be switched off. They are usually 
                only set in response to actions made by you such as setting your privacy preferences, logging in, or 
                filling in forms.
              </p>
            </div>
            <div>
              <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Analytics Cookies</h3>
              <p class="text-gray-600 dark:text-gray-400">
                These cookies help us understand how visitors interact with our website by collecting and reporting 
                information anonymously. This helps us improve our website's performance and user experience.
              </p>
            </div>
            <div>
              <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Marketing Cookies</h3>
              <p class="text-gray-600 dark:text-gray-400">
                These cookies are used to deliver personalized advertisements and track the effectiveness of our 
                marketing campaigns. They may also be used to provide you with relevant content based on your interests.
              </p>
            </div>
          </div>
        </div>

        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
            Managing Your Cookie Preferences
          </h2>
          <p class="text-gray-600 dark:text-gray-400 leading-relaxed mb-4">
            You can manage your cookie preferences at any time by clicking the "Manage Preferences" button in the 
            cookie banner or by visiting this page. You can also change your preferences using the controls above.
          </p>
          <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
            Please note that disabling certain cookies may impact your experience on our website. Essential cookies 
            cannot be disabled as they are necessary for the website to function.
          </p>
        </div>

        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
            Third-Party Cookies
          </h2>
          <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
            In addition to our own cookies, we may also use various third-party cookies to report usage statistics 
            of the website, deliver advertisements on and through the website, and so on. These third-party cookies 
            are subject to the respective privacy policies of these third parties.
          </p>
        </div>

        <div>
          <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
            Contact Us
          </h2>
          <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
            If you have any questions about our use of cookies, please 
            <Link href="/contact" class="text-orange-600 dark:text-orange-400 hover:underline font-medium">
              contact us
            </Link>.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.ml-13 {
  margin-left: 3.25rem; /* 52px - matches icon width + gap */
}
</style>

