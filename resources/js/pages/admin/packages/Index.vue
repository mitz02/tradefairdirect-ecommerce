<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Badge from "@/components/ui/badge.vue"
import { toast } from 'vue-sonner'

const props = defineProps({
  packages: {
    type: Object,
    required: true
  }
})

const handleDelete = (packageId, packageName) => {
  if (confirm(`Are you sure you want to delete the "${packageName}" package? This action cannot be undone.`)) {
    router.delete(`/admin/packages/${packageId}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Package deleted successfully.')
      },
      onError: (errors) => {
        if (errors.package) {
          toast.error(errors.package)
        } else {
          toast.error('Failed to delete package.')
        }
      }
    })
  }
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="space-y-6">
      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Vendor Subscription Packages</h1>
          <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Manage subscription packages and pricing</p>
        </div>
        <Button @click="router.visit('/admin/packages/create')" class="bg-orange-500 hover:bg-orange-600">
          <i class="bi bi-plus-circle mr-2"></i>
          Create Package
        </Button>
      </div>

      <!-- Packages List -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card 
          v-for="pkg in packages.data || packages" 
          :key="pkg.id"
          class="shadow-lg hover:shadow-xl transition-shadow"
        >
          <CardHeader>
            <div class="flex items-center justify-between">
              <CardTitle class="text-xl text-gray-900 dark:text-gray-50">{{ pkg.name }}</CardTitle>
              <Badge :class="pkg.is_active ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'">
                {{ pkg.is_active ? 'Active' : 'Inactive' }}
              </Badge>
            </div>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Monthly Price</p>
              <p class="text-2xl font-bold text-gray-900 dark:text-gray-50">₦{{ parseFloat(pkg.monthly_price).toLocaleString() }}</p>
            </div>
            
            <div>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Product Limit</p>
              <p class="text-xl font-semibold text-gray-900 dark:text-gray-50">{{ pkg.product_limit }} products</p>
            </div>

            <div v-if="pkg.description" class="text-sm text-gray-600 dark:text-gray-400">
              {{ pkg.description }}
            </div>

            <div v-if="pkg.features && pkg.features.length > 0" class="space-y-1">
              <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Features:</p>
              <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                <li v-for="(feature, index) in pkg.features" :key="index" class="flex items-start">
                  <i class="bi bi-check-circle-fill text-green-500 mr-2 mt-0.5"></i>
                  <span>{{ feature }}</span>
                </li>
              </ul>
            </div>

            <div class="flex gap-2 pt-4 border-t">
              <Button
                variant="outline"
                @click="router.visit(`/admin/packages/${pkg.id}/edit`)"
                class="flex-1"
              >
                <i class="bi bi-pencil mr-2"></i>
                Edit
              </Button>
              <Button
                variant="destructive"
                @click="handleDelete(pkg.id, pkg.name)"
                class="flex-1"
              >
                <i class="bi bi-trash mr-2"></i>
                Delete
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="packages.links && packages.links.length > 3" class="flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in packages.links"
            :key="link.label"
            variant="outline"
            size="sm"
            :disabled="!link.url"
            @click="link.url && router.visit(link.url)"
            v-html="link.label"
            :class="{ 'bg-orange-500 text-white border-orange-500 hover:bg-orange-600': link.active }"
          />
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

