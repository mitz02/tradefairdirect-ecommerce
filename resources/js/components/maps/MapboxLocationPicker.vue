<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({
      address_line_1: '',
      city: 'Lagos',
      state: 'Lagos',
      postal_code: '',
      latitude: null,
      longitude: null,
    })
  },
  center: {
    type: Array,
    default: () => [3.3792, 6.5244] // Lagos, Nigeria coordinates
  },
  zoom: {
    type: Number,
    default: 12
  },
  mapHeight: {
    type: [String, Number],
    default: 400
  }
})

const emit = defineEmits(['update:modelValue'])

const mapContainer = ref(null)
const map = ref(null)
const marker = ref(null)
const mapboxgl = ref(null)
const isGettingLocation = ref(false)
const locationError = ref(null)

const MAPBOX_TOKEN = 'pk.eyJ1IjoibWl0eDAyIiwiYSI6ImNta29qMnZxYTA2a2UzZ3NhNDVtazJwNGUifQ.7oWIHr5mzmTRWG2SEmK52Q'

const location = ref({
  address_line_1: props.modelValue.address_line_1 || '',
  city: props.modelValue.city || 'Lagos',
  state: props.modelValue.state || 'Lagos',
  town: props.modelValue.town || '',
  postal_code: props.modelValue.postal_code || '',
  latitude: props.modelValue.latitude || null,
  longitude: props.modelValue.longitude || null,
})

onMounted(async () => {
  // Dynamically load Mapbox GL JS
  if (!window.mapboxgl) {
    const script = document.createElement('script')
    script.src = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js'
    script.onload = async () => {
      await initializeMap()
      // Auto-detect location after map is initialized if not already set
      if (!location.value.latitude || !location.value.longitude) {
        getCurrentLocation()
      }
    }
    document.head.appendChild(script)

    const link = document.createElement('link')
    link.href = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css'
    link.rel = 'stylesheet'
    document.head.appendChild(link)
  } else {
    await initializeMap()
    // Auto-detect location after map is initialized if not already set
    if (!location.value.latitude || !location.value.longitude) {
      getCurrentLocation()
    }
  }
})

const initializeMap = async () => {
  if (!mapContainer.value) return Promise.resolve()

  // Load Mapbox Geocoder if not already loaded
  if (!window.MapboxGeocoder) {
    const geocoderScript = document.createElement('script')
    geocoderScript.src = 'https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-geocoder/v5.0.0/mapbox-gl-geocoder.min.js'
    const geocoderLink = document.createElement('link')
    geocoderLink.href = 'https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-geocoder/v5.0.0/mapbox-gl-geocoder.css'
    geocoderLink.rel = 'stylesheet'
    document.head.appendChild(geocoderLink)
    await new Promise((resolve) => {
      geocoderScript.onload = resolve
      document.head.appendChild(geocoderScript)
    })
  }

  mapboxgl.value = window.mapboxgl
  mapboxgl.value.accessToken = MAPBOX_TOKEN

  map.value = new mapboxgl.value.Map({
    container: mapContainer.value,
    style: 'mapbox://styles/mapbox/streets-v12',
    center: props.center,
    zoom: props.zoom
  })

  // Add navigation controls
  map.value.addControl(new mapboxgl.value.NavigationControl(), 'top-right')

  // Wait for map to load
  return new Promise((resolve) => {
    map.value.on('load', () => {
      // Add geocoder for searching locations
      const geocoder = new window.MapboxGeocoder({
        accessToken: MAPBOX_TOKEN,
        mapboxgl: mapboxgl.value,
        placeholder: 'Search for a location in Nigeria',
        bbox: [2.69, 4.27, 14.68, 13.89], // Nigeria bounding box
        proximity: { longitude: 7.43, latitude: 10.52 }, // Kaduna area
        countries: 'ng'
      })

      geocoder.on('result', (e) => {
        const result = e.result
        const { city, state, town } = extractLocation(result)
        updateLocation({
          address_line_1: result.place_name || result.text || '',
          city: city || 'Lagos',
          state: state || 'Lagos',
          town: town || '',
          postal_code: result.properties?.postcode || '',
          latitude: result.center[1],
          longitude: result.center[0],
        })
        placeMarker(result.center)
      })

      map.value.addControl(geocoder, 'top-left')

      // Add click handler to place marker
      map.value.on('click', (e) => {
        const { lng, lat } = e.lngLat
        placeMarker([lng, lat])
        reverseGeocode([lng, lat])
      })

      // Initialize marker if location exists
      if (location.value.latitude && location.value.longitude) {
        placeMarker([location.value.longitude, location.value.latitude])
      } else {
        // Auto-detect location if not set
        getCurrentLocation()
      }

      resolve()
    })
  })
}

const placeMarker = (coordinates) => {
  if (marker.value) {
    marker.value.setLngLat(coordinates)
  } else if (map.value && mapboxgl.value) {
    marker.value = new mapboxgl.value.Marker({
      color: '#f97316',
      draggable: true
    })
      .setLngLat(coordinates)
      .addTo(map.value)

    marker.value.on('dragend', () => {
      const lngLat = marker.value.getLngLat()
      reverseGeocode([lngLat.lng, lngLat.lat])
    })
  }

  if (map.value) {
    map.value.flyTo({
      center: coordinates,
      zoom: 15
    })
  }
}

const reverseGeocode = async (coordinates) => {
  try {
    const [lng, lat] = coordinates
    const response = await fetch(
      `https://api.mapbox.com/geocoding/v5/mapbox.places/${lng},${lat}.json?access_token=${MAPBOX_TOKEN}&country=ng`
    )
    const data = await response.json()

    if (data.features && data.features.length > 0) {
      const feature = data.features[0]
      const { city, state, town } = extractLocation(feature)
      updateLocation({
        address_line_1: feature.place_name || feature.text || '',
        city: city || 'Lagos',
        state: state || 'Lagos',
        town: town || '',
        postal_code: feature.properties?.postcode || '',
        latitude: lat,
        longitude: lng,
      })
    } else {
      updateLocation({
        address_line_1: '',
        city: 'Lagos',
        state: 'Lagos',
        town: '',
        postal_code: '',
        latitude: lat,
        longitude: lng,
      })
    }
  } catch (error) {
    console.error('Reverse geocoding error:', error)
    updateLocation({
      ...location.value,
      latitude: coordinates[1],
      longitude: coordinates[0],
    })
  }
}

const extractLocation = (feature) => {
  const context = feature.context || []
  const regionContext = context.find(ctx => ctx.id?.startsWith('region'))
  const placeContext = context.find(ctx => ctx.id?.startsWith('place'))
  const localityContext = context.find(ctx => ctx.id?.startsWith('locality') || ctx.id?.startsWith('neighborhood'))
  return {
    state: regionContext?.text || 'Lagos',
    city: placeContext?.text || localityContext?.text || 'Lagos',
    town: localityContext?.text || placeContext?.text || '',
  }
}

const extractCity = (feature) => {
  const { city } = extractLocation(feature)
  return city
}

const updateLocation = (newLocation) => {
  location.value = { ...location.value, ...newLocation }
  emit('update:modelValue', { ...location.value })
}

const getCurrentLocation = () => {
  if (!navigator.geolocation) {
    locationError.value = 'Geolocation is not supported by your browser'
    return
  }

  isGettingLocation.value = true
  locationError.value = null

  navigator.geolocation.getCurrentPosition(
    (position) => {
      const { latitude, longitude } = position.coords
      
      // Check if location is in Lagos (rough bounds check)
      const isInLagos = latitude >= 6.2444 && latitude <= 6.8044 && 
                       longitude >= 3.0589 && longitude <= 3.6994
      
      if (!isInLagos) {
        // Location outside Lagos - still allow, user may be elsewhere in Nigeria
        locationError.value = null
        isGettingLocation.value = false
      }

      // Place marker and reverse geocode
      if (map.value) {
        placeMarker([longitude, latitude])
        reverseGeocode([longitude, latitude])
      } else {
        // If map is not ready, store coordinates and they'll be used when map loads
        updateLocation({
          ...location.value,
          latitude,
          longitude,
        })
      }
      
      isGettingLocation.value = false
    },
    (error) => {
      isGettingLocation.value = false
      switch (error.code) {
        case error.PERMISSION_DENIED:
          locationError.value = 'Location access denied. Please enable location permissions in your browser settings.'
          break
        case error.POSITION_UNAVAILABLE:
          locationError.value = 'Location information is unavailable.'
          break
        case error.TIMEOUT:
          locationError.value = 'Location request timed out. Please try again.'
          break
        default:
          locationError.value = 'An unknown error occurred while getting your location.'
          break
      }
    },
    {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    }
  )
}

watch(() => props.modelValue, (newValue) => {
  if (newValue.latitude && newValue.longitude) {
    location.value = { ...newValue }
    if (map.value) {
      placeMarker([newValue.longitude, newValue.latitude])
    }
  }
}, { deep: true })

onBeforeUnmount(() => {
  if (map.value) {
    map.value.remove()
  }
})
</script>

<template>
  <div class="mapbox-location-picker">
    <div class="map-controls">
      <button
        @click="getCurrentLocation"
        :disabled="isGettingLocation"
        class="current-location-btn"
        type="button"
        title="Get my current location"
      >
        <i v-if="!isGettingLocation" class="bi bi-geo-alt-fill"></i>
        <i v-else class="bi bi-arrow-repeat animate-spin"></i>
        <span>{{ isGettingLocation ? 'Getting location...' : 'Use My Location' }}</span>
      </button>
    </div>
    <div ref="mapContainer" class="map-container" :style="{ height: typeof mapHeight === 'number' ? `${mapHeight}px` : mapHeight }"></div>
    <div v-if="locationError" class="location-error">
      <i class="bi bi-exclamation-triangle"></i>
      <span>{{ locationError }}</span>
    </div>
    <div v-if="location.address_line_1 || location.city || (location.latitude && location.longitude)" class="selected-location">
      <div class="location-details">
        <p v-if="location.address_line_1" class="location-address">{{ location.address_line_1 }}</p>
        <p v-if="location.city || location.state" class="location-city">{{ [location.town, location.city, location.state].filter(Boolean).join(', ') }}</p>
        <p v-else-if="location.latitude && location.longitude" class="location-city">Location detected</p>
        <p v-if="location.postal_code" class="location-postal">{{ location.postal_code }}</p>
      </div>
      <p class="location-hint">If the location is incorrect, drag the marker on the map to the correct position.</p>
    </div>
  </div>
</template>

<style scoped>
.mapbox-location-picker {
  width: 100%;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e5e7eb;
}

.map-controls {
  padding: 10px;
  background: white;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
}

.current-location-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  background: #f97316;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.current-location-btn:hover:not(:disabled) {
  background: #ea580c;
  transform: translateY(-1px);
  box-shadow: 0 2px 4px rgba(249, 115, 22, 0.3);
}

.current-location-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.current-location-btn i {
  font-size: 16px;
}

.location-error {
  padding: 12px;
  background: #fef2f2;
  border-top: 1px solid #e5e7eb;
  color: #dc2626;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.location-error i {
  font-size: 16px;
  flex-shrink: 0;
}

.map-container {
  width: 100%;
  height: 400px;
  position: relative;
}

.selected-location {
  padding: 12px;
  background: #f9fafb;
  border-top: 1px solid #e5e7eb;
}

.location-details {
  font-size: 14px;
}

.location-address {
  font-weight: 600;
  color: #111827;
  margin-bottom: 4px;
}

.location-city {
  color: #6b7280;
  font-size: 13px;
  margin-bottom: 2px;
}

.location-postal {
  color: #9ca3af;
  font-size: 12px;
}

.location-hint {
  margin-top: 8px;
  font-size: 12px;
  color: #6b7280;
  font-style: italic;
}

/* Mapbox controls styling */
:deep(.mapboxgl-ctrl-geocoder) {
  width: 100%;
  max-width: 100%;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

:deep(.mapboxgl-ctrl-geocoder input) {
  padding: 10px 12px;
  font-size: 14px;
}

:deep(.mapboxgl-ctrl-top-left) {
  top: 10px;
  left: 10px;
}

:deep(.mapboxgl-ctrl-top-right) {
  top: 10px;
  right: 10px;
}
</style>
