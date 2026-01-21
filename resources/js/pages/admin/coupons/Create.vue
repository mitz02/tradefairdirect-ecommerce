<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Ticket, ArrowLeft } from 'lucide-vue-next'

const form = useForm({
  code: '',
  discount_type: 'percentage',
  value: 0,
  minimum_amount: null,
  maximum_discount: null,
  usage_limit: null,
  expires_at: null,
  is_active: true,
  vendor_id: null,
})

const submit = () => {
  form.post('/admin/coupons', {
    preserveScroll: true,
    onSuccess: () => {
      router.visit('/admin/coupons')
    },
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/coupons')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Coupons
      </Button>

      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Create Coupon</h1>
        <p class="text-gray-600 dark:text-gray-400">Create a new coupon code</p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Coupon Details</CardTitle>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="submit" class="space-y-4">
            <div>
              <label class="block text-sm font-medium mb-1">Coupon Code *</label>
              <Input v-model="form.code" required />
              <p v-if="form.errors.code" class="text-red-500 text-xs mt-1">{{ form.errors.code }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Discount Type *</label>
              <select v-model="form.discount_type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800" required>
                <option value="percentage">Percentage</option>
                <option value="fixed">Fixed Amount</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Discount Value *</label>
              <Input v-model.number="form.value" type="number" min="0" required />
              <p v-if="form.errors.value" class="text-red-500 text-xs mt-1">{{ form.errors.value }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Minimum Amount</label>
              <Input v-model.number="form.minimum_amount" type="number" min="0" />
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Maximum Discount</label>
              <Input v-model.number="form.maximum_discount" type="number" min="0" />
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Usage Limit</label>
              <Input v-model.number="form.usage_limit" type="number" min="1" />
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Expires At</label>
              <Input v-model="form.expires_at" type="date" />
            </div>

            <div class="p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
              <p class="text-sm text-blue-800 dark:text-blue-200">
                <strong>Note:</strong> Leave Vendor ID empty to create a platform-wide coupon that works on all products. 
                If you specify a vendor, the coupon will only work on that vendor's products.
              </p>
            </div>

            <div class="flex items-center gap-2">
              <input v-model="form.is_active" type="checkbox" class="rounded" />
              <label class="text-sm font-medium">Active</label>
            </div>

            <div class="flex gap-2">
              <Button type="submit" :disabled="form.processing">Create Coupon</Button>
              <Button type="button" variant="outline" @click="router.visit('/admin/coupons')">Cancel</Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

