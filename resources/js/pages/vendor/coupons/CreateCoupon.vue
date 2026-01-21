<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Switch from "@/components/ui/switch.vue"
import { toast } from 'sonner'

const props = defineProps({
  coupon: {
    type: Object,
    default: null
  }
})

const couponForm = useForm({
  code: props.coupon?.code || '',
  discount_type: props.coupon?.discount_type || 'percentage',
  value: props.coupon?.value || 0,
  minimum_amount: props.coupon?.minimum_amount || null,
  maximum_discount: props.coupon?.maximum_discount || null,
  usage_limit: props.coupon?.usage_limit || null,
  expires_at: props.coupon?.expires_at ? new Date(props.coupon.expires_at).toISOString().split('T')[0] : null,
  is_active: props.coupon?.is_active !== undefined ? props.coupon.is_active : true,
})

const handleSubmit = () => {
  if (!couponForm.code || !couponForm.value || parseFloat(couponForm.value) <= 0) {
    toast.error("Please fill in all required fields.")
    return
  }

  // Validate percentage discount
  if (couponForm.discount_type === 'percentage' && parseFloat(couponForm.value) > 100) {
    toast.error("Percentage discount cannot exceed 100%.")
    return
  }

  // Ensure proper types before submission
  couponForm.value = parseFloat(couponForm.value)
  if (couponForm.minimum_amount) couponForm.minimum_amount = parseFloat(couponForm.minimum_amount)
  if (couponForm.maximum_discount) couponForm.maximum_discount = parseFloat(couponForm.maximum_discount)
  if (couponForm.usage_limit) couponForm.usage_limit = parseInt(couponForm.usage_limit)

  if (props.coupon) {
    couponForm.put(`/vendor/coupons/${props.coupon.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success("Coupon updated successfully!")
        router.visit("/vendor/coupons")
      },
      onError: (errors) => {
        if (errors.code) {
          toast.error(errors.code)
        } else {
          toast.error("Failed to update coupon. Please check the form.")
        }
      }
    })
  } else {
    couponForm.post("/vendor/coupons", {
      preserveScroll: true,
      onSuccess: () => {
        toast.success("Coupon created successfully!")
        router.visit("/vendor/coupons")
      },
      onError: (errors) => {
        if (errors.code) {
          toast.error(errors.code)
        } else {
          toast.error("Failed to create coupon. Please check the form.")
        }
      }
    })
  }
}
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Create New Coupon</h2>

    <Card class="shadow-lg max-w-2xl mx-auto">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Coupon Details</CardTitle>
        <CardDescription>
          Design and create a new discount coupon for your store.
        </CardDescription>
      </CardHeader>
      <CardContent class="grid gap-6">
        <form @submit.prevent="handleSubmit" class="space-y-6">
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="code" class="text-right text-gray-700 dark:text-gray-300">
              Code <span class="text-red-500">*</span>
            </Label>
            <div class="col-span-3">
              <Input 
                id="code" 
                v-model="couponForm.code" 
                placeholder="e.g., SUMMER20" 
                required
                :class="{ 'border-red-500': couponForm.errors.code }"
              />
              <p v-if="couponForm.errors.code" class="text-sm text-red-500 mt-1">{{ couponForm.errors.code }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="discountType" class="text-right text-gray-700 dark:text-gray-300">
              Type <span class="text-red-500">*</span>
            </Label>
            <div class="col-span-3">
              <select
                id="discountType"
                v-model="couponForm.discount_type"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                :class="{ 'border-red-500': couponForm.errors.discount_type }"
              >
                <option value="percentage">Percentage</option>
                <option value="fixed">Fixed Amount</option>
              </select>
              <p v-if="couponForm.errors.discount_type" class="text-sm text-red-500 mt-1">{{ couponForm.errors.discount_type }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="value" class="text-right text-gray-700 dark:text-gray-300">
              Value <span class="text-red-500">*</span>
            </Label>
            <div class="col-span-3">
              <Input 
                id="value" 
                type="number" 
                v-model.number="couponForm.value"
                :placeholder="couponForm.discount_type === 'percentage' ? 'e.g., 20 (for 20%)' : 'e.g., 10 (for $10 off)'" 
                required
                min="0"
                step="0.01"
                :max="couponForm.discount_type === 'percentage' ? 100 : undefined"
                :class="{ 'border-red-500': couponForm.errors.value }"
              />
              <p v-if="couponForm.errors.value" class="text-sm text-red-500 mt-1">{{ couponForm.errors.value }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="minimum_amount" class="text-right text-gray-700 dark:text-gray-300">
              Minimum Amount
            </Label>
            <div class="col-span-3">
              <Input 
                id="minimum_amount" 
                type="number" 
                v-model.number="couponForm.minimum_amount"
                placeholder="Minimum order amount (optional)" 
                min="0"
                step="0.01"
              />
              <p v-if="couponForm.errors.minimum_amount" class="text-sm text-red-500 mt-1">{{ couponForm.errors.minimum_amount }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="maximum_discount" class="text-right text-gray-700 dark:text-gray-300">
              Max Discount
            </Label>
            <div class="col-span-3">
              <Input 
                id="maximum_discount" 
                type="number" 
                v-model.number="couponForm.maximum_discount"
                placeholder="Maximum discount amount (optional)" 
                min="0"
                step="0.01"
              />
              <p v-if="couponForm.errors.maximum_discount" class="text-sm text-red-500 mt-1">{{ couponForm.errors.maximum_discount }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="usage_limit" class="text-right text-gray-700 dark:text-gray-300">
              Usage Limit
            </Label>
            <div class="col-span-3">
              <Input 
                id="usage_limit" 
                type="number" 
                v-model.number="couponForm.usage_limit"
                placeholder="Maximum number of uses (optional)" 
                min="1"
              />
              <p v-if="couponForm.errors.usage_limit" class="text-sm text-red-500 mt-1">{{ couponForm.errors.usage_limit }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="expires_at" class="text-right text-gray-700 dark:text-gray-300">
              Expires
            </Label>
            <div class="col-span-3">
              <Input 
                id="expires_at" 
                type="date" 
                v-model="couponForm.expires_at" 
                :min="new Date().toISOString().split('T')[0]"
              />
              <p v-if="couponForm.errors.expires_at" class="text-sm text-red-500 mt-1">{{ couponForm.errors.expires_at }}</p>
            </div>
          </div>
          <div class="grid grid-cols-4 items-center gap-4">
            <Label for="isActive" class="text-right text-gray-700 dark:text-gray-300">
              Active
            </Label>
            <div class="col-span-3">
              <Switch
                id="isActive"
                :checked="couponForm.is_active"
                @update:checked="couponForm.is_active = $event"
                class="justify-self-start"
              />
            </div>
          </div>
          <div class="flex justify-end gap-2 mt-4">
            <Button 
              type="button" 
              variant="outline" 
              @click="() => router.visit('/vendor/coupons')"
              :disabled="couponForm.processing"
            >
              Cancel
            </Button>
            <Button 
              type="submit" 
              class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-black shadow-md"
              :disabled="couponForm.processing || !couponForm.code || !couponForm.value"
            >
              {{ couponForm.processing ? 'Saving...' : (props.coupon ? 'Update Coupon' : 'Create Coupon') }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


