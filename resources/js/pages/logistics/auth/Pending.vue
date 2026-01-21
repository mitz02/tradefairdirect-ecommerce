<script setup>
import { Clock } from 'lucide-vue-next'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'

const props = defineProps({
  status: {
    type: String,
    default: 'pending'
  },
  logisticsUser: {
    type: Object,
    default: null
  }
})
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-900 px-4 py-12">
    <div class="w-full max-w-md">
      <Card class="shadow-xl">
        <CardHeader class="text-center">
          <div class="mx-auto mb-4 w-16 h-16 bg-yellow-100 dark:bg-yellow-900/20 rounded-full flex items-center justify-center">
            <Clock class="h-8 w-8 text-yellow-600 dark:text-yellow-400" />
          </div>
          <CardTitle class="text-2xl">Account Pending Approval</CardTitle>
        </CardHeader>

        <CardContent class="space-y-4">
          <p class="text-center text-gray-600 dark:text-gray-400">
            Your logistics account is currently <span class="font-semibold">{{ status }}</span> and awaiting admin approval.
          </p>

          <div v-if="status === 'pending'" class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
            <p class="text-sm text-blue-800 dark:text-blue-200">
              <strong>Next Steps:</strong>
            </p>
            <ul class="text-sm text-blue-700 dark:text-blue-300 mt-2 space-y-1 list-disc list-inside">
              <li>Complete your KYC verification</li>
              <li>Add at least one vehicle</li>
              <li>Wait for admin approval</li>
            </ul>
          </div>

          <div v-if="!logisticsUser?.government_id_file" class="mt-6">
            <Button
              @click="router.visit('/logistics/kyc')"
              class="w-full bg-[#F68B1E] hover:bg-[#F68B1E]/90"
            >
              Complete KYC Verification
            </Button>
          </div>

          <Button
            @click="router.post('/logistics/logout')"
            variant="outline"
            class="w-full"
          >
            Logout
          </Button>
        </CardContent>
      </Card>
    </div>
  </div>
</template>

