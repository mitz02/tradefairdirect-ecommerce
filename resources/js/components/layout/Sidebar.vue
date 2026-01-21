<script setup>
import { ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  LayoutDashboard, Package, ShoppingCart, DollarSign, Gift, User, Briefcase, Menu,
  List, PlusCircle, Tag, UploadCloud, ListOrdered, Undo2, Truck, MessageSquareWarning,
  Wallet, Banknote, History, FileText, Ticket, PlusSquare, Megaphone, Settings,
  BarChart, LineChart, Award, Users, Receipt, MessageSquare, MessageCircle,
  LifeBuoy, Bell, UserCircle, Lock, CreditCard, Crown, Share2, Key, Star, TrendingUp, BarChart2, MessageSquareText, ShieldCheck,
} from 'lucide-vue-next'

import Sheet from "@/components/ui/sheet.vue"
import SheetContent from "@/components/ui/sheet-content.vue"
import SheetTrigger from "@/components/ui/sheet-trigger.vue"
import Button from "@/components/ui/button.vue"
import Accordion from "@/components/ui/accordion.vue"
import AccordionContent from "@/components/ui/accordion-content.vue"
import AccordionItem from "@/components/ui/accordion-item.vue"
import AccordionTrigger from "@/components/ui/accordion-trigger.vue"
import { cn } from "@/lib/utils"

// Reactive page info
const page = usePage()
const currentPath = ref(page.url)
watch(() => page.url, (newUrl) => { currentPath.value = newUrl })

// Sidebar state for mobile
const isOpen = ref(false)

// Navigation items with all routes prefixed with /vendor
const navItems = [
  { to: "/vendor", icon: LayoutDashboard, label: "Dashboard" },
  {
    to: "/vendor/products",
    icon: Package,
    label: "Products",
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
    children: [
      { to: "/vendor/coupons", icon: Ticket, label: "All Coupons" },
      { to: "/vendor/coupons/create", icon: PlusSquare, label: "Create Coupon" },
      { to: "/vendor/coupons/promotions-deals", icon: Megaphone, label: "Promotions & Deals" },
    ],
  },
  {
    to: "/vendor/analytics",
    icon: BarChart,
    label: "Analytics & Reports",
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
    children: [
      { to: "/vendor/messages/buyer-messages", icon: MessageCircle, label: "Buyer Messages" },
      { to: "/vendor/messages/support-tickets", icon: LifeBuoy, label: "Support Tickets" },
      { to: "/vendor/messages/notifications", icon: Bell, label: "Notifications" },
    ],
  },
  {
    to: "/vendor/profile",
    icon: User,
    label: "Account Settings",
    children: [
      { to: "/vendor/profile", icon: UserCircle, label: "Profile Settings" },
      { to: "/vendor/profile/security", icon: Lock, label: "Security" },
      { to: "/vendor/profile/bank-payment", icon: CreditCard, label: "Bank & Payment" },
      { to: "/vendor/profile/subscription", icon: Crown, label: "Subscription Plan" },
    ],
  },
  { to: "/vendor/kyc", icon: ShieldCheck, label: "KYC Verification" },
  { to: "/vendor/jobs", icon: Briefcase, label: "Admin Job Posting" },
  {
    to: "/vendor/advanced",
    icon: Key,
    label: "Advanced Features",
    children: [
      { to: "/vendor/advanced/affiliate-referral", icon: Share2, label: "Affiliate & Referral" },
      { to: "/vendor/advanced/api-keys", icon: Key, label: "API Keys & Integrations" },
    ],
  },
]

// Check if a nav item (or its children) is active
const isParentActive = (item) => {
  if (currentPath.value === item.to) return true
  if (item.children) {
    return item.children.some(child => currentPath.value?.startsWith(child.to))
  }
  return false
}

// Get the active accordion value (for auto-expanding)
const getActiveAccordionValue = () => {
  const activeItem = navItems.find(item => item.children && isParentActive(item))
  return activeItem ? activeItem.label : null
}

// Close mobile sidebar
const closeSidebar = () => { isOpen.value = false }
</script>

<template>
  <div>
    <!-- Mobile Sidebar -->
    <Sheet :open="isOpen" @update:open="isOpen = $event">
      <SheetTrigger as-child class="lg:hidden fixed top-4 left-4 z-50">
        <Button variant="outline" size="icon">
          <Menu class="h-5 w-5" />
          <span class="sr-only">Toggle navigation menu</span>
        </Button>
      </SheetTrigger>
      <SheetContent side="left" class="flex flex-col bg-white dark:bg-gray-950">
        <Link href="/vendor" class="flex items-center gap-2 text-lg font-semibold mb-4 px-4" @click="closeSidebar">
          <!-- <img src="https://via.placeholder.com/150x40?text=Jumia" alt="Jumia Logo" class="h-8 w-auto" /> -->
          <span class="sr-only">Jumia Vendor</span>
        </Link>
        <div class="flex-1 overflow-auto py-2">
          <nav class="grid items-start gap-1 px-2 text-sm font-medium lg:px-4">
            <Accordion type="single" collapsible class="w-full" :default-value="getActiveAccordionValue()">
              <template v-for="item in navItems" :key="item.to">
                <AccordionItem v-if="item.children" :value="item.label" class="border-b-0">
                  <AccordionTrigger
                    :class="cn(
                      'flex items-center gap-3 rounded-lg pl-4 py-2 transition-all hover:bg-jumia-yellow hover:text-white dark:hover:bg-jumia-yellow dark:hover:text-white',
                      isParentActive(item) && 'bg-jumia-yellow text-white'
                    )"
                  >
                    <component :is="item.icon" class="h-5 w-5 flex-shrink-0" />
                    <span class="truncate">{{ item.label }}</span>
                  </AccordionTrigger>
                  <AccordionContent class="pb-1">
                    <div>
                      <Link v-for="child in item.children" :key="child.to" :href="child.to"
                        :class="cn(
                          'flex items-center gap-3 rounded-lg pl-8 py-2 text-sm transition-all hover:bg-jumia-yellow hover:text-white dark:hover:bg-jumia-yellow dark:hover:text-white',
                          currentPath.value?.startsWith(child.to) && 'bg-jumia-yellow text-white'
                        )"
                        @click="closeSidebar"
                      >
                        <component :is="child.icon" class="h-4 w-4 flex-shrink-0" />
                        <span class="truncate">{{ child.label }}</span>
                      </Link>
                    </div>
                  </AccordionContent>
                </AccordionItem>
                <Link v-else :href="item.to"
                  :class="cn(
                    'flex items-center gap-3 rounded-lg pl-4 py-2 transition-all hover:bg-jumia-yellow hover:text-white dark:hover:bg-jumia-yellow dark:hover:text-white',
                    isParentActive(item) && 'bg-jumia-yellow text-white'
                  )"
                  @click="closeSidebar"
                >
                  <component :is="item.icon" class="h-5 w-5 flex-shrink-0" />
                  <span class="truncate">{{ item.label }}</span>
                </Link>
              </template>
            </Accordion>
          </nav>
        </div>
      </SheetContent>
    </Sheet>

    <!-- Desktop Sidebar -->
    <div class="hidden lg:block border-r bg-gray-100/40 dark:bg-gray-800/40 w-64 min-h-screen">
      <div class="flex h-full max-h-screen flex-col gap-2">
        <div class="flex h-[60px] items-center border-b px-6">
          <Link href="/vendor" class="flex items-center gap-2 font-semibold">
            <img src="https://via.placeholder.com/150x40?text=Jumia" alt="Jumia Logo" class="h-8 w-auto" />
            <span class="text-lg">Jumia Vendor</span>
          </Link>
        </div>
        <div class="flex-1 overflow-auto py-2">
          <nav class="grid items-start gap-1 px-2 text-sm font-medium lg:px-4">
            <Accordion type="single" collapsible class="w-full" :default-value="getActiveAccordionValue()">
              <template v-for="item in navItems" :key="item.to">
                <AccordionItem v-if="item.children" :value="item.label" class="border-b-0 group/item">
                  <AccordionTrigger
                    :class="cn(
                      'flex items-center gap-3 rounded-lg pl-4 py-2 transition-all hover:bg-jumia-yellow hover:text-white dark:hover:bg-jumia-yellow dark:hover:text-white',
                      isParentActive(item) && 'bg-jumia-yellow text-white'
                    )"
                  >
                    <component :is="item.icon" class="h-5 w-5 flex-shrink-0" />
                    <span class="truncate">{{ item.label }}</span>
                  </AccordionTrigger>
                  <AccordionContent class="pb-1">
                    <div>
                      <Link 
                        v-for="child in item.children" 
                        :key="child.to" 
                        :href="child.to"
                        :class="cn(
                          'flex items-center gap-3 rounded-lg pl-8 py-2 text-sm transition-all hover:bg-jumia-yellow hover:text-white dark:hover:bg-jumia-yellow dark:hover:text-white cursor-pointer',
                          currentPath.value?.startsWith(child.to) && 'bg-jumia-yellow text-white'
                        )"
                        @click="isOpen && closeSidebar()"
                      >
                        <component :is="child.icon" class="h-4 w-4 flex-shrink-0" />
                        <span class="truncate">{{ child.label }}</span>
                      </Link>
                    </div>
                  </AccordionContent>
                </AccordionItem>
                <Link v-else :href="item.to"
                  :class="cn(
                    'flex items-center gap-3 rounded-lg pl-4 py-2 transition-all hover:bg-jumia-yellow hover:text-white dark:hover:bg-jumia-yellow dark:hover:text-white',
                    isParentActive(item) && 'bg-jumia-yellow text-white'
                  )"
                >
                  <component :is="item.icon" class="h-5 w-5 flex-shrink-0" />
                  <span class="truncate">{{ item.label }}</span>
                </Link>
              </template>
            </Accordion>
          </nav>
        </div>
      </div>
    </div>
  </div>
</template>
