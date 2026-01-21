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
import { MapPin, Plus, Edit, Trash2, Check } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  addresses: {
    type: Array,
    default: () => []
  }
})

const showModal = ref(false)
const editingAddress = ref(null)

const form = useForm({
  label: '',
  first_name: '',
  last_name: '',
  phone: '',
  email: '',
  address_line_1: '',
  address_line_2: '',
  city: '',
  state: '',
  postal_code: '',
  country: 'Nigeria',
  is_default: false,
})

const openModal = (address = null) => {
  editingAddress.value = address
  if (address) {
    form.fill({
      label: address.label || '',
      first_name: address.first_name || '',
      last_name: address.last_name || '',
      phone: address.phone || '',
      email: address.email || '',
      address_line_1: address.address_line_1 || '',
      address_line_2: address.address_line_2 || '',
      city: address.city || '',
      state: address.state || '',
      postal_code: address.postal_code || '',
      country: address.country || 'Nigeria',
      is_default: address.is_default || false,
    })
  } else {
    form.reset()
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingAddress.value = null
  form.reset()
}

const submit = () => {
  if (editingAddress.value) {
    form.put(`/buyer/addresses/${editingAddress.value.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        closeModal()
      }
    })
  } else {
    form.post('/buyer/addresses', {
      preserveScroll: true,
      onSuccess: () => {
        closeModal()
      }
    })
  }
}

const deleteAddress = (addressId) => {
  if (confirm('Are you sure you want to delete this address?')) {
    router.delete(`/buyer/addresses/${addressId}`, {
      preserveScroll: true,
    })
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
        <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" @click="openModal()">
          <Plus class="h-4 w-4 mr-2" />
          Add New Address
        </Button>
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
              <p>{{ address.city }}, {{ address.state }} {{ address.postal_code }}</p>
              <p>{{ address.country }}</p>
              <p class="mt-2">{{ address.phone }}</p>
              <p v-if="address.email">{{ address.email }}</p>
            </div>
            <div class="flex gap-2 mt-4">
              <Button variant="outline" size="sm" @click="openModal(address)">
                <Edit class="h-4 w-4 mr-2" />
                Edit
              </Button>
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
          <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" @click="openModal()">
            <Plus class="h-4 w-4 mr-2" />
            Add Your First Address
          </Button>
        </CardContent>
      </Card>

      <!-- Add/Edit Modal -->
      <div
        v-if="showModal"
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
        @click.self="closeModal"
      >
        <Card class="w-full max-w-2xl max-h-[90vh] overflow-y-auto">
          <CardHeader>
            <CardTitle>{{ editingAddress ? 'Edit Address' : 'Add New Address' }}</CardTitle>
          </CardHeader>
          <CardContent>
            <form @submit.prevent="submit" class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label for="label">Label (Optional)</Label>
                  <Input id="label" v-model="form.label" placeholder="Home, Work, etc." />
                </div>
                <div class="flex items-center gap-2 pt-6">
                  <input
                    type="checkbox"
                    id="is_default"
                    v-model="form.is_default"
                    class="w-4 h-4 text-[#F68B1E] rounded"
                  />
                  <Label for="is_default" class="cursor-pointer">Set as default address</Label>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label for="first_name">First Name *</Label>
                  <Input id="first_name" v-model="form.first_name" required />
                  <p v-if="form.errors.first_name" class="text-sm text-red-500">{{ form.errors.first_name }}</p>
                </div>
                <div>
                  <Label for="last_name">Last Name *</Label>
                  <Input id="last_name" v-model="form.last_name" required />
                  <p v-if="form.errors.last_name" class="text-sm text-red-500">{{ form.errors.last_name }}</p>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label for="phone">Phone Number *</Label>
                  <Input id="phone" v-model="form.phone" required />
                  <p v-if="form.errors.phone" class="text-sm text-red-500">{{ form.errors.phone }}</p>
                </div>
                <div>
                  <Label for="email">Email</Label>
                  <Input id="email" type="email" v-model="form.email" />
                  <p v-if="form.errors.email" class="text-sm text-red-500">{{ form.errors.email }}</p>
                </div>
              </div>

              <div>
                <Label for="address_line_1">Address Line 1 *</Label>
                <Input id="address_line_1" v-model="form.address_line_1" required />
                <p v-if="form.errors.address_line_1" class="text-sm text-red-500">{{ form.errors.address_line_1 }}</p>
              </div>

              <div>
                <Label for="address_line_2">Address Line 2</Label>
                <Input id="address_line_2" v-model="form.address_line_2" />
                <p v-if="form.errors.address_line_2" class="text-sm text-red-500">{{ form.errors.address_line_2 }}</p>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <Label for="city">City *</Label>
                  <Input id="city" v-model="form.city" required />
                  <p v-if="form.errors.city" class="text-sm text-red-500">{{ form.errors.city }}</p>
                </div>
                <div>
                  <Label for="state">State *</Label>
                  <Input id="state" v-model="form.state" required />
                  <p v-if="form.errors.state" class="text-sm text-red-500">{{ form.errors.state }}</p>
                </div>
                <div>
                  <Label for="postal_code">Postal Code *</Label>
                  <Input id="postal_code" v-model="form.postal_code" required />
                  <p v-if="form.errors.postal_code" class="text-sm text-red-500">{{ form.errors.postal_code }}</p>
                </div>
              </div>

              <div>
                <Label for="country">Country *</Label>
                <Input id="country" v-model="form.country" required />
                <p v-if="form.errors.country" class="text-sm text-red-500">{{ form.errors.country }}</p>
              </div>

              <div class="flex gap-2 justify-end">
                <Button type="button" variant="outline" @click="closeModal">Cancel</Button>
                <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="form.processing">
                  {{ editingAddress ? 'Update Address' : 'Add Address' }}
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

