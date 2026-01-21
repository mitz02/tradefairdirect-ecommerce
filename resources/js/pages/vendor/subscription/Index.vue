<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import Button from "@/components/ui/button.vue"
import Badge from "@/components/ui/badge.vue"
import { toast } from 'vue-sonner'

const props = defineProps({
  currentPlan: {
    type: Object,
    default: null
  },
  availablePackages: {
    type: Array,
    default: () => []
  },
  currentProductCount: {
    type: Number,
    default: 0
  },
  productLimit: {
    type: Number,
    default: 0
  }
})

const subscribeForm = useForm({
  package_id: null,
  payment_method: 'manual',
  transaction_id: ''
})

const handleSubscribe = (packageId) => {
  subscribeForm.package_id = packageId
  subscribeForm.post('/vendor/subscription/subscribe', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Subscription activated successfully!')
    },
    onError: (errors) => {
      toast.error('Failed to subscribe. Please try again.')
    }
  })
}

const handleCancel = () => {
  if (confirm('Are you sure you want to cancel your subscription? You will lose access to add more products after it expires.')) {
    router.post('/vendor/subscription/cancel', {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Subscription cancelled successfully.')
      }
    })
  }
}

const usagePercentage = computed(() => {
  if (props.productLimit === 0) return 0
  return Math.min((props.currentProductCount / props.productLimit) * 100, 100)
})

const getUsageColor = computed(() => {
  const percentage = usagePercentage.value
  if (percentage >= 90) return 'bg-red-500'
  if (percentage >= 70) return 'bg-yellow-500'
  return 'bg-green-500'
})
</script>

<template>
  <VendorDashboardLayout>
    <div class="space-y-4 sm:space-y-6 max-w-7xl mx-auto px-4 sm:px-6">
      <!-- Page Header -->
      <div class="text-center sm:text-left">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Subscription Plans</h1>
        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-1">Choose a plan that fits your business needs</p>
      </div>

      <!-- Current Subscription Status -->
      <Card v-if="currentPlan" class="shadow-md border-2 border-green-200 dark:border-green-800 bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20">
        <CardHeader class="pb-3">
          <div class="flex items-center justify-between">
            <div>
              <CardTitle class="text-base sm:text-lg text-gray-900 dark:text-gray-50">Current Plan</CardTitle>
              <CardDescription class="text-xs sm:text-sm mt-0.5">{{ currentPlan.name }}</CardDescription>
            </div>
            <Badge class="bg-green-500 text-white text-xs px-2 py-0.5">
              Active
            </Badge>
          </div>
        </CardHeader>
        <CardContent class="space-y-3 pt-0">
          <div class="grid grid-cols-3 gap-2 sm:gap-4">
            <div class="text-center sm:text-left">
              <p class="text-xs text-gray-600 dark:text-gray-400 mb-0.5">Monthly Price</p>
              <p class="text-lg sm:text-xl font-bold text-gray-900 dark:text-gray-50">₦{{ currentPlan.monthly_price?.toLocaleString() }}</p>
            </div>
            <div class="text-center sm:text-left">
              <p class="text-xs text-gray-600 dark:text-gray-400 mb-0.5">Product Limit</p>
              <p class="text-lg sm:text-xl font-bold text-gray-900 dark:text-gray-50">{{ currentPlan.product_limit }}</p>
            </div>
            <div class="text-center sm:text-left">
              <p class="text-xs text-gray-600 dark:text-gray-400 mb-0.5">Expires On</p>
              <p class="text-sm sm:text-base font-semibold text-gray-900 dark:text-gray-50">{{ currentPlan.expires_at || 'N/A' }}</p>
            </div>
          </div>

          <!-- Product Usage -->
          <div class="pt-2 border-t border-green-200 dark:border-green-800">
            <div class="flex items-center justify-between mb-1.5">
              <p class="text-xs font-medium text-gray-700 dark:text-gray-300">Product Usage</p>
              <p class="text-xs text-gray-600 dark:text-gray-400">
                {{ currentProductCount }} / {{ productLimit }}
              </p>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
              <div 
                :class="['h-2 rounded-full transition-all', getUsageColor]"
                :style="{ width: `${usagePercentage}%` }"
              ></div>
            </div>
            <p v-if="usagePercentage >= 90" class="text-xs text-red-600 dark:text-red-400 mt-1.5">
              ⚠️ Running low on slots
            </p>
          </div>

          <div class="pt-2">
            <Button variant="outline" size="sm" @click="handleCancel" class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 text-xs sm:text-sm">
              Cancel Subscription
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- No Subscription Warning -->
      <Card v-else class="shadow-md border-2 border-red-200 dark:border-red-800 bg-gradient-to-br from-red-50 to-pink-50 dark:from-red-900/20 dark:to-pink-900/20">
        <CardHeader class="pb-3">
          <CardTitle class="text-base sm:text-lg text-red-900 dark:text-red-200">No Active Subscription</CardTitle>
          <CardDescription class="text-xs sm:text-sm text-red-700 dark:text-red-300 mt-0.5">
            You need an active subscription to add products. Please select a plan below.
          </CardDescription>
        </CardHeader>
      </Card>

      <!-- Available Packages -->
      <div>
        <h2 class="text-base sm:text-lg font-bold mb-3 text-gray-900 dark:text-gray-50">Available Packages</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
          <Card 
            v-for="pkg in availablePackages" 
            :key="pkg.id"
            :class="[
              'shadow-md transition-all hover:shadow-lg hover:scale-[1.02] border-2 relative overflow-hidden',
              currentPlan?.id === pkg.id 
                ? 'ring-2 ring-orange-500 border-orange-300 dark:border-orange-700 bg-gradient-to-br from-orange-50 to-amber-50 dark:from-orange-900/20 dark:to-amber-900/20' 
                : 'border-gray-200 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-700'
            ]"
          >
            <!-- Decorative gradient overlay -->
            <div v-if="currentPlan?.id === pkg.id" class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-orange-400/20 to-amber-400/20 rounded-bl-full"></div>
            
            <CardHeader class="pb-2 relative">
              <div class="flex items-center justify-between mb-1">
                <CardTitle class="text-base sm:text-lg text-gray-900 dark:text-gray-50 font-bold">{{ pkg.name }}</CardTitle>
                <Badge v-if="currentPlan?.id === pkg.id" class="bg-orange-500 text-white text-xs px-2 py-0.5">
                  Current
                </Badge>
              </div>
              <div class="mt-2">
                <span class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-gray-50">₦{{ pkg.monthly_price?.toLocaleString() }}</span>
                <span class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">/month</span>
              </div>
            </CardHeader>
            <CardContent class="space-y-3 pt-0">
              <div class="bg-gray-50 dark:bg-gray-800/50 rounded-lg p-2 sm:p-2.5">
                <p class="text-xs text-gray-600 dark:text-gray-400 mb-0.5">Product Limit</p>
                <p class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-50">{{ pkg.product_limit }} <span class="text-sm font-normal text-gray-600 dark:text-gray-400">products</span></p>
              </div>

              <div v-if="pkg.description" class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 line-clamp-2">
                {{ pkg.description }}
              </div>

              <div v-if="pkg.features && pkg.features.length > 0" class="space-y-1.5">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Features:</p>
                <ul class="space-y-1 text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                  <li v-for="(feature, index) in pkg.features" :key="index" class="flex items-start">
                    <i class="bi bi-check-circle-fill text-green-500 mr-1.5 mt-0.5 text-xs"></i>
                    <span class="leading-tight">{{ feature }}</span>
                  </li>
                </ul>
              </div>

              <Button
                v-if="currentPlan?.id !== pkg.id"
                @click="handleSubscribe(pkg.id)"
                :disabled="subscribeForm.processing"
                class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white text-xs sm:text-sm py-2 shadow-md hover:shadow-lg transition-all"
              >
                <span v-if="subscribeForm.processing">Processing...</span>
                <span v-else>Subscribe Now</span>
              </Button>
              <Button
                v-else
                disabled
                variant="outline"
                size="sm"
                class="w-full text-xs sm:text-sm"
              >
                Current Plan
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </VendorDashboardLayout>
</template>

