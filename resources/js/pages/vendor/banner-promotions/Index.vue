<script setup>
import { computed, ref, watch } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardContent from "@/components/ui/card-content.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"

const props = defineProps({
  slots: { type: Array, default: () => [] },
  banners: { type: Object, default: () => ({ data: [] }) },
  activeSlotBanners: { type: Object, default: () => ({}) },
  products: { type: Array, default: () => [] },
  error: { type: String, default: '' },
  wallet_balance: { type: Number, default: 0 },
})

const form = useForm({
  banner_slot_id: '',
  pricing_id: '',
  product_id: '',
  title: '',
  subtitle: '',
  discount: '',
  brand: '',
  button_text: '',
  button_link: '',
  desktop_image: null,
  mobile_image: null,
  payment_method: 'wallet', // Default to wallet
})

const editingBanner = ref(null)
const resubmittingBanner = ref(null)
const editForm = useForm({
  title: '',
  subtitle: '',
  discount: '',
  brand: '',
  button_text: '',
  button_link: '',
  desktop_image: null,
  mobile_image: null,
})

const resubmitForm = useForm({
  payment_method: 'wallet',
})

const selectedSlot = computed(() => props.slots.find(slot => String(slot.id) === String(form.banner_slot_id)))
const selectedPricing = computed(() => {
  if (!selectedSlot.value) return null
  return (selectedSlot.value.pricings || []).find(pricing => String(pricing.id) === String(form.pricing_id))
})

watch(() => form.product_id, (val) => {
  const product = props.products.find(p => String(p.id) === String(val))
  if (product && !form.button_link) {
    form.button_link = `/products/${product.slug}`
  }
})

const handleDesktopImage = (e) => {
  form.desktop_image = e.target.files[0] || null
}

const handleMobileImage = (e) => {
  form.mobile_image = e.target.files[0] || null
}

const submitForm = () => {
  form.post('/vendor/banner-promotions', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      form.banner_slot_id = ''
      form.pricing_id = ''
    },
  })
}

const activeBannersForSlot = (slotCode) => {
  return props.activeSlotBanners?.[slotCode] || []
}

const showEditDialog = (banner) => {
  editingBanner.value = banner
  editForm.title = banner.title || ''
  editForm.subtitle = banner.subtitle || ''
  editForm.discount = banner.discount || ''
  editForm.brand = banner.brand || ''
  editForm.button_text = banner.button_text || ''
  editForm.button_link = banner.button_link || ''
  editForm.desktop_image = null
  editForm.mobile_image = null
}

const closeEditDialog = () => {
  editingBanner.value = null
  editForm.reset()
}

const updateBanner = () => {
  if (!editingBanner.value) return
  
  editForm.post(`/vendor/banner-promotions/${editingBanner.value.id}`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      closeEditDialog()
    }
  })
}

const handleEditDesktopImage = (e) => {
  editForm.desktop_image = e.target.files[0] || null
}

const handleEditMobileImage = (e) => {
  editForm.mobile_image = e.target.files[0] || null
}

const showResubmitDialog = (banner) => {
  resubmittingBanner.value = banner
  resubmitForm.payment_method = 'wallet'
}

const closeResubmitDialog = () => {
  resubmittingBanner.value = null
  resubmitForm.reset()
}

const resubmitBanner = () => {
  if (!resubmittingBanner.value) return
  
  resubmitForm.post(`/vendor/banner-promotions/${resubmittingBanner.value.id}/resubmit`, {
    preserveScroll: true,
    onSuccess: () => {
      closeResubmitDialog()
    }
  })
}

const deleteBanner = (bannerId) => {
  if (confirm('Are you sure you want to delete this banner? If payment was made, it will be refunded to your wallet.')) {
    router.delete(`/vendor/banner-promotions/${bannerId}`, { preserveScroll: true })
  }
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 space-y-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Banner Promotions</h1>
        <p class="text-gray-600 dark:text-gray-400">
          Promote your products on the Homepage2 hero area. Choose a slot, duration, and upload your banners.
        </p>
      </div>

      <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ error }}
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Hero Page Banner Placement Preview</CardTitle>
          <CardDescription>See exactly where your banner will appear on the homepage. Click on a slot to learn more.</CardDescription>
        </CardHeader>
        <CardContent>
          <!-- Desktop Preview -->
          <div class="mb-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Desktop View</h3>
            <div class="border-2 border-gray-300 rounded-lg p-4 bg-gray-50">
              <div class="grid grid-cols-3 gap-4">
                <!-- Main Slider (Left) -->
                <div class="col-span-2">
                  <div class="bg-white rounded-lg border-2 border-orange-300 p-2">
                    <div class="text-xs font-semibold text-orange-600 mb-2">Main Hero Slider</div>
                    <div class="bg-gradient-to-br from-orange-100 to-red-100 rounded h-64 flex items-center justify-center relative overflow-hidden">
                      <div v-if="activeBannersForSlot('HERO_MAIN_SLIDER').length > 0" class="absolute inset-0">
                        <img
                          :src="`/storage/${activeBannersForSlot('HERO_MAIN_SLIDER')[0].desktop_image}`"
                          class="w-full h-full object-cover"
                          alt="Active banner"
                        />
                      </div>
                      <div v-else class="text-xs text-gray-400 text-center p-4">
                        <div class="font-semibold mb-1">800-1200 × 350-550px</div>
                        <div>Available</div>
                      </div>
                    </div>
                    <div class="text-xs text-gray-600 mt-2">
                      {{ activeBannersForSlot('HERO_MAIN_SLIDER').length }} active banner(s)
                    </div>
                  </div>
                </div>
                
                <!-- Side Banners (Right) -->
                <div class="col-span-1 space-y-4">
                  <!-- Top Right -->
                  <div class="bg-white rounded-lg border-2 border-blue-300 p-2">
                    <div class="text-xs font-semibold text-blue-600 mb-2">Top Right</div>
                    <div class="bg-gradient-to-br from-blue-100 to-purple-100 rounded h-28 flex items-center justify-center relative overflow-hidden">
                      <div v-if="activeBannersForSlot('HERO_SIDE_TOP').length > 0" class="absolute inset-0">
                        <img
                          :src="`/storage/${activeBannersForSlot('HERO_SIDE_TOP')[0].desktop_image}`"
                          class="w-full h-full object-cover"
                          alt="Active banner"
                        />
                      </div>
                      <div v-else class="text-xs text-gray-400 text-center p-2">
                        <div class="font-semibold mb-1">300-500 × 200-280px</div>
                        <div>Available</div>
                      </div>
                    </div>
                    <div class="text-xs text-gray-600 mt-1">
                      {{ activeBannersForSlot('HERO_SIDE_TOP').length }} active
                    </div>
                  </div>
                  
                  <!-- Bottom Right -->
                  <div class="bg-white rounded-lg border-2 border-green-300 p-2">
                    <div class="text-xs font-semibold text-green-600 mb-2">Bottom Right</div>
                    <div class="bg-gradient-to-br from-green-100 to-teal-100 rounded h-28 flex items-center justify-center relative overflow-hidden">
                      <div v-if="activeBannersForSlot('HERO_SIDE_BOTTOM').length > 0" class="absolute inset-0">
                        <img
                          :src="`/storage/${activeBannersForSlot('HERO_SIDE_BOTTOM')[0].desktop_image}`"
                          class="w-full h-full object-cover"
                          alt="Active banner"
                        />
                      </div>
                      <div v-else class="text-xs text-gray-400 text-center p-2">
                        <div class="font-semibold mb-1">300-500 × 200-280px</div>
                        <div>Available</div>
                      </div>
                    </div>
                    <div class="text-xs text-gray-600 mt-1">
                      {{ activeBannersForSlot('HERO_SIDE_BOTTOM').length }} active
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Mobile Preview (only for main slider) -->
          <div class="mb-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Mobile View - Main Slider Only</h3>
            <div class="border-2 border-gray-300 rounded-lg p-4 bg-gray-50 max-w-xs mx-auto">
              <div class="bg-white rounded-lg border-2 border-orange-300 p-2">
                <div class="text-xs font-semibold text-orange-600 mb-2">Main Hero Slider (Mobile)</div>
                <div class="bg-gradient-to-br from-orange-100 to-red-100 rounded h-48 flex items-center justify-center relative overflow-hidden">
                  <div v-if="activeBannersForSlot('HERO_MAIN_SLIDER').length > 0 && activeBannersForSlot('HERO_MAIN_SLIDER')[0].mobile_image" class="absolute inset-0">
                    <img
                      :src="`/storage/${activeBannersForSlot('HERO_MAIN_SLIDER')[0].mobile_image}`"
                      class="w-full h-full object-cover"
                      alt="Active banner mobile"
                    />
                  </div>
                  <div v-else class="text-xs text-gray-400 text-center p-4">
                    <div class="font-semibold mb-1">360-540 × 240-360px</div>
                    <div>Mobile version required</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Slot Details -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
            <div v-for="slot in slots" :key="slot.id" class="border rounded-lg p-4 space-y-2">
              <div class="font-semibold text-sm">{{ slot.name }}</div>
              <div class="text-xs text-gray-600">{{ slot.description }}</div>
              <div class="text-xs font-semibold text-orange-600 mt-2">
                Desktop: {{ slot.desktop_width_min }}-{{ slot.desktop_width_max }} × {{ slot.desktop_height_min }}-{{ slot.desktop_height_max }}px
              </div>
              <div v-if="slot.mobile_width_min" class="text-xs font-semibold text-blue-600">
                Mobile: {{ slot.mobile_width_min }}-{{ slot.mobile_width_max }} × {{ slot.mobile_height_min }}-{{ slot.mobile_height_max }}px
              </div>
              <div v-if="slot.code === 'HERO_MAIN_SLIDER'" class="text-xs text-red-600 font-semibold mt-1">
                ⚠️ Mobile version required
              </div>
              <div class="text-xs text-gray-500 mt-2">
                Pricing: ₦{{ slot.pricings && slot.pricings.length > 0 ? Number(slot.pricings[0].price || 0).toFixed(2) : '0.00' }} - ₦{{ slot.pricings && slot.pricings.length > 0 ? Number(slot.pricings[slot.pricings.length - 1].price || 0).toFixed(2) : '0.00' }}
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Create Banner Promotion</CardTitle>
          <CardDescription>Select a slot and duration, upload your banners, and submit for approval.</CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
          <form @submit.prevent="submitForm" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Banner Slot</Label>
                <select v-model="form.banner_slot_id" class="w-full border rounded-md px-3 py-2 text-sm">
                  <option value="">Select slot</option>
                  <option v-for="slot in slots" :key="slot.id" :value="slot.id">
                    {{ slot.name }}
                  </option>
                </select>
                <p v-if="form.errors.banner_slot_id" class="text-sm text-red-500 mt-1">{{ form.errors.banner_slot_id }}</p>
              </div>
              <div>
                <Label>Duration & Pricing</Label>
                <select v-model="form.pricing_id" class="w-full border rounded-md px-3 py-2 text-sm">
                  <option value="">Select duration</option>
                  <option v-for="pricing in (selectedSlot?.pricings || [])" :key="pricing.id" :value="pricing.id">
                    {{ pricing.duration_days }} days - ₦{{ Number(pricing.price || 0).toFixed(2) }}
                  </option>
                </select>
                <p v-if="form.errors.pricing_id" class="text-sm text-red-500 mt-1">{{ form.errors.pricing_id }}</p>
              </div>
              <div>
                <Label>Product (optional)</Label>
                <select v-model="form.product_id" class="w-full border rounded-md px-3 py-2 text-sm">
                  <option value="">No product linked</option>
                  <option v-for="product in products" :key="product.id" :value="product.id">
                    {{ product.name }}
                  </option>
                </select>
              </div>
              <div>
                <Label>Button Link</Label>
                <Input v-model="form.button_link" type="url" placeholder="https://..." />
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Title</Label>
                <Input v-model="form.title" type="text" placeholder="Banner title" />
              </div>
              <div>
                <Label>Subtitle</Label>
                <Input v-model="form.subtitle" type="text" placeholder="Banner subtitle" />
              </div>
              <div>
                <Label>Discount Text</Label>
                <Input v-model="form.discount" type="text" placeholder="e.g., Up to 30% OFF" />
              </div>
              <div>
                <Label>Brand</Label>
                <Input v-model="form.brand" type="text" placeholder="Brand name" />
              </div>
              <div>
                <Label>Button Text</Label>
                <Input v-model="form.button_text" type="text" placeholder="Shop Now" />
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Desktop Banner Image</Label>
                <Input type="file" accept="image/*" @change="handleDesktopImage" />
                <p v-if="selectedSlot" class="text-xs text-gray-500 mt-1">
                  Desktop size: {{ selectedSlot.desktop_width_min }}-{{ selectedSlot.desktop_width_max }} × {{ selectedSlot.desktop_height_min }}-{{ selectedSlot.desktop_height_max }}px
                </p>
                <p v-if="form.errors.desktop_image" class="text-sm text-red-500 mt-1">{{ form.errors.desktop_image }}</p>
              </div>
              <div>
                <Label>
                  Mobile Banner Image
                  <span v-if="selectedSlot?.code === 'HERO_MAIN_SLIDER'" class="text-red-500">*</span>
                </Label>
                <Input 
                  type="file" 
                  accept="image/*" 
                  @change="handleMobileImage"
                  :required="selectedSlot?.code === 'HERO_MAIN_SLIDER'"
                />
                <p v-if="selectedSlot?.mobile_width_min" class="text-xs text-gray-500 mt-1">
                  Mobile size: {{ selectedSlot.mobile_width_min }}-{{ selectedSlot.mobile_width_max }} × {{ selectedSlot.mobile_height_min }}-{{ selectedSlot.mobile_height_max }}px
                </p>
                <p v-else-if="selectedSlot && selectedSlot.code !== 'HERO_MAIN_SLIDER'" class="text-xs text-gray-500 mt-1">
                  Optional - Only main slider requires mobile version
                </p>
                <p v-if="selectedSlot?.code === 'HERO_MAIN_SLIDER'" class="text-xs text-red-600 font-semibold mt-1">
                  ⚠️ Required: Mobile image is mandatory for the main hero slider banner
                </p>
                <p v-if="form.errors.mobile_image" class="text-sm text-red-500 mt-1">{{ form.errors.mobile_image }}</p>
              </div>
            </div>

            <!-- Payment Method Selection -->
            <div class="border-t pt-4">
              <Label>Payment Method <span class="text-red-500">*</span></Label>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-2">
                <label class="flex items-center space-x-3 p-4 border rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
                       :class="{ 'border-blue-500 bg-blue-50': form.payment_method === 'wallet', 'border-gray-200': form.payment_method !== 'wallet' }">
                  <input type="radio" v-model="form.payment_method" value="wallet" class="w-4 h-4 text-blue-600" />
                  <div>
                    <div class="font-semibold text-sm">Wallet</div>
                    <div class="text-xs text-gray-500">Pay from your wallet balance</div>
                    <div class="text-xs font-semibold text-green-600 mt-1">Balance: ₦{{ Number(wallet_balance || 0).toFixed(2) }}</div>
                  </div>
                </label>
                <label class="flex items-center space-x-3 p-4 border rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
                       :class="{ 'border-blue-500 bg-blue-50': form.payment_method === 'flutterwave', 'border-gray-200': form.payment_method !== 'flutterwave' }">
                  <input type="radio" v-model="form.payment_method" value="flutterwave" class="w-4 h-4 text-blue-600" />
                  <div>
                    <div class="font-semibold text-sm">Flutterwave</div>
                    <div class="text-xs text-gray-500">Pay with Card, Bank Transfer, or USSD</div>
                  </div>
                </label>
                <label class="flex items-center space-x-3 p-4 border rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
                       :class="{ 'border-blue-500 bg-blue-50': form.payment_method === 'stripe', 'border-gray-200': form.payment_method !== 'stripe' }">
                  <input type="radio" v-model="form.payment_method" value="stripe" class="w-4 h-4 text-blue-600" />
                  <div>
                    <div class="font-semibold text-sm">Stripe</div>
                    <div class="text-xs text-gray-500">Pay with Credit/Debit Card</div>
                  </div>
                </label>
              </div>
              <p v-if="form.errors.payment_method" class="text-sm text-red-500 mt-1">{{ form.errors.payment_method }}</p>
              <p class="text-xs text-gray-500 mt-2">
                ⚠️ Payment is required before banner submission. If using wallet, amount will be deducted from your balance. Otherwise, you will be redirected to complete payment.
              </p>
            </div>

            <div class="flex items-center gap-3 border-t pt-4">
              <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Processing...' : 'Proceed to Payment' }}
              </Button>
              <div v-if="selectedPricing" class="text-sm text-gray-600 font-semibold">
                Total: ₦{{ Number(selectedPricing.price || 0).toFixed(2) }} for {{ selectedPricing.duration_days }} days
              </div>
            </div>
          </form>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Your Banner Submissions</CardTitle>
          <CardDescription>Track approvals and active dates.</CardDescription>
        </CardHeader>
        <CardContent>
          <div v-if="banners.data.length === 0" class="text-sm text-gray-500">No submissions yet.</div>
          <div v-else class="space-y-3">
            <div v-for="banner in banners.data" :key="banner.id" class="border rounded-lg p-3 flex flex-col md:flex-row gap-4">
              <img v-if="banner.desktop_image" :src="`/storage/${banner.desktop_image}`" class="w-full md:w-48 h-28 object-cover rounded" alt="Banner" />
              <div class="flex-1 space-y-1">
                <div class="font-semibold">{{ banner.banner_slot?.name }}</div>
                <div class="text-sm text-gray-600">
                  Status: 
                  <span :class="{
                    'text-green-600 font-semibold': banner.status === 'approved',
                    'text-red-600 font-semibold': banner.status === 'rejected',
                    'text-yellow-600 font-semibold': banner.status === 'pending'
                  }">
                    {{ banner.status }}
                  </span>
                  • Payment: 
                  <span :class="{
                    'text-green-600': banner.payment_status === 'paid',
                    'text-red-600': banner.payment_status === 'refunded',
                    'text-yellow-600': banner.payment_status === 'pending'
                  }">
                    {{ banner.payment_status }}
                  </span>
                </div>
                <div class="text-sm text-gray-500">Duration: {{ banner.duration_days }} days • ₦{{ Number(banner.price || 0).toFixed(2) }}</div>
                <div class="text-xs text-gray-400">Starts: {{ banner.starts_at || 'N/A' }} • Ends: {{ banner.ends_at || 'N/A' }}</div>
                <div v-if="banner.admin_note" class="text-xs text-gray-600 mt-1 p-2 bg-gray-50 rounded">
                  <strong>Admin Note:</strong> {{ banner.admin_note }}
                </div>
              </div>
              <div class="flex items-center gap-2 flex-wrap">
                <Button
                  v-if="banner.status === 'rejected'"
                  variant="outline"
                  size="sm"
                  @click="showEditDialog(banner)"
                >
                  Edit
                </Button>
                <Button
                  v-if="banner.status === 'rejected'"
                  size="sm"
                  @click="showResubmitDialog(banner)"
                >
                  Resubmit
                </Button>
                <Button
                  variant="destructive"
                  size="sm"
                  @click="deleteBanner(banner.id)"
                >
                  Delete
                </Button>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

