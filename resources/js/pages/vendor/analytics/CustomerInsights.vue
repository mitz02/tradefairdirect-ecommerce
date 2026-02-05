<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import StatCard from "@/components/dashboard/StatCard.vue"
import { Users, UserPlus, Repeat } from 'lucide-vue-next'
import Separator from "@/components/ui/separator.vue"
import CustomerDemographicsChart from "@/components/analytics/CustomerDemographicsChart.vue"
import CustomerCLVChart from "@/components/analytics/CustomerCLVChart.vue"

const props = defineProps({
  insights: {
    type: Object,
    default: () => ({
      totalCustomers: 0,
      newCustomersLastMonth: 0,
      newCustomersChange: 0,
      averageOrderFrequency: 0,
      repeatCustomers: 0,
      customerLTV: 0,
    })
  },
  demographicsData: {
    type: Object,
    default: () => ({
      labels: [],
      values: []
    })
  },
  clvDistribution: {
    type: Object,
    default: () => ({})
  },
  dateRange: {
    type: String,
    default: '90'
  }
})

const selectedRange = ref(props.dateRange)

const handleRangeChange = (event) => {
  const range = event.target.value
  selectedRange.value = range
  router.get(route('vendor.analytics.customer-insights'), { range }, {
    preserveState: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Customer Insights</h2>
        <select 
          :value="selectedRange"
          @change="handleRangeChange"
          class="flex h-10 w-full sm:w-[180px] rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-[#F68B1E] focus:border-transparent"
        >
          <option value="30">Last 30 days</option>
          <option value="90">Last 90 days</option>
          <option value="365">Last year</option>
        </select>
    </div>

      <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 mb-6">
      <StatCard
        title="Total Customers"
        :value="(insights.totalCustomers || 0).toLocaleString()"
        description="All-time unique customers"
        :icon="Users"
        variant="jumia-orange"
      />
      <StatCard
        title="New Customers (Last 30 Days)"
        :value="(insights.newCustomersLastMonth || 0).toLocaleString()"
        :description="`${(insights.newCustomersChange || 0) >= 0 ? '+' : ''}${(insights.newCustomersChange || 0).toFixed(1)}% from previous month`"
        :icon="UserPlus"
        variant="green"
      />
      <StatCard
        title="Avg. Order Frequency"
        :value="`${(insights.averageOrderFrequency || 0).toFixed(1)} orders`"
        description="Per customer, last 90 days"
        :icon="Repeat"
        variant="blue"
      />
    </div>

      <div class="mb-6">
    <CustomerDemographicsChart 
      v-if="demographicsData && demographicsData.labels && demographicsData.labels.length > 0"
      :demographics-data="demographicsData" 
    />
    <Card v-else class="shadow-md">
          <CardContent class="py-8 text-center text-gray-500 dark:text-gray-400">
        <p>No customer demographics data available yet.</p>
      </CardContent>
    </Card>
      </div>

    <Separator class="my-8" />

      <div class="mb-6">
    <CustomerCLVChart 
      v-if="clvDistribution && Object.keys(clvDistribution).length > 0"
      :clv-distribution="clvDistribution" 
      :customer-ltv="insights.customerLTV || 0" 
    />
    <Card v-else class="shadow-md">
          <CardContent class="py-8 text-center text-gray-500 dark:text-gray-400">
        <p>No customer lifetime value data available yet.</p>
      </CardContent>
    </Card>
      </div>
    </div>
  </VendorDashboardLayout>
</template>


