<script setup>
import { computed, onMounted } from 'vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'

const page = usePage()

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

onMounted(() => {
  console.error(
    "404 Error: User attempted to access non-existent route:",
    page.url,
  )
})
</script>

<template>
  <div class="relative min-h-screen flex items-center justify-center overflow-hidden">
    <Head title="404 - Page Not Found" />
    
    <!-- Animated Background -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <!-- Gradient Background -->
      <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-red-50 to-pink-50"></div>
      
      <!-- Animated Blobs -->
      <div class="absolute -top-40 -left-40 w-96 h-96 bg-orange-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob"></div>
      <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-red-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob animation-delay-2000"></div>
      <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-pink-300 rounded-full mix-blend-multiply filter blur-3xl opacity-20 animate-blob animation-delay-4000"></div>
      
      <!-- Floating Particles -->
      <div class="absolute top-20 left-20 w-2 h-2 bg-orange-400 rounded-full opacity-60 animate-float"></div>
      <div class="absolute top-40 right-32 w-3 h-3 bg-red-400 rounded-full opacity-50 animate-float animation-delay-1000"></div>
      <div class="absolute bottom-32 left-1/4 w-2 h-2 bg-pink-400 rounded-full opacity-60 animate-float animation-delay-2000"></div>
      <div class="absolute bottom-20 right-1/4 w-3 h-3 bg-orange-400 rounded-full opacity-50 animate-float animation-delay-3000"></div>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="text-center">
        <!-- 404 Number with Animation -->
        <div class="mb-8 relative">
          <h1 class="text-[120px] sm:text-[160px] md:text-[200px] font-black leading-none select-none flex items-center justify-center gap-2 sm:gap-4">
            <span class="inline-block bg-gradient-to-br from-orange-500 via-red-500 to-pink-500 bg-clip-text text-transparent animate-pulse-slow">
              4
            </span>
            <span class="inline-block bg-gradient-to-br from-red-500 via-pink-500 to-orange-500 bg-clip-text text-transparent animate-pulse-slow animation-delay-500">
              0
            </span>
            <span class="inline-block bg-gradient-to-br from-pink-500 via-orange-500 to-red-500 bg-clip-text text-transparent animate-pulse-slow animation-delay-1000">
              4
            </span>
          </h1>
          
          <!-- Decorative Circle -->
          <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-64 h-64 border-4 border-orange-200 rounded-full opacity-30 animate-spin-slow"></div>
        </div>

        <!-- Error Message -->
        <div class="mb-12 space-y-4">
          <h2 class="text-4xl sm:text-5xl md:text-6xl font-extrabold text-gray-900 mb-4 animate-fade-in-up">
            Oops! Page Not Found
          </h2>
          <p class="text-lg sm:text-xl text-gray-600 max-w-2xl mx-auto leading-relaxed animate-fade-in-up animation-delay-200">
            The page you're looking for seems to have wandered off into the digital void. 
            Don't worry, we'll help you find your way back!
          </p>
          <p class="text-sm text-gray-500 font-mono bg-gray-100 dark:bg-gray-800 px-4 py-2 rounded-lg inline-block animate-fade-in-up animation-delay-400">
            {{ page.url }}
          </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-12 animate-fade-in-up animation-delay-600">
          <Link
            href="/"
            class="group relative inline-flex items-center justify-center px-8 py-4 text-base font-bold text-white bg-gradient-to-r from-orange-500 via-red-500 to-pink-500 rounded-2xl shadow-2xl hover:shadow-orange-500/50 transition-all duration-300 transform hover:scale-105 hover:-translate-y-1 overflow-hidden"
          >
            <span class="absolute inset-0 bg-gradient-to-r from-orange-600 via-red-600 to-pink-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
            <span class="relative flex items-center">
              <i class="bi bi-house-door-fill mr-2 text-xl"></i>
              Go to Homepage
            </span>
            <span class="absolute inset-0 flex items-center justify-center">
              <i class="bi bi-arrow-right text-2xl opacity-0 group-hover:opacity-100 group-hover:translate-x-1 transition-all duration-300"></i>
            </span>
          </Link>
          
          <button
            type="button"
            @click="router.visit(window.history.length > 1 ? -1 : '/')"
            class="group inline-flex items-center justify-center px-8 py-4 text-base font-bold text-gray-900 bg-white rounded-2xl border-2 border-gray-200 hover:border-orange-500 hover:text-orange-500 shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-105"
          >
            <i class="bi bi-arrow-left mr-2 text-xl group-hover:-translate-x-1 transition-transform duration-300"></i>
            Go Back
          </button>
        </div>

        <!-- Quick Links -->
        <div class="mt-16 pt-8 border-t border-gray-200 dark:border-gray-700 animate-fade-in-up animation-delay-800">
          <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-6">
            You might be looking for:
          </p>
          <div class="flex flex-wrap items-center justify-center gap-4 sm:gap-6">
            <Link 
              href="/products" 
              class="group flex items-center gap-2 px-6 py-3 bg-white hover:bg-orange-50 text-gray-700 hover:text-orange-600 rounded-xl shadow-md hover:shadow-lg transition-all duration-300 transform hover:scale-105"
            >
              <i class="bi bi-bag-fill text-lg"></i>
              <span class="font-semibold">Products</span>
            </Link>
            
            <Link 
              href="/jobs" 
              class="group flex items-center gap-2 px-6 py-3 bg-white hover:bg-orange-50 text-gray-700 hover:text-orange-600 rounded-xl shadow-md hover:shadow-lg transition-all duration-300 transform hover:scale-105"
            >
              <i class="bi bi-briefcase-fill text-lg"></i>
              <span class="font-semibold">Jobs</span>
            </Link>
            
            <Link 
              href="/vendor/register" 
              class="group flex items-center gap-2 px-6 py-3 bg-white hover:bg-orange-50 text-gray-700 hover:text-orange-600 rounded-xl shadow-md hover:shadow-lg transition-all duration-300 transform hover:scale-105"
            >
              <i class="bi bi-shop text-lg"></i>
              <span class="font-semibold">Become a Seller</span>
            </Link>
            
            <Link 
              href="/contact" 
              class="group flex items-center gap-2 px-6 py-3 bg-white hover:bg-orange-50 text-gray-700 hover:text-orange-600 rounded-xl shadow-md hover:shadow-lg transition-all duration-300 transform hover:scale-105"
            >
              <i class="bi bi-envelope-fill text-lg"></i>
              <span class="font-semibold">Contact Us</span>
            </Link>
          </div>
        </div>

        <!-- Fun Illustration/Icon -->
        <div class="mt-16 flex justify-center animate-bounce-slow">
          <div class="relative">
            <div class="w-24 h-24 bg-gradient-to-br from-orange-400 to-red-500 rounded-full flex items-center justify-center shadow-2xl">
              <i class="bi bi-search text-white text-4xl"></i>
            </div>
            <div class="absolute -top-2 -right-2 w-8 h-8 bg-yellow-400 rounded-full animate-ping"></div>
            <div class="absolute -bottom-2 -left-2 w-6 h-6 bg-pink-400 rounded-full animate-pulse"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes blob {
  0%, 100% {
    transform: translate(0px, 0px) scale(1);
  }
  33% {
    transform: translate(30px, -50px) scale(1.1);
  }
  66% {
    transform: translate(-20px, 20px) scale(0.9);
  }
}

@keyframes float {
  0%, 100% {
    transform: translateY(0px);
  }
  50% {
    transform: translateY(-20px);
  }
}

@keyframes pulse-slow {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.8;
  }
}

@keyframes spin-slow {
  from {
    transform: translate(-50%, -50%) rotate(0deg);
  }
  to {
    transform: translate(-50%, -50%) rotate(360deg);
  }
}

@keyframes fade-in-up {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes bounce-slow {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

.animate-blob {
  animation: blob 7s infinite cubic-bezier(0.6, 0.01, 0.3, 0.9);
}

.animate-float {
  animation: float 3s ease-in-out infinite;
}

.animate-pulse-slow {
  animation: pulse-slow 2s ease-in-out infinite;
}

.animate-spin-slow {
  animation: spin-slow 20s linear infinite;
}

.animate-bounce-slow {
  animation: bounce-slow 3s ease-in-out infinite;
}

.animate-fade-in-up {
  animation: fade-in-up 0.6s ease-out forwards;
  opacity: 0;
}

.animation-delay-200 {
  animation-delay: 0.2s;
}

.animation-delay-400 {
  animation-delay: 0.4s;
}

.animation-delay-500 {
  animation-delay: 0.5s;
}

.animation-delay-600 {
  animation-delay: 0.6s;
}

.animation-delay-800 {
  animation-delay: 0.8s;
}

.animation-delay-1000 {
  animation-delay: 1s;
}

.animation-delay-2000 {
  animation-delay: 2s;
}

.animation-delay-3000 {
  animation-delay: 3s;
}

.animation-delay-4000 {
  animation-delay: 4s;
}
</style>
