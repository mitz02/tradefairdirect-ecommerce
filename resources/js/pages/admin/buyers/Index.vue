<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Users, Search, Eye, Ban, UserCheck } from 'lucide-vue-next'

const props = defineProps({
  buyers: {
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
  searchForm.get('/admin/buyers', {
    preserveState: true,
    preserveScroll: true,
  })
}

const banBuyer = (buyerId) => {
  if (confirm('Are you sure you want to ban this buyer?')) {
    router.post(`/admin/buyers/${buyerId}/ban`, {}, {
      preserveScroll: true,
    })
  }
}

const unbanBuyer = (buyerId) => {
  router.post(`/admin/buyers/${buyerId}/unban`, {}, {
    preserveScroll: true,
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Buyers Management</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage all buyers on the platform</p>
        </div>
        <Button @click="router.visit('/admin/buyers/job-applications')" variant="outline">
          <UserCheck class="h-4 w-4 mr-2" />
          Job Applications
        </Button>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search buyers..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <Button @click="applyFilters">Search</Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Buyers ({{ buyers.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Name</th>
                  <th class="text-left p-3 text-sm font-medium">Email</th>
                  <th class="text-left p-3 text-sm font-medium">Phone</th>
                  <th class="text-left p-3 text-sm font-medium">Role</th>
                  <th class="text-left p-3 text-sm font-medium">Joined</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="buyer in buyers.data" :key="buyer.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ buyer.name }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ buyer.email }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ buyer.phone || 'N/A' }}</td>
                  <td class="p-3">
                    <span :class="[
                      'px-2 py-1 rounded-full text-xs font-medium',
                      buyer.role === 'banned' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'
                    ]">
                      {{ buyer.role }}
                    </span>
                  </td>
                  <td class="p-3 text-sm text-gray-500">{{ new Date(buyer.created_at).toLocaleDateString() }}</td>
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Button @click="router.visit(`/admin/buyers/${buyer.id}`)" variant="ghost" size="sm">
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="buyer.role !== 'banned'"
                        @click="banBuyer(buyer.id)"
                        variant="ghost"
                        size="sm"
                        class="text-red-600 hover:text-red-700"
                      >
                        <Ban class="h-4 w-4" />
                      </Button>
                      <Button
                        v-else
                        @click="unbanBuyer(buyer.id)"
                        variant="ghost"
                        size="sm"
                        class="text-green-600 hover:text-green-700"
                      >
                        <UserCheck class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="buyers.links && buyers.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in buyers.links"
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
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

