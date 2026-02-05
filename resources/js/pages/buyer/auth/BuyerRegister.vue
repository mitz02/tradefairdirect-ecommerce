<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, ref, onMounted } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { Link, router } from '@inertiajs/vue3'
import { Eye, EyeOff } from 'lucide-vue-next'

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const redirectFromUrl = () => new URLSearchParams(window.location.search).get('redirect') || ''

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  phone: '',
  referral_code: '',
  redirect: redirectFromUrl(),
})

const redirectQuery = computed(() => {
  const r = redirectFromUrl()
  return r ? `?redirect=${encodeURIComponent(r)}` : ''
})

// Check if redirect URL is a store URL
const isStoreRedirect = computed(() => {
  const redirect = redirectFromUrl()
  return redirect && redirect.includes('/store/')
})

// Show brief message overlay when coming from store
const showStoreMessage = ref(false)

onMounted(() => {
  if (isStoreRedirect.value) {
    showStoreMessage.value = true
    // Hide message after 1.5 seconds
    setTimeout(() => {
      showStoreMessage.value = false
    }, 1500)
  }
})

const currentStep = ref(1)
const totalSteps = 2
const showPassword = ref(false)
const showPasswordConfirmation = ref(false)

// Validation for step 1
const isStep1Valid = computed(() => {
  return form.name.trim() !== '' && 
         form.email.trim() !== '' && 
         /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)
})

// Validation for step 2
const isStep2Valid = computed(() => {
  return form.password.trim() !== '' && 
         form.password.length >= 8 &&
         form.password_confirmation.trim() !== '' &&
         form.password === form.password_confirmation
})

const nextStep = () => {
  // Clear previous errors
  form.clearErrors()
  
  if (currentStep.value === 1 && !isStep1Valid.value) {
    // Show validation errors
    if (!form.name.trim()) {
      form.setError('name', 'Full name is required')
    }
    if (!form.email.trim()) {
      form.setError('email', 'Email is required')
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
      form.setError('email', 'Please enter a valid email address')
    }
    return
  }
  
  if (currentStep.value < totalSteps) {
    currentStep.value++
    // Scroll to top when moving to next step
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}

const prevStep = () => {
  if (currentStep.value > 1) {
    currentStep.value--
  }
}

const handleFormSubmit = () => {
  if (currentStep.value === totalSteps) {
    submit()
  } else {
    nextStep()
  }
}

const submit = () => {
  // Validate step 2 before submitting
  if (!isStep2Valid.value) {
    if (!form.password.trim()) {
      form.setError('password', 'Password is required')
    } else if (form.password.length < 8) {
      form.setError('password', 'Password must be at least 8 characters')
    }
    if (!form.password_confirmation.trim()) {
      form.setError('password_confirmation', 'Please confirm your password')
    } else if (form.password !== form.password_confirmation) {
      form.setError('password_confirmation', 'Passwords do not match')
    }
    return
  }
  
  // Clear any previous errors before submitting
  form.clearErrors()
  
  form.post('/buyer/register', {
    preserveScroll: false,
    onSuccess: () => {
      // Success handled by redirect
    },
    onError: (errors) => {
      // Errors are automatically handled by Inertia form
      // Scroll to top to show errors
      window.scrollTo({ top: 0, behavior: 'smooth' })
      // If we're on step 2 and there are errors, make sure we stay on step 2
      if (currentStep.value === 2) {
        // Already on step 2, errors will show
      }
    },
    onFinish: () => {
      // This runs after both success and error
      // Form processing state is automatically managed by Inertia
    },
  })
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center relative overflow-hidden px-4 py-8 lg:py-12" style="background: linear-gradient(135deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);">
    <!-- Store redirect message overlay -->
    <Transition
      enter-active-class="transition-all duration-300 ease-out"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition-all duration-200 ease-in"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div
        v-if="showStoreMessage"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm"
      >
        <div class="bg-white rounded-2xl shadow-2xl p-8 mx-4 max-w-md w-full text-center transform transition-all">
          <div class="mb-4">
            <div class="w-16 h-16 bg-gradient-to-r from-orange-500 to-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
              <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Please Create an Account</h3>
            <p class="text-gray-600">You'll be redirected back to the store after registration.</p>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Decorative gradient overlays -->
    <div class="absolute inset-0 pointer-events-none">
      <div class="absolute top-0 right-0 w-96 h-96 bg-white/10 rounded-full blur-3xl -mr-48 -mt-48"></div>
      <div class="absolute bottom-0 left-0 w-96 h-96 bg-white/10 rounded-full blur-3xl -ml-48 -mb-48"></div>
      <div class="absolute top-1/2 left-1/2 w-[600px] h-[600px] bg-white/5 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
    </div>

    <div class="w-full max-w-7xl mx-auto relative z-10">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-center">
        <!-- Left Side: Logo & Text -->
        <div class="text-center lg:text-left order-1 lg:order-1">
          <Link href="/" class="inline-block mb-6 lg:mb-8">
            <img :src="logoSrc" alt="iMart Logo" class="h-16 lg:h-20 w-auto mx-auto lg:mx-0 object-contain drop-shadow-lg" />
          </Link>
          <h1 class="text-4xl lg:text-5xl xl:text-6xl font-extrabold text-white mb-3 lg:mb-4 drop-shadow-lg">Join iMart</h1>
          <p class="text-white/90 text-lg lg:text-xl mb-4 lg:mb-6">Create your buyer account and start shopping</p>
          <div class="hidden lg:block space-y-3 text-white/80">
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Exclusive deals and discounts</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Fast and secure checkout</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Track orders in real-time</span>
            </div>
          </div>
        </div>

        <!-- Right Side: Form -->
        <div class="order-2 lg:order-2">
          <Card class="shadow-2xl border-0 bg-white/95 backdrop-blur-sm">
            <CardHeader class="pb-4">
              <CardTitle class="text-2xl font-bold text-gray-900 text-center lg:text-left">Create Buyer Account</CardTitle>
              <CardDescription class="text-center lg:text-left">Fill in your details to get started</CardDescription>
              
              <!-- Step Indicator -->
              <div class="mt-4 flex items-center justify-center lg:justify-start gap-2">
                <div v-for="step in totalSteps" :key="step" class="flex items-center">
                  <div 
                    :class="[
                      'w-8 h-8 rounded-full flex items-center justify-center font-semibold text-sm',
                      currentStep >= step 
                        ? 'bg-gradient-to-r from-orange-500 to-red-500 text-white' 
                        : 'bg-gray-200 text-gray-500'
                    ]"
                  >
                    {{ step }}
                  </div>
                  <div 
                    v-if="step < totalSteps" 
                    :class="[
                      'w-12 h-1 mx-2',
                      currentStep > step ? 'bg-gradient-to-r from-orange-500 to-red-500' : 'bg-gray-200'
                    ]"
                  ></div>
                </div>
              </div>
            </CardHeader>
            <CardContent>
              <!-- General Error Message -->
              <div v-if="Object.keys(form.errors).length > 0 && form.errors.email && !form.errors.name && !form.errors.password && !form.errors.password_confirmation" class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                <p class="text-sm text-red-800 font-medium">{{ form.errors.email }}</p>
              </div>
              
              <form @submit.prevent="handleFormSubmit" class="space-y-4">
                <!-- Step 1: Personal Information -->
                <div v-show="currentStep === 1" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="name" class="text-gray-700 font-semibold">Full Name *</Label>
                    <Input
                      id="name"
                      type="text"
                      v-model="form.name"
                      :required="currentStep === totalSteps"
                      autofocus
                      placeholder="John Doe"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.name }"
                    />
                    <p v-if="form.errors.name" class="text-sm text-red-600 font-medium">{{ form.errors.name }}</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="email" class="text-gray-700 font-semibold">Email *</Label>
                    <Input
                      id="email"
                      type="email"
                      v-model="form.email"
                      :required="currentStep === totalSteps"
                      autocomplete="email"
                      placeholder="buyer@example.com"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.email }"
                    />
                    <p v-if="form.errors.email" class="text-sm text-red-600 font-medium">{{ form.errors.email }}</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="phone" class="text-gray-700 font-semibold">Phone Number</Label>
                    <Input
                      id="phone"
                      type="tel"
                      v-model="form.phone"
                      placeholder="+234 800 000 0000"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.phone }"
                    />
                    <p v-if="form.errors.phone" class="text-sm text-red-600 font-medium">{{ form.errors.phone }}</p>
                  </div>
                </div>

                <!-- Step 2: Password & Referral -->
                <div v-show="currentStep === 2" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="password" class="text-gray-700 font-semibold">Password *</Label>
                    <div class="relative">
                      <Input
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        v-model="form.password"
                        :required="currentStep === totalSteps"
                        autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        class="w-full h-12 pr-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                        :class="{ 'border-red-400': form.errors.password }"
                      />
                      <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none"
                      >
                        <Eye v-if="!showPassword" class="h-5 w-5" />
                        <EyeOff v-else class="h-5 w-5" />
                      </button>
                    </div>
                    <p v-if="form.errors.password" class="text-sm text-red-600 font-medium">{{ form.errors.password }}</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="password_confirmation" class="text-gray-700 font-semibold">Confirm Password *</Label>
                    <div class="relative">
                      <Input
                        id="password_confirmation"
                        :type="showPasswordConfirmation ? 'text' : 'password'"
                        v-model="form.password_confirmation"
                        :required="currentStep === totalSteps"
                        autocomplete="new-password"
                        placeholder="Confirm your password"
                        class="w-full h-12 pr-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                        :class="{ 'border-red-400': form.errors.password_confirmation }"
                      />
                      <button
                        type="button"
                        @click="showPasswordConfirmation = !showPasswordConfirmation"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none"
                      >
                        <Eye v-if="!showPasswordConfirmation" class="h-5 w-5" />
                        <EyeOff v-else class="h-5 w-5" />
                      </button>
                    </div>
                    <p v-if="form.errors.password_confirmation" class="text-sm text-red-600 font-medium">{{ form.errors.password_confirmation }}</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="referral_code" class="text-gray-700 font-semibold">Referral Code (Optional)</Label>
                    <Input
                      id="referral_code"
                      type="text"
                      v-model="form.referral_code"
                      placeholder="Enter referral code if you have one"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.referral_code }"
                    />
                    <p v-if="form.errors.referral_code" class="text-sm text-red-600 font-medium">{{ form.errors.referral_code }}</p>
                  </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="flex gap-3 pt-4">
                  <Button
                    v-if="currentStep > 1"
                    type="button"
                    @click="prevStep"
                    class="flex-1 h-12 text-base font-bold bg-gray-200 hover:bg-gray-300 text-gray-700 transition-all"
                  >
                    Previous
                  </Button>
                  <Button
                    type="submit"
                    class="flex-1 h-12 text-base font-bold bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white shadow-lg hover:shadow-xl transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="form.processing"
                  >
                    <span v-if="form.processing">Creating account...</span>
                    <span v-else-if="currentStep === totalSteps">Create Account</span>
                    <span v-else>Next</span>
                  </Button>
                </div>
              </form>

              <div class="mt-6">
                <div class="relative">
                  <div class="absolute inset-0 flex items-center">
                    <span class="w-full border-t border-gray-300"></span>
                  </div>
                  <div class="relative flex justify-center text-xs uppercase">
                    <span class="bg-white px-3 text-gray-500 font-semibold">Or continue with</span>
                  </div>
                </div>

                <Button
                  type="button"
                  @click="router.visit(`/buyer/auth/google${redirectQuery ? '?redirect=' + encodeURIComponent(redirectFromUrl()) : ''}`)"
                  class="w-full mt-4 h-12 bg-white border-2 border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-orange-300 transition-all"
                >
                  <svg class="h-5 w-5 mr-2" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                  </svg>
                  Sign up with Google
                </Button>
              </div>

              <div class="mt-6 text-center space-y-3">
                <p class="text-sm text-gray-600">
                  Already have an account?
                  <Link :href="`/buyer/login${redirectQuery}`" class="font-bold text-orange-600 hover:text-orange-700 hover:underline ml-1">
                    Sign in here
                  </Link>
                </p>
                
                <div class="pt-3 border-t border-gray-200">
                  <p class="text-xs text-gray-500 mb-2">Are you a vendor or logistics provider?</p>
                  <div class="flex flex-col sm:flex-row gap-2 justify-center">
                    <Link href="/vendor/login" class="text-xs font-semibold text-blue-600 hover:text-blue-700 hover:underline">
                      Vendor Login
                    </Link>
                    <span class="hidden sm:inline text-gray-400">•</span>
                    <Link href="/vendor/register" class="text-xs font-semibold text-blue-600 hover:text-blue-700 hover:underline">
                      Vendor Register
                    </Link>
                    <span class="hidden sm:inline text-gray-400">•</span>
                    <Link href="/logistics/login" class="text-xs font-semibold text-purple-600 hover:text-purple-700 hover:underline">
                      Logistics Login
                    </Link>
                    <span class="hidden sm:inline text-gray-400">•</span>
                    <Link href="/logistics/register" class="text-xs font-semibold text-purple-600 hover:text-purple-700 hover:underline">
                      Logistics Register
                    </Link>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </div>
</template>
