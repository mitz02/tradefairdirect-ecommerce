<script setup>
import { ref, watch, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  LayoutDashboard, ShoppingBag, MapPin, MessageSquare, Wallet, Star, Briefcase,
  Bell, Settings, HelpCircle, Share2, Package, Truck, FileText, CreditCard,
  MessageCircle, History, CheckCircle, XCircle, Clock, User, Lock, Shield,
  Heart, GitCompare, ChevronRight, Menu
} from 'lucide-vue-next'

import Sheet from "@/components/ui/sheet.vue"
import SheetContent from "@/components/ui/sheet-content.vue"
import SheetTrigger from "@/components/ui/sheet-trigger.vue"
import Button from "@/components/ui/button.vue"
import { cn } from "@/lib/utils"

const page = usePage()
const currentPath = ref(page.url)
watch(() => page.url, (newUrl) => { currentPath.value = newUrl })

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const isOpen = ref(false)
const expandedItems = ref([])

// Buyer navigation items organized by sections
const navigationItems = [
  {
    section: 'NAVIGATION',
    items: [
      { to: "/buyer", icon: LayoutDashboard, label: "Dashboard", badge: null },
      {
        to: "/buyer/orders",
        icon: ShoppingBag,
        label: "My Orders",
        badge: null,
        children: [
          { to: "/buyer/orders", icon: Package, label: "All Orders" },
          { to: "/buyer/orders?status=pending", icon: Clock, label: "Pending" },
          { to: "/buyer/orders?status=in_transit", icon: Truck, label: "In Transit" },
          { to: "/buyer/orders?status=delivered", icon: CheckCircle, label: "Delivered" },
        ],
      },
      { to: "/buyer/addresses", icon: MapPin, label: "My Addresses", badge: null },
      { to: "/buyer/messages", icon: MessageSquare, label: "Messenger", badge: null },
      { to: "/buyer/favorites", icon: Heart, label: "My Favorites", badge: null },
      { to: "/buyer/compare", icon: GitCompare, label: "Compare Products", badge: null },
      { to: "/buyer/wallet", icon: Wallet, label: "Wallet & Payments", badge: null },
      { to: "/buyer/ratings", icon: Star, label: "Store & Vendor Reviews", badge: null },
      {
        to: "/buyer/jobs",
        icon: Briefcase,
        label: "Jobs",
        badge: null,
        children: [
          { to: "/buyer/jobs", icon: FileText, label: "Vendor Jobs Listing" },
          { to: "/buyer/jobs/applications", icon: Briefcase, label: "My Job Applications" },
        ],
      },
      { to: "/buyer/notifications", icon: Bell, label: "Notifications", badge: null },
      { to: "/buyer/history", icon: History, label: "History", badge: null },
    ]
  },
  {
    section: 'ACCOUNT',
    items: [
      {
        to: "/buyer/settings",
        icon: Settings,
        label: "Account Settings",
        badge: null,
        children: [
          { to: "/buyer/settings", icon: User, label: "Profile" },
          { to: "/buyer/settings/password", icon: Lock, label: "Change Password" },
          { to: "/buyer/settings/privacy", icon: Shield, label: "Privacy Settings" },
        ],
      },
      { to: "/buyer/support", icon: HelpCircle, label: "Support & Disputes", badge: null },
      { to: "/buyer/referrals", icon: Share2, label: "Referral System", badge: null },
    ]
  }
]

const isParentActive = (item) => {
  if (item.to === currentPath.value) return true
  if (item.children) {
    return item.children.some(child => currentPath.value?.startsWith(child.to.split('?')[0]))
  }
  return false
}

const toggleExpand = (itemLabel) => {
  const index = expandedItems.value.indexOf(itemLabel)
  if (index > -1) {
    expandedItems.value.splice(index, 1)
  } else {
    expandedItems.value.push(itemLabel)
  }
}

const isExpanded = (itemLabel) => {
  return expandedItems.value.includes(itemLabel)
}

// Auto-expand active parent items
watch(currentPath, (path) => {
  navigationItems.forEach(section => {
    section.items.forEach(item => {
      if (item.children && isParentActive(item) && !isExpanded(item.label)) {
        expandedItems.value.push(item.label)
      }
    })
  })
}, { immediate: true })
</script>

<template>
  <!-- Mobile Sidebar -->
  <Sheet v-model:open="isOpen">
    <SheetTrigger as-child>
      <Button variant="ghost" size="icon" class="lg:hidden fixed top-4 left-4 z-50 bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-900 dark:to-gray-900 border-2 border-orange-100 dark:border-gray-700 shadow-lg hover:shadow-xl hover:bg-gradient-to-r hover:from-orange-100 hover:to-red-100 dark:hover:from-gray-800 dark:hover:to-gray-800">
        <Menu class="h-5 w-5 text-orange-600" />
      </Button>
    </SheetTrigger>
    <SheetContent side="left" class="flex flex-col bg-gradient-to-br from-orange-50 via-white to-red-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 w-72 p-0 border-r-2 border-orange-100 dark:border-gray-700">
      <!-- Logo -->
      <div class="flex h-20 items-center border-b-2 border-orange-100 dark:border-gray-700 px-6 bg-gradient-to-r from-orange-50/50 to-red-50/50 dark:from-gray-800/50 dark:to-gray-800/50 backdrop-blur-sm">
        <Link href="/buyer" class="flex items-center gap-3 w-full">
          <img :src="logoSrc" alt="iMart Logo" class="h-10 w-auto object-contain" />
        </Link>
      </div>
      
      <!-- Navigation -->
      <div class="flex-1 overflow-auto py-4">
        <template v-for="section in navigationItems" :key="section.section">
          <div class="px-6 mb-3">
            <h3 class="text-xs font-extrabold text-orange-600 dark:text-orange-400 uppercase tracking-wider bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-800 dark:to-gray-800 px-3 py-1.5 rounded-lg border border-orange-100 dark:border-gray-700 inline-block">
              {{ section.section }}
            </h3>
          </div>
          <nav class="space-y-1.5 px-3">
            <template v-for="item in section.items" :key="item.to">
              <!-- Parent with children -->
              <div v-if="item.children">
                <button
                  @click="toggleExpand(item.label)"
                  :class="cn(
                    'w-full flex items-center justify-between gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition-all',
                    isParentActive(item)
                      ? 'bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-lg transform scale-[1.02]'
                      : 'text-gray-700 dark:text-white hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-800 dark:hover:to-gray-800 hover:text-orange-600 dark:hover:text-orange-400 hover:shadow-md'
                  )"
                >
                  <div class="flex items-center gap-3">
                    <div :class="cn(
                      'p-1.5 rounded-lg transition-all',
                      isParentActive(item) 
                        ? 'bg-white/20' 
                        : 'bg-white/80 dark:bg-gray-800 border border-gray-900/6 dark:border-gray-700/30'
                    )">
                      <component :is="item.icon" :class="cn(
                        'h-4 w-4 flex-shrink-0',
                        isParentActive(item) ? 'text-white' : 'text-gray-700 dark:text-gray-300'
                      )" />
                    </div>
                    <span>{{ item.label }}</span>
                  </div>
                  <ChevronRight 
                    :class="cn(
                      'h-4 w-4 transition-transform flex-shrink-0',
                      isExpanded(item.label) && 'rotate-90',
                      isParentActive(item) ? 'text-white' : 'text-gray-400 dark:text-gray-500'
                    )"
                  />
                </button>
                <div v-if="isExpanded(item.label)" class="ml-4 mt-1.5 space-y-1 border-l-2 border-orange-200 dark:border-gray-700 pl-4">
                  <Link
                    v-for="child in item.children"
                    :key="child.to"
                    :href="child.to"
                    :class="cn(
                      'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all',
                      currentPath.value?.startsWith(child.to.split('?')[0])
                        ? 'bg-gradient-to-r from-orange-100 to-red-100 dark:from-gray-800 dark:to-gray-800 text-orange-700 dark:text-orange-300 font-bold border border-orange-200 dark:border-gray-700 shadow-sm'
                        : 'text-gray-600 dark:text-white hover:bg-orange-50 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400'
                    )"
                  >
                    <component :is="child.icon" class="h-4 w-4 flex-shrink-0" />
                    <span>{{ child.label }}</span>
                  </Link>
                </div>
              </div>
              <!-- Single item -->
              <Link
                v-else
                :href="item.to"
                :class="cn(
                  'flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition-all',
                  currentPath.value === item.to
                    ? 'bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-lg transform scale-[1.02]'
                    : 'text-gray-700 dark:text-white hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-800 dark:hover:to-gray-800 hover:text-orange-600 dark:hover:text-orange-400 hover:shadow-md'
                )"
              >
                <div :class="cn(
                  'p-1.5 rounded-lg transition-all',
                  currentPath.value === item.to
                    ? 'bg-white/20'
                    : 'bg-white/80 dark:bg-gray-800 border border-gray-900/6 dark:border-gray-700/30'
                )">
                  <component :is="item.icon" :class="cn(
                    'h-4 w-4 flex-shrink-0',
                    currentPath.value === item.to ? 'text-white' : 'text-gray-700 dark:text-gray-300'
                  )" />
                </div>
                <span>{{ item.label }}</span>
                <span v-if="item.badge" class="ml-auto px-2 py-0.5 text-xs rounded-full bg-gradient-to-r from-orange-100 to-red-100 dark:from-gray-800 dark:to-gray-800 text-orange-700 dark:text-orange-300 font-bold border border-orange-200 dark:border-gray-700 shadow-sm">
                  {{ item.badge }}
                </span>
              </Link>
            </template>
          </nav>
        </template>
      </div>
      
      <!-- Footer Card with Gradient -->
      <div class="p-4 border-t-2 border-orange-100 dark:border-gray-700 bg-gradient-to-br from-orange-50/80 to-red-50/80 dark:from-gray-800/80 dark:to-gray-800/80 backdrop-blur-sm">
        <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-red-500 rounded-xl p-4 shadow-xl border-2 border-orange-200 relative overflow-hidden">
          <!-- Decorative elements -->
          <div class="absolute top-0 right-0 w-20 h-20 bg-white/10 rounded-full blur-2xl -mr-10 -mt-10"></div>
          <div class="absolute bottom-0 left-0 w-16 h-16 bg-white/10 rounded-full blur-2xl -ml-8 -mb-8"></div>
          
          <div class="relative z-10">
            <div class="flex items-center gap-3 mb-3">
              <div class="h-10 w-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center border border-white/30">
                <Shield class="h-5 w-5 text-white" />
              </div>
              <div>
                <p class="text-white font-extrabold text-sm">Secure Account</p>
                <p class="text-white/90 text-xs">Your data is protected</p>
              </div>
            </div>
            <Link 
              href="/buyer/settings" 
              class="block w-full text-center py-2 px-3 bg-white/20 backdrop-blur-sm hover:bg-white/30 text-white rounded-lg font-bold text-xs transition-all border border-white/30 hover:border-white/50"
            >
              Manage Settings
            </Link>
          </div>
        </div>
      </div>
    </SheetContent>
  </Sheet>

  <!-- Desktop Sidebar -->
  <aside class="hidden lg:flex fixed left-0 top-0 h-screen w-[280px] flex-col bg-gradient-to-br from-orange-50 via-white to-red-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 border-r-2 border-orange-100 dark:border-gray-700 shadow-2xl z-50 overflow-hidden transition-colors duration-200">
    <!-- Decorative gradient overlays -->
    <div class="absolute top-0 right-0 w-40 h-40 bg-orange-200/20 rounded-full blur-3xl -mr-20 -mt-20"></div>
    <div class="absolute bottom-0 left-0 w-48 h-48 bg-red-200/20 rounded-full blur-3xl -ml-24 -mb-24"></div>
    
    <!-- Logo -->
    <div class="flex h-20 items-center border-b-2 border-orange-100 dark:border-gray-700 px-6 bg-gradient-to-r from-orange-50/80 to-red-50/80 dark:from-gray-800/80 dark:to-gray-800/80 backdrop-blur-sm relative z-10 shadow-sm">
      <Link href="/buyer" class="flex items-center gap-3 w-full">
        <img :src="logoSrc" alt="iMart Logo" class="h-12 w-auto object-contain" />
      </Link>
    </div>
    
    <!-- Navigation -->
    <div class="flex-1 overflow-y-auto py-4 relative z-10 custom-scrollbar">
      <template v-for="section in navigationItems" :key="section.section">
        <div class="px-6 mb-3">
          <h3 class="text-xs font-extrabold text-orange-600 uppercase tracking-wider bg-gradient-to-r from-orange-50 to-red-50 px-3 py-1.5 rounded-lg border border-orange-100 inline-block shadow-sm">
            {{ section.section }}
          </h3>
        </div>
        <nav class="space-y-1.5 px-3">
          <template v-for="item in section.items" :key="item.to">
            <!-- Parent with children -->
            <div v-if="item.children">
              <button
                @click="toggleExpand(item.label)"
                :class="cn(
                  'w-full flex items-center justify-between gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition-all',
                  isParentActive(item)
                    ? 'bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-lg transform scale-[1.02]'
                    : 'text-gray-700 dark:text-white hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-800 dark:hover:to-gray-800 hover:text-orange-600 dark:hover:text-orange-400 hover:shadow-md'
                )"
              >
                <div class="flex items-center gap-3">
                  <div :class="cn(
                    'p-1.5 rounded-lg transition-all',
                    isParentActive(item) 
                      ? 'bg-white/20' 
                      : 'bg-white/80 dark:bg-gray-800 border border-gray-900/6 dark:border-gray-700/30'
                  )">
                    <component :is="item.icon" :class="cn(
                      'h-4 w-4 flex-shrink-0',
                      isParentActive(item) ? 'text-white' : 'text-gray-700 dark:text-gray-300'
                    )" />
                  </div>
                  <span>{{ item.label }}</span>
                </div>
                <ChevronRight 
                  :class="cn(
                    'h-4 w-4 transition-transform flex-shrink-0',
                    isExpanded(item.label) && 'rotate-90',
                    isParentActive(item) ? 'text-white' : 'text-gray-400'
                  )"
                />
              </button>
              <div v-if="isExpanded(item.label)" class="ml-4 mt-1.5 space-y-1 border-l-2 border-orange-200 pl-4">
                <Link
                  v-for="child in item.children"
                  :key="child.to"
                  :href="child.to"
                  :class="cn(
                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all',
                    currentPath.value?.startsWith(child.to.split('?')[0])
                      ? 'bg-gradient-to-r from-orange-100 to-red-100 text-orange-700 font-bold border border-orange-200 shadow-sm'
                      : 'text-gray-600 dark:text-white hover:bg-orange-50 dark:hover:bg-gray-800 hover:text-orange-600 dark:hover:text-orange-400'
                  )"
                >
                  <component :is="child.icon" class="h-4 w-4 flex-shrink-0" />
                  <span>{{ child.label }}</span>
                </Link>
              </div>
            </div>
            <!-- Single item -->
            <Link
              v-else
              :href="item.to"
              :class="cn(
                'flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition-all',
                currentPath.value === item.to
                  ? 'bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-lg transform scale-[1.02]'
                    : 'text-gray-700 dark:text-white hover:bg-gradient-to-r hover:from-orange-50 hover:to-red-50 dark:hover:from-gray-800 dark:hover:to-gray-800 hover:text-orange-600 dark:hover:text-orange-400 hover:shadow-md'
              )"
            >
              <div :class="cn(
                'p-1.5 rounded-lg transition-all',
                currentPath.value === item.to
                  ? 'bg-white/20'
                  : 'bg-white/80 dark:bg-gray-800 border border-gray-900/6 dark:border-gray-700/30'
              )">
                <component :is="item.icon" :class="cn(
                  'h-4 w-4 flex-shrink-0',
                  currentPath.value === item.to ? 'text-white' : 'text-gray-700 dark:text-gray-300'
                )" />
              </div>
              <span>{{ item.label }}</span>
              <span v-if="item.badge" class="ml-auto px-2 py-0.5 text-xs rounded-full bg-gradient-to-r from-orange-100 to-red-100 text-orange-700 font-bold border border-orange-200 shadow-sm">
                {{ item.badge }}
              </span>
            </Link>
          </template>
        </nav>
      </template>
    </div>
    
    <!-- Footer Card with Gradient -->
    <div class="p-4 border-t-2 border-orange-100 bg-gradient-to-br from-orange-50/80 to-red-50/80 backdrop-blur-sm relative z-10">
      <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-red-500 rounded-xl p-4 shadow-xl border-2 border-orange-200 relative overflow-hidden">
        <!-- Decorative elements -->
        <div class="absolute top-0 right-0 w-20 h-20 bg-white/10 rounded-full blur-2xl -mr-10 -mt-10"></div>
        <div class="absolute bottom-0 left-0 w-16 h-16 bg-white/10 rounded-full blur-2xl -ml-8 -mb-8"></div>
        
        <div class="relative z-10">
          <div class="flex items-center gap-3 mb-3">
            <div class="h-10 w-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center border border-white/30">
              <Shield class="h-5 w-5 text-white" />
            </div>
            <div>
              <p class="text-white font-extrabold text-sm">Secure Account</p>
              <p class="text-white/90 text-xs">Your data is protected</p>
            </div>
          </div>
          <Link 
            href="/buyer/settings" 
            class="block w-full text-center py-2 px-3 bg-white/20 backdrop-blur-sm hover:bg-white/30 text-white rounded-lg font-bold text-xs transition-all border border-white/30 hover:border-white/50"
          >
            Manage Settings
          </Link>
        </div>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.5);
  border-radius: 10px;
}

.dark .custom-scrollbar::-webkit-scrollbar-track {
  background: rgba(31, 41, 55, 0.5);
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: linear-gradient(to bottom, #F97316, #EF4444);
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(to bottom, #EA580C, #DC2626);
}
</style>
