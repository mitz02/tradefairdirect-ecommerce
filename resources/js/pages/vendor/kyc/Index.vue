<script setup>
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { useForm } from '@inertiajs/vue3'
import { Camera, Upload, AlertCircle, CheckCircle, Clock, XCircle } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  vendor: {
    type: Object,
    required: true
  }
})

const form = useForm({
  kyc_selfie: null,
  kyc_government_id_type: props.vendor.kyc_government_id_type || '',
  kyc_government_id_number: props.vendor.kyc_government_id_number || '',
  kyc_government_id_file: null,
  kyc_business_registration_file: null,
  kyc_tax_certificate_file: null,
  kyc_bank_statement_file: null,
  kyc_address_proof_file: null,
  kyc_additional_documents: [],
  kyc_full_name: props.vendor.kyc_full_name || '',
  kyc_date_of_birth: props.vendor.kyc_date_of_birth || '',
  kyc_nationality: props.vendor.kyc_nationality || '',
  kyc_business_address: props.vendor.kyc_business_address || '',
  kyc_phone_number: props.vendor.kyc_phone_number || '',
  kyc_email: props.vendor.kyc_email || '',
})

const selfiePreview = ref(props.vendor.store_logo || null)
const selfieInput = ref(null)

const captureSelfie = () => {
  selfieInput.value?.click()
}

const handleSelfieChange = (event) => {
  const file = event.target.files?.[0]
  if (file) {
    form.kyc_selfie = file
    const reader = new FileReader()
    reader.onload = (e) => {
      selfiePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const getStatusBadge = () => {
  const status = props.vendor.kyc_status
  if (status === 'approved') {
    return { icon: CheckCircle, color: 'text-green-600', bg: 'bg-green-100', text: 'Approved' }
  } else if (status === 'submitted') {
    return { icon: Clock, color: 'text-yellow-600', bg: 'bg-yellow-100', text: 'Pending Review' }
  } else if (status === 'rejected') {
    return { icon: XCircle, color: 'text-red-600', bg: 'bg-red-100', text: 'Rejected' }
  }
  return { icon: AlertCircle, color: 'text-orange-600', bg: 'bg-orange-100', text: 'Not Submitted' }
}

const statusBadge = getStatusBadge()
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">KYC Verification</h1>
        <p class="text-gray-600 dark:text-gray-400">Complete your Know Your Customer verification to start selling</p>
      </div>

      <!-- Status Badge -->
      <div v-if="vendor.kyc_status !== 'pending'" class="mb-6">
        <Card :class="statusBadge.bg">
          <CardContent class="pt-6">
            <div class="flex items-center gap-3">
              <component :is="statusBadge.icon" :class="['h-5 w-5', statusBadge.color]" />
              <div>
                <p class="font-semibold" :class="statusBadge.color">Status: {{ statusBadge.text }}</p>
                <p v-if="vendor.kyc_rejection_reason" class="text-sm text-red-700 dark:text-red-300 mt-1">
                  {{ vendor.kyc_rejection_reason }}
                </p>
                <p v-if="vendor.kyc_submitted_at" class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                  Submitted: {{ new Date(vendor.kyc_submitted_at).toLocaleString() }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <form @submit.prevent="form.post('/vendor/kyc', { forceFormData: true })" class="space-y-6">
        <!-- Selfie/Profile Photo -->
        <Card>
          <CardHeader>
            <CardTitle>Selfie/Profile Photo</CardTitle>
            <p class="text-sm text-gray-600 dark:text-gray-400">Take a clear selfie that will be used as your profile image</p>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center gap-6">
              <div class="relative">
                <div class="w-32 h-32 rounded-full border-4 border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-100 dark:bg-gray-800">
                  <img
                    v-if="selfiePreview"
                    :src="selfiePreview"
                    alt="Selfie Preview"
                    class="w-full h-full object-cover"
                  />
                  <div v-else class="w-full h-full flex items-center justify-center">
                    <Camera class="h-12 w-12 text-gray-400" />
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
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                  Please take a clear selfie showing your face. This will be used as your profile image.
                </p>
                <input
                  ref="selfieInput"
                  type="file"
                  accept="image/*"
                  capture="user"
                  @change="handleSelfieChange"
                  class="hidden"
                />
                <Button type="button" variant="outline" @click="captureSelfie">
                  <Camera class="h-4 w-4 mr-2" />
                  Take Selfie
                </Button>
              </div>
            </div>
            <p v-if="form.errors.kyc_selfie" class="text-sm text-red-600">{{ form.errors.kyc_selfie }}</p>
          </CardContent>
        </Card>

        <!-- Personal Information -->
        <Card>
          <CardHeader>
            <CardTitle>Personal Information</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="kyc_full_name">Full Name *</Label>
                <Input
                  id="kyc_full_name"
                  v-model="form.kyc_full_name"
                  required
                  placeholder="Enter your full name"
                />
                <p v-if="form.errors.kyc_full_name" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_full_name }}</p>
              </div>
              <div>
                <Label for="kyc_date_of_birth">Date of Birth *</Label>
                <Input
                  id="kyc_date_of_birth"
                  v-model="form.kyc_date_of_birth"
                  type="date"
                  required
                />
                <p v-if="form.errors.kyc_date_of_birth" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_date_of_birth }}</p>
              </div>
              <div>
                <Label for="kyc_nationality">Nationality *</Label>
                <Input
                  id="kyc_nationality"
                  v-model="form.kyc_nationality"
                  required
                  placeholder="e.g., Nigerian"
                />
                <p v-if="form.errors.kyc_nationality" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_nationality }}</p>
              </div>
              <div>
                <Label for="kyc_phone_number">Phone Number *</Label>
                <Input
                  id="kyc_phone_number"
                  v-model="form.kyc_phone_number"
                  required
                  placeholder="+234..."
                />
                <p v-if="form.errors.kyc_phone_number" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_phone_number }}</p>
              </div>
              <div class="md:col-span-2">
                <Label for="kyc_email">Email Address *</Label>
                <Input
                  id="kyc_email"
                  v-model="form.kyc_email"
                  type="email"
                  required
                  placeholder="your@email.com"
                />
                <p v-if="form.errors.kyc_email" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_email }}</p>
              </div>
              <div class="md:col-span-2">
                <Label for="kyc_business_address">Business Address *</Label>
                <textarea
                  id="kyc_business_address"
                  v-model="form.kyc_business_address"
                  required
                  rows="3"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                  placeholder="Enter your business address"
                ></textarea>
                <p v-if="form.errors.kyc_business_address" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_business_address }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Government ID -->
        <Card>
          <CardHeader>
            <CardTitle>Government ID</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="kyc_government_id_type">ID Type *</Label>
                <select
                  id="kyc_government_id_type"
                  v-model="form.kyc_government_id_type"
                  required
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                >
                  <option value="">Select ID Type</option>
                  <option value="NIN">NIN</option>
                  <option value="Drivers License">Driver's License</option>
                  <option value="Passport">International Passport</option>
                  <option value="National ID">National ID</option>
                  <option value="Voters Card">Voter's Card</option>
                </select>
                <p v-if="form.errors.kyc_government_id_type" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_government_id_type }}</p>
              </div>
              <div>
                <Label for="kyc_government_id_number">ID Number *</Label>
                <Input
                  id="kyc_government_id_number"
                  v-model="form.kyc_government_id_number"
                  required
                  placeholder="Enter ID number"
                />
                <p v-if="form.errors.kyc_government_id_number" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_government_id_number }}</p>
              </div>
              <div class="md:col-span-2">
                <Label for="kyc_government_id_file">Upload Government ID *</Label>
                <Input
                  id="kyc_government_id_file"
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  @change="form.kyc_government_id_file = $event.target.files[0]"
                  required
                />
                <p v-if="form.errors.kyc_government_id_file" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_government_id_file }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Business Documents -->
        <Card>
          <CardHeader>
            <CardTitle>Business Documents</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="space-y-4">
              <div>
                <Label for="kyc_business_registration_file">Business Registration Certificate *</Label>
                <Input
                  id="kyc_business_registration_file"
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  @change="form.kyc_business_registration_file = $event.target.files[0]"
                  required
                />
                <p v-if="form.errors.kyc_business_registration_file" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_business_registration_file }}</p>
              </div>
              <div>
                <Label for="kyc_tax_certificate_file">Tax Certificate (Optional)</Label>
                <Input
                  id="kyc_tax_certificate_file"
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  @change="form.kyc_tax_certificate_file = $event.target.files[0]"
                />
                <p v-if="form.errors.kyc_tax_certificate_file" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_tax_certificate_file }}</p>
              </div>
              <div>
                <Label for="kyc_bank_statement_file">Bank Statement (Optional)</Label>
                <Input
                  id="kyc_bank_statement_file"
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  @change="form.kyc_bank_statement_file = $event.target.files[0]"
                />
                <p v-if="form.errors.kyc_bank_statement_file" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_bank_statement_file }}</p>
              </div>
              <div>
                <Label for="kyc_address_proof_file">Address Proof *</Label>
                <Input
                  id="kyc_address_proof_file"
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  @change="form.kyc_address_proof_file = $event.target.files[0]"
                  required
                />
                <p v-if="form.errors.kyc_address_proof_file" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_address_proof_file }}</p>
              </div>
              <div>
                <Label for="kyc_additional_documents">Additional Documents (Optional)</Label>
                <Input
                  id="kyc_additional_documents"
                  type="file"
                  multiple
                  accept=".pdf,.jpg,.jpeg,.png"
                  @change="form.kyc_additional_documents = Array.from($event.target.files)"
                />
                <p v-if="form.errors.kyc_additional_documents" class="text-sm text-red-600 mt-1">{{ form.errors.kyc_additional_documents }}</p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Submit Button -->
        <div class="flex justify-end gap-4">
          <Button
            type="submit"
            :disabled="form.processing || vendor.kyc_status === 'approved'"
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
          >
            <Upload class="h-4 w-4 mr-2" />
            {{ vendor.kyc_status === 'submitted' ? 'Resubmit KYC' : 'Submit KYC' }}
          </Button>
        </div>
      </form>
    </div>
  </VendorDashboardLayout>
</template>

