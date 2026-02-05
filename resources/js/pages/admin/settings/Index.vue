<script setup>
import { watch, ref, reactive, onMounted } from 'vue'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import Accordion from "@/components/ui/accordion.vue"
import AccordionItem from "@/components/ui/accordion-item.vue"
import AccordionTrigger from "@/components/ui/accordion-trigger.vue"
import AccordionContent from "@/components/ui/accordion-content.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { useForm, router } from '@inertiajs/vue3'
import { Settings, Globe, CreditCard, Truck, Shield, ToggleLeft, Briefcase, Crown, Info, Sparkles, ImageIcon } from 'lucide-vue-next'
import Switch from "@/components/ui/switch.vue"
import { toast } from 'vue-sonner'

const props = defineProps({
  settings: {
    type: Object,
    default: () => ({})
  },
  packages: {
    type: Array,
    default: () => []
  }
})

const platformForm = useForm({
  site_name: props.settings.platform?.site_name || '',
  site_email: props.settings.platform?.site_email || '',
  site_phone: props.settings.platform?.site_phone || '',
  site_address: props.settings.platform?.site_address || '',
})

const paymentForm = useForm({
  paystack_public_key: props.settings.payment?.paystack_public_key || '',
  paystack_secret_key: props.settings.payment?.paystack_secret_key || '',
  paystack_merchant_email: props.settings.payment?.paystack_merchant_email || '',
  flutterwave_public_key: props.settings.payment?.flutterwave_public_key || '',
  flutterwave_secret_key: props.settings.payment?.flutterwave_secret_key || '',
  flutterwave_encryption_key: props.settings.payment?.flutterwave_encryption_key || '',
  stripe_publishable_key: props.settings.payment?.stripe_publishable_key || '',
  stripe_secret_key: props.settings.payment?.stripe_secret_key || '',
  stripe_exchange_rate: props.settings.payment?.stripe_exchange_rate || 1500,
})

const taxShippingForm = useForm({
  tax_rate: props.settings.tax_shipping?.tax_rate || 0,
  default_shipping_cost: props.settings.tax_shipping?.default_shipping_cost || 0,
  shipping_cost_per_kg: props.settings.tax_shipping?.shipping_cost_per_kg || 500,
})

const featuresForm = useForm({
  enable_reviews: props.settings.features?.enable_reviews ?? true,
  enable_job_postings: props.settings.features?.enable_job_postings ?? true,
  enable_coupons: props.settings.features?.enable_coupons ?? true,
  enable_vendor_subscriptions: props.settings.features?.enable_vendor_subscriptions ?? false, // DEFAULT TO FALSE
})

const securityForm = useForm({
  password_min_length: props.settings.security?.password_min_length || 8,
  enable_2fa: props.settings.security?.enable_2fa ?? false,
})

const skuForm = useForm({
  prefix: props.settings.sku?.prefix || 'TFD',
  digits: props.settings.sku?.digits || 13,
})

const jobsForm = useForm({
  job_posting_is_paid: props.settings.jobs?.job_posting_is_paid ?? false,
  job_posting_price: props.settings.jobs?.job_posting_price || 0.00,
  max_buyer_files: props.settings.jobs?.max_buyer_files || 5,
  allowed_file_types: props.settings.jobs?.allowed_file_types || ['pdf', 'doc', 'docx', 'txt'],
  auto_delete_enabled: props.settings.jobs?.auto_delete_enabled ?? false,
  auto_delete_period_value: props.settings.jobs?.auto_delete_period_value ?? 1,
  auto_delete_period_unit: props.settings.jobs?.auto_delete_period_unit || 'weeks',
  flash_sale_min_discount_percentage: props.settings.jobs?.flash_sale_min_discount_percentage ?? 10.00,
})

const sponsoredProductPricingForm = useForm({
  tiers: (props.settings.sponsored_product_pricing?.tiers || [
    { days: 7, price: 5000 },
    { days: 14, price: 9000 },
    { days: 30, price: 15000 },
  ]).map(t => ({ days: Number(t.days) || 7, price: Number(t.price) || 0 })),
})

const subscriptionForm = useForm({
  enable_vendor_subscriptions: props.settings.features?.enable_vendor_subscriptions ?? false, // DEFAULT TO FALSE
  packages: (props.packages || []).map(pkg => ({
    id: pkg.id,
    monthly_price: parseFloat(pkg.monthly_price) || 0,
    product_limit: parseInt(pkg.product_limit) || 0
  }))
})

// Track if form is initialized to prevent auto-save on initial load
const formInitialized = ref(false)

// Watch for changes in props and update form when settings are reloaded
watch(() => props.settings?.features?.enable_vendor_subscriptions, (newValue) => {
  console.log('Props changed, new value:', newValue, 'type:', typeof newValue)
  if (newValue !== undefined) {
    const boolValue = newValue === true || newValue === 'true' || newValue === 1
    subscriptionForm.enable_vendor_subscriptions = boolValue
    // Mark as initialized after first prop update
    if (!formInitialized.value) {
      formInitialized.value = true
    }
  }
}, { immediate: true, deep: true })

// Auto-save when toggle changes (debounced to avoid too many requests)
let saveTimeout = null
watch(() => subscriptionForm.enable_vendor_subscriptions, (newValue, oldValue) => {
  // Skip if form hasn't been initialized yet (prevents auto-save on initial load)
  if (!formInitialized.value) {
    return
  }
  
  // Skip if value hasn't actually changed
  if (newValue === oldValue) {
    return
  }
  
  console.log('Toggle changed, auto-saving:', { oldValue, newValue })
  
  // Clear any pending save
  if (saveTimeout) {
    clearTimeout(saveTimeout)
  }
  
  // Debounce the save by 300ms to avoid too many requests
  saveTimeout = setTimeout(() => {
    console.log('Auto-saving subscription setting...')
    updateSubscription()
  }, 300)
})

const updatePlatform = () => {
  platformForm.post('/admin/settings/platform', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Platform settings updated successfully.')
    }
  })
}

const updatePayment = () => {
  paymentForm.post('/admin/settings/payment', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Payment settings updated successfully.')
    }
  })
}

const updateTaxShipping = () => {
  taxShippingForm.post('/admin/settings/tax-shipping', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Tax & Shipping settings updated successfully.')
    }
  })
}

const updateFeatures = () => {
  featuresForm.post('/admin/settings/features', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Feature settings updated successfully.')
    }
  })
}

const updateSecurity = () => {
  securityForm.post('/admin/settings/security', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Security settings updated successfully.')
    }
  })
}

const updateSku = () => {
  skuForm.post('/admin/settings/sku', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('SKU settings updated successfully.')
    }
  })
}

const updateJobs = () => {
  jobsForm.post('/admin/settings/jobs', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Job settings updated successfully.')
    }
  })
}

const updateSubscription = () => {
  // Debug: Log before submission
  console.log('Before submission:', {
    enable_vendor_subscriptions: subscriptionForm.enable_vendor_subscriptions,
    type: typeof subscriptionForm.enable_vendor_subscriptions,
    formData: subscriptionForm.data()
  })
  
  // Ensure boolean value is explicitly sent as true/false (not undefined)
  const formData = {
    enable_vendor_subscriptions: Boolean(subscriptionForm.enable_vendor_subscriptions),
    packages: subscriptionForm.packages
  }
  
  console.log('Submitting:', formData)
  
  subscriptionForm.transform(() => formData).post('/admin/settings/subscription', {
    preserveScroll: true,
    onSuccess: (page) => {
      console.log('Success response:', page)
      toast.success('Subscription settings updated successfully!')
      // Force full page reload to get fresh data from server
      setTimeout(() => {
        window.location.reload()
      }, 500)
    },
    onError: (errors) => {
      console.error('Subscription update errors:', errors)
      toast.error('Failed to update subscription settings.')
    }
  })
}

const addFileType = () => {
  const newType = prompt('Enter file extension (e.g., pdf, doc, docx):')
  if (newType && newType.trim() && !jobsForm.allowed_file_types.includes(newType.trim().toLowerCase())) {
    jobsForm.allowed_file_types.push(newType.trim().toLowerCase())
  }
}

const removeFileType = (index) => {
  jobsForm.allowed_file_types.splice(index, 1)
}

const addSponsoredTier = () => {
  sponsoredProductPricingForm.tiers.push({ days: 7, price: 0 })
}

const removeSponsoredTier = (index) => {
  sponsoredProductPricingForm.tiers.splice(index, 1)
}

const updateSponsoredProductPricing = () => {
  sponsoredProductPricingForm.post('/admin/settings/sponsored-product-pricing', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Sponsored product pricing updated successfully.')
    },
    onError: (errors) => {
      toast.error(errors.tiers ? (Array.isArray(errors.tiers) ? errors.tiers[0] : errors.tiers) : 'Failed to update.')
    }
  })
}

// Banner slot dimensions (for Settings → Banner upload dimensions)
// Use reactive so nested fields stay reactive when accordion content is shown after click
const slotForms = reactive({})
const savingSlotId = ref(null)

function syncSlotFormsFromProps() {
  const slots = props.settings?.banner_slots
  if (!slots || !Array.isArray(slots)) return
  slots.forEach(s => {
    const id = s.id
    slotForms[id] = {
      desktop_width_min: s.desktop_width_min != null ? Number(s.desktop_width_min) : '',
      desktop_width_max: s.desktop_width_max != null ? Number(s.desktop_width_max) : '',
      desktop_height_min: s.desktop_height_min != null ? Number(s.desktop_height_min) : '',
      desktop_height_max: s.desktop_height_max != null ? Number(s.desktop_height_max) : '',
      mobile_width_min: s.mobile_width_min != null ? Number(s.mobile_width_min) : '',
      mobile_width_max: s.mobile_width_max != null ? Number(s.mobile_width_max) : '',
      mobile_height_min: s.mobile_height_min != null ? Number(s.mobile_height_min) : '',
      mobile_height_max: s.mobile_height_max != null ? Number(s.mobile_height_max) : '',
    }
  })
}

watch(() => props.settings?.banner_slots, syncSlotFormsFromProps, { immediate: true, deep: true })
onMounted(syncSlotFormsFromProps)

function getSlotForm(slot) {
  if (!slot || slot.id == null) return null
  if (!slotForms[slot.id]) {
    slotForms[slot.id] = {
      desktop_width_min: slot.desktop_width_min != null ? Number(slot.desktop_width_min) : '',
      desktop_width_max: slot.desktop_width_max != null ? Number(slot.desktop_width_max) : '',
      desktop_height_min: slot.desktop_height_min != null ? Number(slot.desktop_height_min) : '',
      desktop_height_max: slot.desktop_height_max != null ? Number(slot.desktop_height_max) : '',
      mobile_width_min: slot.mobile_width_min != null ? Number(slot.mobile_width_min) : '',
      mobile_width_max: slot.mobile_width_max != null ? Number(slot.mobile_width_max) : '',
      mobile_height_min: slot.mobile_height_min != null ? Number(slot.mobile_height_min) : '',
      mobile_height_max: slot.mobile_height_max != null ? Number(slot.mobile_height_max) : '',
    }
  }
  return slotForms[slot.id]
}

const saveBannerSlot = (slot) => {
  const form = slotForms[slot.id]
  if (!form) return
  const payload = {
    name: slot.name,
    description: slot.description ?? '',
    desktop_width_min: form.desktop_width_min === '' ? null : Number(form.desktop_width_min),
    desktop_width_max: form.desktop_width_max === '' ? null : Number(form.desktop_width_max),
    desktop_height_min: form.desktop_height_min === '' ? null : Number(form.desktop_height_min),
    desktop_height_max: form.desktop_height_max === '' ? null : Number(form.desktop_height_max),
    mobile_width_min: form.mobile_width_min === '' ? null : Number(form.mobile_width_min),
    mobile_width_max: form.mobile_width_max === '' ? null : Number(form.mobile_width_max),
    mobile_height_min: form.mobile_height_min === '' ? null : Number(form.mobile_height_min),
    mobile_height_max: form.mobile_height_max === '' ? null : Number(form.mobile_height_max),
  }
  savingSlotId.value = slot.id
  router.put(`/admin/banner-slots/${slot.id}`, payload, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`"${slot.name}" dimensions updated.`)
      savingSlotId.value = null
    },
    onError: () => {
      toast.error('Failed to update slot dimensions.')
      savingSlotId.value = null
    },
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 max-w-5xl mx-auto">
      <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white mb-2">Platform Settings</h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">Manage platform configuration and preferences</p>
      </div>

      <Card class="shadow-lg">
        <CardContent class="p-0">
          <Accordion type="multiple" :default-value="['platform']" class="w-full">
            <!-- Platform Settings -->
            <AccordionItem value="platform">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Globe class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Platform Settings</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updatePlatform" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="site_name">Site Name</Label>
                    <Input id="site_name" v-model="platformForm.site_name" required />
                  </div>
                  <div class="space-y-2">
                    <Label for="site_email">Site Email</Label>
                    <Input id="site_email" v-model="platformForm.site_email" type="email" required />
                  </div>
                  <div class="space-y-2">
                    <Label for="site_phone">Site Phone</Label>
                    <Input id="site_phone" v-model="platformForm.site_phone" />
                  </div>
                  <div class="space-y-2">
                    <Label for="site_address">Site Address</Label>
                    <Input id="site_address" v-model="platformForm.site_address" />
                  </div>
                  <Button type="submit" :disabled="platformForm.processing" class="bg-orange-500 hover:bg-orange-600">
                    Save Changes
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Payment Settings -->
            <AccordionItem value="payment">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <CreditCard class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Payment Settings</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updatePayment" class="space-y-6">
                  <!-- Paystack Settings -->
                  <div class="space-y-4 p-4 border rounded-lg bg-gray-50 dark:bg-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Paystack Settings</h3>
                    <div class="space-y-2">
                      <Label for="paystack_public_key">Paystack Public Key</Label>
                      <Input id="paystack_public_key" v-model="paymentForm.paystack_public_key" />
                    </div>
                    <div class="space-y-2">
                      <Label for="paystack_secret_key">Paystack Secret Key</Label>
                      <Input id="paystack_secret_key" v-model="paymentForm.paystack_secret_key" type="password" />
                    </div>
                    <div class="space-y-2">
                      <Label for="paystack_merchant_email">Paystack Merchant Email</Label>
                      <Input id="paystack_merchant_email" v-model="paymentForm.paystack_merchant_email" type="email" />
                    </div>
                  </div>

                  <!-- Flutterwave Settings -->
                  <div class="space-y-4 p-4 border rounded-lg bg-gray-50 dark:bg-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Flutterwave Settings</h3>
                    <div class="space-y-2">
                      <Label for="flutterwave_public_key">Flutterwave Public Key</Label>
                      <Input id="flutterwave_public_key" v-model="paymentForm.flutterwave_public_key" />
                      <p class="text-xs text-gray-500 dark:text-gray-400">Your Flutterwave public key (publishable key)</p>
                    </div>
                    <div class="space-y-2">
                      <Label for="flutterwave_secret_key">Flutterwave Secret Key</Label>
                      <Input id="flutterwave_secret_key" v-model="paymentForm.flutterwave_secret_key" type="password" />
                      <p class="text-xs text-gray-500 dark:text-gray-400">Your Flutterwave secret key (keep this secure)</p>
                    </div>
                    <div class="space-y-2">
                      <Label for="flutterwave_encryption_key">Flutterwave Encryption Key</Label>
                      <Input id="flutterwave_encryption_key" v-model="paymentForm.flutterwave_encryption_key" type="password" />
                      <p class="text-xs text-gray-500 dark:text-gray-400">Your Flutterwave encryption key (optional)</p>
                    </div>
                  </div>

                  <!-- Stripe Settings -->
                  <div class="space-y-4 p-4 border rounded-lg bg-gray-50 dark:bg-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Stripe Settings</h3>
                    <div class="space-y-2">
                      <Label for="stripe_publishable_key">Stripe Publishable Key</Label>
                      <Input id="stripe_publishable_key" v-model="paymentForm.stripe_publishable_key" />
                      <p class="text-xs text-gray-500 dark:text-gray-400">Your Stripe publishable key (starts with pk_)</p>
                    </div>
                    <div class="space-y-2">
                      <Label for="stripe_secret_key">Stripe Secret Key</Label>
                      <Input id="stripe_secret_key" v-model="paymentForm.stripe_secret_key" type="password" />
                      <p class="text-xs text-gray-500 dark:text-gray-400">Your Stripe secret key (starts with sk_, keep this secure)</p>
                    </div>
                    <div class="space-y-2">
                      <Label for="stripe_exchange_rate">NGN to USD Exchange Rate</Label>
                      <Input id="stripe_exchange_rate" v-model.number="paymentForm.stripe_exchange_rate" type="number" min="1" step="0.01" />
                      <p class="text-xs text-gray-500 dark:text-gray-400">Exchange rate for converting NGN to USD (default: 1500 = 1 USD = 1500 NGN)</p>
                    </div>
                  </div>

                  <Button type="submit" :disabled="paymentForm.processing" class="bg-orange-500 hover:bg-orange-600">
                    Save Changes
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Tax & Shipping -->
            <AccordionItem value="tax-shipping">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Truck class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Tax & Shipping</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateTaxShipping" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="tax_rate">Tax Rate (%)</Label>
                    <Input id="tax_rate" v-model.number="taxShippingForm.tax_rate" type="number" min="0" max="100" required />
                  </div>
                  <div class="space-y-2">
                    <Label for="default_shipping_cost">Default Shipping Cost (₦)</Label>
                    <Input id="default_shipping_cost" v-model.number="taxShippingForm.default_shipping_cost" type="number" min="0" required />
                    <p class="text-xs text-gray-500">Default shipping cost for products without weight/dimensions</p>
                  </div>
                  <div class="space-y-2">
                    <div class="flex items-center justify-between">
                      <Label for="shipping_cost_per_kg">Shipping Cost Per Kilogram (₦)</Label>
                      <Button 
                        type="button" 
                        variant="ghost" 
                        size="sm"
                        @click="taxShippingForm.shipping_cost_per_kg = 500"
                        class="text-xs"
                      >
                        Reset to Default (₦500)
                      </Button>
                    </div>
                    <Input 
                      id="shipping_cost_per_kg" 
                      v-model.number="taxShippingForm.shipping_cost_per_kg" 
                      type="number" 
                      min="0" 
                      step="0.01"
                      required 
                    />
                    <p class="text-xs text-gray-500">
                      This price per kg will be used to calculate shipping costs for products that use weight-based shipping calculation.
                    </p>
                  </div>
                  <div class="flex gap-2">
                    <Button type="submit" :disabled="taxShippingForm.processing" class="bg-orange-500 hover:bg-orange-600">
                      Save Changes
                    </Button>
                    <Button 
                      type="button" 
                      variant="outline"
                      @click="taxShippingForm.reset()"
                      :disabled="taxShippingForm.processing"
                    >
                      Reset All
                    </Button>
                  </div>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Feature Toggles -->
            <AccordionItem value="features">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <ToggleLeft class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Feature Toggles</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateFeatures" class="space-y-4">
                  <div class="flex items-center justify-between p-3 border rounded-lg">
                    <div class="flex-1">
                      <Label class="text-sm font-medium">Enable Reviews</Label>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Allow product reviews and ratings</p>
                    </div>
                    <Switch v-model:checked="featuresForm.enable_reviews" />
                  </div>
                  <div class="flex items-center justify-between p-3 border rounded-lg">
                    <div class="flex-1">
                      <Label class="text-sm font-medium">Enable Job Postings</Label>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Allow vendors to post jobs</p>
                    </div>
                    <Switch v-model:checked="featuresForm.enable_job_postings" />
                  </div>
                  <div class="flex items-center justify-between p-3 border rounded-lg">
                    <div class="flex-1">
                      <Label class="text-sm font-medium">Enable Coupons</Label>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Allow coupon creation and usage</p>
                    </div>
                    <Switch v-model:checked="featuresForm.enable_coupons" />
                  </div>
                  <Button type="submit" :disabled="featuresForm.processing" class="bg-orange-500 hover:bg-orange-600">
                    Save Changes
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Subscription Settings -->
            <AccordionItem value="subscription">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Crown class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Subscription Settings</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateSubscription" class="space-y-6">
                  <!-- Subscription Requirement Toggle -->
                  <div class="p-4 border-2 rounded-lg bg-gradient-to-br from-orange-50 to-red-50 dark:from-orange-900/20 dark:to-red-900/20">
                    <div class="flex items-center justify-between mb-2">
                      <div class="flex-1">
                        <Label class="text-base font-semibold">Require Vendor Subscriptions</Label>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                          When enabled, vendors must subscribe to a package to add products. When disabled, vendors can add products without restrictions.
                        </p>
                      </div>
                      <Switch v-model="subscriptionForm.enable_vendor_subscriptions" />
                    </div>
                  </div>

                  <!-- Package Prices -->
                  <div v-if="subscriptionForm.packages.length > 0" class="space-y-4">
                    <div>
                      <h3 class="text-sm font-semibold mb-3 text-gray-900 dark:text-gray-50">Package Pricing</h3>
                      <div class="space-y-3">
                        <div 
                          v-for="(pkg, index) in subscriptionForm.packages" 
                          :key="pkg.id"
                          class="p-4 border rounded-lg bg-white dark:bg-gray-800"
                        >
                          <div class="mb-3">
                            <Label class="text-sm font-semibold text-gray-900 dark:text-gray-50">
                              {{ props.packages.find(p => p.id === pkg.id)?.name || 'Package' }}
                            </Label>
                            <p v-if="props.packages.find(p => p.id === pkg.id)?.description" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                              {{ props.packages.find(p => p.id === pkg.id)?.description }}
                            </p>
                          </div>
                          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-2">
                              <Label :for="`package-${pkg.id}-price`">Monthly Price (₦)</Label>
                              <Input 
                                :id="`package-${pkg.id}-price`"
                                v-model.number="pkg.monthly_price" 
                                type="number" 
                                min="0" 
                                step="0.01"
                                required
                              />
                            </div>
                            <div class="space-y-2">
                              <Label :for="`package-${pkg.id}-limit`">Product Limit</Label>
                              <Input 
                                :id="`package-${pkg.id}-limit`"
                                v-model.number="pkg.product_limit" 
                                type="number" 
                                min="1" 
                                required
                              />
                              <p class="text-xs text-gray-500 dark:text-gray-400">Maximum products vendors can upload</p>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div v-else class="p-4 border rounded-lg bg-gray-50 dark:bg-gray-800 text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-400">No packages available. Create packages first.</p>
                    <Button 
                      type="button" 
                      variant="outline" 
                      class="mt-2"
                      @click="$router.visit('/admin/packages/create')"
                    >
                      Create Package
                    </Button>
                  </div>

                  <Button type="submit" :disabled="subscriptionForm.processing" class="bg-orange-500 hover:bg-orange-600 w-full">
                    Save Subscription Settings
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Sponsored Product Pricing -->
            <AccordionItem value="sponsored-product-pricing">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Sparkles class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Sponsored Product Pricing</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateSponsoredProductPricing" class="space-y-6">
                  <p class="text-sm text-gray-600 dark:text-gray-400">
                    Set pricing tiers for vendors who want to sponsor their products. Vendors pay per duration (minimum 7 days). Each tier is: number of days → price in ₦.
                  </p>
                  <div class="space-y-3">
                    <div 
                      v-for="(tier, index) in sponsoredProductPricingForm.tiers" 
                      :key="index"
                      class="flex flex-wrap items-end gap-3 p-4 border rounded-lg bg-gray-50 dark:bg-gray-800"
                    >
                      <div class="space-y-2 min-w-[100px]">
                        <Label :for="`tier-days-${index}`">Days</Label>
                        <Input 
                          :id="`tier-days-${index}`"
                          v-model.number="tier.days" 
                          type="number" 
                          min="7" 
                          max="365"
                          required
                        />
                      </div>
                      <div class="space-y-2 min-w-[120px]">
                        <Label :for="`tier-price-${index}`">Price (₦)</Label>
                        <Input 
                          :id="`tier-price-${index}`"
                          v-model.number="tier.price" 
                          type="number" 
                          min="0" 
                          step="0.01"
                          required
                        />
                      </div>
                      <Button 
                        type="button" 
                        variant="outline" 
                        size="sm" 
                        @click="removeSponsoredTier(index)"
                        :disabled="sponsoredProductPricingForm.tiers.length <= 1"
                      >
                        Remove
                      </Button>
                    </div>
                  </div>
                  <Button type="button" variant="outline" @click="addSponsoredTier">
                    + Add tier
                  </Button>
                  <Button type="submit" :disabled="sponsoredProductPricingForm.processing" class="bg-orange-500 hover:bg-orange-600 ml-2">
                    Save Sponsored Product Pricing
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Banner upload dimensions -->
            <AccordionItem value="banner-dimensions">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <ImageIcon class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Banner Upload Dimensions</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                  Set allowed image dimensions (in pixels) for each banner slot. These apply to both admin and vendor banner uploads (desktop and mobile). Leave mobile fields empty if the slot has no mobile version.
                </p>
                <div v-if="!(settings.banner_slots && settings.banner_slots.length)" class="p-4 border rounded-lg bg-gray-50 dark:bg-gray-800 text-center">
                  <p class="text-sm text-gray-600 dark:text-gray-400">No banner slots found. Create slots in Banner Slots first.</p>
                </div>
                <div v-else class="space-y-6">
                  <div
                    v-for="slot in (settings.banner_slots || [])"
                    :key="slot.id"
                    class="p-4 border rounded-lg bg-gray-50 dark:bg-gray-800 space-y-4"
                  >
                    <div class="flex items-center justify-between flex-wrap gap-2">
                      <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ slot.name }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ slot.code }}</p>
                      </div>
                      <Button
                        type="button"
                        size="sm"
                        class="bg-orange-500 hover:bg-orange-600"
                        :disabled="savingSlotId === slot.id || !getSlotForm(slot)"
                        @click="saveBannerSlot(slot)"
                      >
                        {{ savingSlotId === slot.id ? 'Saving…' : 'Save Slot' }}
                      </Button>
                    </div>
                    <div v-if="getSlotForm(slot)" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                      <div class="space-y-3">
                        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Desktop (px)</h4>
                        <div class="grid grid-cols-2 gap-3">
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-dw-min`">Width min</Label>
                            <Input :id="`slot-${slot.id}-dw-min`" v-model.number="getSlotForm(slot).desktop_width_min" type="number" min="0" placeholder="e.g. 800" />
                          </div>
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-dw-max`">Width max</Label>
                            <Input :id="`slot-${slot.id}-dw-max`" v-model.number="getSlotForm(slot).desktop_width_max" type="number" min="0" placeholder="e.g. 1200" />
                          </div>
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-dh-min`">Height min</Label>
                            <Input :id="`slot-${slot.id}-dh-min`" v-model.number="getSlotForm(slot).desktop_height_min" type="number" min="0" placeholder="e.g. 350" />
                          </div>
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-dh-max`">Height max</Label>
                            <Input :id="`slot-${slot.id}-dh-max`" v-model.number="getSlotForm(slot).desktop_height_max" type="number" min="0" placeholder="e.g. 550" />
                          </div>
                        </div>
                      </div>
                      <div class="space-y-3">
                        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Mobile (px)</h4>
                        <div class="grid grid-cols-2 gap-3">
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-mw-min`">Width min</Label>
                            <Input :id="`slot-${slot.id}-mw-min`" v-model.number="getSlotForm(slot).mobile_width_min" type="number" min="0" placeholder="e.g. 380" />
                          </div>
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-mw-max`">Width max</Label>
                            <Input :id="`slot-${slot.id}-mw-max`" v-model.number="getSlotForm(slot).mobile_width_max" type="number" min="0" placeholder="e.g. 380" />
                          </div>
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-mh-min`">Height min</Label>
                            <Input :id="`slot-${slot.id}-mh-min`" v-model.number="getSlotForm(slot).mobile_height_min" type="number" min="0" placeholder="e.g. 550" />
                          </div>
                          <div class="space-y-1">
                            <Label :for="`slot-${slot.id}-mh-max`">Height max</Label>
                            <Input :id="`slot-${slot.id}-mh-max`" v-model.number="getSlotForm(slot).mobile_height_max" type="number" min="0" placeholder="e.g. 550" />
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </AccordionContent>
            </AccordionItem>

            <!-- Security Settings -->
            <AccordionItem value="security">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Shield class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Security Settings</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateSecurity" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="password_min_length">Password Minimum Length</Label>
                    <Input id="password_min_length" v-model.number="securityForm.password_min_length" type="number" min="6" max="20" required />
                  </div>
                  <div class="flex items-center justify-between p-3 border rounded-lg">
                    <div class="flex-1">
                      <Label class="text-sm font-medium">Enable 2FA</Label>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Two-factor authentication</p>
                    </div>
                    <Switch v-model:checked="securityForm.enable_2fa" />
                  </div>
                  <Button type="submit" :disabled="securityForm.processing" class="bg-orange-500 hover:bg-orange-600">
                    Save Changes
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- SKU Settings -->
            <AccordionItem value="sku">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Settings class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">SKU Settings</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateSku" class="space-y-4">
                  <div class="space-y-2">
                    <Label for="sku_prefix">SKU Prefix</Label>
                    <Input id="sku_prefix" v-model="skuForm.prefix" maxlength="10" required />
                    <p class="text-xs text-gray-500 dark:text-gray-400">Prefix used before the numeric SKU sequence (e.g., TFD).</p>
                  </div>
                  <div class="space-y-2">
                    <Label for="sku_digits">Number of Digits</Label>
                    <Input id="sku_digits" v-model.number="skuForm.digits" type="number" min="6" max="20" required />
                    <p class="text-xs text-gray-500 dark:text-gray-400">How many numeric characters to append after the prefix.</p>
                  </div>
                  <Button type="submit" :disabled="skuForm.processing" class="bg-orange-500 hover:bg-orange-600">
                    Save SKU Settings
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>

            <!-- Job Settings -->
            <AccordionItem value="jobs">
              <AccordionTrigger class="px-6 hover:no-underline">
                <div class="flex items-center gap-3">
                  <Briefcase class="h-5 w-5 text-orange-500" />
                  <span class="font-semibold">Job Posting Settings</span>
                </div>
              </AccordionTrigger>
              <AccordionContent class="px-6 pb-6">
                <form @submit.prevent="updateJobs" class="space-y-4">
                  <div class="flex items-center justify-between p-4 border rounded-lg">
                    <div class="flex-1 mr-4">
                      <Label class="text-sm font-medium block mb-1">Require Payment for Job Posting</Label>
                      <p class="text-xs text-gray-500 dark:text-gray-400">When enabled, vendors must pay from their wallet balance before posting a job</p>
                    </div>
                    <Switch :model-value="jobsForm.job_posting_is_paid" @update:model-value="jobsForm.job_posting_is_paid = $event" />
                  </div>
                  
                  <div v-if="jobsForm.job_posting_is_paid" class="space-y-2">
                    <Label for="job_posting_price">Job Posting Price (₦)</Label>
                    <Input id="job_posting_price" v-model.number="jobsForm.job_posting_price" type="number" min="0" step="0.01" required />
                    <p class="text-xs text-gray-500 dark:text-gray-400">Amount to be deducted from vendor's wallet when posting a job</p>
                  </div>

                  <div class="space-y-2">
                    <Label for="max_buyer_files">Maximum Files per Application</Label>
                    <Input id="max_buyer_files" v-model.number="jobsForm.max_buyer_files" type="number" min="1" max="10" required />
                    <p class="text-xs text-gray-500 dark:text-gray-400">Maximum number of files buyers can upload and select for job applications</p>
                  </div>

                  <div>
                    <Label class="block text-sm font-medium mb-2">Allowed File Types</Label>
                    <div class="flex flex-wrap gap-2 mb-2">
                      <span
                        v-for="(type, index) in jobsForm.allowed_file_types"
                        :key="index"
                        class="px-3 py-1 bg-gray-100 dark:bg-gray-800 rounded-md text-sm flex items-center gap-2"
                      >
                        {{ type }}
                        <button
                          type="button"
                          @click="removeFileType(index)"
                          class="text-red-500 hover:text-red-700"
                        >
                          ×
                        </button>
                      </span>
                    </div>
                    <Button type="button" variant="outline" size="sm" @click="addFileType">
                      + Add File Type
                    </Button>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">File extensions buyers can upload (e.g., pdf, doc, docx)</p>
                  </div>

                  <!-- Flash Sale Settings -->
                  <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Flash Sale Settings</h3>
                    <div class="space-y-4">
                      <div>
                        <Label for="flash_sale_min_discount_percentage" class="block text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">Minimum Discount Percentage (%)</Label>
                        <Input
                          id="flash_sale_min_discount_percentage"
                          v-model.number="jobsForm.flash_sale_min_discount_percentage"
                          type="number"
                          min="0"
                          max="100"
                          step="0.01"
                          class="w-full"
                          required
                        />
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Vendors must provide at least this discount percentage when creating flash sales</p>
                      </div>
                    </div>
                  </div>

                  <!-- Auto-Delete Settings -->
                  <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex items-start gap-3 mb-4">
                      <div class="p-2 bg-blue-100 dark:bg-blue-900/20 rounded-lg">
                        <Info class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                      </div>
                      <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Auto-Delete Settings</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                          Automatically delete expired jobs and all related data (applications, documents) after a specified period
                        </p>
                      </div>
                    </div>

                    <div class="space-y-4">
                      <div class="flex items-center justify-between p-4 border rounded-lg">
                        <div class="flex-1 mr-4">
                          <Label class="text-sm font-medium block mb-1">Enable Auto-Delete</Label>
                          <p class="text-xs text-gray-500 dark:text-gray-400">Automatically delete jobs after expiration period</p>
                        </div>
                        <Switch :model-value="jobsForm.auto_delete_enabled" @update:model-value="jobsForm.auto_delete_enabled = $event" />
                      </div>

                      <div v-if="jobsForm.auto_delete_enabled" class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-200 dark:border-blue-800">
                        <div>
                          <Label for="auto_delete_period_value">Period Value</Label>
                          <Input
                            id="auto_delete_period_value"
                            v-model.number="jobsForm.auto_delete_period_value"
                            type="number"
                            min="1"
                            max="365"
                            class="mt-1"
                            required
                          />
                          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Number of days/weeks/months</p>
                        </div>

                        <div>
                          <Label for="auto_delete_period_unit">Period Unit</Label>
                          <select
                            id="auto_delete_period_unit"
                            v-model="jobsForm.auto_delete_period_unit"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:bg-gray-700 dark:text-gray-300 px-3 py-2"
                            required
                          >
                            <option value="days">Days</option>
                            <option value="weeks">Weeks</option>
                            <option value="months">Months</option>
                          </select>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Time period unit</p>
                        </div>

                        <div class="md:col-span-2">
                          <div class="p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                            <p class="text-sm text-yellow-800 dark:text-yellow-300">
                              <strong>Note:</strong> Jobs created more than 
                              <strong>{{ jobsForm.auto_delete_period_value }} {{ jobsForm.auto_delete_period_unit }}</strong> ago will be automatically deleted along with all applications and documents. 
                              This action runs daily and cannot be undone.
                            </p>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <Button type="submit" :disabled="jobsForm.processing" class="bg-orange-500 hover:bg-orange-600 mt-6">
                    Save Changes
                  </Button>
                </form>
              </AccordionContent>
            </AccordionItem>
          </Accordion>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>
