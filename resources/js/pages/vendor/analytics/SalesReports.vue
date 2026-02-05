<script setup>
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import StatCard from "@/components/dashboard/StatCard.vue"
import SalesChart from "@/components/dashboard/SalesChart.vue"
import RecentSalesTable from "@/components/analytics/RecentSalesTable.vue"
import { DollarSign, TrendingUp, ShoppingCart } from 'lucide-vue-next'
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"

const props = defineProps({
  salesData: {
    type: Array,
    default: () => []
  },
  stats: {
    type: Object,
    default: () => ({
      totalRevenue: 0,
      revenueChange: 0,
      totalSales: 0,
      salesChange: 0,
      averageOrderValue: 0,
      avgOrderValueChange: 0,
    })
  },
  recentSales: {
    type: Array,
    default: () => []
  },
  dateRange: {
    type: String,
    default: '30'
  }
})

const selectedRange = ref(props.dateRange)

watch(() => props.dateRange, (newVal) => {
  selectedRange.value = newVal
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const handleRangeChange = (range) => {
  selectedRange.value = range
  router.get(route('vendor.analytics.sales-reports'), { range }, {
    preserveState: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Sales Reports</h2>
      <Select :model-value="selectedRange" @update:model-value="handleRangeChange">
        <SelectTrigger class="w-[180px]">
          <SelectValue placeholder="Select period" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="7">Last 7 days</SelectItem>
          <SelectItem value="30">Last 30 days</SelectItem>
          <SelectItem value="90">Last 90 days</SelectItem>
          <SelectItem value="365">Last year</SelectItem>
        </SelectContent>
      </Select>
    </div>

    <div class="grid gap-4 md:grid-cols-2 md:gap-8 lg:grid-cols-3 mb-6">
      <StatCard
        title="Total Revenue"
        :value="formatCurrency(stats.totalRevenue ?? 0)"
        :description="`${(stats.revenueChange ?? 0) >= 0 ? '+' : ''}${(stats.revenueChange ?? 0).toFixed(1)}% from previous period`"
        :icon="DollarSign"
        variant="jumia-orange"
      />
      <StatCard
        title="Total Sales"
        :value="(stats.totalSales ?? 0).toLocaleString()"
        :description="`${(stats.salesChange ?? 0) >= 0 ? '+' : ''}${(stats.salesChange ?? 0).toFixed(1)}% from previous period`"
        :icon="ShoppingCart"
        variant="jumia-yellow"
      />
      <StatCard
        title="Avg. Order Value"
        :value="formatCurrency(stats.averageOrderValue ?? 0)"
        :description="`${(stats.avgOrderValueChange ?? 0) >= 0 ? '+' : ''}${(stats.avgOrderValueChange ?? 0).toFixed(1)}% from previous period`"
        :icon="TrendingUp"
        variant="blue"
      />
    </div>

    <div class="grid gap-4 md:gap-8 lg:grid-cols-2 mb-6">
      <SalesChart :sales-data="salesData" />
      <Card class="shadow-md hover:shadow-lg transition-shadow duration-200">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-gray-50">Recent Sales</CardTitle>
          <CardDescription>Latest transactions in your store.</CardDescription>
        </CardHeader>
        <CardContent>
          <RecentSalesTable v-if="recentSales.length > 0" :sales="recentSales" />
          <p v-else class="text-center py-8 text-gray-500 dark:text-gray-400">No recent sales for the selected period.</p>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>


