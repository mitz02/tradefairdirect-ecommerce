<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Tag, Search, Plus, Edit, Trash2, Eye, ChevronDown, ChevronRight } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  parentCategories: {
    type: Array,
    default: () => []
  },
  allParentCategories: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const searchForm = useForm({
  search: props.filters.search || '',
  is_active: props.filters.is_active ?? '',
})

const expandedCategories = ref([])

const toggleCategory = (categoryId) => {
  const index = expandedCategories.value.indexOf(categoryId)
  if (index > -1) {
    expandedCategories.value.splice(index, 1)
  } else {
    expandedCategories.value.push(categoryId)
  }
}

const isExpanded = (categoryId) => {
  return expandedCategories.value.includes(categoryId)
}

const applyFilters = () => {
  searchForm.get('/admin/categories', {
    preserveState: true,
    preserveScroll: true,
  })
}

const deleteCategory = (categoryId, categoryName) => {
  if (confirm(`Are you sure you want to delete "${categoryName}"? This action cannot be undone.`)) {
    router.delete(`/admin/categories/${categoryId}`, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Categories Management</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage product categories and subcategories</p>
        </div>
        <Button @click="router.visit('/admin/categories/create')">
          <Plus class="h-4 w-4 mr-2" />
          Create Category
        </Button>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search categories..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <select
              v-model="searchForm.is_active"
              @change="applyFilters"
              class="w-48 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
            >
              <option value="">All Status</option>
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </select>
            <Button @click="applyFilters">Filter</Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Categories ({{ parentCategories.length }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="space-y-4">
            <div
              v-for="category in parentCategories"
              :key="category.id"
              class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden"
            >
              <!-- Parent Category -->
              <div class="bg-gray-50 dark:bg-gray-800 p-4 flex items-center justify-between">
                <div class="flex items-center gap-4 flex-1">
                  <button
                    @click="toggleCategory(category.id)"
                    class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                  >
                    <ChevronRight
                      v-if="!isExpanded(category.id)"
                      class="h-5 w-5 transition-transform"
                    />
                    <ChevronDown
                      v-else
                      class="h-5 w-5 transition-transform"
                    />
                  </button>
                  <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-blue-500 to-purple-500 flex items-center justify-center flex-shrink-0">
                    <i v-if="category.icon" :class="`bi bi-${category.icon} text-white text-xl`"></i>
                    <Tag v-else class="h-6 w-6 text-white" />
                  </div>
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-white">{{ category.name }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ category.description || 'No description' }}</p>
                    <div class="flex items-center gap-4 mt-1">
                      <span class="text-xs text-gray-500">
                        {{ category.children_count || 0 }} subcategories
                      </span>
                      <span class="text-xs text-gray-500">
                        {{ category.products_count || 0 }} products
                      </span>
                      <span
                        :class="[
                          'px-2 py-0.5 rounded-full text-xs font-medium',
                          category.is_active
                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                            : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                        ]"
                      >
                        {{ category.is_active ? 'Active' : 'Inactive' }}
                      </span>
                    </div>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <Button
                    variant="outline"
                    size="sm"
                    @click="router.visit(`/admin/categories/${category.id}`)"
                  >
                    <Eye class="h-4 w-4" />
                  </Button>
                  <Button
                    variant="outline"
                    size="sm"
                    @click="router.visit(`/admin/categories/${category.id}/edit`)"
                  >
                    <Edit class="h-4 w-4" />
                  </Button>
                  <Button
                    variant="outline"
                    size="sm"
                    @click="deleteCategory(category.id, category.name)"
                    class="text-red-600 hover:text-red-700"
                  >
                    <Trash2 class="h-4 w-4" />
                  </Button>
                </div>
              </div>

              <!-- Subcategories -->
              <div
                v-if="isExpanded(category.id) && category.children && category.children.length > 0"
                class="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700"
              >
                <div
                  v-for="subcategory in category.children"
                  :key="subcategory.id"
                  class="p-4 pl-16 border-b border-gray-100 dark:border-gray-800 last:border-b-0 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-800"
                >
                  <div class="flex items-center gap-4 flex-1">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-green-500 to-teal-500 flex items-center justify-center flex-shrink-0">
                      <Tag class="h-4 w-4 text-white" />
                    </div>
                    <div class="flex-1">
                      <h4 class="font-medium text-gray-900 dark:text-white">{{ subcategory.name }}</h4>
                      <p class="text-sm text-gray-500 dark:text-gray-400">{{ subcategory.description || 'No description' }}</p>
                      <div class="flex items-center gap-4 mt-1">
                        <span class="text-xs text-gray-500">
                          {{ subcategory.products_count || 0 }} products
                        </span>
                        <span
                          :class="[
                            'px-2 py-0.5 rounded-full text-xs font-medium',
                            subcategory.is_active
                              ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                              : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                          ]"
                        >
                          {{ subcategory.is_active ? 'Active' : 'Inactive' }}
                        </span>
                      </div>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <Button
                      variant="outline"
                      size="sm"
                      @click="router.visit(`/admin/categories/${subcategory.id}`)"
                    >
                      <Eye class="h-4 w-4" />
                    </Button>
                    <Button
                      variant="outline"
                      size="sm"
                      @click="router.visit(`/admin/categories/${subcategory.id}/edit`)"
                    >
                      <Edit class="h-4 w-4" />
                    </Button>
                    <Button
                      variant="outline"
                      size="sm"
                      @click="deleteCategory(subcategory.id, subcategory.name)"
                      class="text-red-600 hover:text-red-700"
                    >
                      <Trash2 class="h-4 w-4" />
                    </Button>
                  </div>
                </div>
              </div>
              <div
                v-else-if="isExpanded(category.id) && (!category.children || category.children.length === 0)"
                class="p-4 pl-16 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 text-sm"
              >
                No subcategories
              </div>
            </div>

            <div v-if="parentCategories.length === 0" class="text-center py-12 text-gray-500 dark:text-gray-400">
              <Tag class="h-12 w-12 mx-auto mb-4 text-gray-300" />
              <p>No categories found</p>
              <Button @click="router.visit('/admin/categories/create')" class="mt-4">
                <Plus class="h-4 w-4 mr-2" />
                Create First Category
              </Button>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

