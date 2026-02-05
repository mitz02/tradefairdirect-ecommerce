<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { router, useForm, Link } from '@inertiajs/vue3'
import { MapPin, ArrowLeft, X } from 'lucide-vue-next'
import { ref, watch } from 'vue'
import MapboxLocationPicker from '@/components/maps/MapboxLocationPicker.vue'

const NIGERIAN_STATES = [
  'Lagos', 'Abia', 'Abuja', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa',
  'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu',
  'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi',
  'Kwara', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau',
  'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara'
]

const props = defineProps({
  address: {
    type: Object,
    required: true
  }
})

const getAddressData = (addr) => {
  if (!addr) return {}
  return {
    label: addr.label || '',
    first_name: addr.first_name || '',
    last_name: addr.last_name || '',
    phone: addr.phone || '',
    email: addr.email || '',
    address_line_1: addr.address_line_1 || '',
    address_line_2: addr.address_line_2 || '',
    closest_bus_stop: addr.closest_bus_stop || '',
    city: addr.city || '',
    town: addr.town || '',
    state: addr.state || 'Lagos',
    country: addr.country || 'Nigeria',
    latitude: addr.latitude ?? null,
    longitude: addr.longitude ?? null,
    is_default: addr.is_default || false,
  }
}

const showMapFullscreen = ref(false)
const mapLocation = ref({
  address_line_1: '',
  city: '',
  state: 'Lagos',
  town: '',
  country: 'Nigeria',
  latitude: null,
  longitude: null,
})

const form = useForm(getAddressData(props.address))

// Sync mapLocation with current address
const syncMapLocation = (addr) => {
  if (!addr) return
  mapLocation.value = {
    address_line_1: addr.address_line_1 || '',
    city: addr.city || '',
    state: addr.state || 'Lagos',
    town: addr.town || '',
    country: addr.country || 'Nigeria',
    latitude: addr.latitude ?? null,
    longitude: addr.longitude ?? null,
  }
}

syncMapLocation(props.address)

// Re-fill form when address prop changes (e.g. navigating between different address edits)
watch(() => props.address, (newAddr) => {
  if (newAddr?.id) {
    form.fill(getAddressData(newAddr))
    syncMapLocation(newAddr)
  }
}, { deep: true, immediate: false })

const openMapPicker = () => {
  mapLocation.value = {
    address_line_1: '',
    city: form.city || '',
    state: form.state || 'Lagos',
    town: form.town || '',
    country: form.country || 'Nigeria',
    latitude: form.latitude ?? null,
    longitude: form.longitude ?? null,
  }
  showMapFullscreen.value = true
}

const applyMapLocation = () => {
  form.city = mapLocation.value.city || form.city
  form.state = mapLocation.value.state || form.state
  form.town = mapLocation.value.town || form.town
  form.country = mapLocation.value.country || form.country
  form.latitude = mapLocation.value.latitude
  form.longitude = mapLocation.value.longitude
  showMapFullscreen.value = false
}

watch(() => mapLocation.value, (loc) => {
  if (loc?.city) form.city = loc.city
  if (loc?.state) form.state = loc.state
  if (loc?.town) form.town = loc.town
  if (loc?.country) form.country = loc.country
  if (loc?.latitude != null) form.latitude = loc.latitude
  if (loc?.longitude != null) form.longitude = loc.longitude
}, { deep: true })

const submit = () => {
  form.put(`/buyer/addresses/${props.address.id}`, {
    preserveScroll: false,
    onSuccess: () => router.visit('/buyer/addresses'),
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6 max-w-3xl mx-auto">
      <div class="mb-6">
        <Link
          href="/buyer/addresses"
          class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-[#F68B1E] dark:hover:text-orange-400 transition-colors"
        >
          <ArrowLeft class="h-4 w-4" />
          Back to Addresses
        </Link>
      </div>

      <Card>
        <CardHeader>
          <CardTitle class="flex items-center gap-2">
            <MapPin class="h-5 w-5 text-[#F68B1E]" />
            Edit Address
          </CardTitle>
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
              <button
                type="button"
                @click="openMapPicker"
                class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-orange-600 hover:text-orange-700 bg-orange-50 hover:bg-orange-100 dark:bg-orange-900/20 dark:hover:bg-orange-900/30 border border-orange-200 dark:border-orange-700 rounded-lg transition-colors"
              >
                <MapPin class="h-4 w-4" />
                Pick location on map
              </button>
              <p v-if="form.latitude && form.longitude" class="text-xs text-green-600 dark:text-green-400 mt-1">
                ✓ Location: {{ [form.town, form.city, form.state].filter(Boolean).join(', ') || 'Set on map' }}
              </p>
              <p v-if="form.latitude && form.longitude" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                If the location is incorrect, open the map above and drag the marker to the correct position.
              </p>
            </div>

            <div>
              <Label for="street">Street *</Label>
              <Input id="street" v-model="form.address_line_1" placeholder="Type your street name and number" required />
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Enter your street address manually</p>
              <p v-if="form.errors.address_line_1" class="text-sm text-red-500">{{ form.errors.address_line_1 }}</p>
            </div>

            <div>
              <Label for="address_line_2">Address Line 2 (optional)</Label>
              <Input id="address_line_2" v-model="form.address_line_2" placeholder="Apartment, suite, etc." />
            </div>

            <div>
              <Label for="closest_bus_stop">Closest Bus Stop</Label>
              <Input id="closest_bus_stop" v-model="form.closest_bus_stop" placeholder="e.g. Mile 12, Ketu, Ojota, Yaba, CMS, Ikeja" />
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Examples: Mile 12, Ketu, Ojota, Yaba, CMS, Ikeja, etc.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="state">State *</Label>
                <select
                  id="state"
                  v-model="form.state"
                  required
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                >
                  <option v-for="s in NIGERIAN_STATES" :key="s" :value="s">{{ s }}</option>
                </select>
                <p v-if="form.errors.state" class="text-sm text-red-500">{{ form.errors.state }}</p>
              </div>
              <div>
                <Label for="city">City *</Label>
                <Input id="city" v-model="form.city" required placeholder="e.g. Ikeja, Victoria Island" />
                <p v-if="form.errors.city" class="text-sm text-red-500">{{ form.errors.city }}</p>
              </div>
            </div>

            <div>
              <Label for="town">Town</Label>
              <Input id="town" v-model="form.town" placeholder="Town or area" />
              <p v-if="form.errors.town" class="text-sm text-red-500">{{ form.errors.town }}</p>
            </div>

            <div>
              <Label for="country">Country *</Label>
              <Input id="country" v-model="form.country" required />
              <p v-if="form.errors.country" class="text-sm text-red-500">{{ form.errors.country }}</p>
            </div>

            <div class="flex gap-2 justify-end pt-4">
              <Link href="/buyer/addresses">
                <Button type="button" variant="outline">Cancel</Button>
              </Link>
              <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="form.processing">
                Update Address
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Fullscreen map picker -->
      <Teleport to="body">
        <div
          v-if="showMapFullscreen"
          class="fixed inset-0 z-[9999] w-full h-full bg-white dark:bg-gray-900 flex flex-col"
        >
          <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shrink-0">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Pick your location on map</h2>
            <button
              type="button"
              @click="showMapFullscreen = false"
              class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
              aria-label="Close"
            >
              <X class="h-5 w-5" />
            </button>
          </div>
          <div class="flex-1 min-h-0 relative" style="min-height: 400px;">
            <MapboxLocationPicker
              v-if="showMapFullscreen"
              v-model="mapLocation"
              :center="mapLocation.latitude && mapLocation.longitude ? [mapLocation.longitude, mapLocation.latitude] : [3.3792, 6.5244]"
              :zoom="mapLocation.latitude && mapLocation.longitude ? 15 : 12"
              :map-height="'100%'"
              class="absolute inset-0 w-full h-full"
            />
          </div>
          <div class="px-4 py-4 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shrink-0 flex gap-3 justify-end">
            <Button type="button" variant="outline" @click="showMapFullscreen = false">Cancel</Button>
            <Button
              type="button"
              class="bg-[#F68B1E] hover:bg-[#F68B1E]/90"
              :disabled="!mapLocation.latitude || !mapLocation.longitude"
              @click="applyMapLocation"
            >
              Use This Location
            </Button>
          </div>
        </div>
      </Teleport>
    </div>
  </BuyerDashboardLayout>
</template>
