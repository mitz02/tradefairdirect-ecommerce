<script setup>
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Plus, Search } from 'lucide-vue-next'
import { ref, watch } from 'vue'

const props = defineProps({
  category: { type: Object, required: true },
  availableProducts: {
    type: Object,
    default: () => ({ data: [], current_page: 1, last_page: 1, total: 0, filters: {} }),
  },
  filters: { type: Object, default: () => ({}) },
})

const searchForm = useForm({
  search: props.filters.search || '',
})

const selectedIds = ref([])

const toggle = (id) => {
  const i = selectedIds.value.indexOf(id)
  if (i >= 0) selectedIds.value.splice(i, 1)
  else selectedIds.value.push(id)
}

const toggleAll = () => {
  if (selectedIds.value.length === props.availableProducts.data.length) {
    selectedIds.value = []
  } else {
    selectedIds.value = props.availableProducts.data.map((p) => p.id)
  }
}

const addForm = useForm({
  product_ids: [],
})

const submitAdd = () => {
  addForm.product_ids = [...selectedIds.value]
  addForm.post(`/admin/categories/${props.category.id}/products`, {
    preserveScroll: true,
    onSuccess: () => {
      router.visit(`/admin/categories/${props.category.id}`)
    },
  })
}

const applySearch = () => {
  searchForm.get(`/admin/categories/${props.category.id}/products/add`, {
    preserveState: false,
    data: { search: searchForm.search },
  })
}

watch(
  () => props.availableProducts.data,
  (data) => {
    selectedIds.value = []
  },
  { immediate: true }
)
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="flex items-center gap-4 mb-6">
        <Button variant="outline" @click="router.visit(`/admin/categories/${category.id}`)">
          <ArrowLeft class="h-4 w-4 mr-2" />
          Back to Category
        </Button>
      </div>

      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
          Add products to “{{ category.name }}”
        </h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">
          Select products below and click “Add to category”. Only products not already in this category are listed.
        </p>
      </div>

      <Card class="mb-6">
        <CardHeader>
          <CardTitle>Search products</CardTitle>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="applySearch" class="flex gap-3">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search by name, SKU or vendor..."
                class="pl-10"
              />
            </div>
            <Button type="submit">Search</Button>
          </form>
        </CardContent>
      </Card>

      <Card>
        <CardHeader class="flex flex-row items-center justify-between">
          <CardTitle>
            Available products ({{ availableProducts.total }})
          </CardTitle>
          <div class="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              @click="toggleAll"
            >
              {{ selectedIds.length === availableProducts.data.length ? 'Deselect all' : 'Select all on page' }}
            </Button>
            <Button
              :disabled="selectedIds.length === 0 || addForm.processing"
              @click="submitAdd"
            >
              <Plus class="h-4 w-4 mr-2" />
              Add {{ selectedIds.length }} to category
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div v-if="availableProducts.data.length === 0" class="text-center py-12 text-gray-500 dark:text-gray-400">
            No products found. Either all approved products are already in this category, or try a different search.
          </div>
          <div v-else class="space-y-2">
            <div
              v-for="p in availableProducts.data"
              :key="p.id"
              class="flex items-center gap-4 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800"
            >
              <label class="flex items-center gap-3 cursor-pointer flex-1">
                <input
                  type="checkbox"
                  :checked="selectedIds.includes(p.id)"
                  @change="toggle(p.id)"
                  class="rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                />
                <span class="font-medium text-gray-900 dark:text-white">{{ p.name }}</span>
                <span class="text-sm text-gray-500">SKU: {{ p.sku || '—' }}</span>
                <span class="text-sm text-gray-500">{{ p.vendor_name }}</span>
              </label>
            </div>
          </div>

          <div
            v-if="availableProducts.last_page > 1"
            class="mt-6 flex items-center justify-between border-t border-gray-200 dark:border-gray-700 pt-4"
          >
            <p class="text-sm text-gray-600 dark:text-gray-400">
              Page {{ availableProducts.current_page }} of {{ availableProducts.last_page }}
            </p>
            <div class="flex gap-2">
              <Button
                variant="outline"
                size="sm"
                :disabled="availableProducts.current_page <= 1"
                @click="router.get(
                  `/admin/categories/${category.id}/products/add`,
                  { page: availableProducts.current_page - 1, search: searchForm.search || undefined }
                )"
              >
                Previous
              </Button>
              <Button
                variant="outline"
                size="sm"
                :disabled="availableProducts.current_page >= availableProducts.last_page"
                @click="router.get(
                  `/admin/categories/${category.id}/products/add`,
                  { page: availableProducts.current_page + 1, search: searchForm.search || undefined }
                )"
              >
                Next
              </Button>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>
