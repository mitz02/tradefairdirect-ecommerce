<script setup>
import { ref } from 'vue'                     // ✅ Vue imports
import { useForm, router as inertiaRouter } from '@inertiajs/vue3' // ✅ Inertia imports
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import { Download, FileText } from 'lucide-vue-next'
import { cn } from "@/lib/utils"
import { toast } from "sonner"

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const props = defineProps({
  invoices: {
    type: Object,
    default: () => ({ data: [] })
  },
  totalInvoicesAmount: {
    type: Number,
    default: 0
  },
  invoicesCount: {
    type: Number,
    default: 0
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const filterForm = useForm({
  type: props.filters?.type || '',
  status: props.filters?.status || '',
  date_from: props.filters?.date_from || '',
  date_to: props.filters?.date_to || '',
})

const generateForm = useForm({
  type: 'earnings',
  date_from: '',
  date_to: '',
})

const isGenerateModalOpen = ref(false)

const getStatusBadgeClass = (status) => {
  const statusMap = {
    'draft': 'bg-gray-100 text-gray-800',
    'sent': 'bg-blue-100 text-blue-800',
    'paid': 'bg-green-100 text-green-800',
    'overdue': 'bg-red-100 text-red-800',
    'cancelled': 'bg-red-100 text-red-800',
    'generated': 'bg-green-100 text-green-800',
  }
  return statusMap[status] || 'bg-gray-100 text-gray-800'
}

const applyFilters = () => {
  filterForm.get('/vendor/earnings/invoices-statements', {
    preserveState: true,
    preserveScroll: true,
  })
}

const handleGenerateInvoice = () => {
  if (!generateForm.date_from || !generateForm.date_to) {
    toast.error('Please select date range')
    return
  }
  
  generateForm.post('/vendor/earnings/invoices-statements/generate', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Invoice generated successfully!')
      isGenerateModalOpen.value = false
      generateForm.reset()
    },
    onError: (errors) => {
      toast.error('Failed to generate invoice')
    }
  })
}

const handleDownload = (invoiceId) => {
  inertiaRouter.visit(`/vendor/earnings/invoices-statements/${invoiceId}/download`, {
    preserveScroll: true,
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Invoices & Statements</h2>
      <Button @click="isGenerateModalOpen = true" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
        Generate Invoice
      </Button>
    </div>

    <Card class="shadow-lg">
      <CardHeader>
        <div class="flex flex-row items-center justify-between">
          <div>
            <CardTitle class="text-gray-900 dark:text-gray-50">Your Financial Documents</CardTitle>
            <CardDescription>Access and download your invoices and statements. {{ invoicesCount }} invoice(s) · {{ formatCurrency(totalInvoicesAmount) }} total</CardDescription>
          </div>
        </div>
      </CardHeader>
      <CardContent>
        <!-- Filters -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
          <div>
            <Label for="type">Type</Label>
            <select
              id="type"
              v-model="filterForm.type"
              @change="applyFilters"
              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Types</option>
              <option value="earnings">Earnings</option>
              <option value="payout">Payout</option>
              <option value="statement">Statement</option>
            </select>
          </div>
          <div>
            <Label for="status">Status</Label>
            <select
              id="status"
              v-model="filterForm.status"
              @change="applyFilters"
              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Statuses</option>
              <option value="draft">Draft</option>
              <option value="sent">Sent</option>
              <option value="paid">Paid</option>
              <option value="overdue">Overdue</option>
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
                <TableHead>Invoice Number</TableHead>
                <TableHead>Type</TableHead>
                <TableHead>Date</TableHead>
                <TableHead>Due Date</TableHead>
                <TableHead>Amount</TableHead>
                <TableHead>Status</TableHead>
                <TableHead class="text-right">Actions</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <template v-if="invoices.data && invoices.data.length > 0">
                <TableRow v-for="invoice in invoices.data" :key="invoice.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                  <TableCell class="font-medium">#{{ invoice.invoice_number }}</TableCell>
                  <TableCell>
                    <Badge variant="outline">{{ invoice.type }}</Badge>
                  </TableCell>
                  <TableCell>{{ new Date(invoice.invoice_date).toLocaleDateString() }}</TableCell>
                  <TableCell>{{ invoice.due_date ? new Date(invoice.due_date).toLocaleDateString() : 'N/A' }}</TableCell>
                  <TableCell class="font-semibold">{{ formatCurrency(invoice.total || 0) }}</TableCell>
                  <TableCell>
                    <Badge :class="cn('text-xs', getStatusBadgeClass(invoice.status))">
                      {{ invoice.status }}
                    </Badge>
                  </TableCell>
                  <TableCell class="text-right">
                    <Button variant="ghost" size="icon" @click="handleDownload(invoice.id)" title="Download">
                      <Download class="h-4 w-4" />
                    </Button>
                  </TableCell>
                </TableRow>
              </template>
              <template v-else>
                <TableRow>
                  <TableCell colspan="7" class="text-center py-8 text-gray-500">
                    No invoices or statements found.
                  </TableCell>
                </TableRow>
              </template>
            </TableBody>
          </Table>
        </div>
        
        <!-- Pagination -->
        <div v-if="invoices.links && invoices.links.length > 3" class="mt-4 flex justify-center">
          <div class="flex gap-2">
            <Button
              v-for="link in invoices.links"
              :key="link.label"
              variant="outline"
              size="sm"
              :disabled="!link.url"
              @click="link.url && inertiaRouter.visit(link.url)"
              v-html="link.label"
              :class="{ 'bg-jumia-yellow text-black': link.active }"
            />
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Generate Invoice Modal -->
    <Dialog :open="isGenerateModalOpen" @update:open="isGenerateModalOpen = false">
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Generate Invoice/Statement</DialogTitle>
          <DialogDescription>Select the date range and type to generate a new invoice or statement.</DialogDescription>
        </DialogHeader>
        <div class="grid gap-4 py-4">
          <div class="grid gap-2">
            <Label for="generate-type">Type</Label>
            <select
              id="generate-type"
              v-model="generateForm.type"
              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="earnings">Earnings Invoice</option>
              <option value="statement">Statement</option>
            </select>
          </div>
          <div class="grid gap-2">
            <Label for="generate-date-from">From Date</Label>
            <Input id="generate-date-from" type="date" v-model="generateForm.date_from" required />
          </div>
          <div class="grid gap-2">
            <Label for="generate-date-to">To Date</Label>
            <Input id="generate-date-to" type="date" v-model="generateForm.date_to" required />
          </div>
        </div>
        <DialogFooter>
          <Button variant="outline" @click="isGenerateModalOpen = false">Cancel</Button>
          <Button @click="handleGenerateInvoice" :disabled="generateForm.processing" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black">
            {{ generateForm.processing ? 'Generating...' : 'Generate' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </VendorDashboardLayout>
</template>


