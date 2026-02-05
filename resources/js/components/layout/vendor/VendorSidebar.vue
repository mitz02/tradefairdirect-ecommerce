<script setup>
import { ref, watch, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  LayoutDashboard, Package, ShoppingCart, DollarSign, Gift, User, Briefcase, Menu, Store,
  List, PlusCircle, UploadCloud, ListOrdered, Undo2, Truck, MessageSquareWarning,
  Wallet, Banknote, History, FileText, Ticket, PlusSquare, Megaphone, Settings,
  BarChart, LineChart, Award, Users, Receipt, MessageSquare, MessageCircle,
  LifeBuoy, Bell, UserCircle, Lock, CreditCard, Crown, Share2, Key, Star, TrendingUp, BarChart2, MessageSquareText, ShieldCheck,
  ChevronRight, Zap, Image, Sparkles
} from 'lucide-vue-next'

import Sheet from "@/components/ui/sheet.vue"
import SheetContent from "@/components/ui/sheet-content.vue"
import SheetTrigger from "@/components/ui/sheet-trigger.vue"
import Button from "@/components/ui/button.vue"
import { cn } from "@/lib/utils"

const page = usePage()
const currentPath = ref(page?.url || window.location.pathname)
watch(() => page?.url, (newUrl) => {
  if (newUrl) {
    currentPath.value = newUrl
  }
})

const expandedItems = ref([])

// Check if subscription is required
// IMPORTANT: Default to false (hide menu) - menu only shows when admin explicitly enables it
const subscriptionRequired = computed(() => {
  try {
    // If page props don't exist, hide menu
    if (!page?.props?.settings) {
      return false
    }
    
    // Get the subscription required setting
    const required = page.props.settings.subscriptionRequired
    
    // Only return true if explicitly set to true (boolean true, not truthy)
    // This ensures menu is hidden by default and only shows when admin turns it on
    return required === true
  } catch (error) {
    console.warn('Error accessing subscription setting:', error)
    return false // Always hide on error
  }
})

// Vendor navigation items organized by sections
const navigationItems = computed(() => {
  const items = [
    {
      section: 'NAVIGATION',
      items: [
        { to: "/vendor", icon: LayoutDashboard, label: "Dashboard", badge: null },
      ],
    },
  ]

  // Only add subscription menu if subscription is required
  if (subscriptionRequired.value) {
    items[0].items.push({ to: "/vendor/subscription", icon: Crown, label: "Subscription", badge: null })
  }

  items[0].items.push(
      {
        to: "/vendor/products",
        icon: Package,
        label: "Products",
        badge: null,
        children: [
          { to: "/vendor/products", icon: List, label: "All Products" },
          { to: "/vendor/products/new", icon: PlusCircle, label: "Add Product" },
          { to: "/vendor/products/import-export", icon: UploadCloud, label: "Bulk Import/Export" },
        ],
      },
      {
        to: "/vendor/orders",
        icon: ShoppingCart,
        label: "Orders",
        badge: null,
        children: [
          { to: "/vendor/orders", icon: ListOrdered, label: "All Orders" },
          { to: "/vendor/orders/returns-refunds", icon: Undo2, label: "Returns & Refunds" },
          { to: "/vendor/orders/shipping-fulfillment", icon: Truck, label: "Shipping & Fulfillment" },
          { to: "/vendor/orders/disputes-tickets", icon: MessageSquareWarning, label: "Disputes & Tickets" },
        ],
      },
      {
        to: "/vendor/earnings",
        icon: DollarSign,
        label: "Earnings & Payouts",
        badge: null,
        children: [
          { to: "/vendor/earnings", icon: Wallet, label: "Earnings Overview" },
          { to: "/vendor/earnings/payout-requests", icon: Banknote, label: "Payout Requests" },
          { to: "/vendor/earnings/payout-history", icon: History, label: "Payout History" },
          { to: "/vendor/earnings/invoices-statements", icon: FileText, label: "Invoices & Statements" },
        ],
      },
      {
        to: "/vendor/coupons",
        icon: Gift,
        label: "Coupons & Promotions",
        badge: null,
        children: [
          { to: "/vendor/coupons", icon: Ticket, label: "All Coupons" },
          { to: "/vendor/coupons/create", icon: PlusSquare, label: "Create Coupon" },
          { to: "/vendor/coupons/promotions-deals", icon: Megaphone, label: "Promotions & Deals" },
          { to: "/vendor/banner-promotions", icon: Megaphone, label: "Banner Promotions" },
          { to: "/vendor/banner-customizer", icon: Image, label: "Hero Banner Customizer" },
          { to: "/vendor/sponsored-products", icon: Sparkles, label: "Sponsored Products" },
        ],
      },
      {
        to: "/vendor/flash-sales",
        icon: Zap,
        label: "Flash Sales",
        badge: null,
        children: [
          { to: "/vendor/flash-sales", icon: List, label: "All Flash Sales" },
          { to: "/vendor/flash-sales/create", icon: PlusCircle, label: "Create Flash Sale" },
        ],
      },
      {
        to: "/vendor/storefront",
        icon: Store,
        label: "Storefront",
        badge: null,
        children: null,
      },
      {
        to: "/vendor/analytics",
        icon: BarChart,
        label: "Analytics & Reports",
        badge: null,
        children: [
          { to: "/vendor/analytics/sales-reports", icon: LineChart, label: "Sales Reports" },
          { to: "/vendor/analytics/top-products", icon: Award, label: "Top Products" },
          { to: "/vendor/analytics/customer-insights", icon: Users, label: "Customer Insights" },
          { to: "/vendor/analytics/commission-reports", icon: Receipt, label: "Commission Reports" },
        ],
      },
      {
        to: "/vendor/reviews",
        icon: Star,
        label: "Reviews & Ratings",
        badge: null,
        children: [
          { to: "/vendor/reviews/product-reviews", icon: MessageSquareText, label: "Product Reviews" },
          { to: "/vendor/reviews/vendor-ratings", icon: TrendingUp, label: "Vendor Ratings" },
          { to: "/vendor/reviews/review-analytics", icon: BarChart2, label: "Review Analytics" },
        ],
      },
      {
        to: "/vendor/messages",
        icon: MessageSquare,
        label: "Messages & Support",
        badge: null,
        children: [
          { to: "/vendor/messages/buyer-messages", icon: MessageCircle, label: "Buyer Messages" },
          { to: "/vendor/messages/support-tickets", icon: LifeBuoy, label: "Support Tickets" },
          { to: "/vendor/messages/notifications", icon: Bell, label: "Notifications" },
        ],
      }
  )

  // Add ACCOUNT section
  items.push({
    section: 'ACCOUNT',
    items: [
      {
        to: "/vendor/profile",
        icon: User,
        label: "Account Settings",
        badge: null,
        children: (() => {
          const children = [
            { to: "/vendor/profile", icon: UserCircle, label: "Profile Settings" },
            { to: "/vendor/account/security", icon: Lock, label: "Security" },
            { to: "/vendor/account/bank-payment", icon: CreditCard, label: "Bank & Payment" },
          ]
          // Only add subscription to account settings if subscription is required
          if (subscriptionRequired.value) {
            children.push({ to: "/vendor/profile/subscription", icon: Crown, label: "Subscription Plan" })
          }
          return children
        })(),
      },
      { to: "/vendor/kyc", icon: ShieldCheck, label: "KYC Verification", badge: null },
      { to: "/vendor/jobs", icon: Briefcase, label: "Admin Job Posting", badge: null },
      {
        to: "/vendor/advanced",
        icon: Key,
        label: "Advanced Features",
        badge: null,
        children: [
          { to: "/vendor/advanced/affiliate-referral", icon: Share2, label: "Affiliate & Referral" },
          { to: "/vendor/advanced/api-keys", icon: Key, label: "API Keys & Integrations" },
        ],
      },
    ]
  })

  return items
})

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

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

// Auto-expand active parent items
watch(currentPath, (path) => {
  if (!navigationItems.value || !Array.isArray(navigationItems.value)) {
    return
  }
  navigationItems.value.forEach(section => {
    if (section && section.items && Array.isArray(section.items)) {
      section.items.forEach(item => {
        if (item && item.children && isParentActive(item) && !isExpanded(item.label)) {
          expandedItems.value.push(item.label)
        }
      })
    }
  })
}, { immediate: true })

// Ensure Analytics section is expanded on mount if on analytics route
watch(() => page?.url, (newUrl) => {
  if (newUrl && newUrl.includes('/analytics')) {
    const analyticsItem = navigationItems.value
      .flatMap(section => section.items)
      .find(item => item.label === 'Analytics & Reports')
    if (analyticsItem && !isExpanded(analyticsItem.label)) {
      expandedItems.value.push(analyticsItem.label)
    }
  }
}, { immediate: true })
</script>

<template>
  <!-- Mobile Sidebar -->
  <Sheet v-model:open="isOpen">
    <SheetTrigger as-child>
      <Button variant="ghost" size="icon" class="lg:hidden fixed top-4 left-4 z-50 bg-white dark:bg-gray-900 shadow-md hover:bg-orange-100 dark:hover:bg-gray-800 rounded-xl">
        <Menu class="h-5 w-5 text-gray-700 dark:text-gray-300" />
      </Button>
    </SheetTrigger>
    <SheetContent side="left" class="flex flex-col bg-gradient-to-br from-orange-50 via-white to-red-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 w-72 p-0 border-r-2 border-orange-100 dark:border-gray-700">
      <!-- Logo -->
      <div class="flex h-20 items-center border-b-2 border-orange-100 dark:border-gray-700 px-6 bg-gradient-to-r from-orange-50/50 to-red-50/50 dark:from-gray-800/50 dark:to-gray-800/50 backdrop-blur-sm">
        <Link href="/vendor" class="flex items-center gap-3 w-full">
          <img :src="logoSrc" alt="iMart Logo" class="h-10 w-auto object-contain" />
        </Link>
      </div>
      
      <!-- Navigation -->
      <div class="flex-1 overflow-auto py-4 custom-scrollbar">
        <template v-for="section in navigationItems" :key="section.section">
          <div class="px-6 mb-3">
            <h3 class="text-xs font-extrabold text-orange-600 dark:text-orange-400 uppercase tracking-wider bg-gradient-to-r from-orange-50 to-red-50 dark:from-gray-800 dark:to-gray-800 px-3 py-1.5 rounded-lg border border-orange-100 dark:border-gray-700 inline-block shadow-sm">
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
                    @click="isOpen = false"
                    :class="cn(
                      'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all cursor-pointer',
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
      <Link href="/vendor" class="flex items-center gap-3 w-full">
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
                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all cursor-pointer',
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

