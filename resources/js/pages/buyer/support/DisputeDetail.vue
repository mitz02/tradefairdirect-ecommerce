<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Upload } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  dispute: {
    type: Object,
    required: true
  }
})

const showUploadModal = ref(false)
const fileInput = ref(null)

const form = useForm({
  evidence: [],
})

const openFileInput = () => {
  fileInput.value?.click()
}

const handleFileChange = (event) => {
  const files = Array.from(event.target.files)
  form.evidence = files
}

const uploadEvidence = () => {
  form.post(`/buyer/support/disputes/${props.dispute.id}/upload-evidence`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showUploadModal.value = false
      form.reset()
    }
  })
}

const getStatusColor = (status) => {
  const colors = {
    open: 'bg-blue-100 text-blue-800',
    under_review: 'bg-yellow-100 text-yellow-800',
    resolved: 'bg-green-100 text-green-800',
    closed: 'bg-gray-100 text-gray-800',
    rejected: 'bg-red-100 text-red-800',
  }
  return colors[status] || colors.open
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button variant="outline" @click="router.visit('/buyer/support/disputes')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Disputes
      </Button>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <div class="flex justify-between items-start">
                <div>
                  <CardTitle>{{ dispute.subject }}</CardTitle>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    Dispute #{{ dispute.dispute_number }}
                  </p>
                </div>
                <span :class="['px-3 py-1 rounded-full text-xs font-medium', getStatusColor(dispute.status)]">
                  {{ dispute.status.replace('_', ' ').toUpperCase() }}
                </span>
              </div>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <h3 class="font-semibold mb-2">Description</h3>
                <p class="text-gray-600 dark:text-gray-400">{{ dispute.description }}</p>
              </div>
              <div v-if="dispute.evidence && dispute.evidence.length > 0">
                <h3 class="font-semibold mb-2">Evidence</h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                  <img
                    v-for="(evidence, index) in dispute.evidence"
                    :key="index"
                    :src="evidence"
                    alt="Evidence"
                    class="w-full h-32 object-cover rounded"
                  />
                </div>
              </div>
              <div v-if="dispute.resolution_notes">
                <h3 class="font-semibold mb-2">Resolution Notes</h3>
                <p class="text-gray-600 dark:text-gray-400">{{ dispute.resolution_notes }}</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <div>
          <Card>
            <CardHeader>
              <CardTitle>Dispute Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
              <div>
                <p class="text-gray-500 dark:text-gray-400">Order Number</p>
                <p class="font-semibold">{{ dispute.order?.order_number || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Type</p>
                <p class="font-semibold">{{ dispute.type }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Created</p>
                <p class="font-semibold">{{ new Date(dispute.created_at).toLocaleDateString() }}</p>
              </div>
              <Button
                v-if="dispute.status === 'open'"
                variant="outline"
                class="w-full"
                @click="showUploadModal = true"
              >
                <Upload class="h-4 w-4 mr-2" />
                Upload More Evidence
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Upload Evidence Modal -->
      <div
        v-if="showUploadModal"
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
        @click.self="showUploadModal = false"
      >
        <Card class="w-full max-w-md">
          <CardHeader>
            <CardTitle>Upload Evidence</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="uploadEvidence" class="space-y-4">
              <div>
                <input
                  ref="fileInput"
                  type="file"
                  multiple
                  accept="image/*"
                  @change="handleFileChange"
                  class="hidden"
                />
                <Button type="button" variant="outline" @click="openFileInput" class="w-full">
                  <Upload class="h-4 w-4 mr-2" />
                  Select Images
                </Button>
                <div v-if="form.evidence.length > 0" class="mt-2 flex gap-2 flex-wrap">
                  <span
                    v-for="(file, index) in form.evidence"
                    :key="index"
                    class="text-xs bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded"
                  >
                    {{ file.name }}
                  </span>
                </div>
              </div>
              <div class="flex gap-2 justify-end">
                <Button type="button" variant="outline" @click="showUploadModal = false">Cancel</Button>
                <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="form.processing">
                  Upload
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

