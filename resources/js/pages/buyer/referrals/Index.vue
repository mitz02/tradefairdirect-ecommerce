<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { Share2, Copy, Users, DollarSign, CheckCircle } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  referral: {
    type: Object,
    default: null
  },
  referralCode: {
    type: String,
    default: ''
  }
})

const copied = ref(false)

const referralUrl = ref(`${window.location.origin}/buyer/register?ref=${props.referralCode}`)

const copyReferralCode = () => {
  navigator.clipboard.writeText(props.referralCode)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

const copyReferralUrl = () => {
  navigator.clipboard.writeText(referralUrl.value)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Referral System</h1>
        <p class="text-gray-600 dark:text-gray-400">Invite friends and earn rewards</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Stats -->
        <div class="lg:col-span-1 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Referral Stats</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <Users class="h-5 w-5 text-[#F68B1E]" />
                  <span class="text-gray-600 dark:text-gray-400">Total Referrals</span>
                </div>
                <span class="font-bold text-lg">{{ referral?.total_referrals || 0 }}</span>
              </div>
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <CheckCircle class="h-5 w-5 text-green-500" />
                  <span class="text-gray-600 dark:text-gray-400">Successful</span>
                </div>
                <span class="font-bold text-lg">{{ referral?.successful_referrals || 0 }}</span>
              </div>
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <DollarSign class="h-5 w-5 text-green-500" />
                  <span class="text-gray-600 dark:text-gray-400">Total Earnings</span>
                </div>
                <span class="font-bold text-lg text-[#F68B1E]">
                  {{ formatCurrency(referral?.total_earnings || 0) }}
                </span>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Referral Code -->
        <div class="lg:col-span-2">
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Share2 class="h-5 w-5 text-[#F68B1E]" />
                Your Referral Code
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label class="text-sm text-gray-600 dark:text-gray-400 mb-2 block">Referral Code</Label>
                <div class="flex gap-2">
                  <Input
                    :value="referralCode"
                    readonly
                    class="flex-1 font-mono text-lg"
                  />
                  <Button
                    variant="outline"
                    @click="copyReferralCode"
                    :class="{ 'bg-green-100': copied }"
                  >
                    <Copy class="h-4 w-4 mr-2" />
                    {{ copied ? 'Copied!' : 'Copy' }}
                  </Button>
                </div>
              </div>
              <div>
                <Label class="text-sm text-gray-600 dark:text-gray-400 mb-2 block">Referral Link</Label>
                <div class="flex gap-2">
                  <Input
                    :value="referralUrl"
                    readonly
                    class="flex-1"
                  />
                  <Button
                    variant="outline"
                    @click="copyReferralUrl"
                    :class="{ 'bg-green-100': copied }"
                  >
                    <Copy class="h-4 w-4 mr-2" />
                    {{ copied ? 'Copied!' : 'Copy' }}
                  </Button>
                </div>
              </div>
              <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                <p class="text-sm text-blue-800 dark:text-blue-300">
                  Share your referral code or link with friends. When they sign up using your code, you'll earn rewards!
                </p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

