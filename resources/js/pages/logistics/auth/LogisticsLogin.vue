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
  email: '',
  password: '',
  remember: false,
})

const showPassword = ref(false)

const submit = () => {
  form.post('/logistics/login', {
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
          <h1 class="text-4xl lg:text-5xl xl:text-6xl font-extrabold text-white mb-3 lg:mb-4 drop-shadow-lg">Logistics Login</h1>
          <p class="text-white/90 text-lg lg:text-xl mb-4 lg:mb-6">Sign in to your logistics account</p>
          <div class="hidden lg:block space-y-3 text-white/80">
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Manage deliveries</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>Track your earnings</span>
            </div>
            <div class="flex items-center gap-3">
              <div class="w-2 h-2 rounded-full bg-white"></div>
              <span>View order history</span>
            </div>
          </div>
        </div>

        <!-- Right Side: Form -->
        <div class="order-2 lg:order-2">
          <Card class="shadow-2xl border-0 bg-white/95 backdrop-blur-sm">
            <CardHeader class="pb-4">
              <CardTitle class="text-2xl font-bold text-gray-900 text-center lg:text-left">Login</CardTitle>
              <CardDescription class="text-center lg:text-left">Enter your credentials to access your account</CardDescription>
            </CardHeader>

            <CardContent>
              <form @submit.prevent="submit" class="space-y-5">
                <div class="space-y-2">
                  <Label for="email" class="text-gray-700 font-semibold">Email Address *</Label>
                  <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="email@example.com"
                    required
                    autofocus
                    class="w-full h-12 border-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-200"
                    :class="{ 'border-red-400': form.errors.email }"
                  />
                  <p v-if="form.errors.email" class="text-sm text-red-600 font-medium mt-1">{{ form.errors.email }}</p>
                </div>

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

                <div class="flex items-center">
                  <input
                    id="remember"
                    v-model="form.remember"
                    type="checkbox"
                    class="w-4 h-4 text-orange-600 bg-gray-100 border-gray-300 rounded focus:ring-orange-500 focus:ring-2"
                  />
                  <label for="remember" class="ml-2 block text-sm text-gray-700 cursor-pointer font-medium">
                    Remember me
                  </label>
                </div>

                <Button
                  type="submit"
                  :disabled="form.processing"
                  class="w-full h-12 text-base font-bold bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white shadow-lg hover:shadow-xl transition-all"
                >
                  {{ form.processing ? 'Logging in...' : 'Login' }}
                </Button>
              </form>

              <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                  Don't have an account?
                  <Link href="/logistics/register" class="font-bold text-orange-600 hover:text-orange-700 hover:underline ml-1">Register</Link>
                </p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </div>
</template>
