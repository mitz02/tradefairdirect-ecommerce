<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Plus, Upload, Eye } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  disputes: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const showCreateModal = ref(false)
const fileInput = ref(null)

const form = useForm({
  order_id: '',
  type: 'other',
  subject: '',
  description: '',
  evidence: [],
})

const openFileInput = () => {
  fileInput.value?.click()
}

const handleFileChange = (event) => {
  const files = Array.from(event.target.files)
  form.evidence = files
}

const createDispute = () => {
  form.post('/buyer/support/disputes', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showCreateModal.value = false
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
      <div class="mb-6 flex justify-between items-center">
        <Button variant="outline" @click="router.visit('/buyer/support')">
          <ArrowLeft class="h-4 w-4 mr-2" />
          Back to Support
        </Button>
        <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" @click="showCreateModal = true">
          <Plus class="h-4 w-4 mr-2" />
          Create Dispute
        </Button>
      </div>

      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Disputes</h1>
        <p class="text-gray-600 dark:text-gray-400">Track and manage your order disputes</p>
      </div>

      <div v-if="disputes.data && disputes.data.length > 0" class="space-y-4">
        <Card
          v-for="dispute in disputes.data"
          :key="dispute.id"
          class="hover:shadow-lg transition-shadow cursor-pointer"
          @click="router.visit(`/buyer/support/disputes/${dispute.id}`)"
        >
          <CardContent class="pt-6">
            <div class="flex justify-between items-start">
              <div class="flex-1">
                <div class="flex items-center gap-4 mb-2">
                  <h3 class="font-semibold text-gray-900 dark:text-white">{{ dispute.subject }}</h3>
                  <span :class="['px-3 py-1 rounded-full text-xs font-medium', getStatusColor(dispute.status)]">
                    {{ dispute.status.replace('_', ' ').toUpperCase() }}
                  </span>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                  Order #{{ dispute.order?.order_number || 'N/A' }}
                </p>
                <p class="text-gray-600 dark:text-gray-400 line-clamp-2">{{ dispute.description }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                  {{ new Date(dispute.created_at).toLocaleDateString() }}
                </p>
              </div>
              <Button variant="outline" @click.stop="router.visit(`/buyer/support/disputes/${dispute.id}`)">
                <Eye class="h-4 w-4 mr-2" />
                View
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <p class="text-gray-500 dark:text-gray-400 mb-4">No disputes found</p>
          <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" @click="showCreateModal = true">
            Create Your First Dispute
          </Button>
        </CardContent>
      </Card>

      <!-- Create Dispute Modal -->
      <div
        v-if="showCreateModal"
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
        @click.self="showCreateModal = false"
      >
        <Card class="w-full max-w-2xl max-h-[90vh] overflow-y-auto">
          <CardHeader>
            <CardTitle>Create Dispute</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="createDispute" class="space-y-4">
              <div>
                <Label for="order_id">Order Number *</Label>
                <Input id="order_id" v-model="form.order_id" required placeholder="Enter order number" />
                <p v-if="form.errors.order_id" class="text-sm text-red-500">{{ form.errors.order_id }}</p>
              </div>
              <div>
                <Label for="type">Dispute Type *</Label>
                <select
                  id="type"
                  v-model="form.type"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                  required
                >
                  <option value="damaged">Damaged Item</option>
                  <option value="missing">Missing Item</option>
                  <option value="wrong_item">Wrong Item</option>
                  <option value="quality_issue">Quality Issue</option>
                  <option value="other">Other</option>
                </select>
                <p v-if="form.errors.type" class="text-sm text-red-500">{{ form.errors.type }}</p>
              </div>
              <div>
                <Label for="subject">Subject *</Label>
                <Input id="subject" v-model="form.subject" required />
                <p v-if="form.errors.subject" class="text-sm text-red-500">{{ form.errors.subject }}</p>
              </div>
              <div>
                <Label for="description">Description *</Label>
                <textarea
                  id="description"
                  v-model="form.description"
                  rows="6"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
                  required
                />
                <p v-if="form.errors.description" class="text-sm text-red-500">{{ form.errors.description }}</p>
              </div>
              <div>
                <Label>Evidence (Images)</Label>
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
                  Upload Evidence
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
                <Button type="button" variant="outline" @click="showCreateModal = false">Cancel</Button>
                <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="form.processing">
                  Submit Dispute
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="disputes.links && disputes.links.length > 3" class="flex justify-center gap-2 mt-6">
        <Button
          v-for="link in disputes.links"
          :key="link.label"
          variant="outline"
          size="sm"
          :disabled="!link.url"
          :class="{ 'bg-[#F68B1E] text-white': link.active }"
          @click="link.url && router.visit(link.url)"
          v-html="link.label"
        />
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

