<script setup>
import { useForm, Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import { Eye, EyeOff } from 'lucide-vue-next'

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

// Inertia page props
const page = usePage()

// Form state
const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  phone: '',
  store_name: '',
  store_description: '',
})

const currentStep = ref(1)
const totalSteps = 3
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

// Form submission
const submit = () => {
  form.post('/vendor/register', {
    preserveScroll: true,
    onSuccess: () => {
      // Success handled by redirect
    },
    onError: (errors) => {
      console.log('Registration errors:', errors)
    }
  })
}

// Computed property for checking any validation errors
const hasErrors = computed(() => Object.keys(form.errors).length > 0)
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
          <h1 class="text-4xl lg:text-5xl xl:text-6xl font-extrabold text-white mb-3 lg:mb-4 drop-shadow-lg">Vendor Registration</h1>
          <p class="text-white/90 text-lg lg:text-xl mb-4 lg:mb-6">Create your vendor account and start selling</p>
          <div class="hidden lg:block space-y-3 text-white/80">
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Reach thousands of customers</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Easy inventory management</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Track sales and analytics</span>
            </div>
          </div>
        </div>

        <!-- Right Side: Form -->
        <div class="order-2 lg:order-2">
          <Card class="shadow-2xl border-0 bg-white/95 backdrop-blur-sm">
            <CardHeader class="pb-4">
              <CardTitle class="text-2xl font-bold text-gray-900 text-center lg:text-left">Create Vendor Account</CardTitle>
              <CardDescription class="text-center lg:text-left">Fill in your details to register as a vendor</CardDescription>
              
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
              <!-- Flash Success Message -->
              <div v-if="$page.props.flash?.success" class="mb-4 p-3 bg-green-50 border-2 border-green-200 text-green-700 rounded-lg">
                {{ $page.props.flash.success }}
              </div>

              <!-- Validation Errors -->
              <div v-if="hasErrors" class="mb-4 space-y-2">
                <div v-for="(error, field) in form.errors" :key="field" class="p-3 bg-red-50 border-2 border-red-200 text-red-700 rounded-lg text-sm">
                  {{ error }}
                </div>
              </div>

              <!-- Registration Form -->
              <form @submit.prevent="currentStep === totalSteps ? submit() : nextStep()" class="space-y-4">

                <!-- Step 1: Personal Information -->
                <div v-show="currentStep === 1" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="name" class="text-gray-700 font-semibold">Full Name *</Label>
                    <Input
                      id="name"
                      name="name"
                      type="text"
                      v-model="form.name"
                      required
                      autofocus
                      placeholder="John Doe"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.name }"
                    />
                  </div>

                  <div class="space-y-2">
                    <Label for="email" class="text-gray-700 font-semibold">Email *</Label>
                    <Input
                      id="email"
                      name="email"
                      type="email"
                      v-model="form.email"
                      required
                      autocomplete="email"
                      placeholder="vendor@example.com"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.email }"
                    />
                  </div>

                  <div class="space-y-2">
                    <Label for="phone" class="text-gray-700 font-semibold">Phone Number</Label>
                    <Input
                      id="phone"
                      name="phone"
                      type="tel"
                      v-model="form.phone"
                      placeholder="+1234567890"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.phone }"
                    />
                  </div>
                </div>

                <!-- Step 2: Store Information -->
                <div v-show="currentStep === 2" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="store_name" class="text-gray-700 font-semibold">Store Name *</Label>
                    <Input
                      id="store_name"
                      name="store_name"
                      type="text"
                      v-model="form.store_name"
                      required
                      placeholder="My Awesome Store"
                      class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.store_name }"
                    />
                  </div>

                  <div class="space-y-2">
                    <Label for="store_description" class="text-gray-700 font-semibold">Store Description</Label>
                    <Textarea
                      id="store_description"
                      name="store_description"
                      v-model="form.store_description"
                      placeholder="Tell us about your store..."
                      :rows="4"
                      class="w-full border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                      :class="{ 'border-red-400': form.errors.store_description }"
                    />
                  </div>
                </div>

                <!-- Step 3: Password -->
                <div v-show="currentStep === 3" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="password" class="text-gray-700 font-semibold">Password *</Label>
                    <div class="relative">
                      <Input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        v-model="form.password"
                        required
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
                  </div>

                  <div class="space-y-2">
                    <Label for="password_confirmation" class="text-gray-700 font-semibold">Confirm Password *</Label>
                    <div class="relative">
                      <Input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="showPasswordConfirmation ? 'text' : 'password'"
                        v-model="form.password_confirmation"
                        required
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
                    class="flex-1 h-12 text-base font-bold bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white shadow-lg hover:shadow-xl transition-all"
                    :disabled="form.processing"
                  >
                    <span v-if="form.processing">Creating account...</span>
                    <span v-else-if="currentStep === totalSteps">Create Vendor Account</span>
                    <span v-else>Next</span>
                  </Button>
                </div>

              </form>

              <!-- Login Link -->
              <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                  Already have an account?
                  <Link href="/vendor/login" class="font-bold text-orange-600 hover:text-orange-700 hover:underline ml-1">
                    Sign in here
                  </Link>
                </p>
              </div>

            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </div>
</template>
