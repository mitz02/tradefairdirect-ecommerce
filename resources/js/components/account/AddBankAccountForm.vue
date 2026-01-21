<script setup>
import { ref } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { toast } from "sonner"

const props = defineProps({
  onAddAccount: {
    type: Function,
    required: true
  }
})

const bankName = ref("")
const accountName = ref("")
const accountNumber = ref("")
const swiftCode = ref("")

// Nigerian banks list
const nigerianBanks = [
  'Access Bank',
  'Citibank Nigeria',
  'Ecobank Nigeria',
  'Fidelity Bank',
  'First Bank of Nigeria',
  'First City Monument Bank',
  'Guaranty Trust Bank',
  'Heritage Bank',
  'Keystone Bank',
  'Polaris Bank',
  'Providus Bank',
  'Stanbic IBTC Bank',
  'Standard Chartered Bank',
  'Sterling Bank',
  'Suntrust Bank',
  'Union Bank of Nigeria',
  'United Bank for Africa',
  'Unity Bank',
  'Wema Bank',
  'Zenith Bank',
]

const handleSubmit = (e) => {
  e.preventDefault()
  
  if (!bankName.value || !accountName.value || !accountNumber.value) {
    toast.error("Please fill in all required fields.")
    return
  }
  
  // Validate account number (Nigerian account numbers are typically 10 digits)
  const accountNum = accountNumber.value.replace(/\s/g, '')
  if (!/^\d{10}$/.test(accountNum)) {
    toast.error("Account number must be 10 digits.")
    return
  }
  
  const newAccount = {
    bank_name: bankName.value,
    account_name: accountName.value,
    account_number: accountNum,
    swift_code: swiftCode.value || null,
  }

  props.onAddAccount(newAccount)
  
  // Reset form
  bankName.value = ""
  accountName.value = ""
  accountNumber.value = ""
  swiftCode.value = ""
}
</script>

<template>
  <Card class="shadow-lg">
    <CardHeader>
      <CardTitle class="text-gray-900 dark:text-white">Add New Bank Account</CardTitle>
      <CardDescription>
        Link a new bank account to receive your payouts.
      </CardDescription>
    </CardHeader>
    <CardContent>
      <form @submit.prevent="handleSubmit" class="grid gap-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="grid gap-2">
            <Label for="bank-name">Bank Name <span class="text-red-500">*</span></Label>
            <select
              id="bank-name"
              v-model="bankName"
              required
              class="flex h-10 w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-[#F68B1E] focus:border-transparent"
            >
              <option value="">Select a bank</option>
              <option v-for="bank in nigerianBanks" :key="bank" :value="bank">{{ bank }}</option>
            </select>
          </div>
          <div class="grid gap-2">
            <Label for="account-name">Account Holder Name <span class="text-red-500">*</span></Label>
            <Input id="account-name" v-model="accountName" placeholder="e.g., John Doe" required />
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="grid gap-2">
            <Label for="account-number">Account Number <span class="text-red-500">*</span></Label>
            <Input 
              id="account-number" 
              type="text" 
              v-model="accountNumber" 
              placeholder="10 digits"
              maxlength="10"
              pattern="[0-9]{10}"
              required
            />
            <p class="text-xs text-gray-500 dark:text-gray-400">Enter 10-digit account number</p>
          </div>
          <div class="grid gap-2">
            <Label for="swift-code">SWIFT Code (Optional)</Label>
            <Input id="swift-code" type="text" v-model="swiftCode" placeholder="e.g., NGNALAGL" maxlength="11" />
            <p class="text-xs text-gray-500 dark:text-gray-400">For international transfers</p>
          </div>
        </div>
        <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white shadow-md w-fit">
          Add Account
        </Button>
      </form>
    </CardContent>
  </Card>
</template>

