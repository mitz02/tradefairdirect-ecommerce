<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { TrendingUp, DollarSign, ArrowLeft, Wallet } from 'lucide-vue-next'

const props = defineProps({
  earnings: {
    type: Number,
    default: 0
  },
  period: {
    type: String,
    default: 'month'
  },
  logisticsUser: {
    type: Object,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const changePeriod = (newPeriod) => {
  router.visit(`/logistics/wallet/earnings?period=${newPeriod}`)
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Wallet & Earnings > Earnings Report
        </div>
      </div>

      <Button variant="outline" @click="router.visit('/logistics/wallet')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Wallet
      </Button>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Earnings Report</h1>
        <p class="text-gray-600 dark:text-gray-400">View your earnings by period</p>
      </div>

      <!-- Period Selector -->
      <Card class="mb-6 border-0 shadow-lg">
        <CardContent class="pt-6">
          <div class="flex flex-wrap gap-2">
            <Button
              @click="changePeriod('day')"
              :variant="period === 'day' ? 'default' : 'outline'"
              :class="period === 'day' ? 'bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white' : ''"
            >
              Today
            </Button>
            <Button
              @click="changePeriod('week')"
              :variant="period === 'week' ? 'default' : 'outline'"
              :class="period === 'week' ? 'bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white' : ''"
            >
              This Week
            </Button>
            <Button
              @click="changePeriod('month')"
              :variant="period === 'month' ? 'default' : 'outline'"
              :class="period === 'month' ? 'bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white' : ''"
            >
              This Month
            </Button>
            <Button
              @click="changePeriod('year')"
              :variant="period === 'year' ? 'default' : 'outline'"
              :class="period === 'year' ? 'bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white' : ''"
            >
              This Year
            </Button>
          </div>
        </CardContent>
      </Card>

      <!-- Earnings Summary - Star Pattern Design -->
      <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
        <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-orange-100 to-transparent dark:from-orange-900/10 dark:via-orange-800/10"></div>
        <div class="absolute top-0 right-0 w-64 h-64 opacity-10">
          <svg viewBox="0 0 200 200" class="w-full h-full">
            <polygon points="100,10 120,70 180,70 130,110 150,170 100,130 50,170 70,110 20,70 80,70" fill="currentColor" class="text-orange-500" />
          </svg>
        </div>
        <div class="absolute bottom-0 left-0 w-48 h-48 opacity-10">
          <svg viewBox="0 0 200 200" class="w-full h-full">
            <polygon points="100,10 120,70 180,70 130,110 150,170 100,130 50,170 70,110 20,70 80,70" fill="currentColor" class="text-orange-500" />
          </svg>
        </div>
        <CardHeader class="relative z-10">
          <CardTitle class="text-gray-900 dark:text-white text-xl flex items-center gap-2">
            <TrendingUp class="h-5 w-5 text-[#F68B1E]" />
            Earnings Summary
          </CardTitle>
        </CardHeader>
        <CardContent class="relative z-10">
          <div class="text-center py-8">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gradient-to-br from-[#F68B1E] to-orange-600 mb-6 shadow-lg group-hover:scale-110 transition-transform">
              <DollarSign class="h-10 w-10 text-white" />
            </div>
            <p class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-2 uppercase tracking-wider">Total Earnings ({{ period }})</p>
            <p class="text-5xl font-bold text-gray-900 dark:text-white mb-6 drop-shadow-sm">
              {{ formatCurrency(earnings) }}
            </p>
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-gray-700 rounded-full">
              <Wallet class="h-4 w-4 text-gray-500" />
              <p class="text-sm text-gray-600 dark:text-gray-400">
                Total Balance: <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(logisticsUser.wallet_balance || 0) }}</span>
              </p>
            </div>
            <!-- Star pattern progress -->
            <div class="mt-6 flex items-center justify-center gap-1 max-w-md mx-auto">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (earnings / 10000) ? 'bg-[#F68B1E]' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </LogisticsDashboardLayout>
</template>

