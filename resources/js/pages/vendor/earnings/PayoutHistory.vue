<script setup>
import { router as inertiaRouter, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import { CheckCircle, XCircle, TrendingUp, DollarSign } from 'lucide-vue-next'

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { cn } from "@/lib/utils"

const props = defineProps({
  history: {
    type: Object,
    default: () => ({ data: [] })
  },
  totalPaid: {
    type: Number,
    default: 0
  },
  totalRejected: {
    type: Number,
    default: 0
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const filterForm = useForm({
  status: props.filters?.status || '',
  date_from: props.filters?.date_from || '',
  date_to: props.filters?.date_to || '',
})

const getStatusBadgeClass = (status) => {
  const statusMap = {
    'completed': 'bg-green-100 text-green-800',
    'rejected': 'bg-red-100 text-red-800',
  }
  return statusMap[status] || 'bg-gray-100 text-gray-800'
}

const applyFilters = () => {
  filterForm.get('/vendor/earnings/payout-history', {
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
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Earnings > Payout History
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Payout History</h1>
        <p class="text-gray-600 dark:text-gray-400">Review all your past payout transactions</p>
      </div>

      <!-- Summary Cards - Wave Pattern Design -->
      <div class="grid gap-6 md:grid-cols-2 mb-8">
        <!-- Total Paid -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-green-50 via-emerald-100 to-transparent dark:from-green-900/10 dark:via-emerald-800/10"></div>
          <div class="absolute bottom-0 left-0 right-0 h-24 opacity-20">
            <svg viewBox="0 0 1200 120" preserveAspectRatio="none" class="w-full h-full">
              <path d="M0,60 Q300,20 600,60 T1200,60 L1200,120 L0,120 Z" fill="currentColor" class="text-green-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Paid</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <CheckCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.totalPaid || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Successfully paid out</p>
            <!-- Wave pattern progress -->
            <div class="mt-4 h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden relative">
              <div class="h-full bg-gradient-to-r from-green-400 to-emerald-500 rounded-full transition-all duration-1000" 
                   :style="{ width: `${Math.min((props.totalPaid / 100000) * 100, 100)}%` }">
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/30 to-transparent animate-shimmer"></div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Total Rejected -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-red-50 via-rose-100 to-transparent dark:from-red-900/10 dark:via-rose-800/10"></div>
          <div class="absolute bottom-0 left-0 right-0 h-24 opacity-20">
            <svg viewBox="0 0 1200 120" preserveAspectRatio="none" class="w-full h-full">
              <path d="M0,60 Q300,100 600,60 T1200,60 L1200,120 L0,120 Z" fill="currentColor" class="text-red-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Rejected</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-red-400 to-rose-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <XCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ formatCurrency(props.totalRejected || 0) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Rejected requests</p>
            <!-- Wave pattern progress -->
            <div class="mt-4 h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden relative">
              <div class="h-full bg-gradient-to-r from-red-400 to-rose-500 rounded-full transition-all duration-1000" 
                   :style="{ width: `${Math.min((props.totalRejected / 100000) * 100, 100)}%` }">
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/30 to-transparent animate-shimmer"></div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

    <Card class="border-0 shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-white text-xl">Your Past Payouts</CardTitle>
        <CardDescription>Review all your past payout transactions and their statuses.</CardDescription>
      </CardHeader>
      <CardContent>
        <!-- Filters -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
          <div>
            <Label for="status">Status</Label>
            <select
              id="status"
              v-model="filterForm.status"
              @change="applyFilters"
              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Statuses</option>
              <option value="completed">Completed</option>
              <option value="rejected">Rejected</option>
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
        
        <div class="rounded-lg border shadow-sm overflow-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Reference</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Method</TableHead>
                <TableHead>Requested</TableHead>
                <TableHead>Processed</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Notes</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <template v-if="history.data && history.data.length > 0">
                <TableRow v-for="payout in history.data" :key="payout.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                  <TableCell class="font-medium">#{{ payout.reference_number || payout.id }}</TableCell>
                  <TableCell class="font-semibold">{{ formatCurrency(payout.amount || 0) }}</TableCell>
                  <TableCell>{{ payout.payment_method?.replace('_', ' ') || 'N/A' }}</TableCell>
                  <TableCell>{{ new Date(payout.requested_at || payout.created_at).toLocaleDateString() }}</TableCell>
                  <TableCell>{{ payout.processed_at ? new Date(payout.processed_at).toLocaleDateString() : 'N/A' }}</TableCell>
                  <TableCell>
                    <Badge :class="cn('text-xs', getStatusBadgeClass(payout.status))">
                      {{ payout.status }}
                    </Badge>
                  </TableCell>
                  <TableCell class="text-sm text-gray-600">
                    {{ payout.rejection_reason || payout.notes || 'N/A' }}
                  </TableCell>
                </TableRow>
              </template>
              <template v-else>
                <TableRow>
                  <TableCell colspan="7" class="text-center py-8 text-gray-500">
                    No payout history found.
                  </TableCell>
                </TableRow>
              </template>
            </TableBody>
          </Table>
        </div>
        
        <!-- Pagination -->
        <div v-if="history.links && history.links.length > 3" class="mt-4 flex justify-center">
          <div class="flex gap-2">
            <Button
              v-for="link in history.links"
              :key="link.label"
              variant="outline"
              size="sm"
              :disabled="!link.url"
              @click="link.url && inertiaRouter.visit(link.url)"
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

<style scoped>
@keyframes shimmer {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(100%);
  }
}

.animate-shimmer {
  animation: shimmer 2s infinite;
}
</style>


