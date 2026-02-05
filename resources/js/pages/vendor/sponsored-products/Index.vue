<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import VendorDashboardLayout from '@/components/layout/vendor/VendorDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import CardContent from '@/components/ui/card-content.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import Badge from '@/components/ui/badge.vue'
import {
  Sparkles,
  Package,
  CreditCard,
  Wallet,
  Calendar,
  Search,
  Zap,
  Clock,
  CheckCircle2,
  XCircle,
  Loader2,
} from 'lucide-vue-next'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import DialogDescription from '@/components/ui/dialog-description.vue'

const page = usePage()
const props = defineProps({
  pricingTiers: { type: Array, default: () => [] },
  products: { type: Object, default: () => ({ data: [], links: [] }) },
  sponsoredProducts: { type: Object, default: () => ({ data: [], links: [] }) },
  filters: { type: Object, default: () => ({ search: '' }) },
  payment_success: { type: Boolean, default: false },
  just_sponsored_id: { type: Number, default: null },
})

const flashSuccess = computed(() => page.props.flash?.success || '')
const flashError = computed(() => page.props.flash?.error || '')

// Validation/payment errors from pay request (show in sponsor modal)
const payErrors = computed(() => {
  const err = page.props.errors || {}
  const msgs = []
  if (err.payment) msgs.push(err.payment)
  if (err.days) msgs.push(err.days)
  if (err.product_id) msgs.push(err.product_id)
  if (err.error) msgs.push(err.error)
  return msgs
})

const productSearchForm = useForm({
  search: props.filters.search || '',
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(amount || 0)
}

const formatDate = (dateStr) => {
  if (!dateStr) return '—'
  return new Date(dateStr).toLocaleDateString('en-NG', { year: 'numeric', month: 'short', day: 'numeric' })
}

const sponsoredProductsIndexUrl = '/vendor/sponsored-products'
const sponsoredProductsPayUrl = '/vendor/sponsored-products/pay'

function applyProductSearch() {
  productSearchForm.get(sponsoredProductsIndexUrl, {
    preserveState: true,
    preserveScroll: true,
  })
}

// Sponsor modal
const sponsorModalOpen = ref(false)
const selectedProduct = ref(null)
const selectedDays = ref(null)
const paymentMethod = ref('flutterwave')
const paySubmitting = ref(false)

const selectedTier = computed(() => {
  if (!selectedDays.value || !props.pricingTiers.length) return null
  return props.pricingTiers.find((t) => Number(t.days) === Number(selectedDays.value)) || null
})

const sponsorAmount = computed(() => (selectedTier.value ? Number(selectedTier.value.price || 0) : 0))

function openSponsorModal(product) {
  selectedProduct.value = product
  selectedDays.value = props.pricingTiers.length ? props.pricingTiers[0].days : 7
  paymentMethod.value = 'flutterwave'
  paySubmitting.value = false
  sponsorModalOpen.value = true
}

function closeSponsorModal() {
  sponsorModalOpen.value = false
  selectedProduct.value = null
  selectedDays.value = null
}

function submitSponsorPay() {
  if (!selectedProduct.value || !selectedDays.value) return
  if (!selectedTier.value) return
  paySubmitting.value = true
  router.post(sponsoredProductsPayUrl, {
    product_id: selectedProduct.value.id,
    days: Number(selectedDays.value),
    payment_method: paymentMethod.value,
  }, {
    preserveScroll: true,
    onFinish: () => { paySubmitting.value = false },
  })
}

// Close sponsor modal when we get success flash (e.g. after wallet payment redirect)
watch(flashSuccess, (val) => {
  if (val && sponsorModalOpen.value) closeSponsorModal()
})

// After payment: show toast and scroll to "Your sponsored campaigns" so user sees evidence
const sponsoredSectionRef = ref(null)
onMounted(() => {
  if (props.payment_success || flashSuccess.value) {
    const msg = flashSuccess.value || 'Payment received! Your sponsorship is pending admin approval.'
    toast.success(msg, { duration: 6000 })
    nextTick(() => {
      const el = sponsoredSectionRef.value?.$el ?? sponsoredSectionRef.value
      if (el && typeof el.scrollIntoView === 'function') {
        setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 300)
      }
    })
  }
})

const productList = computed(() => props.products?.data || [])
const sponsoredList = computed(() => props.sponsoredProducts?.data || [])

// Placeholder when image is missing or fails to load (gray 1x1 data URL so it always works)
const placeholderImg = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200"><rect fill="#e5e7eb" width="200" height="200"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-size="14" font-family="sans-serif">No image</text></svg>')

function productImageSrc(src) {
  return src && src.trim() ? src : placeholderImg
}
</script>

<template>
  <VendorDashboardLayout>
    <Head title="Sponsored Products" />

    <div class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-amber-50/30 dark:from-gray-900 dark:via-gray-900 dark:to-gray-800/50">
      <div class="p-4 lg:p-6 max-w-6xl mx-auto">
        <!-- Hero header -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 p-8 mb-8 shadow-xl">
          <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4wNSI+PHBhdGggZD0iTTM2 34djItNi0yLTYtNi02IDItNiA2IDIgNiA2IDYtMiA2LTZ6Ii8+PC9nPjwvZz48L3N2Zz4=')] opacity-30" />
          <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="flex items-center gap-4">
              <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-white/20 backdrop-blur">
                <Sparkles class="h-8 w-8 text-white" />
              </div>
              <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">
                  Sponsored Products
                </h1>
                <p class="mt-1 text-sm text-white/90 max-w-md">
                  Boost visibility. Sponsor any product and get featured placement after admin approval.
                </p>
              </div>
            </div>
            <div v-if="pricingTiers.length" class="flex flex-wrap gap-2">
              <div
                v-for="tier in pricingTiers"
                :key="tier.days"
                class="rounded-lg bg-white/20 px-4 py-2 backdrop-blur text-white text-sm font-medium"
              >
                <span>{{ tier.days }}d</span>
                <span class="ml-1 opacity-90">·</span>
                <span class="ml-1 font-semibold">{{ formatCurrency(tier.price) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Flash messages -->
        <div v-if="flashSuccess" class="mb-6 flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 dark:border-green-800 dark:bg-green-900/20 px-4 py-3 text-green-800 dark:text-green-200">
          <CheckCircle2 class="h-5 w-5 shrink-0" />
          <span>{{ flashSuccess }}</span>
        </div>
        <div v-if="flashError" class="mb-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 dark:border-red-800 dark:bg-red-900/20 px-4 py-3 text-red-800 dark:text-red-200">
          <XCircle class="h-5 w-5 shrink-0" />
          <span>{{ flashError }}</span>
        </div>

        <!-- All products: search + grid -->
        <Card class="mb-8 border-0 shadow-lg shadow-slate-200/50 dark:shadow-none dark:ring-1 dark:ring-gray-700">
          <CardHeader class="border-b border-slate-100 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
              <div>
                <CardTitle class="flex items-center gap-2 text-lg">
                  <Package class="h-5 w-5 text-amber-500" />
                  All your products
                </CardTitle>
                <CardDescription>
                  Search and sponsor any product. Paid sponsorships go to admin for approval.
                </CardDescription>
              </div>
              <form @submit.prevent="applyProductSearch" class="flex gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                  <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                  <Input
                    v-model="productSearchForm.search"
                    type="text"
                    placeholder="Search by name or SKU..."
                    class="pl-9 bg-slate-50 dark:bg-gray-800 border-slate-200 dark:border-gray-600"
                    @keyup.enter="applyProductSearch"
                  />
                </div>
                <Button type="submit" variant="secondary" :disabled="productSearchForm.processing">
                  Search
                </Button>
              </form>
            </div>
          </CardHeader>
          <CardContent class="p-4 sm:p-6">
            <div v-if="productList.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
              <div
                v-for="product in productList"
                :key="product.id"
                class="group relative rounded-xl border border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 p-4 transition-all hover:border-amber-300 hover:shadow-md dark:hover:border-amber-600"
              >
                <div class="relative mb-3 aspect-square overflow-hidden rounded-lg bg-slate-100 dark:bg-gray-700">
                  <img
                    :src="productImageSrc(product.image)"
                    :alt="product.name"
                    class="h-full w-full object-cover transition group-hover:scale-105"
                    loading="lazy"
                    @error="(e) => { e.target.src = placeholderImg; e.target.onerror = null; }"
                  />
                  <div
                    v-if="product.is_currently_sponsored"
                    class="absolute left-2 top-2 flex items-center gap-1 rounded-full bg-amber-500 px-2 py-1 text-xs font-semibold text-white shadow"
                  >
                    <Zap class="h-3 w-3" />
                    {{ product.active_sponsored?.approval_status === 'pending' ? 'Pending' : 'ADS' }}
                  </div>
                </div>
                <h3 class="font-semibold text-gray-900 dark:text-white line-clamp-2 min-h-[2.5rem]">
                  {{ product.name }}
                </h3>
                <p class="mt-1 text-sm text-amber-600 dark:text-amber-400 font-medium">
                  {{ formatCurrency(product.sale_price || product.price) }}
                </p>
                <div v-if="product.active_sponsored?.end_date" class="mt-2 flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400">
                  <Calendar class="h-3.5 w-3.5" />
                  Until {{ formatDate(product.active_sponsored.end_date) }}
                </div>
                <Button
                  class="mt-4 w-full bg-amber-500 hover:bg-amber-600 text-white"
                  size="sm"
                  :disabled="!pricingTiers.length"
                  @click="openSponsorModal(product)"
                >
                  {{ product.is_currently_sponsored ? 'Extend / New period' : 'Sponsor' }}
                </Button>
              </div>
            </div>
            <div v-else class="rounded-xl border border-dashed border-slate-200 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800/30 py-12 text-center">
              <Package class="mx-auto h-12 w-12 text-slate-400 dark:text-gray-500" />
              <p class="mt-2 text-sm font-medium text-gray-600 dark:text-gray-400">
                No products found
              </p>
              <p class="mt-1 text-xs text-gray-500 dark:text-gray-500">
                Add and get approval for products first, or try a different search.
              </p>
            </div>
            <!-- Products pagination -->
            <div v-if="products.links && products.links.length > 3" class="mt-6 flex flex-wrap justify-center gap-2">
              <template v-for="(link, i) in products.links" :key="i">
                <Button
                  v-if="link.url"
                  variant="outline"
                  size="sm"
                  :disabled="link.active"
                  :class="link.active ? 'border-amber-500 bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-300' : ''"
                  @click="router.visit(link.url)"
                >
                  <span v-html="link.label" />
                </Button>
                <span v-else v-html="link.label" class="inline-flex items-center px-3 py-2 text-sm text-gray-500" />
              </template>
            </div>
          </CardContent>
        </Card>

        <!-- Your sponsored campaigns -->
        <Card ref="sponsoredSectionRef" class="border-0 shadow-lg shadow-slate-200/50 dark:shadow-none dark:ring-1 dark:ring-gray-700" :class="{ 'ring-2 ring-green-500 ring-offset-2 dark:ring-offset-gray-900': payment_success }">
          <CardHeader>
            <CardTitle class="flex items-center gap-2 text-lg">
              <Sparkles class="h-5 w-5 text-amber-500" />
              Your sponsored campaigns
            </CardTitle>
            <CardDescription>
              Active, pending, and past sponsorships.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div v-if="sponsoredList.length" class="space-y-3">
              <div
                v-for="sp in sponsoredList"
                :key="sp.id"
                class="flex flex-wrap items-center gap-4 rounded-xl border p-4 transition-all"
                :class="sp.id === just_sponsored_id ? 'border-green-500 bg-green-50/80 dark:bg-green-900/20 dark:border-green-600' : 'border-slate-200 dark:border-gray-700 bg-slate-50/50 dark:bg-gray-800/30'"
              >
                <img
                  :src="productImageSrc(sp.product_image)"
                  :alt="sp.product_name"
                  class="h-14 w-14 shrink-0 rounded-lg object-cover bg-slate-200 dark:bg-gray-700"
                  @error="(e) => { e.target.src = placeholderImg; e.target.onerror = null; }"
                />
                <div class="min-w-0 flex-1">
                  <p class="font-medium text-gray-900 dark:text-white">{{ sp.product_name }}</p>
                  <p class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <Calendar class="h-4 w-4 shrink-0" />
                    {{ formatDate(sp.start_date) }} – {{ formatDate(sp.end_date) }}
                    <span v-if="sp.amount_paid">· {{ formatCurrency(sp.amount_paid) }}</span>
                  </p>
                </div>
                <Badge
                  :variant="sp.approval_status === 'pending' ? 'secondary' : sp.is_active ? 'default' : 'outline'"
                  :class="{
                    'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200': sp.approval_status === 'pending',
                    'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200': sp.is_active && sp.approval_status === 'approved',
                    'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300': !sp.is_active,
                    'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200': sp.approval_status === 'rejected',
                  }"
                >
                  {{ sp.approval_status === 'pending' ? 'Pending approval' : sp.approval_status === 'rejected' ? 'Rejected' : sp.is_active ? 'Active' : 'Ended' }}
                </Badge>
              </div>
            </div>
            <div v-else class="rounded-xl border border-dashed border-slate-200 dark:border-gray-600 bg-slate-50/50 dark:bg-gray-800/30 py-10 text-center">
              <Sparkles class="mx-auto h-10 w-10 text-slate-400 dark:text-gray-500" />
              <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">No sponsored campaigns yet.</p>
              <p class="mt-1 text-xs text-gray-500">Sponsor a product above to get started.</p>
            </div>
            <div v-if="sponsoredProducts.links && sponsoredProducts.links.length > 3" class="mt-4 flex justify-center gap-2">
              <template v-for="(link, i) in sponsoredProducts.links" :key="i">
                <Button v-if="link.url" variant="outline" size="sm" :disabled="link.active" @click="router.visit(link.url)">
                  <span v-html="link.label" />
                </Button>
                <span v-else v-html="link.label" class="px-3 py-2 text-sm text-gray-500" />
              </template>
            </div>
          </CardContent>
        </Card>

        <!-- Sponsor payment modal: compact, no scroll, mobile-first -->
        <Dialog v-model:open="sponsorModalOpen" @update:open="(v) => !v && closeSponsorModal()">
          <DialogContent class="w-[calc(100vw-2rem)] max-w-md rounded-2xl border-0 p-0 shadow-xl overflow-hidden sm:max-w-md">
            <div v-if="selectedProduct" class="flex flex-col">
              <!-- Header strip (pr-12 for close button) -->
              <div class="bg-gradient-to-r from-amber-500 to-orange-500 px-4 pr-12 py-3 sm:px-5 sm:py-4">
                <h3 class="text-base font-semibold text-white sm:text-lg">Sponsor this product</h3>
                <p class="mt-0.5 text-xs text-white/90 sm:text-sm">Choose plan & pay. Admin will approve.</p>
              </div>

              <div class="flex flex-col gap-4 p-4 sm:p-5">
                <!-- Product: compact row -->
                <div class="flex items-center gap-3">
                  <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-slate-200 dark:bg-gray-700 ring-2 ring-white dark:ring-gray-800 shadow">
                    <img
                      :src="productImageSrc(selectedProduct.image)"
                      :alt="selectedProduct.name"
                      class="h-full w-full object-cover"
                      @error="(e) => { e.target.src = placeholderImg; e.target.onerror = null; }"
                    />
                  </div>
                  <div class="min-w-0 flex-1">
                    <p class="font-semibold text-gray-900 dark:text-white text-sm leading-tight line-clamp-2">{{ selectedProduct.name }}</p>
                    <p class="text-xs font-medium text-amber-600 dark:text-amber-400 mt-0.5">{{ formatCurrency(selectedProduct.sale_price || selectedProduct.price) }}</p>
                  </div>
                </div>

                <!-- Duration + Total in one row -->
                <div class="flex flex-wrap items-center gap-3">
                  <div class="flex-1 min-w-[120px]">
                    <label class="sr-only">Duration</label>
                    <select
                      v-model="selectedDays"
                      class="w-full rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800 px-3 py-2.5 text-sm font-medium text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                    >
                      <option v-for="tier in pricingTiers" :key="tier.days" :value="tier.days">
                        {{ tier.days }} days
                      </option>
                    </select>
                  </div>
                  <div class="rounded-xl bg-amber-50 dark:bg-amber-900/25 px-4 py-2.5 border border-amber-200/80 dark:border-amber-800/80">
                    <p class="text-xs text-amber-700 dark:text-amber-300 font-medium">Total</p>
                    <p class="text-lg font-bold text-amber-600 dark:text-amber-400 leading-none">{{ formatCurrency(sponsorAmount) }}</p>
                  </div>
                </div>

                <!-- Payment: 3 compact pills -->
                <div>
                  <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Payment method</p>
                  <div class="grid grid-cols-3 gap-2">
                    <label
                      class="flex flex-col items-center gap-1.5 rounded-xl border-2 py-3 px-2 cursor-pointer transition-all touch-manipulation active:scale-[0.98]"
                      :class="paymentMethod === 'wallet' ? 'border-amber-500 bg-amber-50 dark:bg-amber-900/20 shadow-sm' : 'border-slate-200 dark:border-gray-600 hover:border-slate-300 dark:hover:border-gray-500'"
                    >
                      <input v-model="paymentMethod" type="radio" value="wallet" class="sr-only" />
                      <Wallet class="h-5 w-5 shrink-0" :class="paymentMethod === 'wallet' ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400 dark:text-gray-500'" />
                      <span class="text-xs font-medium" :class="paymentMethod === 'wallet' ? 'text-amber-700 dark:text-amber-300' : 'text-gray-600 dark:text-gray-400'">Wallet</span>
                    </label>
                    <label
                      class="flex flex-col items-center gap-1.5 rounded-xl border-2 py-3 px-2 cursor-pointer transition-all touch-manipulation active:scale-[0.98]"
                      :class="paymentMethod === 'flutterwave' ? 'border-amber-500 bg-amber-50 dark:bg-amber-900/20 shadow-sm' : 'border-slate-200 dark:border-gray-600 hover:border-slate-300 dark:hover:border-gray-500'"
                    >
                      <input v-model="paymentMethod" type="radio" value="flutterwave" class="sr-only" />
                      <CreditCard class="h-5 w-5 shrink-0" :class="paymentMethod === 'flutterwave' ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400 dark:text-gray-500'" />
                      <span class="text-xs font-medium" :class="paymentMethod === 'flutterwave' ? 'text-amber-700 dark:text-amber-300' : 'text-gray-600 dark:text-gray-400'">Flutterwave</span>
                    </label>
                    <label
                      class="flex flex-col items-center gap-1.5 rounded-xl border-2 py-3 px-2 cursor-pointer transition-all touch-manipulation active:scale-[0.98]"
                      :class="paymentMethod === 'stripe' ? 'border-amber-500 bg-amber-50 dark:bg-amber-900/20 shadow-sm' : 'border-slate-200 dark:border-gray-600 hover:border-slate-300 dark:hover:border-gray-500'"
                    >
                      <input v-model="paymentMethod" type="radio" value="stripe" class="sr-only" />
                      <CreditCard class="h-5 w-5 shrink-0" :class="paymentMethod === 'stripe' ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400 dark:text-gray-500'" />
                      <span class="text-xs font-medium" :class="paymentMethod === 'stripe' ? 'text-amber-700 dark:text-amber-300' : 'text-gray-600 dark:text-gray-400'">Stripe</span>
                    </label>
                  </div>
                </div>

                <!-- Payment errors from server -->
                <div v-if="payErrors.length" class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-3 space-y-1">
                  <p v-for="(msg, i) in payErrors" :key="i" class="text-sm text-red-700 dark:text-red-300">{{ msg }}</p>
                </div>

                <!-- Actions: one row, full-width buttons -->
                <div class="grid grid-cols-2 gap-3 pt-1">
                  <Button type="button" variant="outline" class="rounded-xl" @click="closeSponsorModal">
                    Cancel
                  </Button>
                  <Button
                    type="button"
                    :disabled="paySubmitting || !sponsorAmount"
                    class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-semibold shadow-sm"
                    @click="submitSponsorPay"
                  >
                    <Loader2 v-if="paySubmitting" class="mr-1.5 h-4 w-4 animate-spin shrink-0" />
                    {{ paySubmitting ? 'Processing…' : 'Pay now' }}
                  </Button>
                </div>
              </div>
            </div>
          </DialogContent>
        </Dialog>
      </div>
    </div>
  </VendorDashboardLayout>
</template>
