<script setup>
/**
 * Mapbox Places Autocomplete for checkout.
 * User can search and select from suggestions, or use "Use current location".
 * Emits: address, latitude, longitude on selection.
 */
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'

const MAPBOX_TOKEN = import.meta.env.VITE_MAPBOX_TOKEN || 'pk.eyJ1IjoibWl0eDAyIiwiYSI6ImNta29qMnZxYTA2a2UzZ3NhNDVtazJwNGUifQ.7oWIHr5mzmTRWG2SEmK52Q'

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({
      address_line_1: '',
      city: '',
      state: 'Lagos',
      town: '',
      postal_code: '',
      country: 'Nigeria',
      latitude: null,
      longitude: null,
    }),
  },
  placeholder: {
    type: String,
    default: 'Search for your delivery address (select from suggestions)',
  },
  disabled: { type: Boolean, default: false },
  showUseLocation: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits(['update:modelValue'])

const inputRef = ref(null)
const selected = ref({
  address_line_1: props.modelValue?.address_line_1 || '',
  city: props.modelValue?.city || '',
  state: props.modelValue?.state || 'Lagos',
  town: props.modelValue?.town || '',
  postal_code: props.modelValue?.postal_code || '',
  country: props.modelValue?.country || 'Nigeria',
  latitude: props.modelValue?.latitude ?? null,
  longitude: props.modelValue?.longitude ?? null,
})

const searchQuery = ref('')
const suggestions = ref([])
const showSuggestions = ref(false)
const selectedIndex = ref(-1)
const isLoading = ref(false)
const useLocationLoading = ref(false)
const useLocationError = ref(null)
let abortController = null

const emitValue = () => {
  emit('update:modelValue', { ...selected.value })
}

/** Use browser geolocation + Mapbox reverse geocode to get current location */
const useCurrentLocation = () => {
  if (!navigator.geolocation) {
    useLocationError.value = 'Geolocation is not supported by your browser.'
    return
  }
  useLocationLoading.value = true
  useLocationError.value = null
  navigator.geolocation.getCurrentPosition(
    async (pos) => {
      const lng = pos.coords.longitude
      const lat = pos.coords.latitude
      try {
        const res = await fetch(
          `https://api.mapbox.com/geocoding/v5/mapbox.places/${lng},${lat}.json?access_token=${MAPBOX_TOKEN}&country=ng&types=address,place,locality,neighborhood&limit=1`
        )
        const data = await res.json()
        const f = data.features?.[0]
        if (f) {
          const ctx = f.context || []
          const getByType = (t) => ctx.find((c) => c.id?.startsWith(t))?.text || ''
          selected.value = {
            address_line_1: f.place_name || f.text || '',
            city: getByType('place') || getByType('locality') || '',
            state: getByType('region') || 'Lagos',
            town: getByType('locality') || getByType('neighborhood') || '',
            postal_code: getByType('postcode') || '',
            country: getByType('country') || 'Nigeria',
            latitude: lat,
            longitude: lng,
          }
          searchQuery.value = f.place_name || ''
        } else {
          selected.value = {
            address_line_1: '',
            city: '',
            state: 'Lagos',
            town: '',
            postal_code: '',
            country: 'Nigeria',
            latitude: lat,
            longitude: lng,
          }
          searchQuery.value = `Location: ${lat.toFixed(4)}, ${lng.toFixed(4)}`
        }
        emitValue()
      } catch (e) {
        useLocationError.value = 'Could not get address details. Using coordinates.'
        selected.value = {
          ...selected.value,
          latitude: lat,
          longitude: lng,
        }
        searchQuery.value = `Location: ${lat.toFixed(4)}, ${lng.toFixed(4)}`
        emitValue()
      } finally {
        useLocationLoading.value = false
      }
    },
    (err) => {
      useLocationLoading.value = false
      useLocationError.value =
        err.code === 1
          ? 'Location access denied. Please allow location or search for your address.'
          : 'Could not get your location. Please search for your address.'
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
  )
}

const search = async () => {
  const q = searchQuery.value?.trim()
  if (!q || q.length < 3) {
    suggestions.value = []
    showSuggestions.value = false
    return
  }
  if (abortController) abortController.abort()
  abortController = new AbortController()
  isLoading.value = true
  try {
    const res = await fetch(
      `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(q)}.json?access_token=${MAPBOX_TOKEN}&country=ng&types=address,place&limit=5`,
      { signal: abortController.signal }
    )
    const data = await res.json()
    suggestions.value = data.features || []
    showSuggestions.value = suggestions.value.length > 0
    selectedIndex.value = -1
  } catch (e) {
    if (e.name !== 'AbortError') {
      suggestions.value = []
      showSuggestions.value = false
    }
  } finally {
    isLoading.value = false
  }
}

let debounceTimer = null
const onInput = () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(search, 300)
}

const selectSuggestion = (f) => {
  const ctx = f.context || []
  const getByType = (t) => ctx.find((c) => c.id?.startsWith(t))?.text || ''
  selected.value = {
    address_line_1: f.place_name || f.text || '',
    city: getByType('place') || getByType('locality') || '',
    state: getByType('region') || 'Lagos',
    town: getByType('locality') || getByType('neighborhood') || '',
    postal_code: getByType('postcode') || '',
    country: getByType('country') || 'Nigeria',
    latitude: f.center[1],
    longitude: f.center[0],
  }
  searchQuery.value = f.place_name || ''
  suggestions.value = []
  showSuggestions.value = false
  emitValue()
}

const onKeydown = (e) => {
  if (!showSuggestions.value || suggestions.value.length === 0) return
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    selectedIndex.value = Math.min(selectedIndex.value + 1, suggestions.value.length - 1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    selectedIndex.value = Math.max(selectedIndex.value - 1, -1)
  } else if (e.key === 'Enter' && selectedIndex.value >= 0 && suggestions.value[selectedIndex.value]) {
    e.preventDefault()
    selectSuggestion(suggestions.value[selectedIndex.value])
  }
}

const closeSuggestions = () => {
  setTimeout(() => {
    showSuggestions.value = false
  }, 200)
}

watch(
  () => props.modelValue,
  (v) => {
    if (v) {
      selected.value = {
        address_line_1: v.address_line_1 || '',
        city: v.city || '',
        state: v.state || 'Lagos',
        town: v.town || '',
        postal_code: v.postal_code || '',
        country: v.country || 'Nigeria',
        latitude: v.latitude ?? null,
        longitude: v.longitude ?? null,
      }
      if (v.address_line_1) searchQuery.value = v.address_line_1
    }
  },
  { deep: true }
)

onMounted(() => {
  if (props.modelValue?.address_line_1) {
    searchQuery.value = props.modelValue.address_line_1
  }
})

onBeforeUnmount(() => {
  if (abortController) abortController.abort()
  clearTimeout(debounceTimer)
})
</script>

<template>
  <div class="mapbox-address-autocomplete relative">
    <div class="flex gap-2">
      <input
        ref="inputRef"
        v-model="searchQuery"
        type="text"
        :placeholder="placeholder"
        :disabled="disabled"
        class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
        autocomplete="off"
        @input="onInput"
        @focus="searchQuery.trim().length >= 3 && (showSuggestions = suggestions.length > 0)"
        @blur="closeSuggestions"
        @keydown="onKeydown"
      />
      <button
        v-if="showUseLocation"
        type="button"
        :disabled="disabled || useLocationLoading"
        class="flex-shrink-0 px-3 py-2.5 rounded-lg border border-orange-500 text-orange-600 hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
        title="Use my current location"
        @click="useCurrentLocation"
      >
        <span v-if="useLocationLoading">...</span>
        <span v-else>📍 Use location</span>
      </button>
    </div>
    <div
      v-if="showSuggestions && suggestions.length > 0"
      class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-xl z-50 max-h-60 overflow-y-auto"
    >
      <button
        v-for="(s, i) in suggestions"
        :key="s.id"
        type="button"
        class="w-full text-left px-4 py-3 hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors"
        :class="{ 'bg-orange-50 dark:bg-orange-900/20': i === selectedIndex }"
        @mousedown.prevent="selectSuggestion(s)"
      >
        <span class="text-sm text-gray-900 dark:text-white">{{ s.place_name }}</span>
      </button>
    </div>
    <p v-if="useLocationError" class="text-xs text-red-600 dark:text-red-400 mt-1">
      {{ useLocationError }}
    </p>
    <p v-else-if="selected.latitude && selected.longitude" class="text-xs text-green-600 dark:text-green-400 mt-1">
      ✓ Address selected: {{ selected.address_line_1 || [selected.town, selected.city, selected.state].filter(Boolean).join(', ') }}
    </p>
  </div>
</template>
