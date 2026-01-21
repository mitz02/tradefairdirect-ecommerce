<script setup>
import { ref } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import VendorDashboardLayout from '@/components/layout/vendor/VendorDashboardLayout.vue'
import Button from '@/components/ui/button.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import DialogDescription from '@/components/ui/dialog-description.vue'
import DialogFooter from '@/components/ui/dialog-footer.vue'
import { Clock, CheckCircle, XCircle, Trash2, AlertTriangle } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  flashSaleProducts: {
    type: Object,
    default: () => ({ data: [] })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const form = useForm({
  status: props.filters.status || ''
})

const showDeleteDialog = ref(false)
const saleToDelete = ref(null)

const statusOptions = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Pending' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
]

const applyFilter = () => {
  form.get('/vendor/flash-sales', { preserveState: true, preserveScroll: true })
}

const getStatusLabel = (status) => {
  if (!status) return 'Unknown'
  return status.charAt(0).toUpperCase() + status.slice(1)
}

const getStatusBadgeClass = (status) => {
  const classes = {
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
  }
  return classes[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
}

const getStatusIcon = (status) => {
  const icons = {
    'pending': Clock,
    'approved': CheckCircle,
    'rejected': XCircle,
  }
  return icons[status] || Clock
}

const handleDelete = (sale) => {
  saleToDelete.value = sale
  showDeleteDialog.value = true
}

const confirmDelete = () => {
  if (!saleToDelete.value) return
  
  router.delete(`/vendor/flash-sales/${saleToDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteDialog.value = false
      saleToDelete.value = null
      toast.success('Flash sale deleted successfully!', {
        description: 'The flash sale product has been permanently removed.',
        duration: 3000,
      })
    },
    onError: () => {
      toast.error('Failed to delete flash sale', {
        description: 'An error occurred while deleting the flash sale. Please try again.',
        duration: 3000,
      })
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <Head title="Flash Sales" />
    <div class="p-4 lg:p-6 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Flash Sales</h1>
          <p class="text-sm text-gray-600 dark:text-gray-400">Manage your flash sale requests</p>
        </div>
        <Button @click="$inertia.visit('/vendor/flash-sales/create')" class="bg-orange-600 hover:bg-orange-700 text-white">
          Create Flash Sale
        </Button>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Filters</CardTitle>
        </CardHeader>
        <CardContent class="flex items-center gap-3">
          <select v-model="form.status" class="border rounded px-3 py-2" @change="applyFilter">
            <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
          </select>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Flash Sale Products ({{ flashSaleProducts?.data?.length || 0 }})</CardTitle>
        </CardHeader>
        <CardContent class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr class="text-left text-gray-600 dark:text-gray-300 border-b">
                <th class="px-3 py-2 font-medium">Product</th>
                <th class="px-3 py-2 font-medium">Original Price</th>
                <th class="px-3 py-2 font-medium">Flash Price</th>
                <th class="px-3 py-2 font-medium">Discount</th>
                <th class="px-3 py-2 font-medium">Qty Allocated</th>
                <th class="px-3 py-2 font-medium">Start Date</th>
                <th class="px-3 py-2 font-medium">End Date</th>
                <th class="px-3 py-2 font-medium">Status</th>
                <th class="px-3 py-2 font-medium">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="sale in (flashSaleProducts?.data || flashSales?.data || [])" :key="sale.id" class="border-t">
                <td class="px-3 py-2">{{ sale.product?.name }}</td>
                <td class="px-3 py-2">₦{{ parseFloat(sale.original_price || 0).toFixed(2) }}</td>
                <td class="px-3 py-2 text-orange-600 font-semibold">₦{{ parseFloat(sale.flash_sale_price || 0).toFixed(2) }}</td>
                <td class="px-3 py-2">{{ parseFloat(sale.discount_percentage || 0).toFixed(1) }}%</td>
                <td class="px-3 py-2">{{ sale.quantity_allocated }}</td>
                <td class="px-3 py-2 text-sm text-gray-600 dark:text-gray-400">
                  <div v-if="sale.start_time" class="whitespace-nowrap">
                    {{ new Date(sale.start_time).toLocaleDateString() }}
                  </div>
                  <div v-else class="text-gray-400">N/A</div>
                  <div v-if="sale.start_time" class="text-xs text-gray-500">
                    {{ new Date(sale.start_time).toLocaleTimeString() }}
                  </div>
                </td>
                <td class="px-3 py-2 text-sm text-gray-600 dark:text-gray-400">
                  <div v-if="sale.end_time" class="whitespace-nowrap">
                    {{ new Date(sale.end_time).toLocaleDateString() }}
                  </div>
                  <div v-else class="text-gray-400">N/A</div>
                  <div v-if="sale.end_time" class="text-xs text-gray-500">
                    {{ new Date(sale.end_time).toLocaleTimeString() }}
                  </div>
                </td>
                <td class="px-3 py-2">
                  <span 
                    :class="[
                      'px-2 py-1 rounded-full text-xs font-medium inline-flex items-center gap-1',
                      getStatusBadgeClass(sale.approval_status)
                    ]"
                  >
                    <component :is="getStatusIcon(sale.approval_status)" class="h-3 w-3" />
                    {{ getStatusLabel(sale.approval_status) }}
                  </span>
                  <div v-if="sale.approval_status === 'rejected' && sale.rejection_reason" 
                       class="text-xs text-red-600 dark:text-red-400 mt-1">
                    Reason: {{ sale.rejection_reason }}
                  </div>
                </td>
                <td class="px-3 py-2">
                  <div class="flex items-center gap-2">
                    <Link :href="`/vendor/flash-sales/${sale.id}`" class="text-orange-600 hover:underline">View</Link>
                    <Link v-if="sale.approval_status === 'pending'" :href="`/vendor/flash-sales/${sale.id}/edit`" class="text-blue-600 hover:underline">Edit</Link>
                    <Button
                      variant="ghost"
                      size="sm"
                      @click="handleDelete(sale)"
                      class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                      title="Delete Flash Sale"
                    >
                      <Trash2 class="h-4 w-4" />
                    </Button>
                  </div>
                </td>
              </tr>
              <tr v-if="!flashSaleProducts?.data?.length && !flashSales?.data?.length">
                <td colspan="9" class="px-3 py-4 text-center text-gray-500">No flash sales yet.</td>
              </tr>
            </tbody>
          </table>
        </CardContent>
      </Card>
    </div>

    <!-- Delete Confirmation Dialog -->
    <Dialog :open="showDeleteDialog" @update:open="showDeleteDialog = $event">
      <DialogContent class="sm:max-w-[500px]">
        <DialogHeader>
          <DialogTitle class="flex items-center gap-2 text-red-600">
            <AlertTriangle class="h-5 w-5" />
            Delete Flash Sale
          </DialogTitle>
          <DialogDescription>
            Are you sure you want to delete this flash sale product? This action cannot be undone and the flash sale will be permanently removed.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button variant="outline" @click="showDeleteDialog = false">
            Cancel
          </Button>
          <Button variant="destructive" @click="confirmDelete">
            Delete Flash Sale
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </VendorDashboardLayout>
</template>

