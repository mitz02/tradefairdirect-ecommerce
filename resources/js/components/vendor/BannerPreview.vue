<template>
  <!-- Exact canvas: same size as slot (desktop/mobile), content clipped so nothing flows outside -->
  <div
    ref="bannerContainer"
    class="relative w-full h-full bg-white overflow-hidden"
    :style="{
      width: containerWidth,
      height: containerHeight,
      minWidth: containerWidth,
      minHeight: containerHeight,
      maxWidth: containerWidth,
      maxHeight: containerHeight,
    }"
    @mousemove="handleMouseMove"
    @mouseup="handleMouseUp"
    @mouseleave="handleMouseUp"
  >
          <!-- Background: image or solid color -->
          <div
            v-if="currentBackgroundImageUrl"
            class="absolute inset-0"
            style="z-index: 1;"
          >
            <img
              ref="backgroundImage"
              :src="currentBackgroundImageUrl"
              alt="Banner background"
              class="w-full h-full"
              :style="{
                objectFit: 'contain',
                objectPosition: 'center',
              }"
              draggable="false"
              @load="onImageLoad"
            />
          </div>
          <div
            v-else
            class="absolute inset-0"
            style="z-index: 1;"
            :style="currentBackgroundColorStyle"
          >
          </div>

        <!-- Overlay (desktop and mobile independent) -->
        <div
          v-if="currentOverlay?.enabled"
          class="absolute inset-0"
          :style="{
            backgroundColor: currentOverlay.color,
            opacity: currentOverlay.opacity,
            zIndex: 5,
          }"
        ></div>

        <!-- Text Elements (Draggable) -->
        <div
          v-for="textEl in textElementsArray"
          :key="`text-element-${textEl.id}`"
          :ref="el => setTextElementRef(el, textEl.id)"
          class="absolute cursor-move select-none"
          :style="{
            left: `${textEl.x ?? 50}%`,
            top: `${textEl.y ?? 50}%`,
            zIndex: draggingElementId === textEl.id ? 200 : (selectedTextId === textEl.id ? 150 : (textEl.zIndex ?? 100)),
            pointerEvents: 'auto',
            fontFamily: textEl.fontFamily || 'inherit',
            ...(textEl.animation && textEl.animation !== 'none' ? {
              animationDuration: `${textEl.animationDuration || 0.6}s`,
              animationDelay: `${textEl.animationDelay ?? 0}s`,
              animationFillMode: 'forwards',
            } : {}),
            ...(draggingElementId === textEl.id ? {
              transform: `translate(-50%, -50%) rotate(${textEl.rotation ?? 0}deg) scale(1.05)`,
            } : {
              transform: `translate(-50%, -50%) rotate(${textEl.rotation ?? 0}deg)`,
            })
          }"
            :class="[
            draggingElementId === textEl.id ? 'opacity-95' : '',
            selectedTextId === textEl.id ? 'ring-2 ring-[#F68B1E] ring-offset-2' : '',
            getAnimationClass(textEl)
          ]"
          @mousedown="startDrag(textEl.id, $event)"
          @touchstart="startDrag(textEl.id, $event)"
          @click.stop="selectText(textEl.id)"
        >
          <div
            class="px-4 py-2 relative rounded-lg transition-all min-w-[50px] whitespace-nowrap"
            :class="[
              draggingElementId === textEl.id ? 'bg-white/40 backdrop-blur-md shadow-xl' : 'hover:bg-white/20',
              selectedTextId === textEl.id && draggingElementId !== textEl.id ? 'bg-white/30 backdrop-blur-sm' : ''
            ]"
            :style="{
              color: textEl.color || '#FF0000',
              fontSize: `${textEl.fontSize || 32}px`,
              fontWeight: textEl.fontWeight || '700',
              fontFamily: textEl.fontFamily || 'inherit',
              fontStyle: textEl.fontStyle || 'normal',
              textAlign: textEl.textAlign || 'left',
              letterSpacing: textEl.letterSpacing != null ? `${textEl.letterSpacing}px` : 'normal',
              backgroundColor: textEl.highlightColor || 'transparent',
              textShadow: '2px 2px 6px rgba(0,0,0,0.7), 0 0 10px rgba(0,0,0,0.3)',
              lineHeight: '1.2',
            }"
          >
            {{ textEl.text || 'New Text' }}
            <!-- Drag indicator -->
            <div
              v-if="draggingElementId === textEl.id"
              class="absolute -top-2 -right-2 bg-[#F68B1E] text-white text-xs px-2 py-1 rounded-full shadow-lg flex items-center gap-1 font-semibold"
              style="z-index: 300;"
            >
              <Move class="h-3 w-3" />
              Dragging
            </div>
            <!-- Selection indicator -->
            <div
              v-if="selectedTextId === textEl.id && draggingElementId !== textEl.id"
              class="absolute -top-2 -left-2 bg-[#F68B1E] text-white text-xs px-2 py-1 rounded-full shadow-lg flex items-center gap-1 font-semibold"
              style="z-index: 300;"
            >
              <Move class="h-3 w-3" />
              Selected
            </div>
            <!-- Rotation handle: drag when cursor at edge (bottom-right) -->
            <div
              v-if="(selectedTextId === textEl.id || draggingElementId === textEl.id)"
              class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-[#F68B1E] border-2 border-white shadow-lg cursor-grab active:cursor-grabbing flex items-center justify-center hover:scale-110 transition-transform"
              style="z-index: 310;"
              @mousedown.stop="startRotationDrag(textEl.id, false, $event)"
              @touchstart.stop.prevent="startRotationDrag(textEl.id, false, $event)"
            >
              <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
            </div>
          </div>
        </div>

        <!-- Buttons (Draggable) -->
        <div
          v-for="(button, index) in buttonsArray"
          :key="`button-${index}`"
          class="absolute cursor-move select-none"
          :style="{
            left: `${button.x ?? 50}%`,
            top: `${button.y ?? 80}%`,
            zIndex: draggingButtonIndex === index ? 210 : 120,
            pointerEvents: 'auto',
            fontFamily: button.fontFamily || 'inherit',
            ...(button.animation && button.animation !== 'none' ? {
              animationDuration: `${button.animationDuration || 0.6}s`,
              animationDelay: `${button.animationDelay ?? 0}s`,
              animationFillMode: 'forwards',
            } : {}),
            ...(draggingButtonIndex === index ? {
              transform: `translate(-50%, -50%) rotate(${button.rotation ?? 0}deg) scale(1.05)`,
            } : {
              transform: `translate(-50%, -50%) rotate(${button.rotation ?? 0}deg)`,
            })
          }"
          :class="[
            draggingButtonIndex === index ? 'opacity-95' : '',
            selectedButtonIndex === index ? 'ring-2 ring-[#F68B1E] ring-offset-2 rounded-lg' : '',
            getButtonAnimationClass(button)
          ]"
          @mousedown="startButtonDrag(index, $event)"
          @touchstart="startButtonDrag(index, $event)"
        >
          <button
            type="button"
            class="pointer-events-none rounded-md font-semibold transition-all select-none shadow-lg"
            :class="{
              'px-4 py-2': (button.size || 'md') === 'sm',
              'px-6 py-3': (button.size || 'md') === 'md',
              'px-8 py-4': (button.size || 'md') === 'lg',
            }"
            :style="{
              fontSize: `${button.fontSize ?? 14}px`,
              backgroundColor: button.backgroundColor || (button.style === 'primary' ? '#F68B1E' : '#FFFFFF'),
              color: button.textColor || (button.style === 'primary' ? '#FFFFFF' : '#1F2937'),
              border: button.style === 'secondary' ? '2px solid #D1D5DB' : 'none',
              fontFamily: button.fontFamily || 'inherit',
              fontStyle: button.fontStyle || 'normal',
              fontWeight: button.fontWeight || '600',
            }"
          >
            {{ button.text || `Button ${index + 1}` }}
          </button>
          <!-- Rotation handle at edge -->
          <div
            v-if="selectedButtonIndex === index || draggingButtonIndex === index"
            class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-[#F68B1E] border-2 border-white shadow-lg cursor-grab active:cursor-grabbing flex items-center justify-center hover:scale-110 transition-transform pointer-events-auto"
            style="z-index: 310;"
            @mousedown.stop="startRotationDrag(index, true, $event)"
            @touchstart.stop.prevent="startRotationDrag(index, true, $event)"
          >
            <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
          </div>
        </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import { Move, Image } from 'lucide-vue-next'

const props = defineProps({
  config: { 
    type: Object, 
    required: true,
    default: () => ({
      textElements: [],
      overlay: { enabled: false, color: '#000000', opacity: 0.45 },
      buttons: [],
    })
  },
  backgroundImageUrl: { type: String, default: null },
  backgroundImageUrlMobile: { type: String, default: null },
  backgroundColor: { type: String, default: null },
  backgroundColorMobile: { type: String, default: null },
  backgroundTypeDesktop: { type: String, default: 'image' },
  backgroundTypeMobile: { type: String, default: 'image' },
  products: { type: Array, default: () => [] },
  selectedTextId: { type: Number, default: null },
  selectedButtonIndex: { type: Number, default: null },
  previewMode: { type: String, default: 'desktop' },
  dimensions: {
    type: Object,
    default: () => ({
      desktop: { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 },
      mobile: { minWidth: 360, maxWidth: 540, minHeight: 240, maxHeight: 360 },
    })
  },
})

const emit = defineEmits(['update-text-position', 'select-text', 'select-button', 'update-button-position', 'update-preview-mode', 'update-text-rotation', 'update-button-rotation'])

// Use previewMode from props if provided, otherwise use local ref
const previewModeLocal = ref(props.previewMode || 'desktop')

const previewMode = computed({
  get: () => props.previewMode !== undefined ? props.previewMode : previewModeLocal.value,
  set: (value) => {
    previewModeLocal.value = value
    if (props.previewMode === undefined) {
      emit('update-preview-mode', value)
    }
  }
})

// Watch props.previewMode changes
watch(() => props.previewMode, (newMode) => {
  if (newMode !== undefined) {
    previewModeLocal.value = newMode
  }
})

// Current background image: completely independent for desktop and mobile
const currentBackgroundImageUrl = computed(() => {
  if (previewMode.value === 'mobile') {
    return props.backgroundTypeMobile === 'image' ? (props.backgroundImageUrlMobile || null) : null
  } else {
    return props.backgroundTypeDesktop === 'image' ? (props.backgroundImageUrl || null) : null
  }
})

// Solid background color when type is 'color' or when no image (fallback gray)
const currentBackgroundColorStyle = computed(() => {
  const isColor = previewMode.value === 'mobile'
    ? (props.backgroundTypeMobile === 'color')
    : (props.backgroundTypeDesktop === 'color')
  const color = previewMode.value === 'mobile'
    ? (props.backgroundColorMobile || props.backgroundColor || '#f3f4f6')
    : (props.backgroundColor || '#f3f4f6')
  return { backgroundColor: isColor ? color : '#f3f4f6' }
})

// Overlay: desktop and mobile independent (config.overlay.desktop / config.overlay.mobile; fallback legacy config.overlay)
const currentOverlay = computed(() => {
  const o = props.config?.overlay
  if (!o) return null
  if (o.desktop && o.mobile) {
    return previewMode.value === 'mobile' ? o.mobile : o.desktop
  }
  return o
})

// Direct computed reference to text elements array for reactivity - filter by preview mode
const textElementsArray = computed(() => {
  const allElements = props.config?.textElements || []
  // Filter elements by current preview mode (desktop/mobile)
  return allElements.filter(el => !el.mode || el.mode === previewMode.value)
})

const buttonsArray = computed(() => {
  const allButtons = props.config?.buttons || []
  // Filter buttons by current preview mode (desktop/mobile)
  return allButtons.filter(btn => !btn.mode || btn.mode === previewMode.value)
})
const bannerContainer = ref(null)
const backgroundImage = ref(null)
const draggingElementId = ref(null)
const draggingButtonIndex = ref(null)
const dragStart = ref({ x: 0, y: 0 })
const elementStartPos = ref({ x: 0, y: 0 })
const textElementRefs = ref({})
const CLICK_THRESHOLD = 6

// Rotation drag state: rotatingTextId (number) or rotatingButtonIndex (number), isButton (bool), start angle and rotation
const rotatingTextId = ref(null)
const rotatingButtonIndex = ref(null)
const rotationDragStart = ref({ angle: 0, rotation: 0 })
// Live preview shows exact slot dimensions: use highest (max) for desktop and mobile
const containerWidth = ref((previewMode.value === 'desktop' ? props.dimensions.desktop.maxWidth : props.dimensions.mobile.maxWidth) + 'px')
const containerHeight = ref((previewMode.value === 'desktop' ? props.dimensions.desktop.maxHeight : props.dimensions.mobile.maxHeight) + 'px')

// Update container to current mode's max dimensions
function updateContainerToMaxDimensions() {
  const isDesktop = previewMode.value === 'desktop'
  containerWidth.value = (isDesktop ? props.dimensions.desktop.maxWidth : props.dimensions.mobile.maxWidth) + 'px'
  containerHeight.value = (isDesktop ? props.dimensions.desktop.maxHeight : props.dimensions.mobile.maxHeight) + 'px'
}

const onImageLoad = () => {
  // Container stays at exact slot dimensions (max × max); image fits inside with object-fit: contain
  updateContainerToMaxDimensions()
}

const setTextElementRef = (el, id) => {
  if (el) {
    textElementRefs.value[id] = el
  }
}

const selectText = (elementId) => {
  emit('select-text', elementId)
}

const startDrag = (elementId, event) => {
  event.preventDefault()
  event.stopPropagation()
  
  if (!bannerContainer.value) return
  
  draggingElementId.value = elementId
  
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  
  dragStart.value = { x: clientX, y: clientY }
  
  const elements = textElementsArray.value
  const element = elements.find(el => el && el.id === elementId)
  if (element) {
    elementStartPos.value = { x: element.x || 50, y: element.y || 50 }
  }
  
  // Prevent scrolling during drag
  document.body.style.overflow = 'hidden'
  document.body.style.userSelect = 'none'
  
  document.addEventListener('mousemove', handleDrag, { passive: false })
  document.addEventListener('mouseup', stopDrag)
  document.addEventListener('touchmove', handleDrag, { passive: false })
  document.addEventListener('touchend', stopDrag)
}

const getContainerPercent = (clientX, clientY) => {
  if (!bannerContainer.value) return { x: 50, y: 50 }
  const rect = bannerContainer.value.getBoundingClientRect()
  
  // Calculate position relative to container, accounting for any scrolling
  const relativeX = clientX - rect.left
  const relativeY = clientY - rect.top
  
  // Allow placement at extreme ends (0% and 100%) without clamping
  // Only clamp if outside container bounds (negative or beyond)
  let clampedX = relativeX
  let clampedY = relativeY
  
  // Allow negative values for edge placement, but limit extreme values
  if (relativeX < -rect.width * 0.1) clampedX = -rect.width * 0.1
  if (relativeX > rect.width * 1.1) clampedX = rect.width * 1.1
  if (relativeY < -rect.height * 0.1) clampedY = -rect.height * 0.1
  if (relativeY > rect.height * 1.1) clampedY = rect.height * 1.1
  
  // Convert to percentage - allow negative and >100% for edge placement
  const x = (clampedX / rect.width) * 100
  const y = (clampedY / rect.height) * 100
  
  // Clamp final percentage to reasonable bounds (-10% to 110% to allow edge placement)
  return { 
    x: Math.max(-10, Math.min(110, x)), 
    y: Math.max(-10, Math.min(110, y)) 
  }
}

const handleDrag = (event) => {
  event.preventDefault()
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  
  if (draggingElementId.value !== null && draggingElementId.value !== undefined) {
    const { x: newX, y: newY } = getContainerPercent(clientX, clientY)
    const elements = textElementsArray.value
    const element = elements.find(el => el && el.id === draggingElementId.value)
    if (element) {
      element.x = newX
      element.y = newY
      emit('update-text-position', draggingElementId.value, newX, newY)
    }
    return
  }
  
  if (draggingButtonIndex.value !== null && draggingButtonIndex.value !== undefined) {
    const { x: newX, y: newY } = getContainerPercent(clientX, clientY)
    const buttons = buttonsArray.value
    const btn = buttons[draggingButtonIndex.value]
    if (btn) {
      btn.x = newX
      btn.y = newY
      emit('update-button-position', draggingButtonIndex.value, newX, newY)
    }
  }
}

const stopDrag = (event) => {
  const btnIdx = draggingButtonIndex.value
  if (btnIdx != null && event) {
    const t = event.changedTouches?.[0]
    const cx = t ? t.clientX : event.clientX
    const cy = t ? t.clientY : event.clientY
    if (cx != null && cy != null) {
      const dx = Math.abs(cx - dragStart.value.x)
      const dy = Math.abs(cy - dragStart.value.y)
      if (dx < CLICK_THRESHOLD && dy < CLICK_THRESHOLD) emit('select-button', btnIdx)
    }
  }
  draggingElementId.value = null
  draggingButtonIndex.value = null
  document.removeEventListener('mousemove', handleDrag)
  document.removeEventListener('mouseup', stopDrag)
  document.removeEventListener('touchmove', handleDrag)
  document.removeEventListener('touchend', stopDrag)
}

const startButtonDrag = (buttonIndex, event) => {
  event.preventDefault()
  event.stopPropagation()
  if (!bannerContainer.value) return
  
  draggingButtonIndex.value = buttonIndex
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  dragStart.value = { x: clientX, y: clientY }
  
  document.body.style.overflow = 'hidden'
  document.body.style.userSelect = 'none'
  
  document.addEventListener('mousemove', handleDrag, { passive: false })
  document.addEventListener('mouseup', stopDrag)
  document.addEventListener('touchmove', handleDrag, { passive: false })
  document.addEventListener('touchend', stopDrag)
}

function getElementCenterInScreen(isButton, idOrIndex) {
  if (!bannerContainer.value) return null
  const rect = bannerContainer.value.getBoundingClientRect()
  let xPercent = 50, yPercent = 50
  if (isButton) {
    const btn = buttonsArray.value[idOrIndex]
    if (btn) {
      xPercent = btn.x ?? 50
      yPercent = btn.y ?? 80
    }
  } else {
    const el = textElementsArray.value.find((e) => e.id === idOrIndex)
    if (el) {
      xPercent = el.x ?? 50
      yPercent = el.y ?? 50
    }
  }
  const centerX = rect.left + (xPercent / 100) * rect.width
  const centerY = rect.top + (yPercent / 100) * rect.height
  return { centerX, centerY }
}

function startRotationDrag(idOrIndex, isButton, event) {
  event.preventDefault()
  event.stopPropagation()
  if (!bannerContainer.value) return
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  const center = getElementCenterInScreen(isButton, idOrIndex)
  if (!center) return
  const angle = Math.atan2(clientY - center.centerY, clientX - center.centerX)
  let initialRotation = 0
  if (isButton) {
    const btn = buttonsArray.value[idOrIndex]
    initialRotation = btn?.rotation ?? 0
    rotatingButtonIndex.value = idOrIndex
    rotatingTextId.value = null
  } else {
    const el = textElementsArray.value.find((e) => e.id === idOrIndex)
    initialRotation = el?.rotation ?? 0
    rotatingTextId.value = idOrIndex
    rotatingButtonIndex.value = null
  }
  rotationDragStart.value = { angle, rotation: initialRotation }
  document.body.style.overflow = 'hidden'
  document.body.style.userSelect = 'none'
  document.addEventListener('mousemove', handleRotationMove, { passive: false })
  document.addEventListener('mouseup', stopRotationDrag)
  document.addEventListener('touchmove', handleRotationMove, { passive: false })
  document.addEventListener('touchend', stopRotationDrag)
}

function handleRotationMove(event) {
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  const isButton = rotatingButtonIndex.value !== null
  const idOrIndex = isButton ? rotatingButtonIndex.value : rotatingTextId.value
  if (idOrIndex == null) return
  const center = getElementCenterInScreen(isButton, idOrIndex)
  if (!center) return
  const currentAngle = Math.atan2(clientY - center.centerY, clientX - center.centerX)
  const deltaDeg = ((currentAngle - rotationDragStart.value.angle) * 180) / Math.PI
  let newRotation = rotationDragStart.value.rotation + deltaDeg
  newRotation = Math.round(newRotation)
  if (newRotation > 180) newRotation -= 360
  if (newRotation < -180) newRotation += 360
  if (isButton) {
    const btn = buttonsArray.value[idOrIndex]
    if (btn) {
      btn.rotation = newRotation
      emit('update-button-rotation', idOrIndex, newRotation)
    }
  } else {
    const el = textElementsArray.value.find((e) => e.id === idOrIndex)
    if (el) {
      el.rotation = newRotation
      emit('update-text-rotation', idOrIndex, newRotation)
    }
  }
}

function stopRotationDrag() {
  rotatingTextId.value = null
  rotatingButtonIndex.value = null
  document.removeEventListener('mousemove', handleRotationMove)
  document.removeEventListener('mouseup', stopRotationDrag)
  document.removeEventListener('touchmove', handleRotationMove)
  document.removeEventListener('touchend', stopRotationDrag)
  document.body.style.overflow = ''
  document.body.style.userSelect = ''
}

const handleMouseMove = (event) => {
  if (draggingElementId.value !== null || draggingButtonIndex.value !== null) {
    handleDrag(event)
  }
}

const handleMouseUp = () => {
  stopDrag()
}

// Get animation class for text elements
const getAnimationClass = (textEl) => {
  if (!textEl || !textEl.animation || textEl.animation === 'none') return ''
  
  const classes = {
    'fade-in': 'animate-fade-in',
    'slide-up': 'animate-slide-up',
    'slide-down': 'animate-slide-down',
    'slide-left': 'animate-slide-left',
    'slide-right': 'animate-slide-right',
    'zoom-in': 'animate-zoom-in',
    'zoom-out': 'animate-zoom-out',
    'bounce': 'animate-bounce',
    'pulse': 'animate-pulse',
  }
  
  return classes[textEl.animation] || ''
}

// Get animation class for buttons
const getButtonAnimationClass = (button) => {
  if (!button || !button.animation || button.animation === 'none') return ''
  
  const classes = {
    'fade-in': 'animate-fade-in',
    'slide-up': 'animate-slide-up',
    'slide-down': 'animate-slide-down',
    'slide-left': 'animate-slide-left',
    'slide-right': 'animate-slide-right',
    'zoom-in': 'animate-zoom-in',
    'zoom-out': 'animate-zoom-out',
    'bounce': 'animate-bounce',
    'pulse': 'animate-pulse',
  }
  
  return classes[button.animation] || ''
}

onMounted(() => {
  // Component is ready
})

onBeforeUnmount(() => {
  stopDrag()
  stopRotationDrag()
})

// Watch for text elements changes to ensure they render
watch(() => textElementsArray.value, () => {
  // Force reactivity update
}, { deep: true, immediate: true })

// Watch for image URL changes: keep container at exact slot dimensions (max)
watch(() => currentBackgroundImageUrl.value, () => {
  updateContainerToMaxDimensions()
  if (currentBackgroundImageUrl.value) {
    nextTick(() => {
      setTimeout(() => {
        if (backgroundImage.value) onImageLoad()
      }, 100)
    })
  }
})

// Watch for preview mode changes: switch to current mode's max dimensions
watch(() => previewMode.value, () => {
  updateContainerToMaxDimensions()
})

// Watch for dimensions prop changes
watch(() => props.dimensions, () => {
  updateContainerToMaxDimensions()
}, { deep: true, immediate: true })
</script>

<style scoped>
/* Animation keyframes */
@keyframes fade-in {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes slide-up {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateY(30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateY(0);
  }
}

@keyframes slide-down {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateY(-30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateY(0);
  }
}

@keyframes slide-left {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateX(30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateX(0);
  }
}

@keyframes slide-right {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateX(-30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateX(0);
  }
}

@keyframes zoom-in {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) scale(0.3);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1);
  }
}

@keyframes zoom-out {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) scale(1.5);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1);
  }
}

@keyframes bounce {
  0%, 20%, 53%, 80%, 100% {
    transform: translate(-50%, -50%) translateY(0);
  }
  40%, 43% {
    transform: translate(-50%, -50%) translateY(-30px);
  }
  70% {
    transform: translate(-50%, -50%) translateY(-15px);
  }
  90% {
    transform: translate(-50%, -50%) translateY(-4px);
  }
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.animate-fade-in {
  animation: fade-in ease-out forwards;
}

.animate-slide-up {
  animation: slide-up ease-out forwards;
}

.animate-slide-down {
  animation: slide-down ease-out forwards;
}

.animate-slide-left {
  animation: slide-left ease-out forwards;
}

.animate-slide-right {
  animation: slide-right ease-out forwards;
}

.animate-zoom-in {
  animation: zoom-in ease-out forwards;
}

.animate-zoom-out {
  animation: zoom-out ease-out forwards;
}

.animate-bounce {
  animation: bounce 1s ease-out forwards;
}

.animate-pulse {
  animation: pulse 2s ease-in-out infinite;
}
</style>
