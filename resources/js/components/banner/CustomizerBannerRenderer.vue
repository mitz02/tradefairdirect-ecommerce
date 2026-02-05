<template>
  <div
    class="customizer-banner-container"
    :style="{
      width: '100%',
      height: '100%',
      position: 'absolute',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      overflow: 'visible',
      isolation: 'isolate',
    }"
  >
    <!-- Background: image or solid color -->
    <div
      v-if="backgroundImageUrl || safeConfig.background_image"
      class="customizer-banner-bg"
      :style="{
        position: 'absolute',
        top: 0,
        left: 0,
        width: '100%',
        height: '100%',
        zIndex: 1,
      }"
    >
      <img
        :src="backgroundImageUrl || (safeConfig.background_image ? `/storage/${safeConfig.background_image}` : '')"
        alt="Banner background"
        class="customizer-banner-bg-img"
        :style="{
          width: '100%',
          height: '100%',
          objectFit: 'cover',
          objectPosition: 'center',
        }"
      />
    </div>
    <div
      v-else
      class="customizer-banner-bg"
      :style="{
        position: 'absolute',
        top: 0,
        left: 0,
        width: '100%',
        height: '100%',
        backgroundColor: safeConfig.background_color || '#e5e7eb',
        zIndex: 1,
      }"
    ></div>

    <!-- Overlay (desktop vs mobile independent) -->
    <div
      v-if="currentOverlay && currentOverlay.enabled"
      class="customizer-banner-overlay"
      :style="{
        position: 'absolute',
        top: 0,
        left: 0,
        width: '100%',
        height: '100%',
        backgroundColor: currentOverlay.color || '#000000',
        opacity: currentOverlay.opacity !== undefined ? currentOverlay.opacity : 0.45,
        zIndex: 5,
      }"
    ></div>

    <!-- Text Elements - Same as BannerDesignPreview: mode filter, fontFamily, letterSpacing, highlightColor, etc. -->
    <div
      v-for="(textEl, index) in textElementsFiltered"
      :key="`text-${textEl.id || index}`"
      class="customizer-text-element"
      :style="{
        position: 'absolute',
        left: `${textEl.x !== undefined ? textEl.x : 50}%`,
        top: `${textEl.y !== undefined ? textEl.y : 50}%`,
        transform: `translate(-50%, -50%) rotate(${textEl.rotation ?? 0}deg)`,
        zIndex: textEl.zIndex ?? 100,
        fontFamily: textEl.fontFamily || 'inherit',
        pointerEvents: 'none',
        ...getAnimationStyle(textEl),
      }"
      :class="getAnimationClass(textEl)"
    >
      <div
        class="customizer-text-content px-4 py-2 rounded-lg min-w-[50px] whitespace-nowrap"
        :style="{
          color: textEl.color || '#FF0000',
          fontSize: `${textEl.fontSize ?? 32}px`,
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
      </div>
    </div>

    <!-- Buttons - Same as BannerDesignPreview: mode filter, size sm/md/lg, colors, animation -->
    <div
      v-for="(button, index) in buttonsFiltered"
      :key="`button-${index}`"
      class="customizer-button-wrapper"
      :style="{
        position: 'absolute',
        left: `${button.x !== undefined ? button.x : 50}%`,
        top: `${button.y !== undefined ? button.y : 80}%`,
        zIndex: 120,
        fontFamily: button.fontFamily || 'inherit',
        transform: `translate(-50%, -50%) rotate(${button.rotation ?? 0}deg)`,
        pointerEvents: 'auto',
        ...getButtonAnimationStyle(button),
      }"
      :class="getButtonAnimationClass(button)"
    >
      <a
        :href="getButtonLink(button)"
        class="customizer-button-link inline-block rounded-md font-semibold shadow-lg"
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
      </a>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'

const props = defineProps({
  config: {
    type: Object,
    required: true,
    default: () => ({
      textElements: [],
      overlay: { enabled: false, color: '#000000', opacity: 0.45 },
      buttons: [],
      background_image: null,
    })
  },
  backgroundImageUrl: {
    type: String,
    default: null
  },
  isMobile: {
    type: Boolean,
    default: false
  },
  products: {
    type: Array,
    default: () => []
  },
  vendorStoreSlug: {
    type: String,
    default: null
  }
})

// Ensure config has required structure
const safeConfig = computed(() => {
  const cfg = props.config || {}
  const bgImage = props.isMobile && cfg.background_image_mobile
    ? cfg.background_image_mobile
    : (cfg.background_image || null)
  const bgColor = props.isMobile && cfg.background_color_mobile
    ? cfg.background_color_mobile
    : (cfg.background_color || '#e5e7eb')
  return {
    textElements: Array.isArray(cfg.textElements) ? cfg.textElements : [],
    overlay: cfg.overlay || { enabled: false, color: '#000000', opacity: 0.45 },
    buttons: Array.isArray(cfg.buttons) ? cfg.buttons : [],
    background_image: bgImage,
    background_color: bgColor,
  }
})

// Filter by mode (desktop/mobile) - same as BannerDesignPreview
const displayMode = computed(() => props.isMobile ? 'mobile' : 'desktop')
const textElementsFiltered = computed(() => {
  const all = safeConfig.value.textElements || []
  return all.filter((el) => !el.mode || el.mode === displayMode.value)
})
const buttonsFiltered = computed(() => {
  const all = safeConfig.value.buttons || []
  return all.filter((btn) => !btn.mode || btn.mode === displayMode.value)
})

// Overlay: use desktop or mobile based on isMobile (config.overlay.desktop / .mobile; fallback legacy single overlay)
const currentOverlay = computed(() => {
  const o = safeConfig.value.overlay
  if (!o) return null
  if (o.desktop && o.mobile) {
    return props.isMobile ? o.mobile : o.desktop
  }
  return o
})

onMounted(() => {
  // Debug: Log config to console
  if (process.env.NODE_ENV === 'development') {
    console.log('CustomizerBannerRenderer Config:', safeConfig.value)
    console.log('Text Elements:', safeConfig.value.textElements)
    console.log('Buttons:', safeConfig.value.buttons)
  }
})

const getAnimationClass = (textEl) => {
  if (!textEl || !textEl.animation || textEl.animation === 'none') return ''
  
  const classes = {
    'fade-in': 'customizer-animate-fade-in',
    'slide-up': 'customizer-animate-slide-up',
    'slide-down': 'customizer-animate-slide-down',
    'slide-left': 'customizer-animate-slide-left',
    'slide-right': 'customizer-animate-slide-right',
    'zoom-in': 'customizer-animate-zoom-in',
    'zoom-out': 'customizer-animate-zoom-out',
    'bounce': 'customizer-animate-bounce',
    'pulse': 'customizer-animate-pulse',
  }
  
  return classes[textEl.animation] || ''
}

const getAnimationStyle = (textEl) => {
  if (!textEl || !textEl.animation || textEl.animation === 'none') return {}
  const duration = textEl.animationDuration ?? 0.6
  return {
    animationDuration: `${duration}s`,
    animationFillMode: 'forwards',
  }
}

const getButtonAnimationClass = (button) => {
  if (!button?.animation || button.animation === 'none') return ''
  const map = {
    'fade-in': 'customizer-animate-fade-in',
    'slide-up': 'customizer-animate-slide-up',
    'slide-down': 'customizer-animate-slide-down',
    'slide-left': 'customizer-animate-slide-left',
    'slide-right': 'customizer-animate-slide-right',
    'zoom-in': 'customizer-animate-zoom-in',
    'zoom-out': 'customizer-animate-zoom-out',
    'bounce': 'customizer-animate-bounce',
    'pulse': 'customizer-animate-pulse',
  }
  return map[button.animation] || ''
}

const getButtonAnimationStyle = (button) => {
  if (!button?.animation || button.animation === 'none') return {}
  const duration = button.animationDuration ?? 0.6
  return {
    animationDuration: `${duration}s`,
    animationFillMode: 'forwards',
  }
}

const getButtonLink = (button) => {
  if (button.linkType === 'product' && button.productId) {
    const product = props.products.find(p => String(p.id) === String(button.productId))
    if (product && product.slug) {
      return `/products/${product.slug}`
    }
  } else if (button.linkType === 'store') {
    if (props.vendorStoreSlug) {
      return `/store/${props.vendorStoreSlug}`
    }
    return '/products' // Fallback
  }
  return button.buttonLink || button.link || '/products'
}
</script>

<style scoped>
/* Container - Isolated from parent styles */
.customizer-banner-container {
  isolation: isolate;
  contain: layout style paint;
  display: block;
  box-sizing: border-box;
  font-family: inherit;
  line-height: normal;
}

.customizer-banner-container * {
  box-sizing: border-box;
}

/* Background Image */
.customizer-banner-bg {
  pointer-events: none;
}

.customizer-banner-bg-img,
.customizer-banner-bg img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
}

/* Overlay */
.customizer-banner-overlay {
  pointer-events: none;
}

/* Text Elements - Completely isolated */
.customizer-text-element {
  pointer-events: none;
  isolation: isolate;
}

.customizer-text-content {
  pointer-events: auto;
  user-select: none;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  visibility: visible !important;
  opacity: 1 !important;
  display: inline-block !important;
}

/* Buttons */
.customizer-button-wrapper {
  pointer-events: auto;
}

.customizer-button-link {
  cursor: pointer;
  text-decoration: none;
  display: inline-block;
  transition: transform 0.2s;
}
.customizer-button-link:hover {
  transform: scale(1.05);
}

/* Animations - Scoped to prevent interference */
@keyframes customizer-fade-in {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes customizer-slide-up {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateY(30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateY(0);
  }
}

@keyframes customizer-slide-down {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateY(-30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateY(0);
  }
}

@keyframes customizer-slide-left {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateX(30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateX(0);
  }
}

@keyframes customizer-slide-right {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) translateX(-30px);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) translateX(0);
  }
}

@keyframes customizer-zoom-in {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) scale(0.5);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1);
  }
}

@keyframes customizer-zoom-out {
  from {
    opacity: 0;
    transform: translate(-50%, -50%) scale(1.5);
  }
  to {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1);
  }
}

@keyframes customizer-bounce {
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

@keyframes customizer-pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.customizer-animate-fade-in {
  animation: customizer-fade-in 0.6s ease-out forwards;
}

.customizer-animate-slide-up {
  animation: customizer-slide-up 0.6s ease-out forwards;
}

.customizer-animate-slide-down {
  animation: customizer-slide-down 0.6s ease-out forwards;
}

.customizer-animate-slide-left {
  animation: customizer-slide-left 0.6s ease-out forwards;
}

.customizer-animate-slide-right {
  animation: customizer-slide-right 0.6s ease-out forwards;
}

.customizer-animate-zoom-in {
  animation: customizer-zoom-in 0.6s ease-out forwards;
}

.customizer-animate-zoom-out {
  animation: customizer-zoom-out 0.6s ease-out forwards;
}

.customizer-animate-bounce {
  animation: customizer-bounce 1s ease-out forwards;
}

.customizer-animate-pulse {
  animation: customizer-pulse 2s ease-in-out infinite;
}

/* Reset only layout/decoration so config-driven font/size/letterSpacing win (no !important on font-family, font-size, font-style, letter-spacing) */
.customizer-text-content {
  font-variant: normal !important;
  text-transform: none !important;
  word-spacing: normal !important;
  text-indent: 0 !important;
  text-decoration: none !important;
  text-rendering: auto !important;
  margin: 0 !important;
  border: none !important;
  outline: none !important;
}

</style>
