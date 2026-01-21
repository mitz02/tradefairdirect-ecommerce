<script setup>
import { ref } from 'vue'
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Package, MapPin, Truck, CheckCircle, XCircle, AlertCircle, Car } from 'lucide-vue-next'
import { toast } from 'sonner'

const props = defineProps({
  orders: {
    type: Object,
    default: () => ({ data: [] })
  },
  vehicles: {
    type: Array,
    default: () => []
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

// Per-order vehicle selection
const orderVehicles = ref({})

const acceptOrder = (orderId) => {
  const vehicleId = orderVehicles.value[orderId]
  
  if (!vehicleId) {
    toast.error('Please select a vehicle first')
    return
  }
  
  // Convert to integer to ensure proper type
  const vehicleIdInt = parseInt(vehicleId)
  
  if (isNaN(vehicleIdInt)) {
    toast.error('Invalid vehicle selected')
    return
  }
  
  const form = useForm({
    vehicle_id: vehicleIdInt,
  })
  
  form.post(`/logistics/orders/${orderId}/accept`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Order accepted successfully!')
      delete orderVehicles.value[orderId]
      // Reload the page to refresh the orders list
      router.reload({ only: ['orders'] })
    },
    onError: (errors) => {
      console.error('Order acceptance errors:', errors)
      if (errors.vehicle_id) {
        toast.error(Array.isArray(errors.vehicle_id) ? errors.vehicle_id[0] : errors.vehicle_id)
      } else if (errors.error) {
        toast.error(Array.isArray(errors.error) ? errors.error[0] : errors.error)
      } else {
        const errorMessage = Object.values(errors).flat()[0] || 'Failed to accept order. Please try again.'
        toast.error(errorMessage)
      }
    },
  })
}

const rejectOrder = (orderId) => {
  const reason = prompt('Please provide a reason for rejecting this order:')
  if (reason) {
    router.post(`/logistics/orders/${orderId}/reject`, {
      rejection_reason: reason
    }, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Order rejected')
      },
    })
  }
}

const getVehicleDisplayName = (vehicle) => {
  const type = vehicle.vehicle_type.charAt(0).toUpperCase() + vehicle.vehicle_type.slice(1)
  const plate = vehicle.plate_number ? ` - ${vehicle.plate_number}` : ''
  const makeModel = vehicle.make || vehicle.model ? ` (${vehicle.make || ''} ${vehicle.model || ''})`.trim() : ''
  return `${type}${plate}${makeModel}`
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Orders > Available Orders
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Available Orders</h1>
        <p class="text-gray-600 dark:text-gray-400">Accept new delivery orders</p>
      </div>

      <!-- No Vehicles Warning -->
      <Card v-if="vehicles.length === 0" class="mb-6 border-2 border-yellow-200 bg-yellow-50 dark:bg-yellow-900/20 dark:border-yellow-800">
        <CardContent class="pt-6">
          <div class="flex items-center gap-3">
            <AlertCircle class="h-5 w-5 text-yellow-600 dark:text-yellow-400" />
            <div class="flex-1">
              <p class="font-semibold text-yellow-800 dark:text-yellow-200">No Approved Vehicles</p>
              <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                You need at least one approved vehicle to accept orders. Please add a vehicle first.
              </p>
            </div>
            <Button 
              @click="router.visit('/logistics/vehicles/create')" 
              class="bg-yellow-600 hover:bg-yellow-700 text-white"
            >
              <Car class="h-4 w-4 mr-2" />
              Add Vehicle
            </Button>
          </div>
        </CardContent>
      </Card>

      <div class="space-y-4">
        <Card v-for="order in orders.data" :key="order.id" class="hover:shadow-lg transition-shadow border-0 shadow-md">
          <CardContent class="pt-6">
            <div class="flex items-start justify-between mb-4">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-4 flex-wrap">
                  <Package class="h-5 w-5 text-[#F68B1E]" />
                  <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ order.order_number }}</h3>
                  <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
                    Available
                  </span>
                  <span 
                    v-if="order.buyer_order?.payment_status"
                    :class="[
                      'px-3 py-1 rounded-full text-xs font-medium',
                      order.buyer_order.payment_status === 'paid' 
                        ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300'
                        : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'
                    ]"
                  >
                    Payment: {{ order.buyer_order.payment_status.toUpperCase() }}
                  </span>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                  <div class="flex items-start gap-2 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <MapPin class="h-4 w-4 text-[#F68B1E] mt-1 flex-shrink-0" />
                    <div>
                      <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Pickup Location</p>
                      <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ order.pickup_location?.address_line_1 || 'N/A' }}, {{ order.pickup_location?.city || '' }}
                      </p>
                    </div>
                  </div>
                  
                  <div class="flex items-start gap-2 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <MapPin class="h-4 w-4 text-green-500 mt-1 flex-shrink-0" />
                    <div>
                      <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Delivery Location</p>
                      <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ order.delivery_location?.address_line_1 || 'N/A' }}, {{ order.delivery_location?.city || '' }}
                      </p>
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-6 mb-4 p-4 bg-gradient-to-r from-orange-50 to-orange-100 dark:from-orange-900/20 dark:to-orange-800/20 rounded-lg">
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Estimated Price</p>
                    <p class="text-2xl font-bold text-[#F68B1E]">
                      {{ formatCurrency(order.negotiated_price || order.logistics_earnings || 0) }}
                    </p>
                  </div>
                  <div v-if="order.estimated_distance_km" class="pl-4 border-l border-orange-200 dark:border-orange-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Distance</p>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ order.estimated_distance_km }} km</p>
                  </div>
                  <div v-if="order.estimated_weight_kg" class="pl-4 border-l border-orange-200 dark:border-orange-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Weight</p>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ order.estimated_weight_kg }} kg</p>
                  </div>
                </div>

                <div v-if="order.product_description" class="mb-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                  <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Product Description</p>
                  <p class="text-sm text-gray-600 dark:text-gray-400">{{ order.product_description }}</p>
                </div>
              </div>
            </div>

            <!-- Vehicle Selection and Actions -->
            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
              <div class="flex flex-col md:flex-row gap-3">
                <div class="flex-1">
                  <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Select Vehicle *</label>
                  <Select 
                    :model-value="orderVehicles[order.id] || ''" 
                    @update:model-value="orderVehicles[order.id] = $event"
                  >
                    <SelectTrigger class="w-full">
                      <SelectValue placeholder="Choose a vehicle to use for this delivery" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem v-for="vehicle in vehicles" :key="vehicle.id" :value="vehicle.id.toString()">
                        <div class="flex items-center gap-2">
                          <Car class="h-4 w-4 text-[#F68B1E]" />
                          <span>{{ getVehicleDisplayName(vehicle) }}</span>
                        </div>
                      </SelectItem>
                    </SelectContent>
                  </Select>
                  <p v-if="vehicles.length === 0" class="text-xs text-red-500 mt-1">
                    No approved vehicles available. <button @click="router.visit('/logistics/vehicles/create')" class="underline">Add one now</button>
                  </p>
                </div>
                <div class="flex gap-2 md:items-end">
                  <div v-if="order.buyer_order?.payment_status !== 'paid'" class="flex-1 p-2 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded text-xs text-yellow-800 dark:text-yellow-200 flex items-center">
                    <i class="bi bi-exclamation-triangle mr-1"></i>
                    Cannot accept: Payment pending
                  </div>
                  <Button
                    @click="acceptOrder(order.id)"
                    :disabled="!orderVehicles[order.id] || vehicles.length === 0 || order.buyer_order?.payment_status !== 'paid'"
                    class="bg-green-600 hover:bg-green-700 text-white disabled:opacity-50 disabled:cursor-not-allowed"
                    :title="order.buyer_order?.payment_status !== 'paid' ? 'Payment must be completed before accepting order' : ''"
                  >
                    <CheckCircle class="h-4 w-4 mr-2" />
                    Accept
                  </Button>
                  <Button
                    @click="rejectOrder(order.id)"
                    variant="outline"
                    class="border-red-300 text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20"
                  >
                    <XCircle class="h-4 w-4 mr-2" />
                    Reject
                  </Button>
                  <Button
                    @click="router.visit(`/logistics/orders/${order.id}`)"
                    variant="outline"
                    class="hover:bg-[#F68B1E]/10 hover:border-[#F68B1E]"
                  >
                    View
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card v-if="orders.data.length === 0" class="border-0 shadow-lg">
          <CardContent class="pt-12 pb-12 text-center">
            <Package class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Available Orders</h3>
            <p class="text-gray-500 dark:text-gray-400">Check back later for new delivery opportunities!</p>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="orders.links && orders.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in orders.links"
            :key="link.label"
            @click="link.url ? router.visit(link.url) : null"
            :disabled="!link.url"
            variant="outline"
            :class="{ 'bg-[#F68B1E] text-white': link.active }"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

