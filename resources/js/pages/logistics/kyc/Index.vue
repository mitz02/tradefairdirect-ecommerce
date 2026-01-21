<script setup>
import { useForm } from '@inertiajs/vue3'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { Upload, FileText, User, MapPin, Camera } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  logisticsUser: {
    type: Object,
    default: null
  }
})

const form = useForm({
  government_id_type: props.logisticsUser?.government_id_type || '',
  government_id_number: props.logisticsUser?.government_id_number || '',
  government_id_file: null,
  profile_photo: null,
  vehicle_documents: [],
  delivery_coverage: props.logisticsUser?.delivery_coverage || 'lagos_only',
})

const selfiePreview = ref(props.logisticsUser?.profile_photo || null)
const selfieInput = ref(null)

const captureSelfie = () => {
  selfieInput.value?.click()
}

const handleSelfieChange = (event) => {
  const file = event.target.files?.[0]
  if (file) {
    form.profile_photo = file
    const reader = new FileReader()
    reader.onload = (e) => {
      selfiePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const submit = () => {
  form.post('/logistics/kyc', {
    preserveScroll: true,
    forceFormData: true,
  })
}

const handleFileChange = (field, event) => {
  const file = event.target.files[0]
  if (file) {
    if (field === 'vehicle_documents') {
      form.vehicle_documents = Array.from(event.target.files)
    } else {
      form[field] = file
    }
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-900 px-4 py-12">
    <div class="w-full max-w-2xl">
      <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-50 mb-2">KYC Verification</h1>
        <p class="text-gray-600 dark:text-gray-400">Complete your verification to start accepting orders</p>
      </div>

      <Card class="shadow-xl">
        <CardHeader>
          <CardTitle>Identity Verification</CardTitle>
          <CardDescription>Upload your documents for admin approval</CardDescription>
        </CardHeader>

        <CardContent>
          <form @submit.prevent="submit" class="space-y-6">
            <!-- Government ID -->
            <div class="space-y-4">
              <div>
                <Label for="government_id_type">Government ID Type *</Label>
                <select
                  id="government_id_type"
                  v-model="form.government_id_type"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                  required
                >
                  <option value="">Select ID Type</option>
                  <option value="NIN">NIN Slip</option>
                  <option value="Driver License">Driver's License</option>
                  <option value="International Passport">International Passport</option>
                  <option value="Voter Card">Voter Card</option>
                </select>
                <p v-if="form.errors.government_id_type" class="text-sm text-red-500 mt-1">{{ form.errors.government_id_type }}</p>
              </div>

              <div>
                <Label for="government_id_number">Government ID Number *</Label>
                <Input
                  id="government_id_number"
                  v-model="form.government_id_number"
                  type="text"
                  required
                  :class="{ 'border-red-500': form.errors.government_id_number }"
                />
                <p v-if="form.errors.government_id_number" class="text-sm text-red-500 mt-1">{{ form.errors.government_id_number }}</p>
              </div>

              <div>
                <Label for="government_id_file">Upload Government ID *</Label>
                <div class="mt-2">
                  <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700">
                    <div class="flex flex-col items-center justify-center pt-5 pb-6">
                      <FileText class="h-8 w-8 mb-2 text-gray-500" />
                      <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">
                        <span class="font-semibold">Click to upload</span> or drag and drop
                      </p>
                      <p class="text-xs text-gray-500 dark:text-gray-400">PDF, JPG, PNG (MAX. 5MB)</p>
                    </div>
                    <input
                      id="government_id_file"
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      class="hidden"
                      @change="handleFileChange('government_id_file', $event)"
                    />
                  </label>
                  <p v-if="form.government_id_file" class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Selected: {{ form.government_id_file.name }}
                  </p>
                  <p v-if="form.errors.government_id_file" class="text-sm text-red-500 mt-1">{{ form.errors.government_id_file }}</p>
                </div>
              </div>
            </div>

            <!-- Selfie/Profile Photo -->
            <div>
              <Label for="profile_photo">Selfie/Profile Photo *</Label>
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Take a clear selfie that will be used as your profile image</p>
              <div class="mt-2 flex items-center gap-6">
                <div class="relative">
                  <div class="w-32 h-32 rounded-full border-4 border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-100 dark:bg-gray-800">
                    <img
                      v-if="selfiePreview"
                      :src="selfiePreview"
                      alt="Selfie Preview"
                      class="w-full h-full object-cover"
                    />
                    <div v-else class="w-full h-full flex items-center justify-center">
                      <User class="h-12 w-12 text-gray-400" />
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="captureSelfie"
                    class="absolute bottom-0 right-0 bg-[#F68B1E] text-white rounded-full p-2 hover:bg-[#F68B1E]/90"
                  >
                    <Camera class="h-4 w-4" />
                  </button>
                </div>
                <div class="flex-1">
                  <input
                    ref="selfieInput"
                    id="profile_photo"
                    type="file"
                    accept="image/*"
                    capture="user"
                    class="hidden"
                    @change="handleSelfieChange"
                  />
                  <Button type="button" variant="outline" @click="captureSelfie">
                    <Camera class="h-4 w-4 mr-2" />
                    Take Selfie
                  </Button>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                    Please take a clear selfie showing your face. This will be used as your profile image.
                  </p>
                </div>
              </div>
              <p v-if="form.profile_photo" class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                Selected: {{ form.profile_photo.name }}
              </p>
              <p v-if="form.errors.profile_photo" class="text-sm text-red-500 mt-1">{{ form.errors.profile_photo }}</p>
            </div>

            <!-- Vehicle Documents (Optional) -->
            <div>
              <Label for="vehicle_documents">Vehicle Documents (Optional)</Label>
              <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Upload vehicle registration, insurance, etc. (Max 5 files)</p>
              <div class="mt-2">
                <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700">
                  <div class="flex flex-col items-center justify-center pt-5 pb-6">
                    <Upload class="h-8 w-8 mb-2 text-gray-500" />
                    <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">
                      <span class="font-semibold">Click to upload</span> multiple files
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">PDF, JPG, PNG (MAX. 5MB each)</p>
                  </div>
                  <input
                    id="vehicle_documents"
                    type="file"
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="hidden"
                    @change="handleFileChange('vehicle_documents', $event)"
                  />
                </label>
                <p v-if="form.vehicle_documents.length > 0" class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                  Selected: {{ form.vehicle_documents.length }} file(s)
                </p>
              </div>
            </div>

            <!-- Delivery Coverage -->
            <div>
              <Label for="delivery_coverage">Delivery Coverage *</Label>
              <select
                id="delivery_coverage"
                v-model="form.delivery_coverage"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                required
              >
                <option value="lagos_only">Lagos Only</option>
                <option value="southwest">Southwest States</option>
                <option value="nationwide">Nationwide</option>
              </select>
              <p v-if="form.errors.delivery_coverage" class="text-sm text-red-500 mt-1">{{ form.errors.delivery_coverage }}</p>
            </div>

            <Button
              type="submit"
              :disabled="form.processing"
              class="w-full bg-[#F68B1E] hover:bg-[#F68B1E]/90"
            >
              {{ form.processing ? 'Submitting...' : 'Submit KYC Documents' }}
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  </div>
</template>

