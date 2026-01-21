<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Textarea from "@/components/ui/textarea.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, CheckCircle, XCircle, Download, Eye, Store, User, FileText } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  vendor: {
    type: Object,
    required: true
  }
})

const approveForm = useForm({
  notes: '',
})

const rejectForm = useForm({
  rejection_reason: '',
  notes: '',
})

const showApproveModal = ref(false)
const showRejectModal = ref(false)

const approveKyc = () => {
  approveForm.post(`/admin/kyc/vendors/${props.vendor.id}/approve`, {
    preserveScroll: true,
    onSuccess: () => {
      showApproveModal.value = false
      approveForm.reset()
    }
  })
}

const rejectKyc = () => {
  rejectForm.post(`/admin/kyc/vendors/${props.vendor.id}/reject`, {
    preserveScroll: true,
    onSuccess: () => {
      showRejectModal.value = false
      rejectForm.reset()
    }
  })
}

const getStatusColor = (status) => {
  const colors = {
    'approved': 'bg-green-100 text-green-800',
    'submitted': 'bg-yellow-100 text-yellow-800',
    'rejected': 'bg-red-100 text-red-800',
    'pending': 'bg-gray-100 text-gray-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button variant="outline" @click="router.visit('/admin/kyc/vendors')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Vendor KYC
      </Button>

      <div class="mb-6">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
              {{ vendor.store_name }}
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
              KYC Verification Details
            </p>
          </div>
          <div class="flex gap-2">
            <span
              :class="[
                'px-4 py-2 rounded-full text-sm font-medium',
                getStatusColor(vendor.kyc_status)
              ]"
            >
              {{ vendor.kyc_status.toUpperCase() }}
            </span>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Personal Information -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <User class="h-5 w-5" />
                Personal Information
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Full Name</p>
                  <p class="font-semibold">{{ vendor.kyc_full_name || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Date of Birth</p>
                  <p class="font-semibold">
                    {{ vendor.kyc_date_of_birth ? new Date(vendor.kyc_date_of_birth).toLocaleDateString() : 'N/A' }}
                  </p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Nationality</p>
                  <p class="font-semibold">{{ vendor.kyc_nationality || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Phone Number</p>
                  <p class="font-semibold">{{ vendor.kyc_phone_number || 'N/A' }}</p>
                </div>
                <div class="md:col-span-2">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                  <p class="font-semibold">{{ vendor.kyc_email || 'N/A' }}</p>
                </div>
                <div class="md:col-span-2">
                  <p class="text-sm text-gray-500 dark:text-gray-400">Business Address</p>
                  <p class="font-semibold">{{ vendor.kyc_business_address || 'N/A' }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Government ID -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <FileText class="h-5 w-5" />
                Government ID
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">ID Type</p>
                  <p class="font-semibold">{{ vendor.kyc_government_id_type || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">ID Number</p>
                  <p class="font-semibold">{{ vendor.kyc_government_id_number || 'N/A' }}</p>
                </div>
                <div class="md:col-span-2">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">ID Document</p>
                  <a
                    v-if="vendor.kyc_government_id_file"
                    :href="vendor.kyc_government_id_file"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                  >
                    <Download class="h-4 w-4" />
                    View Document
                  </a>
                  <p v-else class="text-gray-500">No document uploaded</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Business Documents -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Store class="h-5 w-5" />
                Business Documents
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="space-y-3">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Business Registration</p>
                  <a
                    v-if="vendor.kyc_business_registration_file"
                    :href="vendor.kyc_business_registration_file"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                  >
                    <Download class="h-4 w-4" />
                    View Document
                  </a>
                  <p v-else class="text-gray-500">No document uploaded</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Tax Certificate</p>
                  <a
                    v-if="vendor.kyc_tax_certificate_file"
                    :href="vendor.kyc_tax_certificate_file"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                  >
                    <Download class="h-4 w-4" />
                    View Document
                  </a>
                  <p v-else class="text-gray-500">No document uploaded</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Bank Statement</p>
                  <a
                    v-if="vendor.kyc_bank_statement_file"
                    :href="vendor.kyc_bank_statement_file"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                  >
                    <Download class="h-4 w-4" />
                    View Document
                  </a>
                  <p v-else class="text-gray-500">No document uploaded</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Address Proof</p>
                  <a
                    v-if="vendor.kyc_address_proof_file"
                    :href="vendor.kyc_address_proof_file"
                    target="_blank"
                    class="inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                  >
                    <Download class="h-4 w-4" />
                    View Document
                  </a>
                  <p v-else class="text-gray-500">No document uploaded</p>
                </div>
                <div v-if="vendor.kyc_additional_documents && vendor.kyc_additional_documents.length > 0">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Additional Documents</p>
                  <div class="space-y-2">
                    <a
                      v-for="(doc, index) in vendor.kyc_additional_documents"
                      :key="index"
                      :href="doc"
                      target="_blank"
                      class="block inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                    >
                      <Download class="h-4 w-4" />
                      Document {{ index + 1 }}
                    </a>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Selfie/Profile Photo -->
          <Card>
            <CardHeader>
              <CardTitle>Selfie/Profile Photo</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="vendor.store_logo" class="flex items-center gap-4">
                <img
                  :src="vendor.store_logo"
                  alt="Profile Photo"
                  class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 dark:border-gray-700"
                />
                <a
                  :href="vendor.store_logo"
                  target="_blank"
                  class="inline-flex items-center gap-2 text-[#F68B1E] hover:underline"
                >
                  <Eye class="h-4 w-4" />
                  View Full Image
                </a>
              </div>
              <p v-else class="text-gray-500">No profile photo uploaded</p>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Vendor Info -->
          <Card>
            <CardHeader>
              <CardTitle>Vendor Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
              <div>
                <p class="text-gray-500 dark:text-gray-400">Store Name</p>
                <p class="font-semibold">{{ vendor.store_name }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Owner</p>
                <p class="font-semibold">{{ vendor.user?.name || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Email</p>
                <p class="font-semibold">{{ vendor.user?.email || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Submitted</p>
                <p class="font-semibold">
                  {{ vendor.kyc_submitted_at ? new Date(vendor.kyc_submitted_at).toLocaleString() : 'N/A' }}
                </p>
              </div>
              <div v-if="vendor.kyc_approved_at">
                <p class="text-gray-500 dark:text-gray-400">Approved</p>
                <p class="font-semibold">
                  {{ new Date(vendor.kyc_approved_at).toLocaleString() }}
                </p>
              </div>
              <div v-if="vendor.kyc_approved_by">
                <p class="text-gray-500 dark:text-gray-400">Approved By</p>
                <p class="font-semibold">{{ vendor.kyc_approved_by?.name || 'N/A' }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Actions -->
          <Card v-if="vendor.kyc_status === 'submitted'">
            <CardHeader>
              <CardTitle>Actions</CardTitle>
            </CardHeader>
            <CardContent class="space-y-3">
              <Button
                @click="showApproveModal = true"
                class="w-full bg-green-600 hover:bg-green-700"
              >
                <CheckCircle class="h-4 w-4 mr-2" />
                Approve KYC
              </Button>
              <Button
                @click="showRejectModal = true"
                variant="outline"
                class="w-full border-red-300 text-red-600 hover:bg-red-50"
              >
                <XCircle class="h-4 w-4 mr-2" />
                Reject KYC
              </Button>
            </CardContent>
          </Card>

          <!-- Admin Notes -->
          <Card v-if="vendor.kyc_admin_notes">
            <CardHeader>
              <CardTitle>Admin Notes</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap">
                {{ vendor.kyc_admin_notes }}
              </p>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Approve Modal -->
      <div
        v-if="showApproveModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        @click.self="showApproveModal = false"
      >
        <Card class="w-full max-w-md">
          <CardHeader>
            <CardTitle>Approve KYC</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <Label for="approve_notes">Admin Notes (Optional)</Label>
              <Textarea
                id="approve_notes"
                v-model="approveForm.notes"
                rows="3"
                placeholder="Add any notes about this approval..."
              />
            </div>
            <div class="flex gap-2 justify-end">
              <Button variant="outline" @click="showApproveModal = false">Cancel</Button>
              <Button
                @click="approveKyc"
                :disabled="approveForm.processing"
                class="bg-green-600 hover:bg-green-700"
              >
                Approve
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Reject Modal -->
      <div
        v-if="showRejectModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        @click.self="showRejectModal = false"
      >
        <Card class="w-full max-w-md">
          <CardHeader>
            <CardTitle>Reject KYC</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <Label for="rejection_reason">Rejection Reason *</Label>
              <Textarea
                id="rejection_reason"
                v-model="rejectForm.rejection_reason"
                rows="3"
                required
                placeholder="Please provide a reason for rejection..."
              />
              <p v-if="rejectForm.errors.rejection_reason" class="text-sm text-red-600 mt-1">
                {{ rejectForm.errors.rejection_reason }}
              </p>
            </div>
            <div>
              <Label for="reject_notes">Admin Notes (Optional)</Label>
              <Textarea
                id="reject_notes"
                v-model="rejectForm.notes"
                rows="3"
                placeholder="Add any additional notes..."
              />
            </div>
            <div class="flex gap-2 justify-end">
              <Button variant="outline" @click="showRejectModal = false">Cancel</Button>
              <Button
                @click="rejectKyc"
                :disabled="rejectForm.processing"
                class="bg-red-600 hover:bg-red-700"
              >
                Reject
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

