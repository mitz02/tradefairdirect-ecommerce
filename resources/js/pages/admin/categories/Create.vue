<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Tag, ArrowLeft } from 'lucide-vue-next'
import { ref, computed } from 'vue'

const props = defineProps({
  parentCategories: {
    type: Array,
    default: () => []
  }
})

const form = useForm({
  name: '',
  slug: '',
  description: '',
  icon: '',
  parent_id: '',
  is_active: true,
  image: null,
})

const imagePreview = ref(null)

const isSubcategory = computed(() => {
  return form.parent_id !== '' && form.parent_id !== null
})

const handleImageChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      imagePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const submit = () => {
  form.post('/admin/categories', {
    preserveScroll: true,
    onSuccess: () => {
      router.visit('/admin/categories')
    }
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

      <Card>
        <CardHeader>
          <CardTitle>
            {{ isSubcategory 
              ? `Create a new subcategory under "${parentCategories.find(p => p.id === parseInt(form.parent_id))?.name || 'Parent Category'}"` 
              : 'Create a new category' 
            }}
          </CardTitle>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="submit" class="space-y-6">
            <div>
              <Label for="parent_id">Parent Category (Optional)</Label>
              <select
                id="parent_id"
                v-model="form.parent_id"
                class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
              >
                <option value="">None (Top-level Category)</option>
                <option
                  v-for="parent in parentCategories"
                  :key="parent.id"
                  :value="parent.id"
                >
                  {{ parent.name }}
                </option>
              </select>
              <p class="text-xs text-gray-500 mt-1">
                Leave empty to create a top-level category. Select a parent to create a subcategory.
              </p>
              <p v-if="form.errors.parent_id" class="text-red-500 text-xs mt-1">{{ form.errors.parent_id }}</p>
            </div>

            <div>
              <Label for="name">Category Name *</Label>
              <Input
                id="name"
                v-model="form.name"
                type="text"
                required
                placeholder="e.g., Cosmetics, Creams & Skincare"
              />
              <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
            </div>

            <div>
              <Label for="slug">Slug (Optional)</Label>
              <Input
                id="slug"
                v-model="form.slug"
                type="text"
                placeholder="Auto-generated from name if left empty"
              />
              <p class="text-xs text-gray-500 mt-1">URL-friendly version of the name</p>
              <p v-if="form.errors.slug" class="text-red-500 text-xs mt-1">{{ form.errors.slug }}</p>
            </div>

            <div>
              <Label for="description">Description (Optional)</Label>
              <textarea
                id="description"
                v-model="form.description"
                rows="3"
                class="w-full mt-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                placeholder="Brief description of the category"
              ></textarea>
              <p v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</p>
            </div>

            <div v-if="!isSubcategory">
              <Label for="icon">
                Bootstrap Icon Class *
                <span class="text-sm text-gray-500 ml-2">Required for parent categories</span>
              </Label>
              <Input
                id="icon"
                v-model="form.icon"
                type="text"
                :required="!isSubcategory"
                placeholder="droplet"
              />
              <p class="text-xs text-gray-500 mt-1">
                Enter Bootstrap icon class name (without 'bi' prefix, e.g., 'droplet' for bi-droplet).
                This icon will appear in the category sidebar.
              </p>
              <p v-if="form.errors.icon" class="text-red-500 text-xs mt-1">{{ form.errors.icon }}</p>
              <div v-if="form.icon" class="mt-2 text-2xl">
                <i :class="`bi bi-${form.icon}`"></i>
                <span class="text-sm ml-2 text-gray-600">Preview</span>
              </div>
            </div>

            <div v-if="!isSubcategory">
              <Label for="image">Category Image (Optional)</Label>
              <Input
                id="image"
                type="file"
                accept="image/*"
                @change="handleImageChange"
                class="mt-1"
              />
              <p class="text-xs text-gray-500 mt-1">
                Recommended: 800x600px. Image dimensions must be between 600x400px and 1000x800px.
              </p>
              <p v-if="form.errors.image" class="text-red-500 text-xs mt-1">{{ form.errors.image }}</p>
              <div v-if="imagePreview" class="mt-4">
                <img :src="imagePreview" alt="Preview" class="max-w-xs rounded-lg border border-gray-300" />
              </div>
            </div>

            <div>
              <Label class="flex items-center gap-2">
                <input
                  type="checkbox"
                  v-model="form.is_active"
                  class="rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                />
                <span>Active</span>
              </Label>
              <p class="text-xs text-gray-500 mt-1">Inactive categories won't be visible to vendors</p>
            </div>

            <div class="flex items-center gap-4">
              <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Creating...' : 'Create Category' }}
              </Button>
              <Button type="button" variant="outline" @click="router.visit('/admin/categories')">
                Cancel
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

