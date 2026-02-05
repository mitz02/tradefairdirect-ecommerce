<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Tag, ArrowLeft, Edit, Trash2, Plus } from 'lucide-vue-next'

const props = defineProps({
  category: {
    type: Object,
    required: true
  },
  productsInCategory: {
    type: Array,
    default: () => []
  }
})

const deleteCategory = () => {
  if (confirm(`Are you sure you want to delete "${props.category.name}"? This action cannot be undone.`)) {
    router.delete(`/admin/categories/${props.category.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        router.visit('/admin/categories')
      }
    })
  }
}

const removeProduct = (productId) => {
  if (!confirm('Remove this product from the category?')) return
  router.delete(`/admin/categories/${props.category.id}/products/${productId}`, {
    preserveScroll: true
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/categories')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Categories
      </Button>

      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ category.name }}</h1>
          <p class="text-gray-600 dark:text-gray-400">Category Details</p>
        </div>
        <div class="flex items-center gap-2">
          <Button @click="router.visit(`/admin/categories/${category.id}/edit`)">
            <Edit class="h-4 w-4 mr-2" />
            Edit
          </Button>
          <Button variant="outline" @click="deleteCategory" class="text-red-600 hover:text-red-700">
            <Trash2 class="h-4 w-4 mr-2" />
            Delete
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card>
          <CardHeader>
            <CardTitle>Category Information</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Name</label>
              <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ category.name }}</p>
            </div>

            <div>
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Slug</label>
              <p class="text-gray-900 dark:text-white">{{ category.slug }}</p>
            </div>

            <div>
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Description</label>
              <p class="text-gray-900 dark:text-white">{{ category.description || 'No description' }}</p>
            </div>

            <div v-if="category.icon">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Icon</label>
              <div class="flex items-center gap-2 mt-1">
                <i :class="`bi bi-${category.icon} text-2xl`"></i>
                <span class="text-gray-900 dark:text-white">{{ category.icon }}</span>
              </div>
            </div>

            <div>
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</label>
              <span
                :class="[
                  'inline-block px-3 py-1 rounded-full text-sm font-medium mt-1',
                  category.is_active
                    ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                    : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                ]"
              >
                {{ category.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>

            <div v-if="category.parent">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Parent Category</label>
              <p class="text-gray-900 dark:text-white">{{ category.parent.name }}</p>
            </div>

            <div v-if="category.created_by">
              <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Created By</label>
              <p class="text-gray-900 dark:text-white">{{ category.created_by?.name || 'System' }}</p>
            </div>
          </CardContent>
        </Card>

        <Card v-if="category.image">
          <CardHeader>
            <CardTitle>Category Image</CardTitle>
          </CardHeader>
          <CardContent>
            <img
              :src="`/storage/${category.image}`"
              :alt="category.name"
              class="w-full rounded-lg border border-gray-300 dark:border-gray-700"
            />
          </CardContent>
        </Card>
      </div>

      <Card v-if="category.children && category.children.length > 0" class="mt-6">
        <CardHeader>
          <CardTitle>Subcategories ({{ category.children.length }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-2">
            <div
              v-for="child in category.children"
              :key="child.id"
              class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-800"
            >
              <div>
                <h3 class="font-medium text-gray-900 dark:text-white">{{ child.name }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ child.description || 'No description' }}</p>
              </div>
              <div class="flex items-center gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  @click="router.visit(`/admin/categories/${child.id}/edit`)"
                >
                  <Edit class="h-4 w-4" />
                </Button>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card class="mt-6">
        <CardHeader class="flex flex-row items-center justify-between">
          <CardTitle>Products in this category ({{ productsInCategory.length }})</CardTitle>
          <Button
            size="sm"
            @click="router.visit(`/admin/categories/${category.id}/products/add`)"
          >
            <Plus class="h-4 w-4 mr-2" />
            Add products
          </Button>
        </CardHeader>
        <CardContent>
          <p class="text-gray-600 dark:text-gray-400 mb-4">
            Manage which products belong to this category. You cannot delete the category until all products are removed or reassigned.
          </p>
          <div v-if="productsInCategory.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
            No products in this category. Click “Add products” to assign products.
          </div>
          <div v-else class="space-y-2">
            <div
              v-for="row in productsInCategory"
              :key="row.id"
              class="flex items-center justify-between p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800"
            >
              <div>
                <p class="font-medium text-gray-900 dark:text-white">{{ row.product_name }}</p>
                <p class="text-sm text-gray-500">{{ row.vendor_name }}</p>
              </div>
              <div class="flex items-center gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  @click="router.visit(`/admin/products/${row.product_id}`)"
                >
                  View product
                </Button>
                <Button
                  variant="outline"
                  size="sm"
                  class="text-red-600 hover:text-red-700 hover:bg-red-50"
                  @click="removeProduct(row.product_id)"
                >
                  <Trash2 class="h-4 w-4" />
                </Button>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

