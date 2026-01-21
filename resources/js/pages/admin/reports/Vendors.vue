<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Store, TrendingUp } from 'lucide-vue-next'

const props = defineProps({
  vendors: {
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
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Vendor Performance Report</h1>
        <p class="text-gray-600 dark:text-gray-400">Top performing vendors by revenue</p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Top Vendors</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Rank</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Total Orders</th>
                  <th class="text-left p-3 text-sm font-medium">Total Revenue</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(vendor, index) in vendors.data" :key="vendor.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">#{{ index + 1 }}</td>
                  <td class="p-3">
                    <div>
                      <p class="font-medium text-gray-900 dark:text-white">{{ vendor.store_name }}</p>
                      <p class="text-xs text-gray-500">{{ vendor.user?.name || 'N/A' }}</p>
                    </div>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ vendor.orders_count || 0 }}</td>
                  <td class="p-3 font-semibold text-[#F68B1E]">{{ formatCurrency(vendor.orders_sum_total || 0) }}</td>
                  <td class="p-3">
                    <Button @click="router.visit(`/admin/vendors/${vendor.id}`)" variant="ghost" size="sm">
                      View
                    </Button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="vendors.links && vendors.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in vendors.links"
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

