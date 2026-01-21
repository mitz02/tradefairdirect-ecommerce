<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Ticket, Search, Eye, Plus, Trash2 } from 'lucide-vue-next'

const props = defineProps({
  coupons: {
    type: Object,
    default: () => ({})
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const searchForm = useForm({
  search: props.filters.search || '',
})

const applyFilters = () => {
  searchForm.get('/admin/coupons', {
    preserveState: true,
    preserveScroll: true,
  })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const deleteCoupon = (couponId) => {
  if (confirm('Are you sure you want to delete this coupon?')) {
    router.delete(`/admin/coupons/${couponId}`, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Coupons Management</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage all coupons on the platform</p>
        </div>
        <Button @click="router.visit('/admin/coupons/create')">
          <Plus class="h-4 w-4 mr-2" />
          Create Coupon
        </Button>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search coupons..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <Button @click="applyFilters">Search</Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Coupons ({{ coupons.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Code</th>
                  <th class="text-left p-3 text-sm font-medium">Type</th>
                  <th class="text-left p-3 text-sm font-medium">Value</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Usage</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="coupon in coupons.data" :key="coupon.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ coupon.code }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ coupon.discount_type }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">
                    {{ coupon.discount_type === 'percentage' ? coupon.value + '%' : formatCurrency(coupon.value) }}
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ coupon.vendor?.store_name || 'Platform-wide' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ coupon.used_count || 0 }} / {{ coupon.usage_limit || '∞' }}</td>
                  <td class="p-3">
                    <span :class="[
                      'px-2 py-1 rounded-full text-xs font-medium',
                      coupon.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                    ]">
                      {{ coupon.is_active ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Button @click="router.visit(`/admin/coupons/${coupon.id}`)" variant="ghost" size="sm">
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        @click="deleteCoupon(coupon.id)"
                        variant="ghost"
                        size="sm"
                        class="text-red-600"
                      >
                        <Trash2 class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="coupons.links && coupons.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in coupons.links"
                :key="link.label"
                @click="link.url ? router.visit(link.url) : null"
                :disabled="!link.url"
                variant="outline"
                size="sm"
                :class="link.active ? 'bg-[#F68B1E] text-white' : ''"
                v-html="link.label"
              />
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

