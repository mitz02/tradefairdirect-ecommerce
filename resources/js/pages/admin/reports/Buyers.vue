<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Users } from 'lucide-vue-next'

const props = defineProps({
  buyers: {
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
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Buyer Activity Report</h1>
        <p class="text-gray-600 dark:text-gray-400">Top buyers by purchase value</p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Top Buyers</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Buyer</th>
                  <th class="text-left p-3 text-sm font-medium">Email</th>
                  <th class="text-left p-3 text-sm font-medium">Total Orders</th>
                  <th class="text-left p-3 text-sm font-medium">Total Spent</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="buyer in buyers.data" :key="buyer.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ buyer.name }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ buyer.email }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ buyer.buyer_orders_count || 0 }}</td>
                  <td class="p-3 font-semibold text-[#F68B1E]">{{ formatCurrency(buyer.buyer_orders_sum_total || 0) }}</td>
                  <td class="p-3">
                    <Button @click="router.visit(`/admin/buyers/${buyer.id}`)" variant="ghost" size="sm">
                      View
                    </Button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="buyers.links && buyers.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in buyers.links"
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

