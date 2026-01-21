<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm, usePage } from '@inertiajs/vue3'
import { Wallet, Plus, ArrowRight, ArrowDown, ArrowUp, History } from 'lucide-vue-next'
import { ref, onMounted } from 'vue'
import { toast } from 'sonner'

const props = defineProps({
  wallet_balance: {
    type: Number,
    default: 0
  },
  recentTransactions: {
    type: Array,
    default: () => []
  },
  paystack_public_key: {
    type: String,
    default: ''
  },
  stripe_public_key: {
    type: String,
    default: ''
  }
})

const showFundModal = ref(false)
const isProcessing = ref(false)

const form = useForm({
  amount: '',
  payment_method: 'paystack',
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

const page = usePage()

onMounted(() => {
  // Show toast for success/error messages from backend (e.g., after payment callback)
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error)
  }
})

const fundWallet = async () => {
  if (!form.amount || form.amount < 100) {
    return
  }

  isProcessing.value = true

  try {
    const response = await window.axios.post('/buyer/wallet/fund', {
      amount: parseFloat(form.amount),
      payment_method: form.payment_method,
    })

    if (response.data.success) {
      // Redirect to payment gateway
      if (response.data.authorization_url) {
        // Paystack
        window.location.href = response.data.authorization_url
      } else if (response.data.url) {
        // Stripe
        window.location.href = response.data.url
      }
    } else {
      alert(response.data.message || 'Failed to initialize payment. Please try again.')
      isProcessing.value = false
    }
  } catch (error) {
    console.error('Payment error:', error)
    const errorMessage = error.response?.data?.message || error.message || 'An error occurred. Please try again.'
    alert(errorMessage)
    isProcessing.value = false
  }
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Wallet & Payments</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage your wallet balance and transactions</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Wallet Balance Card -->
        <div class="lg:col-span-1">
          <Card class="bg-gradient-to-br from-[#F68B1E] to-[#F68B1E]/80 text-white">
            <CardHeader>
              <CardTitle class="text-white flex items-center gap-2">
                <Wallet class="h-6 w-6" />
                Wallet Balance
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-4xl font-bold mb-4">{{ formatCurrency(wallet_balance) }}</p>
              <Button
                class="w-full bg-white text-[#F68B1E] hover:bg-gray-100"
                @click="showFundModal = true"
              >
                <Plus class="h-4 w-4 mr-2" />
                Fund Wallet
              </Button>
            </CardContent>
          </Card>

          <Card class="mt-6">
            <CardHeader>
              <CardTitle>Quick Actions</CardTitle>
            </CardHeader>
            <CardContent class="space-y-2">
              <Button
                variant="outline"
                class="w-full justify-start"
                @click="router.visit('/buyer/wallet/transactions')"
              >
                <History class="h-4 w-4 mr-2" />
                Transaction History
              </Button>
            </CardContent>
          </Card>
        </div>

        <!-- Recent Transactions -->
        <div class="lg:col-span-2">
          <Card>
            <CardHeader>
              <div class="flex justify-between items-center">
                <CardTitle>Recent Transactions</CardTitle>
                <Button variant="outline" size="sm" @click="router.visit('/buyer/wallet/transactions')">
                  View All
                  <ArrowRight class="h-4 w-4 ml-2" />
                </Button>
              </div>
            </CardHeader>
            <CardContent>
              <div v-if="recentTransactions.length > 0" class="space-y-4">
                <div
                  v-for="transaction in recentTransactions"
                  :key="transaction.id"
                  class="flex items-center justify-between p-4 border rounded-lg"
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
                    </div>
                  </div>
                  <div class="text-right">
                    <p :class="['font-bold', getTransactionColor(transaction.type)]">
                      {{ transaction.type === 'deposit' || transaction.type === 'refund' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                      Balance: {{ formatCurrency(transaction.balance_after) }}
                    </p>
                  </div>
                </div>
              </div>
              <div v-else class="text-center py-12">
                <Wallet class="h-16 w-16 mx-auto mb-4 text-gray-400" />
                <p class="text-gray-500 dark:text-gray-400">No transactions yet</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Fund Wallet Modal -->
      <div
        v-if="showFundModal"
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
        @click.self="showFundModal = false"
      >
        <Card class="w-full max-w-md">
          <CardHeader>
            <CardTitle>Fund Wallet</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="fundWallet" class="space-y-4">
              <div>
                <Label for="amount">Amount (NGN)</Label>
                <Input
                  id="amount"
                  type="number"
                  v-model="form.amount"
                  min="100"
                  step="0.01"
                  required
                  placeholder="Enter amount"
                />
                <p v-if="form.errors.amount" class="text-sm text-red-500">{{ form.errors.amount }}</p>
              </div>
              <div>
                <Label for="payment_method">Payment Method</Label>
                <div class="grid grid-cols-2 gap-3 mt-2">
                  <button
                    type="button"
                    @click="form.payment_method = 'paystack'"
                    :class="[
                      'p-4 border-2 rounded-lg transition-all text-left',
                      form.payment_method === 'paystack'
                        ? 'border-[#F68B1E] bg-[#F68B1E]/10'
                        : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'
                    ]"
                  >
                    <div class="font-semibold text-gray-900 dark:text-white mb-1">Paystack</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Card, Bank Transfer, USSD</div>
                  </button>
                  <button
                    type="button"
                    @click="form.payment_method = 'stripe'"
                    :class="[
                      'p-4 border-2 rounded-lg transition-all text-left',
                      form.payment_method === 'stripe'
                        ? 'border-[#F68B1E] bg-[#F68B1E]/10'
                        : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'
                    ]"
                  >
                    <div class="font-semibold text-gray-900 dark:text-white mb-1">Stripe</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">International Cards</div>
                  </button>
                </div>
                <input type="hidden" v-model="form.payment_method" />
                <p v-if="form.errors.payment_method" class="text-sm text-red-500 mt-1">{{ form.errors.payment_method }}</p>
              </div>
              <div class="flex gap-2 justify-end">
                <Button type="button" variant="outline" @click="showFundModal = false" :disabled="isProcessing">Cancel</Button>
                <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="isProcessing">
                  {{ isProcessing ? 'Processing...' : 'Continue to Payment' }}
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

