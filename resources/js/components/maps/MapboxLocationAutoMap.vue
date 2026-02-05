<script setup>
/**
 * Auto-fetches location via IP (no permission). Shows compact display with arrow
 * to expand Mapbox map for manual location marking.
 */
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import { MapPin, ChevronDown } from 'lucide-vue-next'

const MAPBOX_TOKEN = import.meta.env.VITE_MAPBOX_TOKEN || 'pk.eyJ1IjoibWl0eDAyIiwiYSI6ImNta29qMnZxYTA2a2UzZ3NhNDVtazJwNGUifQ.7oWIHr5mzmTRWG2SEmK52Q'

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({
      latitude: null,
      longitude: null,
      city: '',
      state: '',
      country: 'Nigeria',
      address_line_1: '',
    }),
  },
})

const emit = defineEmits(['update:modelValue'])

const location = ref({
  latitude: props.modelValue?.latitude ?? null,
  longitude: props.modelValue?.longitude ?? null,
  city: props.modelValue?.city || '',
  state: props.modelValue?.state || '',
  country: props.modelValue?.country || 'Nigeria',
  address_line_1: props.modelValue?.address_line_1 || '',
})

const showMap = ref(false)
const mapContainer = ref(null)
const map = ref(null)
const marker = ref(null)
const mapboxgl = ref(null)
const isLoading = ref(true)
const isMapLoading = ref(false)

const emitValue = () => {
  emit('update:modelValue', { ...location.value })
}

/** Try browser geolocation first (accurate GPS/WiFi). Fall back to IP if denied/unavailable. */
const fetchApproximateLocation = async () => {
  isLoading.value = true
  const fallbackToIp = async () => {
    try {
      const res = await fetch('/guest/location/approximate', { credentials: 'same-origin' })
      const data = await res.json()
      if (data.success && data.latitude != null && data.longitude != null) {
        location.value = {
          latitude: data.latitude,
          longitude: data.longitude,
          city: data.city || 'Lagos',
          state: data.state || 'Lagos',
          country: data.country || 'Nigeria',
          address_line_1: data.address_line_1 || [data.city, data.state, data.country].filter(Boolean).join(', '),
        }
        emitValue()
      }
    } catch (_) {
      location.value = {
        latitude: 6.5244,
        longitude: 3.3792,
        city: 'Lagos',
        state: 'Lagos',
        country: 'Nigeria',
        address_line_1: 'Lagos, Nigeria',
      }
      emitValue()
    }
  }

  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        const lat = pos.coords.latitude
        const lng = pos.coords.longitude
        try {
          const res = await fetch(
            `https://api.mapbox.com/geocoding/v5/mapbox.places/${lng},${lat}.json?access_token=${MAPBOX_TOKEN}&country=ng&limit=1`
          )
          const data = await res.json()
          const f = data.features?.[0]
          const ctx = f?.context || []
          const getByType = (t) => ctx.find((c) => c.id?.startsWith(t))?.text || ''
          location.value = {
            latitude: lat,
            longitude: lng,
            city: getByType('place') || getByType('locality') || 'Lagos',
            state: getByType('region') || 'Lagos',
            country: getByType('country') || 'Nigeria',
            address_line_1: f?.place_name || [getByType('place'), getByType('region'), getByType('country')].filter(Boolean).join(', ') || 'Your location',
          }
          emitValue()
        } catch (_) {
          location.value = {
            latitude: lat,
            longitude: lng,
            city: 'Lagos',
            state: 'Lagos',
            country: 'Nigeria',
            address_line_1: `${lat.toFixed(4)}, ${lng.toFixed(4)}`,
          }
          emitValue()
        } finally {
          isLoading.value = false
        }
      },
      () => {
        fallbackToIp().finally(() => { isLoading.value = false })
      },
      { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
    )
  } else {
    await fallbackToIp()
    isLoading.value = false
  }
}

const toggleMap = async () => {
  showMap.value = !showMap.value
  if (showMap.value && !map.value) {
    await nextTick()
    loadMap()
  }
}

const loadMap = () => {
  if (!window.mapboxgl) {
    const script = document.createElement('script')
    script.src = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js'
    script.onload = () => {
      const link = document.createElement('link')
      link.href = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css'
      link.rel = 'stylesheet'
      document.head.appendChild(link)
      initMap()
    }
    document.head.appendChild(script)
  } else {
    initMap()
  }
}

const initMap = () => {
  if (!mapContainer.value) return
  isMapLoading.value = true
  mapboxgl.value = window.mapboxgl
  mapboxgl.value.accessToken = MAPBOX_TOKEN

  const center = location.value.latitude && location.value.longitude
    ? [location.value.longitude, location.value.latitude]
    : [3.3792, 6.5244]

  map.value = new mapboxgl.value.Map({
    container: mapContainer.value,
    style: 'mapbox://styles/mapbox/streets-v12',
    center,
    zoom: 12,
  })

  map.value.addControl(new mapboxgl.value.NavigationControl(), 'top-right')

  map.value.on('load', () => {
    isMapLoading.value = false
    if (location.value.latitude && location.value.longitude) {
      placeMarker([location.value.longitude, location.value.latitude])
    }
    map.value.on('click', (e) => {
      const { lng, lat } = e.lngLat
      placeMarker([lng, lat])
      reverseGeocode([lng, lat])
    })
  })
}

const placeMarker = (coordinates) => {
  if (!map.value || !mapboxgl.value) return
  if (marker.value) {
    marker.value.setLngLat(coordinates)
  } else {
    marker.value = new mapboxgl.value.Marker({ color: '#f97316', draggable: true })
      .setLngLat(coordinates)
      .addTo(map.value)
    marker.value.on('dragend', () => {
      const lngLat = marker.value.getLngLat()
      reverseGeocode([lngLat.lng, lngLat.lat])
    })
  }
  map.value.flyTo({ center: coordinates, zoom: 15 })
}

const reverseGeocode = async (coordinates) => {
  try {
    const [lng, lat] = coordinates
    const res = await fetch(
      `https://api.mapbox.com/geocoding/v5/mapbox.places/${lng},${lat}.json?access_token=${MAPBOX_TOKEN}&country=ng&limit=1`
    )
    const data = await res.json()
    const f = data.features?.[0]
    const ctx = f?.context || []
    const getByType = (t) => ctx.find((c) => c.id?.startsWith(t))?.text || ''
    location.value = {
      latitude: lat,
      longitude: lng,
      city: getByType('place') || getByType('locality') || 'Lagos',
      state: getByType('region') || 'Lagos',
      country: getByType('country') || 'Nigeria',
      address_line_1: f?.place_name || [location.value.city, location.value.state, location.value.country].filter(Boolean).join(', '),
    }
    emitValue()
  } catch (_) {
    location.value = {
      ...location.value,
      latitude: coordinates[1],
      longitude: coordinates[0],
    }
    emitValue()
  }
}

const locationDisplay = () => {
  if (location.value.address_line_1) return location.value.address_line_1
  const parts = [location.value.city, location.value.state, location.value.country].filter(Boolean)
  return parts.length ? parts.join(', ') : 'Location detected'
}

onMounted(() => {
  if (!location.value.latitude || !location.value.longitude) {
    fetchApproximateLocation()
  } else {
    isLoading.value = false
  }
})

watch(() => props.modelValue, (v) => {
  if (v?.latitude != null && v?.longitude != null) {
    location.value = { ...location.value, ...v }
  }
}, { deep: true })

onBeforeUnmount(() => {
  if (map.value) map.value.remove()
})
</script>

<template>
  <div class="mapbox-location-auto">
    <div class="location-bar">
      <div v-if="isLoading" class="location-text location-loading">
        <span class="animate-pulse">Getting your location...</span>
      </div>
      <div v-else class="location-text">
        <MapPin class="location-icon" />
        <span>{{ locationDisplay() }}</span>
      </div>
      <button
        v-if="!isLoading"
        type="button"
        class="location-refresh-btn"
        title="Use my precise location"
        @click="fetchApproximateLocation"
      >
        <span class="location-refresh-icon">⟳</span>
      </button>
      <button
        type="button"
        class="location-arrow-btn"
        :class="{ 'location-arrow-expanded': showMap }"
        :title="showMap ? 'Hide map' : 'Mark location on map'"
        @click="toggleMap"
      >
        <ChevronDown class="arrow-icon" />
      </button>
    </div>

    <Transition name="map-slide">
      <div v-show="showMap" class="map-wrapper">
        <div ref="mapContainer" class="map-container" />
        <div v-if="isMapLoading" class="map-loading">Loading map...</div>
        <p class="map-hint">Click on the map to mark your delivery location. You can drag the marker to adjust.</p>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.mapbox-location-auto {
  width: 100%;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  overflow: hidden;
  background: #f9fafb;
}

.location-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  background: white;
}

.location-text {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
}

.location-loading {
  color: #6b7280;
}

.location-icon {
  width: 18px;
  height: 18px;
  color: #f97316;
  flex-shrink: 0;
}

.location-arrow-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border: none;
  border-radius: 8px;
  background: #f97316;
  color: white;
  cursor: pointer;
  transition: all 0.2s;
}

.location-arrow-btn:hover {
  background: #ea580c;
  transform: scale(1.05);
}

.location-refresh-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 8px;
  background: #f3f4f6;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
}
.location-refresh-btn:hover {
  background: #e5e7eb;
  color: #f97316;
}

.location-refresh-icon {
  font-size: 18px;
  line-height: 1;
}

.location-arrow-expanded .arrow-icon {
  transform: rotate(180deg);
}

.arrow-icon {
  width: 20px;
  height: 20px;
  transition: transform 0.2s;
}

.map-wrapper {
  position: relative;
  border-top: 1px solid #e5e7eb;
}

.map-container {
  width: 100%;
  height: 300px;
}

.map-loading {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  padding: 8px 16px;
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
  font-size: 14px;
  color: #6b7280;
}

.map-hint {
  padding: 10px 16px;
  font-size: 12px;
  color: #6b7280;
  background: #f9fafb;
  margin: 0;
}

.map-slide-enter-active,
.map-slide-leave-active {
  transition: opacity 0.25s ease;
}

.map-slide-enter-from,
.map-slide-leave-to {
  opacity: 0;
}

.map-slide-enter-to,
.map-slide-leave-from {
  opacity: 1;
}
</style>
