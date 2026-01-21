<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { Eye, EyeOff } from 'lucide-vue-next'

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const form = useForm({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  referral_code: '',
})

// Get referral code from URL if present
if (typeof window !== 'undefined') {
  const urlParams = new URLSearchParams(window.location.search)
  if (urlParams.get('ref')) {
    form.referral_code = urlParams.get('ref')
  }
}

const currentStep = ref(1)
const totalSteps = 2
const showPassword = ref(false)
const showPasswordConfirmation = ref(false)

const nextStep = () => {
  if (currentStep.value < totalSteps) {
    currentStep.value++
  }
}

const prevStep = () => {
  if (currentStep.value > 1) {
    currentStep.value--
  }
}

const submit = () => {
  form.post('/logistics/register', {
    preserveScroll: true,
    onSuccess: () => {
      // Redirect handled by controller
    },
  })
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center relative overflow-hidden px-4 py-8 lg:py-12" style="background: linear-gradient(135deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);">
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
          <h1 class="text-4xl lg:text-5xl xl:text-6xl font-extrabold text-white mb-3 lg:mb-4 drop-shadow-lg">Logistics Registration</h1>
          <p class="text-white/90 text-lg lg:text-xl mb-4 lg:mb-6">Join as a delivery agent</p>
          <div class="hidden lg:block space-y-3 text-white/80">
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Flexible work schedule</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Earn competitive rates</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Real-time order tracking</span>
            </div>
          </div>
        </div>

        <!-- Right Side: Form -->
        <div class="order-2 lg:order-2">
          <Card class="shadow-2xl border-0 bg-white/95 backdrop-blur-sm">
            <CardHeader class="pb-4">
              <CardTitle class="text-2xl font-bold text-gray-900 text-center lg:text-left">Create Logistics Account</CardTitle>
              <CardDescription class="text-center lg:text-left">Register to start delivering orders</CardDescription>
              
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
              <form @submit.prevent="currentStep === totalSteps ? submit() : nextStep()" class="space-y-4">
                <!-- Step 1: Personal Information -->
                <div v-show="currentStep === 1" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="name" class="text-gray-700 font-semibold">Full Name *</Label>
                    <Input
                      id="name"
                      v-model="form.name"
                      type="text"
                      placeholder="John Doe"
                      required
                      autofocus
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.name }"
                    />
                    <p v-if="form.errors.name" class="text-sm text-red-600 font-medium mt-1">{{ form.errors.name }}</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="email" class="text-gray-700 font-semibold">Email Address *</Label>
                    <Input
                      id="email"
                      v-model="form.email"
                      type="email"
                      placeholder="email@example.com"
                      required
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.email }"
                    />
                    <p v-if="form.errors.email" class="text-sm text-red-600 font-medium mt-1">{{ form.errors.email }}</p>
                    <p class="text-xs text-gray-500 mt-1">You'll verify this email in your dashboard</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="phone" class="text-gray-700 font-semibold">Phone Number *</Label>
                    <Input
                      id="phone"
                      v-model="form.phone"
                      type="tel"
                      placeholder="08012345678"
                      required
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.phone }"
                    />
                    <p v-if="form.errors.phone" class="text-sm text-red-600 font-medium mt-1">{{ form.errors.phone }}</p>
                    <p class="text-xs text-gray-500 mt-1">You'll verify this phone in your dashboard</p>
                  </div>
                </div>

                <!-- Step 2: Password & Referral -->
                <div v-show="currentStep === 2" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="password" class="text-gray-700 font-semibold">Password *</Label>
                    <div class="relative">
                      <Input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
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
                    <p v-if="form.errors.password" class="text-sm text-red-600 font-medium mt-1">{{ form.errors.password }}</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="password_confirmation" class="text-gray-700 font-semibold">Confirm Password *</Label>
                    <div class="relative">
                      <Input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPasswordConfirmation ? 'text' : 'password'"
                        required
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
                  </div>

                  <div class="space-y-2">
                    <Label for="referral_code" class="text-gray-700 font-semibold">Referral Code (Optional)</Label>
                    <Input
                      id="referral_code"
                      v-model="form.referral_code"
                      type="text"
                      placeholder="LOG-XXXXXXXX"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                    />
                    <p class="text-xs text-gray-500 mt-1">Enter if you were referred by another logistics provider</p>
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
                    :disabled="form.processing"
                    class="flex-1 h-12 text-base font-bold bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white shadow-lg hover:shadow-xl transition-all"
                  >
                    {{ form.processing ? 'Registering...' : (currentStep === totalSteps ? 'Register' : 'Next') }}
                  </Button>
                </div>
              </form>

              <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                  Already have an account?
                  <Link href="/logistics/login" class="font-bold text-orange-600 hover:text-orange-700 hover:underline ml-1">Login</Link>
                </p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </div>
</template>
