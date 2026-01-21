<script setup>
import { ref, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import { User, Store, Image as ImageIcon, Mail, Phone, MapPin } from 'lucide-vue-next'

const props = defineProps({
  user: {
    type: Object,
    default: () => ({
      name: '',
      email: '',
      phone: '',
      address: '',
    })
  },
  vendor: {
    type: Object,
    default: () => ({
      store_name: '',
      store_description: '',
      store_logo: ''
    })
  }
})

const form = useForm({
  name: props.user?.name || '',
  email: props.user?.email || '',
  phone: props.user?.phone || '',
  address: props.user?.address || '',
  store_name: props.vendor?.store_name || '',
  store_description: props.vendor?.store_description || '',
  store_logo: null,
})

const logoPreview = ref(props.vendor?.store_logo ? `/storage/${props.vendor.store_logo}` : null)
const logoFile = ref(null)

const handleLogoChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    // Validate file type
    if (!file.type.startsWith('image/')) {
      toast.error('Please select an image file')
      return
    }
    
    // Validate file size (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
      toast.error('Image size must be less than 2MB')
      return
    }
    
    form.store_logo = file
    logoFile.value = file
    
    // Create preview
    const reader = new FileReader()
    reader.onload = (e) => {
      logoPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleSubmit = () => {
  form.patch('/vendor/profile', {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => {
      toast.success('Profile updated successfully!')
      // Reset logo file input
      logoFile.value = null
    },
    onError: (errors) => {
      toast.error('Failed to update profile. Please check the form.')
    }
  })
}

const removeLogo = () => {
  form.store_logo = null
  logoFile.value = null
  logoPreview.value = null
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Profile Settings</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">Update your personal and store information</p>
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-6">
        <!-- Personal Information -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <User class="h-5 w-5" />
              Personal Information
            </CardTitle>
            <CardDescription>Your personal details</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="name">Full Name *</Label>
                <Input 
                  id="name" 
                  v-model="form.name" 
                  required
                  :class="{ 'border-red-500': form.errors.name }"
                />
                <p v-if="form.errors.name" class="text-sm text-red-500 mt-1">{{ form.errors.name }}</p>
              </div>
              <div>
                <Label for="email" class="flex items-center gap-2">
                  <Mail class="h-4 w-4" />
                  Email Address *
                </Label>
                <Input 
                  id="email" 
                  type="email" 
                  v-model="form.email" 
                  required
                  :class="{ 'border-red-500': form.errors.email }"
                />
                <p v-if="form.errors.email" class="text-sm text-red-500 mt-1">{{ form.errors.email }}</p>
              </div>
              <div>
                <Label for="phone" class="flex items-center gap-2">
                  <Phone class="h-4 w-4" />
                  Phone Number
                </Label>
                <Input 
                  id="phone" 
                  type="tel" 
                  v-model="form.phone"
                  :class="{ 'border-red-500': form.errors.phone }"
                />
                <p v-if="form.errors.phone" class="text-sm text-red-500 mt-1">{{ form.errors.phone }}</p>
              </div>
              <div>
                <Label for="address" class="flex items-center gap-2">
                  <MapPin class="h-4 w-4" />
                  Address
                </Label>
                <Input 
                  id="address" 
                  v-model="form.address"
                  :class="{ 'border-red-500': form.errors.address }"
                />
                <p v-if="form.errors.address" class="text-sm text-red-500 mt-1">{{ form.errors.address }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Store Information -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Store class="h-5 w-5" />
              Store Information
            </CardTitle>
            <CardDescription>Your store details</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <Label for="store_name">Store Name *</Label>
              <Input 
                id="store_name" 
                v-model="form.store_name" 
                required
                :class="{ 'border-red-500': form.errors.store_name }"
              />
              <p v-if="form.errors.store_name" class="text-sm text-red-500 mt-1">{{ form.errors.store_name }}</p>
            </div>
            <div>
              <Label for="store_description">Store Description</Label>
              <Textarea 
                id="store_description" 
                v-model="form.store_description" 
                rows="4"
                placeholder="Tell customers about your store..."
                :class="{ 'border-red-500': form.errors.store_description }"
              />
              <p v-if="form.errors.store_description" class="text-sm text-red-500 mt-1">{{ form.errors.store_description }}</p>
            </div>
          </CardContent>
        </Card>

        <!-- Store Logo -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <ImageIcon class="h-5 w-5" />
              Store Logo
            </CardTitle>
            <CardDescription>Upload your store logo (max 2MB, recommended: 300x300px)</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <Label for="store_logo">Logo Image</Label>
              <Input 
                id="store_logo" 
                type="file" 
                accept="image/*"
                @change="handleLogoChange"
                :class="{ 'border-red-500': form.errors.store_logo }"
              />
              <p class="text-xs text-gray-500 mt-1">Accepted formats: JPG, PNG, GIF. Max size: 2MB</p>
              <p v-if="form.errors.store_logo" class="text-sm text-red-500 mt-1">{{ form.errors.store_logo }}</p>
            </div>
            
            <!-- Logo Preview -->
            <div v-if="logoPreview" class="mt-4">
              <Label>Logo Preview</Label>
              <div class="mt-2 flex items-center gap-4 p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800">
                <div class="relative">
                  <img 
                    :src="logoPreview" 
                    alt="Store Logo Preview" 
                    class="h-24 w-24 object-contain border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 p-2"
                  />
                </div>
                <div class="flex-1">
                  <p class="text-sm font-medium text-gray-900 dark:text-white">Current Logo</p>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    {{ logoFile ? logoFile.name : 'Existing logo' }}
                  </p>
                </div>
                <Button 
                  type="button"
                  variant="outline"
                  size="sm"
                  @click="removeLogo"
                  class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                >
                  Remove
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Action Buttons -->
        <div class="flex justify-end gap-2">
          <Button 
            type="button" 
            variant="outline" 
            @click="() => router.visit('/vendor/dashboard')"
          >
            Cancel
          </Button>
          <Button 
            type="submit" 
            :disabled="form.processing"
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white"
          >
            {{ form.processing ? 'Saving...' : 'Save Changes' }}
          </Button>
        </div>
      </form>
    </div>
  </VendorDashboardLayout>
</template>
