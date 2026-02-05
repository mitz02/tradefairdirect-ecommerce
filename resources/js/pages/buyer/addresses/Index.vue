<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, Link } from '@inertiajs/vue3'
import { MapPin, Plus, Edit, Trash2, Check } from 'lucide-vue-next'

const props = defineProps({
  addresses: {
    type: Array,
    default: () => []
  }
})

const deleteAddress = (addressId) => {
  if (confirm('Are you sure you want to delete this address?')) {
    router.delete(`/buyer/addresses/${addressId}`, { preserveScroll: true })
  }
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Addresses</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage your delivery addresses</p>
        </div>
        <Link href="/buyer/addresses/create">
          <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
            <Plus class="h-4 w-4 mr-2" />
            Add New Address
          </Button>
        </Link>
      </div>

      <!-- Addresses Grid -->
      <div v-if="addresses.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card
          v-for="address in addresses"
          :key="address.id"
          class="hover:shadow-lg transition-shadow"
          :class="{ 'border-2 border-[#F68B1E]': address.is_default }"
        >
          <CardHeader>
            <div class="flex justify-between items-start">
              <CardTitle class="flex items-center gap-2">
                <MapPin class="h-5 w-5 text-[#F68B1E]" />
                {{ address.label || 'Address' }}
              </CardTitle>
              <span v-if="address.is_default" class="px-2 py-1 bg-[#F68B1E] text-white text-xs rounded-full flex items-center gap-1">
                <Check class="h-3 w-3" />
                Default
              </span>
            </div>
          </CardHeader>
          <CardContent>
            <div class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
              <p class="font-semibold text-gray-900 dark:text-white">
                {{ address.first_name }} {{ address.last_name }}
              </p>
              <p>{{ address.address_line_1 }}</p>
              <p v-if="address.address_line_2">{{ address.address_line_2 }}</p>
              <p v-if="address.closest_bus_stop" class="text-orange-600 dark:text-orange-400">Bus stop: {{ address.closest_bus_stop }}</p>
              <p>{{ address.town ? address.town + ', ' : '' }}{{ address.city }}, {{ address.state }}</p>
              <p>{{ address.country }}</p>
              <p class="mt-2">{{ address.phone }}</p>
              <p v-if="address.email">{{ address.email }}</p>
            </div>
            <div class="flex gap-2 mt-4">
              <Link :href="`/buyer/addresses/${address.id}/edit`">
                <Button variant="outline" size="sm">
                  <Edit class="h-4 w-4 mr-2" />
                  Edit
                </Button>
              </Link>
              <Button variant="outline" size="sm" @click="deleteAddress(address.id)">
                <Trash2 class="h-4 w-4 mr-2" />
                Delete
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Empty State -->
      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <MapPin class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Addresses</h3>
          <p class="text-gray-500 dark:text-gray-400 mb-4">You haven't added any delivery addresses yet.</p>
          <Link href="/buyer/addresses/create">
            <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              <Plus class="h-4 w-4 mr-2" />
              Add Your First Address
            </Button>
          </Link>
        </CardContent>
      </Card>
    </div>
  </BuyerDashboardLayout>
</template>
