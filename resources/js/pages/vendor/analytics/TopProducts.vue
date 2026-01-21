<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import TopProductsTable from "@/components/analytics/TopProductsTable.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"

const props = defineProps({
  topProducts: {
    type: Array,
    default: () => []
  },
  dateRange: {
    type: String,
    default: 'all'
  }
})

const selectedRange = ref(props.dateRange)

const handleRangeChange = (range) => {
  selectedRange.value = range
  router.get(route('vendor.analytics.top-products'), { range }, {
    preserveState: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Top Products</h2>
      <Select :model-value="selectedRange" @update:model-value="handleRangeChange">
        <SelectTrigger class="w-[180px]">
          <SelectValue placeholder="Select period" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="7">Last 7 days</SelectItem>
          <SelectItem value="30">Last 30 days</SelectItem>
          <SelectItem value="90">Last 90 days</SelectItem>
          <SelectItem value="365">Last year</SelectItem>
          <SelectItem value="all">All time</SelectItem>
        </SelectContent>
      </Select>
    </div>

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Best-Selling Products</CardTitle>
        <CardDescription>Discover your top-performing products by units sold and revenue.</CardDescription>
      </CardHeader>
      <CardContent>
        <TopProductsTable :products="topProducts" />
        <div v-if="topProducts.length === 0" class="text-center py-8 text-gray-500">
          No sales data available for the selected period.
        </div>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


