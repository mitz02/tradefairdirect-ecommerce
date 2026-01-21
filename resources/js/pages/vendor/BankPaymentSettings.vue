<script setup>
import { ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { toast } from 'sonner'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import BankAccountsTable from "@/components/account/BankAccountsTable.vue"
import AddBankAccountForm from "@/components/account/AddBankAccountForm.vue"
import Separator from "@/components/ui/separator.vue"

const props = defineProps({
  bankAccounts: {
    type: Array,
    default: () => []
  }
})

const bankAccounts = ref(props.bankAccounts || [])

const handleAddAccount = (newAccountData) => {
  const form = useForm({
    bank_name: newAccountData.bank_name,
    account_name: newAccountData.account_name,
    account_number: newAccountData.account_number,
    swift_code: newAccountData.swift_code || null,
  })
  
  form.post('/vendor/account/bank-payment', {
    preserveScroll: true,
    onSuccess: (page) => {
      toast.success(page.props?.flash?.success || 'Bank account added successfully!')
      // Reload the page to get updated accounts
      router.reload({ only: ['bankAccounts'] })
    },
    onError: (errors) => {
      const errorMessage = errors.message || Object.values(errors)[0]?.[0] || 'Failed to add bank account.'
      toast.error(errorMessage)
    }
  })
}

const handleSetPrimary = (id) => {
  router.post(`/vendor/account/bank-payment/${id}/set-default`, {}, {
    preserveScroll: true,
    onSuccess: (page) => {
      toast.success(page.props?.flash?.success || 'Primary bank account updated!')
      router.reload({ only: ['bankAccounts'] })
    },
    onError: (errors) => {
      const errorMessage = errors.message || Object.values(errors)[0]?.[0] || 'Failed to update primary account.'
      toast.error(errorMessage)
    }
  })
}

const handleDeleteAccount = (id) => {
  if (!window.confirm("Are you sure you want to delete this bank account?")) {
    return
  }
  
  router.delete(`/vendor/account/bank-payment/${id}`, {
    preserveScroll: true,
    onSuccess: (page) => {
      toast.success(page.props?.flash?.success || 'Bank account deleted successfully!')
      router.reload({ only: ['bankAccounts'] })
    },
    onError: (errors) => {
      const errorMessage = errors.message || Object.values(errors)[0]?.[0] || 'Failed to delete bank account.'
      toast.error(errorMessage)
    }
  })
}

// Watch for prop changes
watch(() => props.bankAccounts, (newAccounts) => {
  bankAccounts.value = newAccounts || []
}, { immediate: true, deep: true })
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <h2 class="text-3xl font-bold tracking-tight mb-6 text-gray-900 dark:text-white">Bank & Payment Settings</h2>

      <Card class="shadow-lg mb-6">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white">Linked Bank Accounts</CardTitle>
          <CardDescription>Manage the bank accounts used for your payouts.</CardDescription>
        </CardHeader>
        <CardContent>
          <BankAccountsTable
            v-if="bankAccounts.length > 0"
            :accounts="bankAccounts"
            :on-set-primary="handleSetPrimary"
            :on-delete="handleDeleteAccount"
          />
          <div v-else class="text-center py-8 text-gray-500 dark:text-gray-400">
            <p>No bank accounts linked yet. Add your first bank account below.</p>
          </div>
        </CardContent>
      </Card>

      <Separator class="my-8" />

      <AddBankAccountForm :on-add-account="handleAddAccount" />
    </div>
  </VendorDashboardLayout>
</template>
