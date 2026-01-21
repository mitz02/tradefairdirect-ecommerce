<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Wallet, TrendingUp, Clock, CheckCircle, DollarSign, ArrowRight } from 'lucide-vue-next'

const props = defineProps({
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

const withdrawForm = useForm({
  amount: '',
  withdrawal_method: 'bank_transfer',
  bank_account_name: '',
  bank_account_number: '',
  bank_name: '',
})

const submitWithdraw = () => {
  withdrawForm.post('/logistics/wallet/withdraw', {
    preserveScroll: true,
    onSuccess: () => {
      withdrawForm.reset()
    },
  })
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Wallet & Earnings
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Wallet & Earnings</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage your earnings and withdrawals</p>
      </div>

      <!-- Balance Cards - Star Pattern Design -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <!-- Total Balance -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-indigo-50 via-indigo-100 to-transparent dark:from-indigo-900/10 dark:via-indigo-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 120,70 180,70 130,110 150,170 100,130 50,170 70,110 20,70 80,70" fill="currentColor" class="text-indigo-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Balance</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-indigo-400 to-indigo-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Wallet class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(logisticsUser.wallet_balance || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Current wallet balance</p>
            <!-- Star pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (logisticsUser.wallet_balance / 10000) ? 'bg-indigo-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Withdrawable -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group cursor-pointer" @click="router.visit('/logistics/wallet/transactions')">
          <div class="absolute inset-0 bg-gradient-to-br from-green-50 via-emerald-100 to-transparent dark:from-green-900/10 dark:via-emerald-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 120,70 180,70 130,110 150,170 100,130 50,170 70,110 20,70 80,70" fill="currentColor" class="text-green-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Withdrawable</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <CheckCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(logisticsUser.withdrawable_balance || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Available for withdrawal</p>
            <!-- Star pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (logisticsUser.withdrawable_balance / 10000) ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-yellow-50 via-amber-100 to-transparent dark:from-yellow-900/10 dark:via-amber-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,10 120,70 180,70 130,110 150,170 100,130 50,170 70,110 20,70 80,70" fill="currentColor" class="text-yellow-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-yellow-400 to-amber-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Clock class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(logisticsUser.pending_balance || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Awaiting release</p>
            <!-- Star pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (logisticsUser.pending_balance / 10000) ? 'bg-yellow-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Withdrawal Form -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white text-xl">Request Withdrawal</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="submitWithdraw" class="space-y-4">
              <div>
                <Label for="amount">Amount (NGN)</Label>
                <Input
                  id="amount"
                  v-model="withdrawForm.amount"
                  type="number"
                  step="0.01"
                  min="1000"
                  :max="logisticsUser.withdrawable_balance"
                  required
                  :class="{ 'border-red-500': withdrawForm.errors.amount }"
                />
                <p v-if="withdrawForm.errors.amount" class="text-sm text-red-500 mt-1">{{ withdrawForm.errors.amount }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Minimum: ₦1,000 | Available: {{ formatCurrency(logisticsUser.withdrawable_balance || 0) }}</p>
              </div>

              <div>
                <Label for="withdrawal_method">Withdrawal Method</Label>
                <select
                  id="withdrawal_method"
                  v-model="withdrawForm.withdrawal_method"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white"
                  required
                >
                  <option value="bank_transfer">Bank Transfer</option>
                  <option value="paystack">Paystack</option>
                  <option value="manual">Manual Processing</option>
                </select>
              </div>

              <div v-if="withdrawForm.withdrawal_method === 'bank_transfer'" class="space-y-4 border-t pt-4">
                <div>
                  <Label for="bank_account_name">Account Name</Label>
                  <Input
                    id="bank_account_name"
                    v-model="withdrawForm.bank_account_name"
                    type="text"
                    required
                  />
                </div>
                <div>
                  <Label for="bank_account_number">Account Number</Label>
                  <Input
                    id="bank_account_number"
                    v-model="withdrawForm.bank_account_number"
                    type="text"
                    required
                  />
                </div>
                <div>
                  <Label for="bank_name">Bank Name</Label>
                  <Input
                    id="bank_name"
                    v-model="withdrawForm.bank_name"
                    type="text"
                    required
                  />
                </div>
              </div>

              <Button
                type="submit"
                :disabled="withdrawForm.processing || !withdrawForm.amount || parseFloat(withdrawForm.amount) < 1000"
                class="w-full bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white shadow-md"
              >
                {{ withdrawForm.processing ? 'Processing...' : 'Request Withdrawal' }}
              </Button>
            </form>
          </CardContent>
        </Card>

        <!-- Quick Links -->
        <Card class="border-0 shadow-lg">
          <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white text-xl">Quick Actions</CardTitle>
          </CardHeader>
          <CardContent class="space-y-3">
            <Button
              @click="router.visit('/logistics/wallet/transactions')"
              variant="outline"
              class="w-full justify-between group hover:bg-[#F68B1E]/10 hover:border-[#F68B1E] transition-colors"
            >
              <div class="flex items-center gap-2">
                <DollarSign class="h-4 w-4 text-[#F68B1E]" />
                <span>View Transactions</span>
              </div>
              <ArrowRight class="h-4 w-4 text-gray-400 group-hover:text-[#F68B1E] transition-colors" />
            </Button>
            <Button
              @click="router.visit('/logistics/wallet/earnings')"
              variant="outline"
              class="w-full justify-between group hover:bg-[#F68B1E]/10 hover:border-[#F68B1E] transition-colors"
            >
              <div class="flex items-center gap-2">
                <TrendingUp class="h-4 w-4 text-[#F68B1E]" />
                <span>View Earnings Report</span>
              </div>
              <ArrowRight class="h-4 w-4 text-gray-400 group-hover:text-[#F68B1E] transition-colors" />
            </Button>
          </CardContent>
        </Card>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

