<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Store, Search, CheckCircle, XCircle, Eye } from 'lucide-vue-next'

const props = defineProps({
  applications: {
    type: Object,
    default: () => ({})
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const searchForm = useForm({
  search: props.filters.search || '',
})

const applyFilters = () => {
  searchForm.get('/admin/vendors/applications', {
    preserveState: true,
    preserveScroll: true,
  })
}

const approveVendor = (vendorId) => {
  router.post(`/admin/vendors/${vendorId}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectVendor = (vendorId) => {
  if (confirm('Are you sure you want to reject this vendor application?')) {
    router.post(`/admin/vendors/${vendorId}/reject`, {}, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6">
        <Button @click="router.visit('/admin/vendors')" variant="outline" class="mb-4">
          ← Back to Vendors
        </Button>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Vendor Applications</h1>
        <p class="text-gray-600 dark:text-gray-400">Review and approve vendor applications</p>
      </div>

      <!-- Search -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search applications..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <Button @click="applyFilters">Search</Button>
          </div>
        </CardContent>
      </Card>

      <!-- Applications List -->
      <div class="grid gap-4">
        <Card v-for="application in applications.data" :key="application.id">
          <CardContent class="pt-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                  <Store class="h-5 w-5 text-[#F68B1E]" />
                  <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ application.store_name }}</h3>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">{{ application.store_description }}</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Owner</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ application.user?.name || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Email</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ application.user?.email || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Phone</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ application.user?.phone || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Applied</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ new Date(application.created_at).toLocaleDateString() }}</p>
                  </div>
                </div>
              </div>
              <div class="flex flex-col gap-2 ml-4">
                <Button @click="router.visit(`/admin/vendors/${application.id}`)" variant="outline" size="sm">
                  <Eye class="h-4 w-4 mr-2" />
                  View Details
                </Button>
                <Button @click="approveVendor(application.id)" class="bg-green-600 hover:bg-green-700 text-white" size="sm">
                  <CheckCircle class="h-4 w-4 mr-2" />
                  Approve
                </Button>
                <Button @click="rejectVendor(application.id)" variant="destructive" size="sm">
                  <XCircle class="h-4 w-4 mr-2" />
                  Reject
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="applications.links && applications.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in applications.links"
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
    </div>
  </AdminDashboardLayout>
</template>

