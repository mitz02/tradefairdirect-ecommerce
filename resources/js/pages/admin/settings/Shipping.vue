<script setup>
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import Switch from '@/components/ui/switch.vue'
import { useForm, router, Link } from '@inertiajs/vue3'
import { ArrowLeft, Truck, MapPin, DollarSign, Package } from 'lucide-vue-next'
import { toast } from 'vue-sonner'

const props = defineProps({
  shipping: {
    type: Object,
    default: () => ({}),
  },
  stats: {
    type: Object,
    default: () => ({
      average_delivery_distance_km: 0,
      total_shipping_revenue: 0,
      orders_with_shipping: 0,
    }),
  },
})

const form = useForm({
  shop_name: props.shipping?.shop_name || 'iMart Shop',
  shop_address: props.shipping?.shop_address || 'Lagos, Nigeria',
  shop_latitude: props.shipping?.shop_latitude ?? 6.4666,
  shop_longitude: props.shipping?.shop_longitude ?? 3.2533,
  base_shipping_fee: props.shipping?.base_shipping_fee ?? 500,
  price_per_km: props.shipping?.price_per_km ?? 50,
  price_per_kg: props.shipping?.price_per_kg ?? 100,
  max_delivery_radius_km: props.shipping?.max_delivery_radius_km ?? 999999,
  free_delivery_radius_km: props.shipping?.free_delivery_radius_km ?? '',
  shipping_enabled: props.shipping?.shipping_enabled ?? true,
  estimated_delivery_days_min: props.shipping?.estimated_delivery_days_min ?? 1,
  estimated_delivery_days_max: props.shipping?.estimated_delivery_days_max ?? 5,
  tax_percentage: props.shipping?.tax_percentage ?? 7.5,
})

const formatMoney = (val) => {
  const n = Number(val)
  if (isNaN(n)) return '₦0.00'
  return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', minimumFractionDigits: 2 }).format(n)
}

const update = () => {
  const payload = { ...form.data() }
  if (payload.free_delivery_radius_km === '' || payload.free_delivery_radius_km == null) {
    payload.free_delivery_radius_km = null
  } else {
    payload.free_delivery_radius_km = Number(payload.free_delivery_radius_km)
  }
  payload.max_delivery_radius_km = 999999 // No limit - we deliver anywhere
  form.transform(() => payload).post('/admin/settings/shipping', {
    preserveScroll: true,
    onSuccess: () => toast.success('Shipping settings updated successfully.'),
    onError: (errors) => {
      const msg = Object.values(errors).flat().join(' ')
      toast.error(msg || 'Failed to update settings.')
    },
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 max-w-3xl mx-auto">
      <Button
        variant="ghost"
        class="mb-4 -ml-1 text-gray-600 dark:text-gray-400 hover:text-gray-900"
        as-child
      >
        <Link href="/admin/settings">
          <ArrowLeft class="h-4 w-4 mr-2 shrink-0" />
          Back to Settings
        </Link>
      </Button>

      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-1">Shipping Settings</h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">
          Configure delivery from your fixed shop location. Distance is calculated from coordinates (shop to customer address).
        </p>
      </div>

      <!-- Stats -->
      <Card class="mb-6">
        <CardHeader class="pb-2">
          <CardTitle class="text-base">Shipping Statistics</CardTitle>
        </CardHeader>
        <CardContent class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="p-4 rounded-lg bg-orange-50 dark:bg-orange-900/20 border border-orange-100 dark:border-orange-800">
            <div class="flex items-center gap-2 text-orange-600 dark:text-orange-400 mb-1">
              <Package class="h-4 w-4" />
              <span class="text-xs font-medium">Avg. Distance</span>
            </div>
            <div class="text-lg font-bold text-gray-900 dark:text-white">
              {{ (stats.average_delivery_distance_km || 0).toFixed(1) }} km
            </div>
          </div>
          <div class="p-4 rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-100 dark:border-green-800">
            <div class="flex items-center gap-2 text-green-600 dark:text-green-400 mb-1">
              <DollarSign class="h-4 w-4" />
              <span class="text-xs font-medium">Shipping Revenue</span>
            </div>
            <div class="text-lg font-bold text-gray-900 dark:text-white">
              {{ formatMoney(stats.total_shipping_revenue) }}
            </div>
          </div>
          <div class="p-4 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800">
            <div class="flex items-center gap-2 text-blue-600 dark:text-blue-400 mb-1">
              <Truck class="h-4 w-4" />
              <span class="text-xs font-medium">Paid Shipments</span>
            </div>
            <div class="text-lg font-bold text-gray-900 dark:text-white">{{ stats.orders_with_shipping || 0 }}</div>
          </div>
        </CardContent>
      </Card>

      <Card class="shadow-lg">
        <CardHeader>
          <CardTitle class="flex items-center gap-2">
            <MapPin class="h-5 w-5 text-orange-500" />
            Shop Location & Fees
          </CardTitle>
          <CardDescription>
            All orders are shipped from this fixed location. Buyers enter their address; distance and shipping fee are calculated on checkout.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="update" class="space-y-6">
            <!-- Shop Location -->
            <div class="space-y-4 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
              <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Shop Origin (Fixed)</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                  <Label for="shop_name">Shop Name</Label>
                  <Input id="shop_name" v-model="form.shop_name" required />
                </div>
                <div class="sm:col-span-2">
                  <Label for="shop_address">Shop Address</Label>
                  <Input id="shop_address" v-model="form.shop_address" required />
                </div>
                <div>
                  <Label for="shop_latitude">Latitude</Label>
                  <Input id="shop_latitude" v-model.number="form.shop_latitude" type="number" step="0.0001" required />
                </div>
                <div>
                  <Label for="shop_longitude">Longitude</Label>
                  <Input id="shop_longitude" v-model.number="form.shop_longitude" type="number" step="0.0001" required />
                </div>
              </div>
            </div>

            <!-- Fee Rules -->
            <div class="space-y-4 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
              <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Fee Calculation</h3>
              <p class="text-xs text-gray-500">Formula: shipping_fee = base_fee + (distance_km × price_per_km)</p>
              <p class="text-xs text-green-600 dark:text-green-400 font-medium">We deliver anywhere – no distance limit</p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <Label for="base_shipping_fee">Base Shipping Fee (₦)</Label>
                  <Input id="base_shipping_fee" v-model.number="form.base_shipping_fee" type="number" min="0" required />
                </div>
                <div>
                  <Label for="price_per_km">Price Per Kilometer (₦)</Label>
                  <Input id="price_per_km" v-model.number="form.price_per_km" type="number" min="0" required />
                </div>
                <div>
                  <Label for="price_per_kg">Price Per Kg (₦)</Label>
                  <Input id="price_per_kg" v-model.number="form.price_per_kg" type="number" min="0" placeholder="100" />
                </div>
                <input type="hidden" v-model="form.max_delivery_radius_km" />
                <div>
                  <Label for="free_delivery_radius_km">Free Delivery Radius (km) – Optional</Label>
                  <Input id="free_delivery_radius_km" v-model="form.free_delivery_radius_km" type="number" min="0" placeholder="Leave blank for no free delivery" />
                </div>
              </div>
            </div>

            <!-- Tax -->
            <div class="space-y-4 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
              <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Tax</h3>
              <p class="text-xs text-gray-500">Tax percentage applied at checkout (subtotal before shipping)</p>
              <div>
                <Label for="tax_percentage">Tax Percentage (%)</Label>
                <Input id="tax_percentage" v-model.number="form.tax_percentage" type="number" min="0" max="100" step="0.01" required />
              </div>
            </div>

            <!-- Estimated Delivery -->
            <div class="space-y-4 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
              <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Estimated Delivery Time</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <Label for="estimated_delivery_days_min">Min Days</Label>
                  <Input id="estimated_delivery_days_min" v-model.number="form.estimated_delivery_days_min" type="number" min="0" required />
                </div>
                <div>
                  <Label for="estimated_delivery_days_max">Max Days</Label>
                  <Input id="estimated_delivery_days_max" v-model.number="form.estimated_delivery_days_max" type="number" min="1" required />
                </div>
              </div>
            </div>

            <!-- Enable/Disable -->
            <div class="flex items-center justify-between p-4 rounded-lg border border-gray-200 dark:border-gray-700">
              <div>
                <Label for="shipping_enabled">Shipping Enabled</Label>
                <p class="text-xs text-gray-500">When disabled, checkout will show an error for shipping</p>
              </div>
              <Switch id="shipping_enabled" v-model="form.shipping_enabled" />
            </div>

            <Button type="submit" :disabled="form.processing" class="bg-orange-500 hover:bg-orange-600">
              Save Shipping Settings
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>
