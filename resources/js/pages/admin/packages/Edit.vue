<script setup>
import { ref, onMounted } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import Button from "@/components/ui/button.vue"
import Switch from "@/components/ui/switch.vue"
import { toast } from 'vue-sonner'

const props = defineProps({
  package: {
    type: Object,
    required: true
  }
})

const form = useForm({
  name: props.package?.name || '',
  slug: props.package?.slug || '',
  description: props.package?.description || '',
  monthly_price: props.package?.monthly_price ? parseFloat(props.package.monthly_price) : 0,
  product_limit: props.package?.product_limit || 10,
  is_active: props.package?.is_active ?? true,
  sort_order: props.package?.sort_order || 0,
  features: props.package?.features || [],
})

const featureInput = ref('')

const addFeature = () => {
  if (featureInput.value.trim()) {
    form.features.push(featureInput.value.trim())
    featureInput.value = ''
  }
}

const removeFeature = (index) => {
  form.features.splice(index, 1)
}

const handleSubmit = () => {
  form.put(`/admin/packages/${props.package.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Package updated successfully!')
    },
    onError: (errors) => {
      toast.error('Please fix the errors and try again.')
    }
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="space-y-6">
      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Edit Package</h1>
          <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Update subscription package settings</p>
        </div>
        <Button variant="outline" @click="$router.visit('/admin/packages')">
          <i class="bi bi-arrow-left mr-2"></i>
          Back to Packages
        </Button>
      </div>

      <form @submit.prevent="handleSubmit">
        <Card class="shadow-lg">
          <CardHeader>
            <CardTitle>Package Details</CardTitle>
            <CardDescription>Configure the subscription package settings</CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <!-- Name -->
            <div class="space-y-2">
              <Label for="name">Package Name *</Label>
              <Input
                id="name"
                v-model="form.name"
                placeholder="e.g., Basic, Professional, Enterprise"
                :error="form.errors.name"
                required
              />
            </div>

            <!-- Slug -->
            <div class="space-y-2">
              <Label for="slug">URL Slug</Label>
              <Input
                id="slug"
                v-model="form.slug"
                placeholder="Auto-generated from name"
                :error="form.errors.slug"
              />
              <p class="text-xs text-gray-500">Leave empty to auto-generate from package name</p>
            </div>

            <!-- Description -->
            <div class="space-y-2">
              <Label for="description">Description</Label>
              <Textarea
                id="description"
                v-model="form.description"
                rows="3"
                placeholder="Brief description of the package"
                :error="form.errors.description"
              />
            </div>

            <!-- Monthly Price -->
            <div class="space-y-2">
              <Label for="monthly_price">Monthly Price (₦) *</Label>
              <Input
                id="monthly_price"
                v-model="form.monthly_price"
                type="number"
                min="0"
                step="0.01"
                placeholder="0.00"
                :error="form.errors.monthly_price"
                required
              />
            </div>

            <!-- Product Limit -->
            <div class="space-y-2">
              <Label for="product_limit">Product Limit *</Label>
              <Input
                id="product_limit"
                v-model="form.product_limit"
                type="number"
                min="1"
                placeholder="10"
                :error="form.errors.product_limit"
                required
              />
              <p class="text-xs text-gray-500">Maximum number of products vendors can upload with this package</p>
            </div>

            <!-- Sort Order -->
            <div class="space-y-2">
              <Label for="sort_order">Sort Order</Label>
              <Input
                id="sort_order"
                v-model="form.sort_order"
                type="number"
                min="0"
                placeholder="0"
                :error="form.errors.sort_order"
              />
              <p class="text-xs text-gray-500">Lower numbers appear first</p>
            </div>

            <!-- Is Active -->
            <div class="flex items-center justify-between">
              <div class="space-y-0.5">
                <Label>Active Status</Label>
                <p class="text-sm text-gray-600 dark:text-gray-400">Make this package available for subscription</p>
              </div>
              <Switch v-model:checked="form.is_active" />
            </div>

            <!-- Features -->
            <div class="space-y-2">
              <Label>Features</Label>
              <div class="flex gap-2">
                <Input
                  v-model="featureInput"
                  placeholder="Add a feature"
                  @keyup.enter.prevent="addFeature"
                  class="flex-1"
                />
                <Button type="button" @click="addFeature" variant="outline">
                  <i class="bi bi-plus mr-2"></i>
                  Add
                </Button>
              </div>
              <div v-if="form.features.length > 0" class="flex flex-wrap gap-2 mt-2">
                <Badge
                  v-for="(feature, index) in form.features"
                  :key="index"
                  variant="secondary"
                  class="flex items-center group"
                >
                  {{ feature }}
                  <i 
                    class="bi bi-x-circle ml-2 cursor-pointer opacity-0 group-hover:opacity-100 transition-opacity" 
                    @click="removeFeature(index)"
                  ></i>
                </Badge>
              </div>
            </div>

            <!-- Form Actions -->
            <div class="flex gap-4 pt-4 border-t">
              <Button type="submit" :disabled="form.processing" class="bg-orange-500 hover:bg-orange-600">
                <span v-if="form.processing">Updating...</span>
                <span v-else>Update Package</span>
              </Button>
              <Button type="button" variant="outline" @click="$router.visit('/admin/packages')">
                Cancel
              </Button>
            </div>
          </CardContent>
        </Card>
      </form>
    </div>
  </AdminDashboardLayout>
</template>

