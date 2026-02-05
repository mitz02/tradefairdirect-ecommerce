<script setup>
import { ref, watch, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  LayoutDashboard, Store, Users, Truck, Package, ShoppingCart, Ticket, BarChart3, Settings, Bell,
  FileText, CreditCard, UserCheck, UserX, ClipboardList, TrendingUp, DollarSign, Shield, AlertCircle, ShieldCheck, Tag, Image,
  ChevronRight, Menu, Zap, Sparkles, Grid3x3, Crown, Briefcase, Scale
} from 'lucide-vue-next'

import Sheet from "@/components/ui/sheet.vue"
import SheetContent from "@/components/ui/sheet-content.vue"
import SheetTrigger from "@/components/ui/sheet-trigger.vue"
import Button from "@/components/ui/button.vue"
import { cn } from "@/lib/utils"

const page = usePage()
const currentPath = ref(page.url)
watch(() => page.url, (newUrl) => { currentPath.value = newUrl })

const props = defineProps({
  open: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:open'])

const isOpen = computed({
  get: () => props.open,
  set: (value) => {
    emit('update:open', value)
  }
})

const expandedItems = ref([])

// Admin navigation items organized by sections
const navigationItems = [
  {
    section: 'OVERVIEW',
    items: [
      { to: "/admin", icon: LayoutDashboard, label: "Dashboard", badge: null },
      { to: "/admin/orders", icon: ShoppingCart, label: "Orders", badge: null },
      { to: "/admin/products", icon: Package, label: "Products", badge: null },
      { to: "/admin/categories", icon: Tag, label: "Categories", badge: null },
      { to: "/admin/homepage-sections", icon: Grid3x3, label: "Homepage Sections", badge: null },
      { to: "/admin/banner-slots", icon: Image, label: "Banner Slots & Pricing", badge: null },
      { to: "/admin/banner-approvals", icon: Image, label: "Banner Approvals", badge: null },
      { to: "/admin/admin-banners", icon: Image, label: "Admin Banners", badge: null },
      { to: "/admin/flash-sales/edit", icon: Zap, label: "Flash Sales", badge: null },
      { to: "/admin/sponsored-products", icon: Sparkles, label: "Sponsored Products", badge: null },
    ]
  },
  {
    section: 'USERS',
    items: [
      {
        to: "/admin/vendors",
        icon: Store,
        label: "Vendors",
        badge: null,
        children: [
          { to: "/admin/vendors", icon: Store, label: "All Vendors" },
          { to: "/admin/vendors/applications", icon: UserCheck, label: "Vendor Applications" },
          { to: "/admin/packages", icon: Crown, label: "Subscription Packages" },
        ],
      },
      {
        to: "/admin/buyers",
        icon: Users,
        label: "Buyers",
        badge: null,
        children: [
          { to: "/admin/buyers", icon: Users, label: "All Buyers" },
          { to: "/admin/buyers/job-applications", icon: ClipboardList, label: "Job Applications" },
        ],
      },
      {
        to: "/admin/logistics",
        icon: Truck,
        label: "Logistics",
        badge: null,
        children: [
          { to: "/admin/logistics", icon: Truck, label: "All Logistics" },
        ],
      },
    ]
  },
  {
    section: 'FINANCIAL',
    items: [
      { to: "/admin/payouts", icon: DollarSign, label: "Payout Requests", badge: null },
      { to: "/admin/coupons", icon: Ticket, label: "Coupons", badge: null },
      {
        to: "/admin/reports",
        icon: BarChart3,
        label: "Reports",
        badge: null,
        children: [
          { to: "/admin/reports/sales", icon: TrendingUp, label: "Sales" },
          { to: "/admin/reports/vendors", icon: Store, label: "Vendors" },
          { to: "/admin/reports/products", icon: Package, label: "Products" },
          { to: "/admin/reports/buyers", icon: Users, label: "Buyers" },
        ],
      },
    ]
  },
  {
    section: 'MANAGEMENT',
    items: [
      {
        to: "/admin/kyc",
        icon: ShieldCheck,
        label: "KYC Management",
        badge: null,
        children: [
          { to: "/admin/kyc/vendors", icon: Store, label: "Vendor KYC" },
          { to: "/admin/kyc/logistics", icon: Truck, label: "Logistics KYC" },
        ],
      },
      {
        to: "/admin/jobs",
        icon: Briefcase,
        label: "Jobs",
        badge: null,
        children: [
          { to: "/admin/jobs", icon: Briefcase, label: "All Jobs" },
          { to: "/admin/jobs/settings", icon: Settings, label: "Job Settings" },
        ],
      },
      { to: "/admin/disputes", icon: Scale, label: "Disputes & Refunds", badge: null },
      { to: "/admin/notifications", icon: Bell, label: "Notifications", badge: null },
      { to: "/admin/settings", icon: Settings, label: "Settings", badge: null },
      { to: "/admin/settings/shipping", icon: Truck, label: "Shipping Settings", badge: null },
      { to: "/admin/image-settings", icon: Image, label: "Image Settings", badge: null },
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

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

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
      <Button variant="ghost" size="icon" class="lg:hidden fixed top-4 left-4 z-50 bg-white dark:bg-gray-900 shadow-md">
        <Menu class="h-5 w-5" />
      </Button>
    </SheetTrigger>
    <SheetContent side="left" class="flex flex-col bg-gradient-to-br from-orange-50 via-white to-red-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 w-72 p-0 border-r-2 border-orange-100 dark:border-gray-700">
      <!-- Logo -->
      <div class="flex h-20 items-center border-b-2 border-orange-100 dark:border-gray-700 px-6 bg-gradient-to-r from-orange-50/50 to-red-50/50 dark:from-gray-800/50 dark:to-gray-800/50 backdrop-blur-sm">
        <Link href="/admin" class="flex items-center gap-3 w-full">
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
    </SheetContent>
  </Sheet>

  <!-- Desktop Sidebar -->
  <aside class="hidden lg:flex fixed left-0 top-0 h-screen w-[280px] flex-col bg-gradient-to-br from-orange-50 via-white to-red-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 border-r-2 border-orange-100 dark:border-gray-700 shadow-2xl z-50 overflow-hidden transition-colors duration-200">
    <!-- Decorative gradient overlays -->
    <div class="absolute top-0 right-0 w-40 h-40 bg-orange-200/20 rounded-full blur-3xl -mr-20 -mt-20"></div>
    <div class="absolute bottom-0 left-0 w-48 h-48 bg-red-200/20 rounded-full blur-3xl -ml-24 -mb-24"></div>
    
    <!-- Logo -->
    <div class="flex h-20 items-center border-b-2 border-orange-100 dark:border-gray-700 px-6 bg-gradient-to-r from-orange-50/80 to-red-50/80 dark:from-gray-800/80 dark:to-gray-800/80 backdrop-blur-sm relative z-10 shadow-sm">
      <Link href="/admin" class="flex items-center gap-3 w-full">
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
              <span v-if="item.badge" class="ml-auto px-2 py-0.5 text-xs rounded-full bg-gradient-to-r from-orange-100 to-red-100 text-orange-700 font-bold border border-orange-200 shadow-sm">
                {{ item.badge }}
              </span>
            </Link>
          </template>
        </nav>
      </template>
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
