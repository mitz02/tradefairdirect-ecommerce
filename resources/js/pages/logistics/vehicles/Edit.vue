<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Upload, X, ArrowLeft, Image as ImageIcon } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  vehicle: {
    type: Object,
    required: true
  }
})

const form = useForm({
  vehicle_type: props.vehicle.vehicle_type || 'bike',
  plate_number: props.vehicle.plate_number || '',
  make: props.vehicle.make || '',
  model: props.vehicle.model || '',
  year: props.vehicle.year || '',
  color: props.vehicle.color || '',
  photos: [],
  existing_photos: props.vehicle.photos || [],
  max_weight_kg: props.vehicle.max_weight_kg || '',
  load_capacity_description: props.vehicle.load_capacity_description || '',
})

const getImageUrl = (path) => {
  if (!path) return null
  if (path.startsWith('http')) return path
  return `/storage/${path}`
}

const handlePhotoChange = (event) => {
  const files = Array.from(event.target.files)
  if (files.length > 3) {
    alert('Maximum 3 photos allowed')
    return
  }
  form.photos = files
}

const removePhoto = (index) => {
  form.photos.splice(index, 1)
}

const removeExistingPhoto = (index) => {
  form.existing_photos.splice(index, 1)
}

const submit = () => {
  // Transform form to include existing_photos as JSON string for FormData
  form.transform((data) => {
    const formData = new FormData()
    
    // Add all text fields
    Object.keys(data).forEach(key => {
      if (key !== 'photos' && key !== 'existing_photos') {
        if (data[key] !== null && data[key] !== undefined) {
          formData.append(key, data[key] || '')
        }
      }
    })
    
    // Add existing_photos as JSON string
    formData.append('existing_photos', JSON.stringify(form.existing_photos))
    
    // Add new photos
    if (form.photos && form.photos.length > 0) {
      form.photos.forEach((photo) => {
        if (photo instanceof File) {
          formData.append('photos[]', photo)
        }
      })
    }
    
    return formData
  }).post(`/logistics/vehicles/${props.vehicle.id}`, {
    preserveScroll: true,
    forceFormData: true,
    _method: 'PUT',
    onSuccess: () => {
      router.visit('/logistics/vehicles')
    },
  })
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Vehicles > Edit Vehicle
        </div>
      </div>

      <Button variant="outline" @click="router.visit('/logistics/vehicles')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Vehicles
      </Button>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Edit Vehicle</h1>
        <p class="text-gray-600 dark:text-gray-400">Update your vehicle information</p>
      </div>

      <Card class="max-w-2xl border-0 shadow-lg">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white text-xl">Vehicle Information</CardTitle>
          <CardDescription>Update your vehicle details</CardDescription>
        </CardHeader>

        <CardContent>
          <form @submit.prevent="submit" class="space-y-6">
            <div>
              <Label for="vehicle_type">Vehicle Type *</Label>
              <select
                id="vehicle_type"
                v-model="form.vehicle_type"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white"
                required
              >
                <option value="bike">Bike</option>
                <option value="keke">Keke (Tricycle)</option>
                <option value="car">Car</option>
                <option value="bus">Bus</option>
                <option value="truck">Truck</option>
                <option value="bicycle">Bicycle</option>
              </select>
              <p v-if="form.errors.vehicle_type" class="text-sm text-red-500 mt-1">{{ form.errors.vehicle_type }}</p>
            </div>

            <div>
              <Label for="plate_number">Plate Number</Label>
              <Input
                id="plate_number"
                v-model="form.plate_number"
                type="text"
                placeholder="ABC 123 XY"
                :class="{ 'border-red-500': form.errors.plate_number }"
              />
              <p v-if="form.errors.plate_number" class="text-sm text-red-500 mt-1">{{ form.errors.plate_number }}</p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Not required for bicycles</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <Label for="make">Make (e.g., Honda, Toyota)</Label>
                <Input
                  id="make"
                  v-model="form.make"
                  type="text"
                  :class="{ 'border-red-500': form.errors.make }"
                />
              </div>
              <div>
                <Label for="model">Model</Label>
                <Input
                  id="model"
                  v-model="form.model"
                  type="text"
                  :class="{ 'border-red-500': form.errors.model }"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <Label for="year">Year</Label>
                <Input
                  id="year"
                  v-model="form.year"
                  type="number"
                  :min="1900"
                  :max="new Date().getFullYear()"
                  :class="{ 'border-red-500': form.errors.year }"
                />
              </div>
              <div>
                <Label for="color">Color</Label>
                <Input
                  id="color"
                  v-model="form.color"
                  type="text"
                  :class="{ 'border-red-500': form.errors.color }"
                />
              </div>
            </div>

            <div>
              <Label>Existing Photos</Label>
              <div v-if="form.existing_photos && form.existing_photos.length > 0" class="mt-2 grid grid-cols-3 gap-4">
                <div v-for="(photo, index) in form.existing_photos" :key="index" class="relative group">
                  <img
                    :src="getImageUrl(photo)"
                    :alt="`Vehicle photo ${index + 1}`"
                    class="w-full h-24 object-cover rounded border-2 border-gray-200 dark:border-gray-700"
                  />
                  <button
                    type="button"
                    @click="removeExistingPhoto(index)"
                    class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity"
                  >
                    <X class="h-3 w-3" />
                  </button>
                </div>
              </div>
              <p v-else class="text-sm text-gray-500 dark:text-gray-400 mt-2">No existing photos</p>
            </div>

            <div>
              <Label for="photos">Add New Photos (Max 3)</Label>
              <div class="mt-2">
                <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                  <div class="flex flex-col items-center justify-center pt-5 pb-6">
                    <Upload class="h-8 w-8 mb-2 text-gray-500" />
                    <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">
                      <span class="font-semibold">Click to upload</span> or drag and drop
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">JPG, PNG (MAX. 2MB each, Max 3 files)</p>
                  </div>
                  <input
                    id="photos"
                    type="file"
                    multiple
                    accept="image/*"
                    class="hidden"
                    @change="handlePhotoChange"
                  />
                </label>
                <div v-if="form.photos.length > 0" class="mt-4 grid grid-cols-3 gap-4">
                  <div v-for="(photo, index) in form.photos" :key="index" class="relative">
                    <img
                      :src="URL.createObjectURL(photo)"
                      :alt="`New photo ${index + 1}`"
                      class="w-full h-24 object-cover rounded border-2 border-gray-200 dark:border-gray-700"
                    />
                    <button
                      type="button"
                      @click="removePhoto(index)"
                      class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1"
                    >
                      <X class="h-3 w-3" />
                    </button>
                  </div>
                </div>
                <p v-if="form.errors.photos" class="text-sm text-red-500 mt-1">{{ form.errors.photos }}</p>
              </div>
            </div>

            <div>
              <Label for="max_weight_kg">Max Weight Capacity (kg)</Label>
              <Input
                id="max_weight_kg"
                v-model="form.max_weight_kg"
                type="number"
                step="0.01"
                min="0"
                :class="{ 'border-red-500': form.errors.max_weight_kg }"
              />
            </div>

            <div>
              <Label for="load_capacity_description">Load Capacity Description</Label>
              <textarea
                id="load_capacity_description"
                v-model="form.load_capacity_description"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white"
              />
            </div>

            <div class="flex gap-3">
              <Button
                type="submit"
                :disabled="form.processing"
                class="flex-1 bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white"
              >
                {{ form.processing ? 'Updating...' : 'Update Vehicle' }}
              </Button>
              <Button
                type="button"
                variant="outline"
                @click="router.visit('/logistics/vehicles')"
              >
                Cancel
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  </LogisticsDashboardLayout>
</template>

