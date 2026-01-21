<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Select from "@/components/ui/select.vue"
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import { DollarSign, TrendingUp, Wallet, Clock } from 'lucide-vue-next'
import { cn } from "@/lib/utils"

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const props = defineProps({
  totalEarnings: {
    type: Number,
    default: 0
  },
  pendingEarnings: {
    type: Number,
    default: 0
  },
  currentBalance: {
    type: Number,
    default: 0
  },
  pendingPayouts: {
    type: Number,
    default: 0
  },
  monthlyEarnings: {
    type: Array,
    default: () => []
  },
  earnings: {
    type: Object,
    default: () => ({ data: [] })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const filterForm = useForm({
  status: props.filters?.status || '',
  type: props.filters?.type || '',
  date_from: props.filters?.date_from || '',
  date_to: props.filters?.date_to || '',
})

const getStatusBadgeClass = (status) => {
  const statusMap = {
    'pending': 'bg-yellow-100 text-yellow-800',
    'processing': 'bg-blue-100 text-blue-800',
    'paid': 'bg-green-100 text-green-800',
    'cancelled': 'bg-red-100 text-red-800',
  }
  return statusMap[status] || 'bg-gray-100 text-gray-800'
}

const applyFilters = () => {
  filterForm.get('/vendor/earnings', {
    preserveState: true,
    preserveScroll: true,
  })
}

const clearFilters = () => {
  filterForm.reset()
  filterForm.get('/vendor/earnings', {
    preserveState: true,
    preserveScroll: true,
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Earnings & Payouts
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Earnings & Payouts</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage your earnings and payout requests</p>
      </div>

      <!-- Stats Cards - Beautiful KPI Cards (Buyer Dashboard Style) -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Current Balance -->
        <Card class="relative overflow-hidden border-0 shadow-lg hover:shadow-xl transition-shadow cursor-pointer" @click="router.visit('/vendor/earnings/payout-requests')">
          <div class="absolute top-0 right-0 w-32 h-32 bg-green-100 dark:bg-green-900/20 rounded-full -mr-16 -mt-16"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Current Balance</CardTitle>
            <div class="h-12 w-12 rounded-full bg-green-500 flex items-center justify-center">
              <Wallet class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.currentBalance || 0) }}
            </div>
            <div class="flex items-center justify-between">
              <p class="text-xs text-gray-500 dark:text-gray-400">Available for payout</p>
              <Button size="sm" variant="outline" class="text-xs" @click.stop="router.visit('/vendor/earnings/payout-requests')">
                Request Payout
              </Button>
            </div>
            <!-- Mini visualization -->
            <div class="mt-4 flex items-center gap-2">
              <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full bg-green-500 rounded-full" 
                     :style="{ width: `${Math.min((props.currentBalance / 1000000) * 100, 100)}%` }">
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Total Earned -->
        <Card class="relative overflow-hidden border-0 shadow-lg hover:shadow-xl transition-shadow">
          <div class="absolute top-0 right-0 w-32 h-32 bg-purple-100 dark:bg-purple-900/20 rounded-full -mr-16 -mt-16"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Earned</CardTitle>
            <div class="h-12 w-12 rounded-full bg-purple-500 flex items-center justify-center">
              <DollarSign class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.totalEarnings || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Lifetime earnings</p>
            <!-- Mini chart -->
            <div class="mt-4 h-12 flex items-end gap-1">
              <div v-for="(data, index) in (props.monthlyEarnings?.slice(-7) || [])" :key="index" 
                   class="flex-1 bg-purple-500 rounded-t" 
                   :style="{ 
                     height: `${props.monthlyEarnings && props.monthlyEarnings.length > 0 ? ((parseFloat(data.total || 0) / Math.max(...props.monthlyEarnings.map(d => parseFloat(d.total || 0)), 1)) * 100) : 0}%`, 
                     minHeight: '4px' 
                   }">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Earnings -->
        <Card class="relative overflow-hidden border-0 shadow-lg hover:shadow-xl transition-shadow">
          <div class="absolute top-0 right-0 w-32 h-32 bg-yellow-100 dark:bg-yellow-900/20 rounded-full -mr-16 -mt-16"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending Earnings</CardTitle>
            <div class="h-12 w-12 rounded-full bg-yellow-500 flex items-center justify-center">
              <Clock class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.pendingEarnings || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Awaiting payment</p>
            <!-- Progress indicator -->
            <div class="mt-4 flex items-center gap-2">
              <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full bg-yellow-500 rounded-full" 
                     :style="{ width: `${props.totalEarnings > 0 ? (props.pendingEarnings / props.totalEarnings) * 100 : 0}%` }">
                </div>
              </div>
              <span class="text-xs text-gray-500 dark:text-gray-400">
                {{ props.totalEarnings > 0 ? Math.round((props.pendingEarnings / props.totalEarnings) * 100) : 0 }}%
              </span>
            </div>
          </CardContent>
        </Card>

        <!-- Pending Payouts -->
        <Card class="relative overflow-hidden border-0 shadow-lg hover:shadow-xl transition-shadow cursor-pointer" @click="router.visit('/vendor/earnings/payout-requests')">
          <div class="absolute top-0 right-0 w-32 h-32 bg-blue-100 dark:bg-blue-900/20 rounded-full -mr-16 -mt-16"></div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending Payouts</CardTitle>
            <div class="h-12 w-12 rounded-full bg-blue-500 flex items-center justify-center">
              <TrendingUp class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.pendingPayouts || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Awaiting processing</p>
            <!-- Progress indicator -->
            <div class="mt-4 flex items-center gap-2">
              <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                <div class="h-full bg-blue-500 rounded-full" 
                     :style="{ width: `${props.currentBalance > 0 ? (props.pendingPayouts / props.currentBalance) * 100 : 0}%` }">
                </div>
              </div>
              <span class="text-xs text-gray-500 dark:text-gray-400">
                {{ props.currentBalance > 0 ? Math.round((props.pendingPayouts / props.currentBalance) * 100) : 0 }}%
              </span>
            </div>
          </CardContent>
        </Card>
      </div>

    <Card class="border-0 shadow-lg mb-8">
      <CardHeader class="flex flex-row items-center justify-between">
        <div>
          <CardTitle class="text-gray-900 dark:text-white text-xl">Quick Actions</CardTitle>
          <CardDescription>Manage your payouts and view financial documents.</CardDescription>
        </div>
        <div class="flex gap-2">
          <Button 
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white shadow-md" 
            @click="router.visit('/vendor/earnings/payout-requests')"
          >
            Request New Payout
          </Button>
          <Button 
            variant="outline" 
            @click="router.visit('/vendor/earnings/payout-history')"
          >
            View Payout History
          </Button>
        </div>
      </CardHeader>
      <CardContent>
        <!-- Filters -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
          <div>
            <Label for="status">Status</Label>
            <select
              id="status"
              v-model="filterForm.status"
              @change="applyFilters"
              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="processing">Processing</option>
              <option value="paid">Paid</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          <div>
            <Label for="type">Type</Label>
            <select
              id="type"
              v-model="filterForm.type"
              @change="applyFilters"
              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Types</option>
              <option value="order">Order</option>
              <option value="refund">Refund</option>
              <option value="adjustment">Adjustment</option>
              <option value="commission">Commission</option>
            </select>
          </div>
          <div>
            <Label for="date_from">From Date</Label>
            <Input id="date_from" type="date" v-model="filterForm.date_from" @change="applyFilters" />
          </div>
          <div>
            <Label for="date_to">To Date</Label>
            <Input id="date_to" type="date" v-model="filterForm.date_to" @change="applyFilters" />
          </div>
        </div>
        
        <!-- Earnings Table -->
        <div class="rounded-lg border shadow-sm overflow-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Date</TableHead>
                <TableHead>Description</TableHead>
                <TableHead>Type</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Commission</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Order</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <template v-if="earnings.data && earnings.data.length > 0">
                <TableRow v-for="earning in earnings.data" :key="earning.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                  <TableCell class="text-sm">{{ new Date(earning.created_at).toLocaleDateString() }}</TableCell>
                  <TableCell>{{ earning.description || `Earning #${earning.id}` }}</TableCell>
                  <TableCell>
                    <Badge variant="outline">{{ earning.type || 'order' }}</Badge>
                  </TableCell>
                  <TableCell class="font-semibold">{{ formatCurrency(earning.amount || 0) }}</TableCell>
                  <TableCell class="text-gray-600 dark:text-gray-400">{{ formatCurrency(earning.commission_amount || 0) }}</TableCell>
                  <TableCell>
                    <Badge :class="cn('text-xs', getStatusBadgeClass(earning.status))">
                      {{ earning.status }}
                    </Badge>
                  </TableCell>
                  <TableCell>
                    <span v-if="earning.buyer_order?.order_number" class="text-sm text-blue-600">
                      #{{ earning.buyer_order.order_number }}
                    </span>
                    <span v-else-if="earning.order?.order_number" class="text-sm text-blue-600">
                      #{{ earning.order.order_number }}
                    </span>
                    <span v-else class="text-gray-400">N/A</span>
                  </TableCell>
                </TableRow>
              </template>
              <template v-else>
                <TableRow>
                  <TableCell colspan="7" class="text-center py-8 text-gray-500">
                    No earnings found.
                  </TableCell>
                </TableRow>
              </template>
            </TableBody>
          </Table>
        </div>
        
        <!-- Pagination -->
        <div v-if="earnings.links && earnings.links.length > 3" class="mt-4 flex items-center justify-between">
          <div class="text-sm text-gray-700 dark:text-gray-300">
            Showing {{ earnings.from || 0 }} to {{ earnings.to || 0 }} of {{ earnings.total || 0 }} results
          </div>
          <div class="flex gap-2">
            <Button
              v-for="link in earnings.links"
              :key="link.label"
              variant="outline"
              size="sm"
              :disabled="!link.url"
              @click="link.url && router.visit(link.url)"
              v-html="link.label"
              :class="{ 'bg-[#F68B1E] text-white border-[#F68B1E]': link.active }"
            />
          </div>
        </div>
      </CardContent>
    </Card>
    </div>
  </VendorDashboardLayout>
</template>


