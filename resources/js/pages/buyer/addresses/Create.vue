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
import { ref, watch, onMounted } from 'vue'
import MapboxLocationPicker from '@/components/maps/MapboxLocationPicker.vue'

const MAPBOX_TOKEN = import.meta.env.VITE_MAPBOX_TOKEN || 'pk.eyJ1IjoibWl0eDAyIiwiYSI6ImNta29qMnZxYTA2a2UzZ3NhNDVtazJwNGUifQ.7oWIHr5mzmTRWG2SEmK52Q'

const props = defineProps({
  returnTo: { type: String, default: null },
})

const NIGERIAN_STATES = [
  'Lagos', 'Abia', 'Abuja', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa',
  'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu',
  'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi',
  'Kwara', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau',
  'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara'
]

const showMapFullscreen = ref(false)
const mapLocation = ref({
  address_line_1: '',
  city: '',
  state: 'Lagos',
  town: '',
  postal_code: '',
  country: 'Nigeria',
  latitude: null,
  longitude: null,
})

const form = useForm({
  label: '',
  first_name: '',
  last_name: '',
  phone: '',
  email: '',
  address_line_1: '',
  address_line_2: '',
  closest_bus_stop: '',
  city: '',
  town: '',
  state: 'Lagos',
  country: 'Nigeria',
  latitude: null,
  longitude: null,
  is_default: false,
  return_to: props.returnTo || '',
})

const isGettingLocation = ref(false)
const locationError = ref(null)

const getCurrentLocation = () => {
  if (!navigator.geolocation) {
    locationError.value = 'Geolocation is not supported by your browser'
    return
  }
  isGettingLocation.value = true
  locationError.value = null
  navigator.geolocation.getCurrentPosition(
    async (position) => {
      const { latitude, longitude } = position.coords
      form.latitude = latitude
      form.longitude = longitude
      isGettingLocation.value = false
      try {
        const res = await fetch(
          `https://api.mapbox.com/geocoding/v5/mapbox.places/${longitude},${latitude}.json?access_token=${MAPBOX_TOKEN}&country=ng`
        )
        const data = await res.json()
        if (data.features?.length > 0) {
          const f = data.features[0]
          const ctx = f.context || []
          const getByType = (t) => ctx.find((c) => c.id?.startsWith(t))?.text || ''
          form.city = getByType('place') || getByType('locality') || form.city || ''
          form.state = getByType('region') || form.state || 'Lagos'
          form.town = getByType('locality') || getByType('neighborhood') || form.town || ''
        }
      } catch (_) {}
    },
    (error) => {
      isGettingLocation.value = false
      locationError.value = error.code === 1
        ? 'Location access denied. Please enable location in your browser.'
        : 'Could not get your location. You can pick it on the map instead.'
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
  )
}

onMounted(() => {
  getCurrentLocation()
})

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
  form.post('/buyer/addresses', {
    preserveScroll: false,
    onSuccess: () => {
      if (props.returnTo === 'checkout') {
        router.visit('/buyer/cart')
      } else {
        router.visit('/buyer/addresses')
      }
    },
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6 max-w-3xl mx-auto">
      <div class="mb-6">
        <Link
          v-if="props.returnTo === 'checkout'"
          href="/buyer/cart"
          class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-[#F68B1E] dark:hover:text-orange-400 transition-colors"
        >
          <ArrowLeft class="h-4 w-4" />
          Back to Checkout
        </Link>
        <Link
          v-else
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
            Add New Address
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
              <Label>Your current location</Label>
              <div class="flex flex-col gap-1 mt-1">
                <div class="flex items-center gap-3 flex-wrap">
                  <p v-if="isGettingLocation" class="text-sm text-gray-500 dark:text-gray-400">
                    Getting your location...
                  </p>
                  <p v-else-if="form.latitude && form.longitude" class="text-sm text-green-600 dark:text-green-400">
                    ✓ Location: {{ [form.town, form.city, form.state].filter(Boolean).join(', ') || 'Detected' }}
                  </p>
                  <p v-else-if="locationError" class="text-sm text-amber-600 dark:text-amber-400">
                    {{ locationError }}
                  </p>
                  <p v-else class="text-sm text-gray-500 dark:text-gray-400">
                    Location will be used for delivery distance calculation
                  </p>
                  <Button
                    v-if="!isGettingLocation"
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="getCurrentLocation"
                  >
                    {{ form.latitude && form.longitude ? 'Update' : 'Get' }} Location
                  </Button>
                </div>
                <p v-if="form.latitude && form.longitude" class="text-xs text-gray-500 dark:text-gray-400">
                  If the location is incorrect, use "Pick location on map" below and drag the marker to the correct position.
                </p>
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
                Add Address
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
