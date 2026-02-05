<script setup>
import { ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"

const props = defineProps({
  slots: {
    type: Array,
    default: () => []
  },
  error: {
    type: String,
    default: ''
  },
  needsMigration: {
    type: Boolean,
    default: false
  }
})

const page = usePage()

const slotEdits = ref((props.slots || []).map(slot => ({
  ...slot,
  pricings: slot.pricings || []
})))

function ensurePricingForms(slots, existing = {}) {
  const arr = slots || []
  const acc = { ...existing }
  for (const slot of arr) {
    if (!acc[slot.id]) {
      acc[slot.id] = useForm({
        duration_days: 7,
        price: 0,
        is_active: true,
        display_order: 0,
      })
    }
  }
  return acc
}

const newPricingForms = ref(ensurePricingForms(props.slots, {}))

watch(() => props.slots, (slots) => {
  const arr = slots || []
  slotEdits.value = arr.map(slot => ({
    ...slot,
    pricings: slot.pricings || []
  }))
  newPricingForms.value = ensurePricingForms(arr, newPricingForms.value)
}, { deep: true })

const saveSlot = (slot) => {
  router.put(`/admin/banner-slots/${slot.id}`, {
    name: slot.name,
    description: slot.description ?? '',
    desktop_width_min: slot.desktop_width_min != null ? Number(slot.desktop_width_min) : null,
    desktop_width_max: slot.desktop_width_max != null ? Number(slot.desktop_width_max) : null,
    desktop_height_min: slot.desktop_height_min != null ? Number(slot.desktop_height_min) : null,
    desktop_height_max: slot.desktop_height_max != null ? Number(slot.desktop_height_max) : null,
    mobile_width_min: slot.mobile_width_min != null && slot.mobile_width_min !== '' ? Number(slot.mobile_width_min) : null,
    mobile_width_max: slot.mobile_width_max != null && slot.mobile_width_max !== '' ? Number(slot.mobile_width_max) : null,
    mobile_height_min: slot.mobile_height_min != null && slot.mobile_height_min !== '' ? Number(slot.mobile_height_min) : null,
    mobile_height_max: slot.mobile_height_max != null && slot.mobile_height_max !== '' ? Number(slot.mobile_height_max) : null,
    is_active: !!slot.is_active,
    display_order: slot.display_order != null ? Number(slot.display_order) : 0,
  }, { preserveScroll: true })
}

const addPricing = (slotId) => {
  const form = newPricingForms.value[slotId]
  if (!form) return
  form.duration_days = Number(form.duration_days) || 7
  form.price = Number(form.price) || 0
  form.is_active = !!form.is_active
  form.display_order = Number(form.display_order) ?? 0
  form.post(`/admin/banner-slots/${slotId}/pricing`, {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  })
}

const updatePricing = (pricing) => {
  router.put(`/admin/banner-slot-pricings/${pricing.id}`, {
    duration_days: Number(pricing.duration_days) || 1,
    price: Number(pricing.price) || 0,
    is_active: !!pricing.is_active,
    display_order: Number(pricing.display_order) || 0,
  }, { preserveScroll: true })
}

const removePricing = (pricingId) => {
  if (!confirm('Remove this pricing tier?')) return
  router.delete(`/admin/banner-slot-pricings/${pricingId}`, { preserveScroll: true })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 space-y-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Banner Slots & Pricing</h1>
        <p class="text-gray-600 dark:text-gray-400">Set pricing, durations, and dimensions for vendor banner placements.</p>
      </div>

      <div v-if="page.props.flash?.success" class="rounded-lg border border-green-200 bg-green-50 dark:bg-green-900/20 dark:border-green-800 p-4 text-green-800 dark:text-green-200">
        {{ page.props.flash.success }}
      </div>
      <div v-if="page.props.flash?.error || page.props.errors?.error" class="rounded-lg border border-red-200 bg-red-50 dark:bg-red-900/20 dark:border-red-800 p-4 text-red-800 dark:text-red-200">
        {{ page.props.flash?.error || page.props.errors?.error }}
      </div>

      <Card v-if="error || needsMigration" class="border-red-200 bg-red-50">
        <CardContent class="pt-6">
          <div class="flex items-start gap-4">
            <div class="flex-shrink-0">
              <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100">
                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
              </div>
            </div>
            <div class="flex-1">
              <h3 class="text-lg font-semibold text-red-900 mb-2">Database Migration Required</h3>
              <p class="text-red-700 mb-4">{{ error || 'The banner slots table is missing. Please run migrations to set up the banner promotion system.' }}</p>
              <div class="bg-white rounded-lg border border-red-200 p-4 mb-4">
                <p class="text-sm font-semibold text-gray-900 mb-2">To fix this, run the following command in your terminal:</p>
                <code class="block bg-gray-900 text-green-400 px-4 py-2 rounded font-mono text-sm">php artisan migrate</code>
              </div>
              <p class="text-sm text-red-600">After running migrations, refresh this page. The system will automatically create default banner slots with pricing tiers.</p>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card v-if="!error && !needsMigration && slotEdits.length === 0" class="border-blue-200 bg-blue-50">
        <CardContent class="pt-6">
          <div class="text-center py-8">
            <p class="text-blue-900 mb-2">No banner slots found.</p>
            <p class="text-sm text-blue-700">Please refresh the page to auto-seed default slots, or contact support if the issue persists.</p>
          </div>
        </CardContent>
      </Card>

      <div v-if="!error && !needsMigration" class="space-y-6">
        <Card v-for="slot in slotEdits" :key="slot.id">
          <CardHeader>
            <CardTitle class="flex items-center justify-between">
              <span>{{ slot.name }}</span>
              <span class="text-xs text-gray-500">{{ slot.code }}</span>
            </CardTitle>
            <CardDescription>
              <div>{{ slot.description || 'No description yet.' }}</div>
              <div class="mt-2 text-sm text-orange-600">
                Desktop: {{ slot.desktop_width_min }}-{{ slot.desktop_width_max }} × {{ slot.desktop_height_min }}-{{ slot.desktop_height_max }}px
                <span v-if="slot.mobile_width_min" class="ml-2">
                  Mobile: {{ slot.mobile_width_min }}-{{ slot.mobile_width_max }} × {{ slot.mobile_height_min }}-{{ slot.mobile_height_max }}px
                </span>
              </div>
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Name</Label>
                <Input v-model="slot.name" type="text" />
              </div>
              <div>
                <Label>Description</Label>
                <Input v-model="slot.description" type="text" />
              </div>
              <div>
                <Label>Desktop Width (min/max)</Label>
                <div class="grid grid-cols-2 gap-2">
                  <Input v-model="slot.desktop_width_min" type="number" />
                  <Input v-model="slot.desktop_width_max" type="number" />
                </div>
              </div>
              <div>
                <Label>Desktop Height (min/max)</Label>
                <div class="grid grid-cols-2 gap-2">
                  <Input v-model="slot.desktop_height_min" type="number" />
                  <Input v-model="slot.desktop_height_max" type="number" />
                </div>
              </div>
              <div>
                <Label>Mobile Width (min/max)</Label>
                <div class="grid grid-cols-2 gap-2">
                  <Input v-model="slot.mobile_width_min" type="number" />
                  <Input v-model="slot.mobile_width_max" type="number" />
                </div>
              </div>
              <div>
                <Label>Mobile Height (min/max)</Label>
                <div class="grid grid-cols-2 gap-2">
                  <Input v-model="slot.mobile_height_min" type="number" />
                  <Input v-model="slot.mobile_height_max" type="number" />
                </div>
              </div>
              <div>
                <Label>Display Order</Label>
                <Input v-model="slot.display_order" type="number" />
              </div>
              <div class="flex items-center gap-2 pt-6">
                <input :id="`slot-active-${slot.id}`" v-model="slot.is_active" type="checkbox" class="h-4 w-4 rounded border-gray-300" />
                <Label :for="`slot-active-${slot.id}`">Slot enabled (visible to vendors)</Label>
              </div>
              <p class="text-xs text-gray-500 -mt-2">When disabled, this slot is hidden from the vendor dashboard and cannot be used for new submissions.</p>
            </div>

            <Button @click="saveSlot(slot)">Save Slot</Button>

            <div class="border-t pt-4 space-y-3">
              <h3 class="text-lg font-semibold">Pricing Tiers</h3>
              <div v-if="slot.pricings.length === 0" class="text-sm text-gray-500">No pricing tiers yet.</div>
              <div v-for="pricing in slot.pricings" :key="pricing.id" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end border rounded-lg p-3">
                <div>
                  <Label>Duration (days)</Label>
                  <Input v-model="pricing.duration_days" type="number" />
                </div>
                <div>
                  <Label>Price</Label>
                  <Input v-model="pricing.price" type="number" step="0.01" />
                </div>
                <div>
                  <Label>Display Order</Label>
                  <Input v-model="pricing.display_order" type="number" />
                </div>
                <div class="flex items-center gap-2 pt-6">
                  <input :id="`pricing-active-${pricing.id}`" v-model="pricing.is_active" type="checkbox" class="h-4 w-4" />
                  <Label :for="`pricing-active-${pricing.id}`">Active</Label>
                </div>
                <div class="flex items-center gap-2">
                  <Button variant="outline" @click="updatePricing(pricing)">Update</Button>
                  <Button variant="destructive" @click="removePricing(pricing.id)">Delete</Button>
                </div>
              </div>
            </div>

            <div class="border-t pt-4 space-y-3">
              <h3 class="text-lg font-semibold">Add Pricing</h3>
              <div v-if="newPricingForms[slot.id]?.errors && Object.keys(newPricingForms[slot.id].errors).length" class="rounded-lg border border-red-200 bg-red-50 dark:bg-red-900/20 p-3 text-sm text-red-700 dark:text-red-300">
                <div v-for="(err, field) in newPricingForms[slot.id].errors" :key="field">
                  {{ Array.isArray(err) ? err.join(', ') : err }}
                </div>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                <div>
                  <Label>Duration (days)</Label>
                  <Input v-model="newPricingForms[slot.id].duration_days" type="number" min="1" />
                </div>
                <div>
                  <Label>Price</Label>
                  <Input v-model="newPricingForms[slot.id].price" type="number" step="0.01" min="0" />
                </div>
                <div>
                  <Label>Display Order</Label>
                  <Input v-model="newPricingForms[slot.id].display_order" type="number" min="0" />
                </div>
                <div class="flex items-center gap-2 pt-6">
                  <input :id="`pricing-active-new-${slot.id}`" v-model="newPricingForms[slot.id].is_active" type="checkbox" class="h-4 w-4" />
                  <Label :for="`pricing-active-new-${slot.id}`">Active</Label>
                </div>
                <div>
                  <Button @click="addPricing(slot.id)" :disabled="newPricingForms[slot.id]?.processing">
                    {{ newPricingForms[slot.id]?.processing ? 'Adding…' : 'Add Pricing' }}
                  </Button>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

