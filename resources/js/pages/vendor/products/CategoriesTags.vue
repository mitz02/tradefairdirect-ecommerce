<script setup>
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { PlusCircle } from 'lucide-vue-next'
import CategoryTagTable from "@/components/products/CategoryTagTable.vue"
import CategoryTagModal from "@/components/products/CategoryTagModal.vue"

const props = defineProps({
  categories: {
    type: Array,
    default: () => []
  }
})

const isModalOpen = ref(false)
const editingItem = ref(null)

// Format categories for table display
const items = computed(() => {
  return props.categories.map(cat => ({
    id: cat.id,
    name: cat.name,
    type: 'category',
    slug: cat.slug,
    description: cat.description,
    productCount: cat.products_count || 0,
    is_active: cat.is_active,
    parent_id: cat.parent_id
  }))
})

const form = useForm({
  name: '',
  slug: '',
  description: '',
  parent_id: null,
  is_active: true
})

const handleCreateItem = () => {
  editingItem.value = null
  form.reset()
  form.clearErrors()
  isModalOpen.value = true
}

const handleEditItem = (item) => {
  editingItem.value = item
  form.name = item.name
  form.slug = item.slug
  form.description = item.description || ''
  form.parent_id = item.parent_id || null
  form.is_active = item.is_active !== undefined ? item.is_active : true
  form.clearErrors()
  isModalOpen.value = true
}

const handleDeleteItem = (id) => {
  if (confirm('Are you sure you want to delete this category? This action cannot be undone.')) {
    router.delete(`/vendor/categories/${id}`, {
      preserveScroll: true,
      onSuccess: () => {
        // Success handled by Inertia
      },
      onError: (errors) => {
        if (errors.category) {
          alert(errors.category)
        }
      }
    })
  }
}

const handleSaveItem = (itemData) => {
  if (editingItem.value) {
    // Update
    form.name = itemData.name
    form.slug = itemData.slug
    form.description = itemData.description || ''
    form.parent_id = itemData.parent_id || null
    form.is_active = itemData.is_active !== undefined ? itemData.is_active : true
    
    form.put(`/vendor/categories/${editingItem.value.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        isModalOpen.value = false
        form.reset()
      }
    })
  } else {
    // Create
    form.name = itemData.name
    form.slug = itemData.slug
    form.description = itemData.description || ''
    form.parent_id = itemData.parent_id || null
    
    form.post('/vendor/categories', {
      preserveScroll: true,
      onSuccess: () => {
        isModalOpen.value = false
        form.reset()
      }
    })
  }
}
</script>

<template>
  <VendorDashboardLayout>
    <Card class="shadow-lg">
      <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle class="text-2xl font-bold tracking-tight">Categories & Tags</CardTitle>
        <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md" @click="handleCreateItem">
          <PlusCircle class="mr-2 h-4 w-4" /> Add New
        </Button>
      </CardHeader>
      <CardContent>
        <CategoryTagTable :items="items" :on-edit="handleEditItem" :on-delete="handleDeleteItem" />
      </CardContent>
    </Card>
    <CategoryTagModal
      :is-open="isModalOpen"
      :on-close="() => { isModalOpen = false; form.reset(); form.clearErrors(); }"
      :on-save="handleSaveItem"
      :initial-data="editingItem"
      :categories="categories"
    />
  </VendorDashboardLayout>
</template>


