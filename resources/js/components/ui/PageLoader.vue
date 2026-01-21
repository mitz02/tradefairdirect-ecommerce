<template>
  <Transition
    enter-active-class="transition-opacity duration-300"
    enter-from-class="opacity-0"
    enter-to-class="opacity-100"
    leave-active-class="transition-opacity duration-300"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0"
  >
    <div
      v-if="isLoading"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-white dark:bg-gray-900 backdrop-blur-md"
    >
      <!-- Animated Background Gradient -->
      <div class="absolute inset-0 overflow-hidden">
        <div class="absolute top-0 left-0 w-96 h-96 bg-gradient-to-br from-indigo-400/20 via-purple-400/20 to-pink-400/20 rounded-full blur-3xl animate-float"></div>
        <div class="absolute bottom-0 right-0 w-96 h-96 bg-gradient-to-tl from-blue-400/20 via-cyan-400/20 to-emerald-400/20 rounded-full blur-3xl animate-float-delayed"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-80 h-80 bg-gradient-to-r from-amber-400/15 via-orange-400/15 to-rose-400/15 rounded-full blur-3xl animate-pulse-slow"></div>
      </div>

      <!-- Main Loader Content -->
      <div class="relative z-10 flex flex-col items-center justify-center">
        <!-- Modern Spinner Design -->
        <div class="relative w-28 h-28 md:w-36 md:h-36">
          <!-- Outer Rotating Ring -->
          <div class="absolute inset-0">
            <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
              <circle
                cx="50"
                cy="50"
                r="45"
                fill="none"
                stroke="url(#gradient1)"
                stroke-width="3"
                stroke-linecap="round"
                stroke-dasharray="283"
                stroke-dashoffset="70"
                class="animate-spin-slow"
              />
              <defs>
                <linearGradient id="gradient1" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" style="stop-color:#3B82F6;stop-opacity:1" />
                  <stop offset="50%" style="stop-color:#6366F1;stop-opacity:1" />
                  <stop offset="100%" style="stop-color:#8B5CF6;stop-opacity:1" />
                </linearGradient>
              </defs>
            </svg>
          </div>

          <!-- Middle Rotating Ring -->
          <div class="absolute inset-3">
            <svg class="w-full h-full transform rotate-90" viewBox="0 0 100 100">
              <circle
                cx="50"
                cy="50"
                r="38"
                fill="none"
                stroke="url(#gradient2)"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-dasharray="239"
                stroke-dashoffset="60"
                class="animate-spin-medium"
              />
              <defs>
                <linearGradient id="gradient2" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" style="stop-color:#10B981;stop-opacity:1" />
                  <stop offset="100%" style="stop-color:#14B8A6;stop-opacity:1" />
                </linearGradient>
              </defs>
            </svg>
          </div>

          <!-- Inner Rotating Ring -->
          <div class="absolute inset-6">
            <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
              <circle
                cx="50"
                cy="50"
                r="31"
                fill="none"
                stroke="url(#gradient3)"
                stroke-width="2"
                stroke-linecap="round"
                stroke-dasharray="195"
                stroke-dashoffset="50"
                class="animate-spin-fast"
              />
              <defs>
                <linearGradient id="gradient3" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" style="stop-color:#F59E0B;stop-opacity:1" />
                  <stop offset="100%" style="stop-color:#F97316;stop-opacity:1" />
                </linearGradient>
              </defs>
            </svg>
          </div>

          <!-- Center Pulsing Dot -->
          <div class="absolute inset-0 flex items-center justify-center">
            <div class="relative">
              <div class="w-6 h-6 md:w-8 md:h-8 bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 rounded-full shadow-2xl animate-pulse-scale"></div>
              <div class="absolute inset-0 w-6 h-6 md:w-8 md:h-8 bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 rounded-full blur-md opacity-50 animate-pulse-scale-delayed"></div>
            </div>
          </div>
        </div>

        <!-- Loading Text with Animated Dots -->
        <div class="mt-10 text-center">
          <div class="flex items-center justify-center gap-2 mb-3">
            <div class="w-2 h-2 bg-gradient-to-br from-indigo-500 to-purple-500 rounded-full animate-bounce-dot" style="animation-delay: 0s;"></div>
            <div class="w-2 h-2 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-full animate-bounce-dot" style="animation-delay: 0.15s;"></div>
            <div class="w-2 h-2 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-full animate-bounce-dot" style="animation-delay: 0.3s;"></div>
            <div class="w-2 h-2 bg-gradient-to-br from-amber-500 to-orange-500 rounded-full animate-bounce-dot" style="animation-delay: 0.45s;"></div>
            <div class="w-2 h-2 bg-gradient-to-br from-rose-500 to-pink-500 rounded-full animate-bounce-dot" style="animation-delay: 0.6s;"></div>
          </div>
          <p class="text-base md:text-lg font-bold bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 bg-clip-text text-transparent">
            Loading...
          </p>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script setup>
defineProps({
  isLoading: {
    type: Boolean,
    default: false
  }
})
</script>

<style scoped>
@keyframes spin-slow {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

@keyframes spin-medium {
  from {
    transform: rotate(360deg);
  }
  to {
    transform: rotate(0deg);
  }
}

@keyframes spin-fast {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

@keyframes float {
  0%, 100% {
    transform: translate(0, 0) scale(1);
    opacity: 0.3;
  }
  50% {
    transform: translate(20px, -20px) scale(1.1);
    opacity: 0.5;
  }
}

@keyframes float-delayed {
  0%, 100% {
    transform: translate(0, 0) scale(1);
    opacity: 0.3;
  }
  50% {
    transform: translate(-20px, 20px) scale(1.1);
    opacity: 0.5;
  }
}

@keyframes pulse-slow {
  0%, 100% {
    opacity: 0.15;
    transform: scale(1);
  }
  50% {
    opacity: 0.25;
    transform: scale(1.05);
  }
}

@keyframes pulse-scale {
  0%, 100% {
    transform: scale(1);
    opacity: 1;
  }
  50% {
    transform: scale(1.2);
    opacity: 0.8;
  }
}

@keyframes pulse-scale-delayed {
  0%, 100% {
    transform: scale(1);
    opacity: 0.5;
  }
  50% {
    transform: scale(1.3);
    opacity: 0.3;
  }
}

@keyframes bounce-dot {
  0%, 100% {
    transform: translateY(0) scale(1);
    opacity: 0.7;
  }
  50% {
    transform: translateY(-8px) scale(1.2);
    opacity: 1;
  }
}

.animate-spin-slow {
  animation: spin-slow 3s linear infinite;
}

.animate-spin-medium {
  animation: spin-medium 2s linear infinite;
}

.animate-spin-fast {
  animation: spin-fast 1.5s linear infinite;
}

.animate-float {
  animation: float 6s ease-in-out infinite;
}

.animate-float-delayed {
  animation: float-delayed 8s ease-in-out infinite;
  animation-delay: 2s;
}

.animate-pulse-slow {
  animation: pulse-slow 4s ease-in-out infinite;
}

.animate-pulse-scale {
  animation: pulse-scale 2s ease-in-out infinite;
}

.animate-pulse-scale-delayed {
  animation: pulse-scale-delayed 2s ease-in-out infinite;
  animation-delay: 0.5s;
}

.animate-bounce-dot {
  animation: bounce-dot 1.4s ease-in-out infinite;
}
</style>

