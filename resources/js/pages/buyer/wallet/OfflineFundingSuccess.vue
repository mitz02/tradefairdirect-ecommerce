<script setup>
import { Head } from '@inertiajs/vue3'
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { CheckCircle, Copy, ExternalLink, MessageCircle } from 'lucide-vue-next'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  transaction: {
    type: Object,
    required: true
  },
  bankDetails: {
    type: Object,
    required: true
  },
  whatsappUrl: {
    type: String,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const copyToClipboard = (text) => {
  navigator.clipboard.writeText(text).then(() => {
    alert('Copied to clipboard!')
  }).catch(() => {
    alert('Failed to copy')
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <Head title="Offline Funding Request Submitted" />
    <div class="p-4 lg:p-6 bg-gray-50 dark:bg-gray-900 min-h-screen">
      <div class="max-w-2xl mx-auto">
        <Card class="border-0 shadow-lg">
          <CardHeader class="text-center pb-4">
            <div class="mx-auto w-16 h-16 bg-green-100 dark:bg-green-900/20 rounded-full flex items-center justify-center mb-4">
              <CheckCircle class="h-8 w-8 text-green-600 dark:text-green-400" />
            </div>
            <CardTitle class="text-2xl font-bold text-gray-900 dark:text-white">
              Funding Request Submitted
            </CardTitle>
            <p class="text-gray-600 dark:text-gray-400 mt-2">
              Your offline funding request has been received. Please complete the bank transfer and send proof of payment.
            </p>
          </CardHeader>
          <CardContent class="space-y-6">
            <!-- Transaction Details -->
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
              <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Transaction Details</h3>
              <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Amount:</span>
                  <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(transaction.amount) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Reference:</span>
                  <div class="flex items-center gap-2">
                    <span class="font-mono font-bold text-gray-900 dark:text-white">{{ transaction.reference }}</span>
                    <button @click="copyToClipboard(transaction.reference)" class="text-gray-500 hover:text-gray-700">
                      <Copy class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Status:</span>
                  <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-xs font-semibold">Pending Verification</span>
                </div>
              </div>
            </div>

            <!-- Bank Details -->
            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 border border-blue-200 dark:border-blue-700">
              <h3 class="font-semibold text-gray-900 dark:text-white mb-3">Company Bank Details</h3>
              <div class="space-y-2 text-sm">
                <div class="flex justify-between items-center p-2 bg-white dark:bg-gray-900 rounded border">
                  <span class="text-gray-600 dark:text-gray-400">Bank Name:</span>
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-gray-900 dark:text-white">{{ bankDetails.bank_name }}</span>
                    <button @click="copyToClipboard(bankDetails.bank_name)" class="text-gray-500 hover:text-gray-700">
                      <Copy class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <div class="flex justify-between items-center p-2 bg-white dark:bg-gray-900 rounded border">
                  <span class="text-gray-600 dark:text-gray-400">Account Name:</span>
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-gray-900 dark:text-white">{{ bankDetails.account_name }}</span>
                    <button @click="copyToClipboard(bankDetails.account_name)" class="text-gray-500 hover:text-gray-700">
                      <Copy class="h-4 w-4" />
                    </button>
                  </div>
                </div>
                <div class="flex justify-between items-center p-2 bg-white dark:bg-gray-900 rounded border">
                  <span class="text-gray-600 dark:text-gray-400">Account Number:</span>
                  <div class="flex items-center gap-2">
                    <span class="font-mono font-bold text-gray-900 dark:text-white">{{ bankDetails.account_number }}</span>
                    <button @click="copyToClipboard(bankDetails.account_number)" class="text-gray-500 hover:text-gray-700">
                      <Copy class="h-4 w-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Instructions -->
            <div class="bg-orange-50 dark:bg-orange-900/20 rounded-lg p-4 border border-orange-200 dark:border-orange-700">
              <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Next Steps</h3>
              <ol class="list-decimal list-inside space-y-2 text-sm text-gray-700 dark:text-gray-300">
                <li>Transfer the exact amount ({{ formatCurrency(transaction.amount) }}) to the bank account above</li>
                <li>Use the reference number ({{ transaction.reference }}) as the transfer description</li>
                <li>Send proof of payment via WhatsApp using the button below</li>
                <li>We will verify and credit your wallet within 24 hours</li>
              </ol>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-3">
              <Button 
                @click="window.open(whatsappUrl, '_blank')"
                class="flex-1 bg-green-600 hover:bg-green-700 text-white"
              >
                <MessageCircle class="h-4 w-4 mr-2" />
                Send Proof via WhatsApp
                <ExternalLink class="h-4 w-4 ml-2" />
              </Button>
              <Button 
                @click="router.visit('/buyer')"
                variant="outline"
                class="flex-1"
              >
                Back to Dashboard
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

