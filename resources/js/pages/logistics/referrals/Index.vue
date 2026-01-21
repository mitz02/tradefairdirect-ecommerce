<script setup>
import { computed } from 'vue'
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { Share2, Users, CheckCircle, Clock, DollarSign } from 'lucide-vue-next'

const props = defineProps({
  referral: {
    type: Object,
    default: null
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const copyReferralLink = () => {
  if (referral.value?.referral_link) {
    navigator.clipboard.writeText(referral.value.referral_link)
    alert('Referral link copied to clipboard!')
  }
}

const referral = computed(() => props.referral)
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Referral Program</h1>
        <p class="text-gray-600 dark:text-gray-400">Earn rewards by referring other logistics providers</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Referral Code Card -->
        <Card>
          <CardHeader>
            <CardTitle>Your Referral Code</CardTitle>
          </CardHeader>
          <CardContent>
            <div v-if="referral" class="space-y-4">
              <div class="bg-gray-100 dark:bg-gray-800 p-4 rounded-lg text-center">
                <p class="text-2xl font-bold text-[#F68B1E] mb-2">{{ referral.referral_code }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">Share this code with others</p>
              </div>
              <div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Referral Link</label>
                <div class="flex gap-2">
                  <input
                    :value="referral.referral_link"
                    readonly
                    class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                  />
                  <Button @click="copyReferralLink" variant="outline">
                    Copy
                  </Button>
                </div>
              </div>
            </div>
            <div v-else class="text-center py-8 text-gray-500">
              <Share2 class="h-12 w-12 mx-auto mb-4 text-gray-400" />
              <p>No referral code found</p>
            </div>
          </CardContent>
        </Card>

        <!-- Statistics -->
        <Card>
          <CardHeader>
            <CardTitle>Referral Statistics</CardTitle>
          </CardHeader>
          <CardContent>
            <div v-if="referral" class="space-y-4">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <Users class="h-5 w-5 text-[#F68B1E]" />
                  <span class="text-gray-600 dark:text-gray-400">Total Referrals</span>
                </div>
                <span class="font-bold text-lg">{{ referral.total_referrals || 0 }}</span>
              </div>
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <CheckCircle class="h-5 w-5 text-green-500" />
                  <span class="text-gray-600 dark:text-gray-400">Successful</span>
                </div>
                <span class="font-bold text-lg text-green-600">{{ referral.successful_referrals || 0 }}</span>
              </div>
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <Clock class="h-5 w-5 text-yellow-500" />
                  <span class="text-gray-600 dark:text-gray-400">Pending</span>
                </div>
                <span class="font-bold text-lg text-yellow-600">{{ referral.pending_referrals || 0 }}</span>
              </div>
              <div class="border-t pt-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                  <DollarSign class="h-5 w-5 text-green-500" />
                  <span class="text-gray-600 dark:text-gray-400">Total Earnings</span>
                </div>
                <span class="font-bold text-lg text-green-600">{{ formatCurrency(referral.total_earnings || 0) }}</span>
              </div>
            </div>
            <div v-else class="text-center py-8 text-gray-500">
              <p>No statistics available</p>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- How It Works -->
      <Card class="mt-6">
        <CardHeader>
          <CardTitle>How It Works</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400">
            <p>1. Share your referral code or link with other logistics providers</p>
            <p>2. When they register using your code and complete their first 5 deliveries, you earn a reward</p>
            <p>3. Track your referrals and earnings in real-time</p>
            <p>4. Withdraw your referral earnings to your wallet</p>
          </div>
        </CardContent>
      </Card>
    </div>
  </LogisticsDashboardLayout>
</template>

