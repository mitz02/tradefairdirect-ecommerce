<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router } from '@inertiajs/vue3'
import { ArrowLeft, ArrowDown, ArrowUp, Filter } from 'lucide-vue-next'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  transactions: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const form = useForm({
  type: props.filters.type || ''
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}

const getTransactionIcon = (type) => {
  if (['deposit', 'refund', 'reward'].includes(type)) {
    return ArrowDown
  }
  return ArrowUp
}

const getTransactionColor = (type) => {
  if (['deposit', 'refund', 'reward'].includes(type)) {
    return 'text-green-600'
  }
  return 'text-red-600'
}

const filterTransactions = () => {
  form.get('/buyer/wallet/transactions', {
    preserveState: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button variant="outline" @click="router.visit('/buyer/wallet')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Wallet
      </Button>

      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Transaction History</h1>
        <p class="text-gray-600 dark:text-gray-400">View all your wallet transactions</p>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <form @submit.prevent="filterTransactions" class="flex gap-4 items-end">
            <div class="flex-1">
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Filter by Type</label>
              <select
                v-model="form.type"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100"
              >
                <option value="">All Transactions</option>
                <option value="deposit">Deposit</option>
                <option value="purchase">Purchase</option>
                <option value="refund">Refund</option>
                <option value="withdrawal">Withdrawal</option>
                <option value="reward">Reward</option>
              </select>
            </div>
            <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              <Filter class="h-4 w-4 mr-2" />
              Filter
            </Button>
          </form>
        </CardContent>
      </Card>

      <!-- Transactions List -->
      <Card>
        <CardContent class="pt-6">
          <div v-if="transactions.data && transactions.data.length > 0" class="space-y-4">
            <div
              v-for="transaction in transactions.data"
              :key="transaction.id"
              class="flex items-center justify-between p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800"
            >
              <div class="flex items-center gap-4">
                <component
                  :is="getTransactionIcon(transaction.type)"
                  :class="['h-5 w-5', getTransactionColor(transaction.type)]"
                />
                <div>
                  <p class="font-semibold text-gray-900 dark:text-white">
                    {{ transaction.type.replace('_', ' ').toUpperCase() }}
                  </p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ transaction.description || 'Transaction' }}
                  </p>
                  <p class="text-xs text-gray-400 dark:text-gray-500">
                    {{ new Date(transaction.created_at).toLocaleString() }}
                  </p>
                  <p v-if="transaction.order" class="text-xs text-[#F68B1E]">
                    Order #{{ transaction.order.order_number }}
                  </p>
                </div>
              </div>
              <div class="text-right">
                <p :class="['font-bold text-lg', getTransactionColor(transaction.type)]">
                  {{ transaction.type === 'deposit' || transaction.type === 'refund' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                  Balance: {{ formatCurrency(transaction.balance_after) }}
                </p>
                <span
                  :class="[
                    'px-2 py-1 rounded text-xs font-medium mt-1 inline-block',
                    transaction.status === 'completed' ? 'bg-green-100 text-green-800' :
                    transaction.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                    'bg-red-100 text-red-800'
                  ]"
                >
                  {{ transaction.status }}
                </span>
              </div>
            </div>
          </div>
          <div v-else class="text-center py-12">
            <p class="text-gray-500 dark:text-gray-400">No transactions found</p>
          </div>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="transactions.links && transactions.links.length > 3" class="flex justify-center gap-2 mt-6">
        <Button
          v-for="link in transactions.links"
          :key="link.label"
          variant="outline"
          size="sm"
          :disabled="!link.url"
          :class="{ 'bg-[#F68B1E] text-white': link.active }"
          @click="link.url && router.visit(link.url)"
          v-html="link.label"
        />
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

