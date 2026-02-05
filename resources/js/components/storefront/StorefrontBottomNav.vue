<script setup>
import { computed } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import { Home, ShoppingCart, User, Heart } from 'lucide-vue-next'

const props = defineProps({
  cartCount: { type: Number, default: 0 },
  cartUrl: { type: String, default: '/guest/cart' },
  accountUrl: { type: String, default: '/buyer/login' },
  storefrontUrl: { type: String, default: '/' },
  accentColor: { type: String, default: '#2563EB' },
  favoriteCount: { type: Number, default: 0 },
})

const page = usePage()
const currentPath = computed(() => page.url)

const isAuthenticated = computed(() => {
  const auth = page.props?.auth
  return !!(auth?.buyer || auth?.vendor || auth?.admin || auth?.logistics)
})

const wishlistUrl = computed(() => {
  if (isAuthenticated.value) return '/buyer/favorites'
  const redirect = encodeURIComponent(window.location.origin + window.location.pathname)
  return `/buyer/login?redirect=${redirect}`
})

const logoutRoute = computed(() => {
  const auth = page.props?.auth
  const admin = page.props?.admin
  if (admin?.user) return '/admin/logout'
  if (auth?.vendor) return '/vendor/logout'
  if (auth?.buyer) return '/buyer/logout'
  if (auth?.logistics) return '/logistics/logout'
  return '/buyer/logout'
})

const handleLogout = () => {
  router.post(logoutRoute.value)
}
</script>

<template>
  <nav
    class="fixed bottom-0 left-0 right-0 z-50 md:hidden bg-white/95 backdrop-blur-lg border-t border-gray-200 shadow-[0_-4px_20px_rgba(0,0,0,0.08)]"
    :style="{ paddingBottom: 'calc(12px + env(safe-area-inset-bottom))' }"
    aria-label="Bottom navigation"
  >
    <div class="grid grid-cols-4 gap-0.5 px-0.5 py-2.5">
      <!-- Home -->
      <Link
        :href="storefrontUrl"
        class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-lg transition-all min-h-[60px] relative"
        :class="currentPath === storefrontUrl || currentPath.startsWith(storefrontUrl + 'category') ? 'text-gray-900' : 'text-gray-600'"
      >
        <div
          v-if="currentPath === storefrontUrl || currentPath.startsWith(storefrontUrl + 'category')"
          class="absolute bottom-0 left-0 right-0 h-1 rounded-t-full"
          :style="{ background: `linear-gradient(90deg, ${accentColor}, ${accentColor}dd, ${accentColor})`, boxShadow: `0 -2px 8px ${accentColor}40` }"
        ></div>
        <Home class="w-5 h-5 flex-shrink-0" />
        <span class="text-[11px] font-semibold leading-tight text-center whitespace-nowrap">Home</span>
      </Link>

      <!-- Wishlist -->
      <Link
        :href="wishlistUrl"
        class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-lg transition-all min-h-[60px] relative"
        :class="currentPath.startsWith('/buyer/favorites') ? 'text-gray-900' : 'text-gray-600'"
      >
        <div
          v-if="currentPath.startsWith('/buyer/favorites')"
          class="absolute bottom-0 left-0 right-0 h-1 rounded-t-full"
          :style="{ background: `linear-gradient(90deg, ${accentColor}, ${accentColor}dd, ${accentColor})`, boxShadow: `0 -2px 8px ${accentColor}40` }"
        ></div>
        <div class="relative">
          <Heart class="w-5 h-5 flex-shrink-0" />
          <span
            v-if="favoriteCount > 0"
            class="absolute -top-1.5 -right-1.5 min-w-[16px] h-[16px] px-0.5 rounded-full text-white text-[9px] font-bold flex items-center justify-center border-2 border-white shadow-md z-10"
            :style="{ background: `linear-gradient(135deg, #ef4444, #dc2626)` }"
          >
            {{ favoriteCount > 99 ? '99+' : favoriteCount }}
          </span>
        </div>
        <span class="text-[11px] font-semibold leading-tight text-center whitespace-nowrap">Wishlist</span>
      </Link>

      <!-- Cart -->
      <Link
        :href="cartUrl"
        class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-lg transition-all min-h-[60px] relative"
        :class="currentPath.startsWith('/buyer/cart') || currentPath.startsWith('/guest/cart') ? 'text-gray-900' : 'text-gray-600'"
      >
        <div
          v-if="currentPath.startsWith('/buyer/cart') || currentPath.startsWith('/guest/cart')"
          class="absolute bottom-0 left-0 right-0 h-1 rounded-t-full"
          :style="{ background: `linear-gradient(90deg, ${accentColor}, ${accentColor}dd, ${accentColor})`, boxShadow: `0 -2px 8px ${accentColor}40` }"
        ></div>
        <div class="relative">
          <ShoppingCart class="w-5 h-5 flex-shrink-0" />
          <span
            v-if="cartCount > 0"
            class="absolute -top-1.5 -right-1.5 min-w-[16px] h-[16px] px-0.5 rounded-full text-white text-[9px] font-bold flex items-center justify-center border-2 border-white shadow-md z-10"
            :style="{ background: `linear-gradient(135deg, #ef4444, #dc2626)` }"
          >
            {{ cartCount > 99 ? '99+' : cartCount }}
          </span>
        </div>
        <span class="text-[11px] font-semibold leading-tight text-center whitespace-nowrap">Cart</span>
      </Link>

      <!-- Account -->
      <Link
        v-if="isAuthenticated"
        :href="accountUrl"
        class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-lg transition-all min-h-[60px] relative"
        :class="currentPath.startsWith('/buyer/dashboard') || currentPath.startsWith('/buyer/profile') || currentPath.startsWith('/vendor/dashboard') || currentPath.startsWith('/admin/dashboard') ? 'text-gray-900' : 'text-gray-600'"
      >
        <div
          v-if="currentPath.startsWith('/buyer/dashboard') || currentPath.startsWith('/buyer/profile') || currentPath.startsWith('/vendor/dashboard') || currentPath.startsWith('/admin/dashboard')"
          class="absolute bottom-0 left-0 right-0 h-1 rounded-t-full"
          :style="{ background: `linear-gradient(90deg, ${accentColor}, ${accentColor}dd, ${accentColor})`, boxShadow: `0 -2px 8px ${accentColor}40` }"
        ></div>
        <User class="w-5 h-5 flex-shrink-0" />
        <span class="text-[11px] font-semibold leading-tight text-center whitespace-nowrap">Account</span>
      </Link>
      <Link
        v-else
        :href="accountUrl"
        class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-lg transition-all text-gray-600 hover:text-gray-900 min-h-[60px] relative"
      >
        <div
          v-if="currentPath.startsWith('/buyer/login') || currentPath.startsWith('/buyer/register')"
          class="absolute bottom-0 left-0 right-0 h-1 rounded-t-full"
          :style="{ background: `linear-gradient(90deg, ${accentColor}, ${accentColor}dd, ${accentColor})`, boxShadow: `0 -2px 8px ${accentColor}40` }"
        ></div>
        <User class="w-5 h-5 flex-shrink-0" />
        <span class="text-[11px] font-semibold leading-tight text-center whitespace-nowrap">Login</span>
      </Link>
    </div>
  </nav>
</template>

<style scoped>
/* No scoped styles needed - padding handled by parent containers */
</style>
