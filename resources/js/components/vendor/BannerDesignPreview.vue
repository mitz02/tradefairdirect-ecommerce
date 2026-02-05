<template>
  <div
    class="banner-design-preview relative overflow-hidden rounded-lg border-2 border-gray-200 bg-gray-100"
    :style="{
      width: width,
      height: height,
      minWidth: width,
      minHeight: height,
    }"
  >
    <!-- Background: image or color (customizer can use either) -->
    <div v-if="backgroundImageUrl" class="absolute inset-0" style="z-index: 1;">
      <img
        :src="backgroundImageUrl"
        alt="Banner"
        class="w-full h-full object-cover object-center"
        style="object-fit: cover; object-position: center;"
      />
    </div>
    <div
      v-else
      class="absolute inset-0"
      :style="{
        backgroundColor: backgroundColor || '#ffffff',
        zIndex: 1,
      }"
    />

    <!-- Overlay (desktop/mobile independent when config.overlay.desktop|mobile exists) -->
    <div
      v-if="currentOverlay?.enabled"
      class="absolute inset-0"
      :style="{
        backgroundColor: currentOverlay.color || '#000000',
        opacity: currentOverlay.opacity ?? 0.45,
        zIndex: 5,
      }"
    />

    <!-- Text Elements (with animation duration, delay, rotation) -->
    <div
      v-for="textEl in textElementsFiltered"
      :key="`text-${textEl.id}`"
      class="absolute select-none pointer-events-none"
      :style="{
        left: `${textEl.x ?? 50}%`,
        top: `${textEl.y ?? 50}%`,
        zIndex: textEl.zIndex ?? 100,
        fontFamily: textEl.fontFamily || 'inherit',
        transform: `translate(-50%, -50%) rotate(${textEl.rotation ?? 0}deg)`,
        ...(textEl.animation && textEl.animation !== 'none' ? {
          animationDuration: `${textEl.animationDuration ?? 0.6}s`,
          animationDelay: `${textEl.animationDelay ?? 0}s`,
          animationFillMode: 'forwards',
        } : {}),
      }"
      :class="getAnimationClass(textEl)"
    >
      <div
        class="px-4 py-2 rounded-lg min-w-[50px] whitespace-nowrap"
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

    <!-- Buttons (with animation duration, delay, rotation) -->
    <div
      v-for="(button, index) in buttonsFiltered"
      :key="`btn-${index}`"
      class="absolute select-none pointer-events-none"
      :style="{
        left: `${button.x ?? 50}%`,
        top: `${button.y ?? 80}%`,
        zIndex: 120,
        fontFamily: button.fontFamily || 'inherit',
        transform: `translate(-50%, -50%) rotate(${button.rotation ?? 0}deg)`,
        ...(button.animation && button.animation !== 'none' ? {
          animationDuration: `${button.animationDuration ?? 0.6}s`,
          animationDelay: `${button.animationDelay ?? 0}s`,
          animationFillMode: 'forwards',
        } : {}),
      }"
      :class="getButtonAnimationClass(button)"
    >
      <span
        class="inline-block rounded-md font-semibold shadow-lg"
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
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  config: {
    type: Object,
    default: () => ({
      textElements: [],
      overlay: { enabled: false, color: '#000000', opacity: 0.45 },
      buttons: [],
    }),
  },
  backgroundImageUrl: { type: String, default: null },
  backgroundColor: { type: String, default: null },
  mode: { type: String, default: 'desktop' },
  width: { type: String, default: '100%' },
  height: { type: String, default: '200px' },
})

// Overlay: support desktop/mobile independent (config.overlay.desktop|mobile) or legacy config.overlay
const currentOverlay = computed(() => {
  const o = props.config?.overlay
  if (!o) return null
  if (o.desktop && o.mobile) {
    const m = props.mode === 'mobile' ? o.mobile : o.desktop
    return m?.enabled ? m : null
  }
  return o.enabled ? o : null
})

const textElementsFiltered = computed(() => {
  const all = props.config?.textElements || []
  return all.filter((el) => !el.mode || el.mode === props.mode)
})

const buttonsFiltered = computed(() => {
  const all = props.config?.buttons || []
  return all.filter((btn) => !btn.mode || btn.mode === props.mode)
})

const getAnimationClass = (textEl) => {
  if (!textEl?.animation || textEl.animation === 'none') return ''
  const map = {
    'fade-in': 'banner-design-animate-fade-in',
    'slide-up': 'banner-design-animate-slide-up',
    'slide-down': 'banner-design-animate-slide-down',
    'slide-left': 'banner-design-animate-slide-left',
    'slide-right': 'banner-design-animate-slide-right',
    'zoom-in': 'banner-design-animate-zoom-in',
    'zoom-out': 'banner-design-animate-zoom-out',
    'bounce': 'banner-design-animate-bounce',
    'pulse': 'banner-design-animate-pulse',
  }
  return map[textEl.animation] || ''
}

const getButtonAnimationClass = (button) => {
  if (!button?.animation || button.animation === 'none') return ''
  const map = {
    'fade-in': 'banner-design-animate-fade-in',
    'slide-up': 'banner-design-animate-slide-up',
    'slide-down': 'banner-design-animate-slide-down',
    'slide-left': 'banner-design-animate-slide-left',
    'slide-right': 'banner-design-animate-slide-right',
    'zoom-in': 'banner-design-animate-zoom-in',
    'zoom-out': 'banner-design-animate-zoom-out',
    'bounce': 'banner-design-animate-bounce',
    'pulse': 'banner-design-animate-pulse',
  }
  return map[button.animation] || ''
}
</script>

<style scoped>
.banner-design-preview {
  box-sizing: border-box;
}

/* Animation keyframes - match customizer exactly */
@keyframes banner-design-fade-in {
  from { opacity: 0; }
  to { opacity: 1; }
}
@keyframes banner-design-slide-up {
  from { opacity: 0; transform: translate(-50%, -50%) translateY(30px); }
  to { opacity: 1; transform: translate(-50%, -50%) translateY(0); }
}
@keyframes banner-design-slide-down {
  from { opacity: 0; transform: translate(-50%, -50%) translateY(-30px); }
  to { opacity: 1; transform: translate(-50%, -50%) translateY(0); }
}
@keyframes banner-design-slide-left {
  from { opacity: 0; transform: translate(-50%, -50%) translateX(30px); }
  to { opacity: 1; transform: translate(-50%, -50%) translateX(0); }
}
@keyframes banner-design-slide-right {
  from { opacity: 0; transform: translate(-50%, -50%) translateX(-30px); }
  to { opacity: 1; transform: translate(-50%, -50%) translateX(0); }
}
@keyframes banner-design-zoom-in {
  from { opacity: 0; transform: translate(-50%, -50%) scale(0.3); }
  to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
}
@keyframes banner-design-zoom-out {
  from { opacity: 0; transform: translate(-50%, -50%) scale(1.5); }
  to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
}
@keyframes banner-design-bounce {
  0%, 20%, 53%, 80%, 100% { transform: translate(-50%, -50%) translateY(0); }
  40%, 43% { transform: translate(-50%, -50%) translateY(-30px); }
  70% { transform: translate(-50%, -50%) translateY(-15px); }
  90% { transform: translate(-50%, -50%) translateY(-4px); }
}
@keyframes banner-design-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.banner-design-animate-fade-in { animation: banner-design-fade-in ease-out forwards; }
.banner-design-animate-slide-up { animation: banner-design-slide-up ease-out forwards; }
.banner-design-animate-slide-down { animation: banner-design-slide-down ease-out forwards; }
.banner-design-animate-slide-left { animation: banner-design-slide-left ease-out forwards; }
.banner-design-animate-slide-right { animation: banner-design-slide-right ease-out forwards; }
.banner-design-animate-zoom-in { animation: banner-design-zoom-in ease-out forwards; }
.banner-design-animate-zoom-out { animation: banner-design-zoom-out ease-out forwards; }
.banner-design-animate-bounce { animation: banner-design-bounce 1s ease-out forwards; }
.banner-design-animate-pulse { animation: banner-design-pulse 2s ease-in-out infinite; }
</style>
