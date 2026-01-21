<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CommissionSubscriptionTable from "@/components/analytics/CommissionSubscriptionTable.vue"
import StatCard from "@/components/dashboard/StatCard.vue"
import { DollarSign, Clock, TrendingUp } from 'lucide-vue-next'
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"

const props = defineProps({
  reports: {
    type: Array,
    default: () => []
  },
  summary: {
    type: Object,
    default: () => ({
      totalCommissions: 0,
      totalSubscriptions: 0,
      pendingCommissions: 0,
    })
  },
  dateRange: {
    type: String,
    default: '30'
  }
})

const selectedRange = ref(props.dateRange)

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const handleRangeChange = (range) => {
  selectedRange.value = range
  router.get(route('vendor.analytics.commission-reports'), { range }, {
    preserveState: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Commission & Subscription Reports</h2>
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

    <div class="grid gap-4 md:grid-cols-3 mb-6">
      <StatCard
        title="Total Commissions"
        :value="formatCurrency(summary.totalCommissions)"
        description="Paid commissions"
        :icon="DollarSign"
        variant="jumia-orange"
      />
      <StatCard
        title="Total Subscriptions"
        :value="formatCurrency(summary.totalSubscriptions)"
        description="Subscription fees"
        :icon="TrendingUp"
        variant="blue"
      />
      <StatCard
        title="Pending Commissions"
        :value="formatCurrency(summary.pendingCommissions)"
        description="Awaiting payment"
        :icon="Clock"
        variant="jumia-yellow"
      />
    </div>

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Your Financial Reports</CardTitle>
        <CardDescription>Review your commission earnings and subscription fee reports.</CardDescription>
      </CardHeader>
      <CardContent>
        <CommissionSubscriptionTable :reports="reports" />
        <div v-if="reports.length === 0" class="text-center py-8 text-gray-500">
          No financial reports available for the selected period.
        </div>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


