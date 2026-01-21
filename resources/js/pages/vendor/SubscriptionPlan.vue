<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { CheckCircle, XCircle } from 'lucide-vue-next'
import Separator from "@/components/ui/separator.vue"
import { toast } from "sonner"
import { cn } from "@/lib/utils"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import Badge from "@/components/ui/badge.vue"

const props = defineProps({
  currentPlan: {
    type: Object,
    default: null
  },
  availablePlans: {
    type: Array,
    default: () => []
  }
})

const isCancelModalOpen = ref(false)
const cancelForm = useForm({
  cancellation_reason: ''
})

const subscribeForm = useForm({
  subscription_plan_id: null,
  payment_method: 'manual'
})

const handleUpgradeDowngrade = (planId) => {
  subscribeForm.subscription_plan_id = planId
  subscribeForm.post('/vendor/profile/subscription/subscribe', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Subscription updated successfully!")
    },
    onError: (errors) => {
      toast.error("Failed to update subscription. Please try again.")
    }
  })
}

const handleCancelSubscription = () => {
  cancelForm.post('/vendor/profile/subscription/cancel', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Subscription cancelled successfully!")
      isCancelModalOpen.value = false
      cancelForm.reset()
    },
    onError: (errors) => {
      toast.error("Failed to cancel subscription. Please try again.")
    }
  })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD'
  }).format(amount || 0)
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Subscription Plan & Membership</h2>

    <Card v-if="currentPlan" class="shadow-lg mb-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Your Current Plan</CardTitle>
        <CardDescription>Details of your active subscription plan.</CardDescription>
      </CardHeader>
      <CardContent class="grid gap-4">
        <div class="flex justify-between items-center">
          <div>
            <span class="text-xl font-bold text-[#F68B1E]">{{ currentPlan.name }}</span>
            <Badge :class="cn('ml-2', currentPlan.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800')">
              {{ currentPlan.status }}
            </Badge>
          </div>
          <span class="text-lg font-semibold">{{ formatCurrency(currentPlan.price) }}/{{ currentPlan.period }}</span>
        </div>
        <p v-if="currentPlan.next_billing_date" class="text-sm text-muted-foreground">
          Next billing date: {{ currentPlan.next_billing_date }}
        </p>
        <p v-else class="text-sm text-muted-foreground">
          Expires on: {{ currentPlan.end_date }}
        </p>
        <Separator />
        <h4 class="font-semibold text-gray-900 dark:text-gray-50">Features:</h4>
        <ul class="grid gap-2 text-sm text-gray-700 dark:text-gray-300">
          <li v-for="(feature, index) in currentPlan.features" :key="index" class="flex items-center gap-2">
            <CheckCircle v-if="feature.included" class="h-4 w-4 text-green-500" />
            <XCircle v-else class="h-4 w-4 text-gray-400" />
            {{ feature.name }}
          </li>
        </ul>
        <div class="flex gap-2">
          <Button variant="outline" class="w-fit bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-black shadow-md">
            Manage Payment Method
          </Button>
          <Button 
            v-if="currentPlan.status === 'active' && currentPlan.auto_renew"
            variant="destructive" 
            class="w-fit"
            @click="isCancelModalOpen = true"
          >
            Cancel Subscription
          </Button>
        </div>
      </CardContent>
    </Card>

    <Card v-else class="shadow-lg mb-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">No Active Subscription</CardTitle>
        <CardDescription>Subscribe to a plan to unlock all features.</CardDescription>
      </CardHeader>
    </Card>

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Explore Other Plans</CardTitle>
        <CardDescription>Upgrade or downgrade your subscription to fit your needs.</CardDescription>
      </CardHeader>
      <CardContent class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        <Card 
          v-for="plan in availablePlans" 
          :key="plan.id" 
          :class="cn('border shadow-sm', currentPlan && plan.id === currentPlan.id && 'border-[#F68B1E] ring-2 ring-[#F68B1E]')"
        >
          <CardHeader class="text-center">
            <CardTitle class="text-xl text-gray-900 dark:text-gray-50">{{ plan.name }}</CardTitle>
            <CardDescription class="text-3xl font-bold text-[#F68B1E]">
              {{ formatCurrency(plan.price) }}<span class="text-base font-normal text-muted-foreground">/{{ plan.period }}</span>
            </CardDescription>
          </CardHeader>
          <CardContent class="grid gap-4">
            <ul class="grid gap-2 text-sm text-gray-700 dark:text-gray-300">
              <li v-for="(feature, index) in plan.features" :key="index" class="flex items-center gap-2">
                <CheckCircle v-if="feature.included" class="h-4 w-4 text-green-500" />
                <XCircle v-else class="h-4 w-4 text-gray-400" />
                {{ feature.name }}
              </li>
            </ul>
            <Button 
              v-if="currentPlan && plan.id === currentPlan.id" 
              disabled 
              class="w-full"
            >
              Current Plan
            </Button>
            <Button 
              v-else 
              @click="() => handleUpgradeDowngrade(plan.id)" 
              class="w-full bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-black shadow-md"
              :disabled="subscribeForm.processing"
            >
              {{ subscribeForm.processing ? 'Processing...' : (currentPlan && plan.price > currentPlan.price ? 'Upgrade' : currentPlan ? 'Downgrade' : 'Subscribe') }}
            </Button>
          </CardContent>
        </Card>
      </CardContent>
    </Card>

    <!-- Cancel Subscription Modal -->
    <Dialog :open="isCancelModalOpen" @update:open="isCancelModalOpen = $event">
      <DialogContent class="sm:max-w-[500px]">
        <DialogHeader>
          <DialogTitle>Cancel Subscription</DialogTitle>
          <DialogDescription>
            Are you sure you want to cancel your subscription? You will lose access to premium features at the end of your billing period.
          </DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div class="grid gap-2">
            <label class="text-sm font-medium">Reason for cancellation (optional)</label>
            <textarea 
              v-model="cancelForm.cancellation_reason"
              class="min-h-[100px] rounded-md border border-input bg-background px-3 py-2 text-sm"
              placeholder="Let us know why you're cancelling..."
            />
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="isCancelModalOpen = false" :disabled="cancelForm.processing">
            Keep Subscription
          </Button>
          <Button 
            variant="destructive" 
            @click="handleCancelSubscription"
            :disabled="cancelForm.processing"
          >
            {{ cancelForm.processing ? 'Cancelling...' : 'Cancel Subscription' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </VendorDashboardLayout>
</template>
