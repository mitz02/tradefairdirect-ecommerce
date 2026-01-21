<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Truck, Plus, CheckCircle, Clock, XCircle, Edit, Trash2 } from 'lucide-vue-next'

const props = defineProps({
  vehicles: {
    type: Array,
    default: () => []
  }
})

const getStatusColor = (status) => {
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const deleteVehicle = (vehicleId) => {
  if (confirm('Are you sure you want to delete this vehicle?')) {
    router.delete(`/logistics/vehicles/${vehicleId}`, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Vehicles</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage your delivery vehicles</p>
        </div>
        <Button @click="router.visit('/logistics/vehicles/create')" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
          <Plus class="h-4 w-4 mr-2" />
          Add Vehicle
        </Button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card v-for="vehicle in vehicles" :key="vehicle.id" class="hover:shadow-lg transition-shadow">
          <CardHeader>
            <div class="flex items-center justify-between">
              <CardTitle class="capitalize">{{ vehicle.vehicle_type }}</CardTitle>
              <span :class="['px-2 py-1 rounded text-xs font-medium', getStatusColor(vehicle.status)]">
                {{ vehicle.status }}
              </span>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="vehicle.photos && vehicle.photos.length > 0" class="mb-4">
              <img
                :src="`/storage/${vehicle.photos[0]}`"
                :alt="vehicle.vehicle_type"
                class="w-full h-32 object-cover rounded"
              />
            </div>
            
            <div class="space-y-2 text-sm">
              <div v-if="vehicle.plate_number">
                <span class="text-gray-500 dark:text-gray-400">Plate:</span>
                <span class="font-semibold ml-2">{{ vehicle.plate_number }}</span>
              </div>
              <div v-if="vehicle.make || vehicle.model">
                <span class="text-gray-500 dark:text-gray-400">Make/Model:</span>
                <span class="font-semibold ml-2">{{ vehicle.make }} {{ vehicle.model }}</span>
              </div>
              <div v-if="vehicle.max_weight_kg">
                <span class="text-gray-500 dark:text-gray-400">Max Weight:</span>
                <span class="font-semibold ml-2">{{ vehicle.max_weight_kg }} kg</span>
              </div>
            </div>

            <div class="mt-4 flex gap-2">
              <Button
                @click="router.visit(`/logistics/vehicles/${vehicle.id}/edit`)"
                variant="outline"
                size="sm"
                class="flex-1"
              >
                <Edit class="h-4 w-4 mr-1" />
                Edit
              </Button>
              <Button
                @click="deleteVehicle(vehicle.id)"
                variant="outline"
                size="sm"
                class="text-red-600 hover:bg-red-50"
              >
                <Trash2 class="h-4 w-4" />
              </Button>
            </div>
          </CardContent>
        </Card>

        <Card v-if="vehicles.length === 0">
          <CardContent class="pt-12 pb-12 text-center">
            <Truck class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Vehicles Added</h3>
            <p class="text-gray-500 dark:text-gray-400 mb-4">Add your first vehicle to start accepting orders</p>
            <Button @click="router.visit('/logistics/vehicles/create')" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              <Plus class="h-4 w-4 mr-2" />
              Add Vehicle
            </Button>
          </CardContent>
        </Card>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

