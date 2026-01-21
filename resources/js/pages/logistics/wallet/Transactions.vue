<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { DollarSign, Clock, CheckCircle, XCircle } from 'lucide-vue-next'

const props = defineProps({
  transactions: {
    type: Object,
    default: () => ({ data: [] })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getTypeColor = (type) => {
  const colors = {
    'earning': 'text-green-600',
    'withdrawal': 'text-red-600',
    'refund': 'text-blue-600',
    'bonus': 'text-purple-600',
    'referral_bonus': 'text-orange-600',
    'penalty': 'text-red-600',
  }
  return colors[type] || 'text-gray-600'
}

const getStatusIcon = (status) => {
  if (status === 'completed') return CheckCircle
  if (status === 'pending') return Clock
  return XCircle
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <Button variant="outline" @click="router.visit('/logistics/wallet')" class="mb-4">
          ← Back to Wallet
        </Button>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Transaction History</h1>
        <p class="text-gray-600 dark:text-gray-400">View all your wallet transactions</p>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex gap-4">
            <select
              v-model="filters.type"
              @change="router.visit(`/logistics/wallet/transactions${filters.type ? '?type=' + filters.type : ''}`)"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Types</option>
              <option value="earning">Earnings</option>
              <option value="withdrawal">Withdrawals</option>
              <option value="refund">Refunds</option>
              <option value="bonus">Bonuses</option>
            </select>
            <select
              v-model="filters.status"
              @change="router.visit(`/logistics/wallet/transactions${filters.status ? '?status=' + filters.status : ''}`)"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="completed">Completed</option>
              <option value="failed">Failed</option>
            </select>
          </div>
        </CardContent>
      </Card>

      <!-- Transactions List -->
      <div class="space-y-4">
        <Card v-for="transaction in transactions.data" :key="transaction.id">
          <CardContent class="pt-6">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                  <component :is="getStatusIcon(transaction.status)" class="h-6 w-6" :class="getTypeColor(transaction.type)" />
                </div>
                <div>
                  <p class="font-semibold text-gray-900 dark:text-white capitalize">{{ transaction.type.replace('_', ' ') }}</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">{{ transaction.description || 'N/A' }}</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    {{ new Date(transaction.created_at).toLocaleString() }}
                  </p>
                </div>
              </div>
              <div class="text-right">
                <p :class="['text-lg font-bold', transaction.type === 'withdrawal' ? 'text-red-600' : 'text-green-600']">
                  {{ transaction.type === 'withdrawal' ? '-' : '+' }}{{ formatCurrency(transaction.amount) }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 capitalize">{{ transaction.status }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card v-if="transactions.data.length === 0">
          <CardContent class="pt-12 pb-12 text-center">
            <DollarSign class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Transactions Yet</h3>
            <p class="text-gray-500 dark:text-gray-400">Your transaction history will appear here</p>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="transactions.links && transactions.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in transactions.links"
            :key="link.label"
            @click="link.url ? router.visit(link.url) : null"
            :disabled="!link.url"
            variant="outline"
            :class="{ 'bg-[#F68B1E] text-white': link.active }"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

