<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Textarea from "@/components/ui/textarea.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"

const props = defineProps({
  banners: {
    type: Object,
    default: () => ({ data: [] })
  },
  error: {
    type: String,
    default: ''
  }
})

const notes = ref({})
const editingBanner = ref(null)
const editForm = useForm({
  title: '',
  subtitle: '',
  discount: '',
  brand: '',
  button_text: '',
  button_link: '',
  desktop_image: null,
  mobile_image: null,
  admin_note: '',
})

const canApprove = (banner) => {
  const paymentStatus = String(banner.payment_status || '').toLowerCase().trim()
  return paymentStatus === 'paid' || !!banner.transaction_id
}

const approveBanner = (bannerId) => {
  router.post(`/admin/banner-approvals/${bannerId}/approve`, {
    admin_note: notes.value[bannerId] || null
  }, { preserveScroll: true })
}

const rejectBanner = (bannerId) => {
  router.post(`/admin/banner-approvals/${bannerId}/reject`, {
    admin_note: notes.value[bannerId] || ''
  }, { preserveScroll: true })
}

const deleteBanner = (bannerId) => {
  if (confirm('Are you sure you want to delete this banner? If payment was made, it will be refunded to the vendor.')) {
    router.delete(`/admin/banner-approvals/${bannerId}`, { preserveScroll: true })
  }
}

const showEditDialog = (banner) => {
  editingBanner.value = banner
  editForm.title = banner.title || ''
  editForm.subtitle = banner.subtitle || ''
  editForm.discount = banner.discount || ''
  editForm.brand = banner.brand || ''
  editForm.button_text = banner.button_text || ''
  editForm.button_link = banner.button_link || ''
  editForm.admin_note = banner.admin_note || ''
  editForm.desktop_image = null
  editForm.mobile_image = null
}

const closeEditDialog = () => {
  editingBanner.value = null
  editForm.reset()
}

const updateBanner = () => {
  if (!editingBanner.value) return
  
  editForm.post(`/admin/banner-approvals/${editingBanner.value.id}`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      closeEditDialog()
    }
  })
}

const handleDesktopImage = (e) => {
  editForm.desktop_image = e.target.files[0] || null
}

const handleMobileImage = (e) => {
  editForm.mobile_image = e.target.files[0] || null
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 space-y-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Banner Approvals</h1>
        <p class="text-gray-600 dark:text-gray-400">Review vendor banner submissions and approve or reject them.</p>
      </div>

      <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ error }}
      </div>
      <div v-else-if="banners.data.length === 0" class="text-gray-500">No banner submissions yet.</div>

      <div class="grid grid-cols-1 gap-6">
        <Card v-for="banner in banners.data" :key="banner.id">
          <CardHeader>
            <CardTitle class="flex flex-col gap-1">
              <span>{{ banner.banner_slot?.name || 'Banner Slot' }}</span>
              <span class="text-sm text-gray-500">
                Vendor: {{ banner.vendor?.store_name || 'N/A' }}
                <span class="mx-2">•</span>
                Status: {{ banner.status }}
                <span class="mx-2">•</span>
                Payment: {{ banner.payment_status }}
              </span>
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <div class="text-sm font-semibold mb-2">Desktop Banner</div>
                <img
                  v-if="banner.desktop_image"
                  :src="`/storage/${banner.desktop_image}`"
                  class="w-full h-44 object-cover rounded-lg border"
                  alt="Desktop banner"
                />
                <div v-else class="text-sm text-gray-500">No desktop image</div>
              </div>
              <div>
                <div class="text-sm font-semibold mb-2">Mobile Banner</div>
                <img
                  v-if="banner.mobile_image"
                  :src="`/storage/${banner.mobile_image}`"
                  class="w-full h-44 object-cover rounded-lg border"
                  alt="Mobile banner"
                />
                <div v-else class="text-sm text-gray-500">No mobile image</div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600">
              <div><strong>Title:</strong> {{ banner.title || 'N/A' }}</div>
              <div><strong>Discount:</strong> {{ banner.discount || 'N/A' }}</div>
              <div><strong>Duration:</strong> {{ banner.duration_days }} days</div>
              <div><strong>Price:</strong> ₦{{ Number(banner.price || 0).toFixed(2) }}</div>
              <div><strong>Starts:</strong> {{ banner.starts_at || 'N/A' }}</div>
              <div><strong>Ends:</strong> {{ banner.ends_at || 'N/A' }}</div>
            </div>

            <div>
              <label class="text-sm font-semibold">Admin Note</label>
              <Textarea v-model="notes[banner.id]" rows="2" class="mt-1" placeholder="Add a note or rejection reason" />
            </div>

            <div class="flex gap-2 flex-wrap">
              <Button 
                @click="approveBanner(banner.id)"
                :disabled="!canApprove(banner)"
              >
                Approve
              </Button>
              <Button variant="destructive" @click="rejectBanner(banner.id)">Reject</Button>
              <Button 
                v-if="banner.status === 'rejected'"
                variant="outline"
                @click="showEditDialog(banner)"
              >
                Edit
              </Button>
              <Button 
                variant="destructive"
                @click="deleteBanner(banner.id)"
              >
                Delete
              </Button>
            </div>
            <p v-if="!canApprove(banner)" class="text-xs text-red-600">
              ⚠️ Cannot approve: Payment not confirmed
            </p>
            <div v-if="banner.admin_note" class="text-sm text-gray-600 mt-2 p-2 bg-gray-50 rounded">
              <strong>Admin Note:</strong> {{ banner.admin_note }}
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Edit Dialog -->
      <div v-if="editingBanner" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <Card class="max-w-2xl w-full max-h-[90vh] overflow-y-auto">
          <CardHeader>
            <CardTitle>Edit Banner</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Title</Label>
                <Input v-model="editForm.title" type="text" />
              </div>
              <div>
                <Label>Subtitle</Label>
                <Input v-model="editForm.subtitle" type="text" />
              </div>
              <div>
                <Label>Discount</Label>
                <Input v-model="editForm.discount" type="text" />
              </div>
              <div>
                <Label>Brand</Label>
                <Input v-model="editForm.brand" type="text" />
              </div>
              <div>
                <Label>Button Text</Label>
                <Input v-model="editForm.button_text" type="text" />
              </div>
              <div>
                <Label>Button Link</Label>
                <Input v-model="editForm.button_link" type="url" />
              </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Desktop Image (optional)</Label>
                <Input type="file" accept="image/*" @change="handleDesktopImage" />
                <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
              </div>
              <div>
                <Label>Mobile Image (optional)</Label>
                <Input type="file" accept="image/*" @change="handleMobileImage" />
                <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
              </div>
            </div>
            <div>
              <Label>Admin Note</Label>
              <Textarea v-model="editForm.admin_note" rows="3" />
            </div>
            <div class="flex gap-2">
              <Button @click="updateBanner" :disabled="editForm.processing">
                {{ editForm.processing ? 'Updating...' : 'Update Banner' }}
              </Button>
              <Button variant="outline" @click="closeEditDialog">Cancel</Button>
            </div>
            <div v-if="editForm.errors" class="text-sm text-red-600">
              <div v-for="(error, field) in editForm.errors" :key="field">
                {{ error }}
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

