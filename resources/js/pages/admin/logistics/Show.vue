<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import { Truck, User, Phone, Mail, CheckCircle, XCircle, AlertCircle, Car, Package, Star, DollarSign, Image as ImageIcon, Eye } from 'lucide-vue-next'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"

const props = defineProps({
  logisticsUser: {
    type: Object,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const approveLogistics = () => {
  router.post(`/admin/logistics/${props.logisticsUser.id}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectLogistics = () => {
  if (confirm('Are you sure you want to reject this logistics user?')) {
    router.post(`/admin/logistics/${props.logisticsUser.id}/reject`, {}, {
      preserveScroll: true,
    })
  }
}

const suspendLogistics = () => {
  if (confirm('Are you sure you want to suspend this logistics user?')) {
    router.post(`/admin/logistics/${props.logisticsUser.id}/suspend`, {}, {
      preserveScroll: true,
    })
  }
}

const activateLogistics = () => {
  router.post(`/admin/logistics/${props.logisticsUser.id}/activate`, {}, {
    preserveScroll: true,
  })
}

const getImageUrl = (path) => {
  if (!path) return null
  if (path.startsWith('http')) return path
  return `/storage/${path}`
}

const selectedImage = ref(null)
const showImageModal = ref(false)

const openImageModal = (imageUrl) => {
  selectedImage.value = imageUrl
  showImageModal.value = true
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Logistics > {{ logisticsUser.user?.name || 'Details' }}
        </div>
      </div>

      <Button @click="router.visit('/admin/logistics')" variant="outline" class="mb-4">
        ← Back to Logistics
      </Button>

      <div class="mb-8 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ logisticsUser.user?.name || 'N/A' }}</h1>
          <p class="text-gray-600 dark:text-gray-400">{{ logisticsUser.phone }}</p>
        </div>
        <div class="flex gap-2">
          <Button
            v-if="logisticsUser.status === 'pending'"
            @click="approveLogistics"
            class="bg-green-600 hover:bg-green-700 text-white"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Approve
          </Button>
          <Button
            v-if="logisticsUser.status === 'pending'"
            @click="rejectLogistics"
            variant="destructive"
          >
            <XCircle class="h-4 w-4 mr-2" />
            Reject
          </Button>
          <Button
            v-if="logisticsUser.status === 'approved'"
            @click="suspendLogistics"
            variant="destructive"
          >
            <AlertCircle class="h-4 w-4 mr-2" />
            Suspend
          </Button>
          <Button
            v-if="logisticsUser.status === 'suspended'"
            @click="activateLogistics"
            class="bg-green-600 hover:bg-green-700 text-white"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Activate
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card class="border-0 shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white text-xl">Personal Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center gap-3">
                  <User class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Name</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ logisticsUser.user?.name || 'N/A' }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <Phone class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Phone</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ logisticsUser.phone }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <Mail class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ logisticsUser.email || 'N/A' }}</p>
                  </div>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Status</p>
                  <span :class="[
                    'px-2 py-1 rounded-full text-xs font-medium',
                    logisticsUser.status === 'approved' ? 'bg-green-100 text-green-800' : 
                    logisticsUser.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                    'bg-red-100 text-red-800'
                  ]">
                    {{ logisticsUser.status }}
                  </span>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card class="border-0 shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white text-xl">Vehicles</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="logisticsUser.vehicles && logisticsUser.vehicles.length > 0" class="space-y-4">
                <div v-for="vehicle in logisticsUser.vehicles" :key="vehicle.id" class="p-4 border-2 border-gray-200 dark:border-gray-700 rounded-lg hover:border-[#F68B1E] transition-colors">
                  <div class="flex items-start justify-between mb-3">
                    <div class="flex-1">
                      <div class="flex items-center gap-2 mb-2">
                        <Car class="h-5 w-5 text-[#F68B1E]" />
                        <p class="font-semibold text-lg text-gray-900 dark:text-white capitalize">{{ vehicle.vehicle_type }}</p>
                      </div>
                      <div class="grid grid-cols-2 gap-2 text-sm">
                        <div v-if="vehicle.plate_number">
                          <p class="text-gray-500 dark:text-gray-400">Plate Number</p>
                          <p class="font-medium text-gray-900 dark:text-white">{{ vehicle.plate_number }}</p>
                        </div>
                        <div v-if="vehicle.make">
                          <p class="text-gray-500 dark:text-gray-400">Make</p>
                          <p class="font-medium text-gray-900 dark:text-white">{{ vehicle.make }}</p>
                        </div>
                        <div v-if="vehicle.model">
                          <p class="text-gray-500 dark:text-gray-400">Model</p>
                          <p class="font-medium text-gray-900 dark:text-white">{{ vehicle.model }}</p>
                        </div>
                        <div v-if="vehicle.year">
                          <p class="text-gray-500 dark:text-gray-400">Year</p>
                          <p class="font-medium text-gray-900 dark:text-white">{{ vehicle.year }}</p>
                        </div>
                        <div v-if="vehicle.color">
                          <p class="text-gray-500 dark:text-gray-400">Color</p>
                          <p class="font-medium text-gray-900 dark:text-white capitalize">{{ vehicle.color }}</p>
                        </div>
                        <div v-if="vehicle.max_weight_kg">
                          <p class="text-gray-500 dark:text-gray-400">Max Weight</p>
                          <p class="font-medium text-gray-900 dark:text-white">{{ vehicle.max_weight_kg }} kg</p>
                        </div>
                      </div>
                      <div v-if="vehicle.load_capacity_description" class="mt-2">
                        <p class="text-gray-500 dark:text-gray-400 text-sm">Capacity</p>
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ vehicle.load_capacity_description }}</p>
                      </div>
                    </div>
                    <span :class="[
                      'px-3 py-1 rounded-full text-xs font-medium ml-4',
                      vehicle.status === 'approved' ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 
                      vehicle.status === 'rejected' ? 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300' :
                      'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'
                    ]">
                      {{ vehicle.status }}
                    </span>
                  </div>
                  
                  <!-- Vehicle Photos -->
                  <div v-if="vehicle.photos && vehicle.photos.length > 0" class="mt-4">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-2">
                      <ImageIcon class="h-4 w-4" />
                      Vehicle Photos ({{ vehicle.photos.length }})
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                      <div
                        v-for="(photo, index) in vehicle.photos"
                        :key="index"
                        class="relative group cursor-pointer"
                        @click="openImageModal(getImageUrl(photo))"
                      >
                        <img
                          :src="getImageUrl(photo)"
                          :alt="`Vehicle ${vehicle.vehicle_type} photo ${index + 1}`"
                          class="w-full h-24 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-700 hover:border-[#F68B1E] transition-colors"
                          @error="$event.target.src = '/placeholder-vehicle.jpg'"
                        />
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 rounded-lg transition-colors flex items-center justify-center">
                          <Eye class="h-6 w-6 text-white opacity-0 group-hover:opacity-100 transition-opacity" />
                        </div>
                      </div>
                    </div>
                  </div>
                  <div v-else class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg text-center">
                    <ImageIcon class="h-8 w-8 mx-auto mb-2 text-gray-400" />
                    <p class="text-sm text-gray-500 dark:text-gray-400">No photos uploaded</p>
                  </div>
                </div>
              </div>
              <div v-else class="text-center py-8">
                <Car class="h-16 w-16 mx-auto mb-4 text-gray-400" />
                <p class="text-gray-500 dark:text-gray-400 text-lg font-medium">No vehicles registered</p>
                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">This logistics user hasn't registered any vehicles yet</p>
              </div>
            </CardContent>
          </Card>

          <!-- Image Modal -->
          <Dialog :open="showImageModal" @update:open="showImageModal = $event">
            <DialogContent class="max-w-4xl">
              <DialogHeader>
                <DialogTitle>Vehicle Photo</DialogTitle>
              </DialogHeader>
              <div class="flex items-center justify-center p-4">
                <img
                  v-if="selectedImage"
                  :src="selectedImage"
                  alt="Vehicle photo"
                  class="max-w-full max-h-[70vh] rounded-lg"
                />
              </div>
            </DialogContent>
          </Dialog>

          <Card class="border-0 shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white text-xl">Recent Orders</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="logisticsUser.orders && logisticsUser.orders.length > 0" class="space-y-2">
                <div v-for="order in logisticsUser.orders" :key="order.id" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 dark:hover:bg-gray-800">
                  <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ order.order_number }}</p>
                    <p class="text-sm text-gray-500">{{ order.status }}</p>
                  </div>
                  <Button @click="router.visit(`/admin/orders/${order.buyer_order_id}`)" variant="ghost" size="sm">
                    View
                  </Button>
                </div>
              </div>
              <p v-else class="text-gray-500 text-center py-4">No orders yet</p>
            </CardContent>
          </Card>
        </div>

        <div class="space-y-6">
          <Card class="border-0 shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white text-xl">Statistics</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <Package class="h-5 w-5 text-[#F68B1E]" />
                    <span class="text-gray-600 dark:text-gray-400">Total Deliveries</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ logisticsUser.total_deliveries || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <CheckCircle class="h-5 w-5 text-green-500" />
                    <span class="text-gray-600 dark:text-gray-400">Completed</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ logisticsUser.completed_deliveries || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <Star class="h-5 w-5 text-yellow-500" />
                    <span class="text-gray-600 dark:text-gray-400">Average Rating</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">
                    {{ logisticsUser.average_rating !== null && logisticsUser.average_rating !== undefined ? Number(logisticsUser.average_rating).toFixed(1) : '0.0' }}
                  </span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <DollarSign class="h-5 w-5 text-green-500" />
                    <span class="text-gray-600 dark:text-gray-400">Wallet Balance</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(logisticsUser.wallet_balance || 0) }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <span class="text-gray-600 dark:text-gray-400">Success Rate</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ logisticsUser.success_rate !== null && logisticsUser.success_rate !== undefined ? Number(logisticsUser.success_rate).toFixed(1) : '0.0' }}%</span>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

