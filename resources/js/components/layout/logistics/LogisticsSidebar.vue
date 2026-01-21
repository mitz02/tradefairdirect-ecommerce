<script setup>
import { ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  LayoutDashboard, Package, Truck, Wallet, Star, MessageSquare,
  Settings, HelpCircle, Share2, Clock, CheckCircle, AlertCircle, ShieldCheck,
  ChevronRight, Menu
} from 'lucide-vue-next'

import Sheet from "@/components/ui/sheet.vue"
import SheetContent from "@/components/ui/sheet-content.vue"
import SheetTrigger from "@/components/ui/sheet-trigger.vue"
import Button from "@/components/ui/button.vue"
import { cn } from "@/lib/utils"

const page = usePage()
const currentPath = ref(page.url)
watch(() => page.url, (newUrl) => { currentPath.value = newUrl })

const isOpen = ref(false)
const expandedItems = ref([])

// Logistics navigation items organized by sections
const navigationItems = [
  {
    section: 'NAVIGATION',
    items: [
      { to: "/logistics", icon: LayoutDashboard, label: "Dashboard", badge: null },
      {
        to: "/logistics/orders",
        icon: Package,
        label: "Orders",
        badge: null,
        children: [
          { to: "/logistics/orders/available", icon: Package, label: "Available Orders" },
          { to: "/logistics/orders", icon: Clock, label: "My Orders" },
          { to: "/logistics/orders?status=accepted", icon: CheckCircle, label: "Accepted" },
          { to: "/logistics/orders?status=in_transit", icon: Truck, label: "In Transit" },
          { to: "/logistics/orders?status=completed", icon: CheckCircle, label: "Completed" },
        ],
      },
      { to: "/logistics/vehicles", icon: Truck, label: "My Vehicles", badge: null },
      { to: "/logistics/wallet", icon: Wallet, label: "Wallet & Earnings", badge: null },
      { to: "/logistics/kyc", icon: ShieldCheck, label: "KYC Verification", badge: null },
      { to: "/logistics/ratings", icon: Star, label: "Ratings & Reviews", badge: null },
      { to: "/logistics/disputes", icon: AlertCircle, label: "Disputes", badge: null },
      { to: "/logistics/referrals", icon: Share2, label: "Referrals", badge: null },
      { to: "/logistics/notifications", icon: MessageSquare, label: "Notifications", badge: null },
    ]
  },
  {
    section: 'ACCOUNT',
    items: [
      { to: "/logistics/settings", icon: Settings, label: "Settings", badge: null },
      { to: "/logistics/support", icon: HelpCircle, label: "Support & Help", badge: null },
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

const closeSidebar = () => { isOpen.value = false }
</script>

<template>
  <!-- Mobile Sidebar -->
  <Sheet v-model:open="isOpen">
    <SheetTrigger as-child>
      <Button variant="ghost" size="icon" class="lg:hidden fixed top-4 left-4 z-50 bg-white dark:bg-gray-900 shadow-md">
        <Menu class="h-5 w-5" />
      </Button>
    </SheetTrigger>
    <SheetContent side="left" class="flex flex-col bg-gray-50 dark:bg-gray-900 w-72 p-0">
      <!-- Logo -->
      <div class="flex h-16 items-center border-b border-gray-200 dark:border-gray-800 px-6">
        <Link href="/logistics" class="flex items-center gap-2" @click="closeSidebar">
          <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-orange-600 to-orange-800 flex items-center justify-center">
            <span class="text-white font-bold text-lg">i</span>
          </div>
          <span class="text-xl font-bold text-gray-900 dark:text-white">iMart</span>
        </Link>
      </div>
      
      <!-- Navigation -->
      <div class="flex-1 overflow-auto py-4">
        <template v-for="section in navigationItems" :key="section.section">
          <div class="px-6 mb-4">
            <h3 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
              {{ section.section }}
            </h3>
          </div>
          <nav class="space-y-1 px-3">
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
                    @click="closeSidebar"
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
                @click="closeSidebar"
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
                <span v-if="item.badge" class="ml-auto px-2 py-0.5 text-xs rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-300">
                  {{ item.badge }}
                </span>
              </Link>
            </template>
          </nav>
        </template>
      </div>
    </SheetContent>
  </Sheet>

  <!-- Desktop Sidebar -->
  <aside class="hidden lg:flex fixed left-0 top-0 h-screen w-[280px] flex-col bg-gray-50 dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 z-30">
    <!-- Logo -->
    <div class="flex h-16 items-center border-b border-gray-200 dark:border-gray-800 px-6">
      <Link href="/logistics" class="flex items-center gap-3">
        <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-orange-600 to-orange-800 flex items-center justify-center shadow-lg">
          <span class="text-white font-bold text-xl">i</span>
        </div>
        <span class="text-2xl font-bold text-gray-900 dark:text-white">iMart</span>
      </Link>
    </div>
    
    <!-- Navigation -->
    <div class="flex-1 overflow-y-auto py-4">
      <template v-for="section in navigationItems" :key="section.section">
        <div class="px-6 mb-4">
          <h3 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
            {{ section.section }}
          </h3>
        </div>
        <nav class="space-y-1 px-3">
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
                'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-all',
                    currentPath.value === item.to
                    ? 'bg-orange-600 text-white shadow-sm'
                    : 'text-gray-700 dark:text-white hover:bg-gray-200 dark:hover:bg-gray-800'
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
              <span v-if="item.badge" class="ml-auto px-2 py-0.5 text-xs rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-300">
                {{ item.badge }}
              </span>
            </Link>
          </template>
        </nav>
      </template>
    </div>
  </aside>
</template>

