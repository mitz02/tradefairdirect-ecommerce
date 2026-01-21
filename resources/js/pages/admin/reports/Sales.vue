<script setup>
import { computed, ref } from 'vue'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { TrendingUp, Filter, Calendar, DollarSign } from 'lucide-vue-next'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  salesData: {
    type: Array,
    default: () => []
  },
  period: {
    type: String,
    default: 'month'
  }
})

const periodFilter = ref(props.period)
const customStartDate = ref(null)
const customEndDate = ref(null)
const showCustomDatePicker = ref(false)

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const applyPeriodFilter = (filter) => {
  periodFilter.value = filter
  showCustomDatePicker.value = filter === 'custom'
  
  if (filter === 'custom') {
    return // Wait for custom dates to be set
  }
  
  router.get('/admin/reports/sales', { period: filter }, {
    preserveState: true,
    preserveScroll: true,
    only: ['salesData', 'period'],
  })
}

const applyCustomDateFilter = () => {
  if (!customStartDate.value || !customEndDate.value) {
    alert('Please select both start and end dates')
    return
  }
  
  if (new Date(customStartDate.value) > new Date(customEndDate.value)) {
    alert('Start date cannot be after end date')
    return
  }
  
  router.get('/admin/reports/sales', { 
    period: 'custom',
    start_date: customStartDate.value,
    end_date: customEndDate.value
  }, {
    preserveState: true,
    preserveScroll: true,
    only: ['salesData', 'period'],
  })
}

// Chart data for SVG
const salesChartData = computed(() => props.salesData || [])
const maxSales = computed(() => {
  const sales = salesChartData.value.map(d => parseFloat(d.total || 0))
  return Math.max(...sales, 1)
})

const totalSales = computed(() => {
  return props.salesData.reduce((sum, item) => sum + parseFloat(item.total || 0), 0)
})

const totalOrders = computed(() => {
  return props.salesData.reduce((sum, item) => sum + parseInt(item.count || 0), 0)
})
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 custom-scrollbar">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Sales Report</h1>
        <p class="text-gray-600 dark:text-gray-400">Sales analytics and insights</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <Card>
          <CardHeader>
            <CardTitle>Total Sales</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="text-3xl font-bold text-[#F68B1E]">{{ formatCurrency(totalSales) }}</div>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>Total Orders</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="text-3xl font-bold text-blue-600">{{ totalOrders }}</div>
          </CardContent>
        </Card>
      </div>

      <Card class="border-0 shadow-lg">
        <CardHeader>
          <div class="flex justify-between items-center">
            <CardTitle class="text-gray-900 dark:text-white">Sales Trend</CardTitle>
            <div class="flex items-center gap-2">
              <Filter class="h-4 w-4 text-gray-500" />
              <div class="flex items-center gap-1">
                <Button
                  @click="applyPeriodFilter('day')"
                  :variant="periodFilter === 'day' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Today
                </Button>
                <Button
                  @click="applyPeriodFilter('week')"
                  :variant="periodFilter === 'week' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Last Week
                </Button>
                <Button
                  @click="applyPeriodFilter('month')"
                  :variant="periodFilter === 'month' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Last Month
                </Button>
                <Button
                  @click="applyPeriodFilter('year')"
                  :variant="periodFilter === 'year' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  Last Year
                </Button>
                <Button
                  @click="applyPeriodFilter('custom')"
                  :variant="periodFilter === 'custom' ? 'default' : 'outline'"
                  size="sm"
                  class="text-xs"
                >
                  <Calendar class="h-3 w-3 mr-1" />
                  Custom
                </Button>
              </div>
            </div>
          </div>
          <!-- Custom Date Picker -->
          <div v-if="showCustomDatePicker && periodFilter === 'custom'" class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg flex items-center gap-2">
            <Input
              v-model="customStartDate"
              type="date"
              placeholder="Start Date"
              class="flex-1"
            />
            <span class="text-gray-500">to</span>
            <Input
              v-model="customEndDate"
              type="date"
              placeholder="End Date"
              class="flex-1"
            />
            <Button
              @click="applyCustomDateFilter"
              size="sm"
              :disabled="!customStartDate || !customEndDate"
            >
              Apply
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="salesChartData.length === 0" class="h-64 flex items-center justify-center text-gray-500">
            <div class="text-center">
              <DollarSign class="h-16 w-16 mx-auto mb-4 text-gray-400" />
              <p>No sales data available for the selected period</p>
            </div>
          </div>
          <div v-else class="h-80 relative chart-container overflow-x-auto">
            <!-- Chart Area - Bar Chart -->
            <div class="flex items-end justify-between h-full gap-2 px-4 pb-8 min-w-full" style="min-width: max-content;">
              <div
                v-for="(data, i) in salesChartData"
                :key="i"
                class="flex flex-col items-center group relative"
                :style="{ 
                  width: salesChartData.length > 20 ? '40px' : salesChartData.length > 10 ? '50px' : '60px',
                  minWidth: salesChartData.length > 20 ? '40px' : salesChartData.length > 10 ? '50px' : '60px'
                }"
              >
                <!-- Bar -->
                <div
                  class="w-full rounded-t-lg transition-all duration-300 hover:opacity-80 cursor-pointer relative shadow-sm hover:shadow-md"
                  :style="{
                    height: `${(parseFloat(data.total || 0) / maxSales) * 100}%`,
                    background: 'linear-gradient(to top, #F68B1E, #FFA64D)',
                    minHeight: parseFloat(data.total || 0) > 0 ? '4px' : '0',
                    maxHeight: '100%'
                  }"
                  :title="`${formatCurrency(data.total || 0)} - ${data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : ''}`"
                >
                  <!-- Hover tooltip -->
                  <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10 pointer-events-none">
                    {{ formatCurrency(data.total || 0) }}
                    <div class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-gray-900"></div>
                  </div>
                </div>
                <!-- Date Label -->
                <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 text-center whitespace-nowrap" 
                     :style="{ 
                       transform: salesChartData.length > 15 ? 'rotate(-90deg)' : 'rotate(-45deg)',
                       transformOrigin: 'top left',
                       marginLeft: salesChartData.length > 15 ? '0.5rem' : '0',
                       marginTop: salesChartData.length > 15 ? '1rem' : '0.5rem'
                     }">
                  {{ data.date ? new Date(data.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '' }}
                </div>
              </div>
            </div>
            <!-- Y-axis grid lines -->
            <div class="absolute inset-0 pointer-events-none pl-12">
              <div
                v-for="(_, i) in 5"
                :key="i"
                class="absolute left-12 right-0 border-t border-gray-200 dark:border-gray-700"
                :style="{ bottom: `${(i / 4) * 100}%` }"
              ></div>
            </div>
            <!-- Y-axis labels -->
            <div class="absolute left-0 top-0 bottom-8 flex flex-col justify-between text-xs text-gray-500 dark:text-gray-400 pr-2 w-12">
              <span class="text-right">{{ formatCurrency(maxSales) }}</span>
              <span class="text-right">{{ formatCurrency(maxSales * 0.75) }}</span>
              <span class="text-right">{{ formatCurrency(maxSales * 0.5) }}</span>
              <span class="text-right">{{ formatCurrency(maxSales * 0.25) }}</span>
              <span class="text-right">₦0</span>
            </div>
          </div>
          <!-- Legend -->
          <div class="flex items-center gap-4 mt-4">
            <div class="flex items-center gap-2">
              <div class="w-3 h-3 rounded-full bg-[#F68B1E]"></div>
              <span class="text-sm text-gray-600 dark:text-gray-400">Sales</span>
            </div>
            <div class="flex items-center gap-2 ml-auto">
              <TrendingUp class="h-4 w-4 text-[#F68B1E]" />
              <span class="text-sm font-semibold text-gray-900 dark:text-white">
                Total: {{ formatCurrency(totalSales) }}
              </span>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

<style scoped>
/* Custom thin scrollbar for chart container */
.chart-container::-webkit-scrollbar {
  width: 6px;
  height: 6px;
}

.chart-container::-webkit-scrollbar-track {
  background: transparent;
  border-radius: 10px;
}

.chart-container::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
  transition: background 0.2s;
}

.chart-container::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

.dark .chart-container::-webkit-scrollbar-thumb {
  background: #475569;
}

.dark .chart-container::-webkit-scrollbar-thumb:hover {
  background: #64748b;
}

/* Firefox scrollbar */
.chart-container {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}

.dark .chart-container {
  scrollbar-color: #475569 transparent;
}

/* Custom thin scrollbar for entire page */
.custom-scrollbar::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
  transition: background 0.2s;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

.dark .custom-scrollbar::-webkit-scrollbar-track {
  background: #1e293b;
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: #475569;
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #64748b;
}

/* Firefox scrollbar */
.custom-scrollbar {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 #f1f5f9;
}

.dark .custom-scrollbar {
  scrollbar-color: #475569 #1e293b;
}
</style>

