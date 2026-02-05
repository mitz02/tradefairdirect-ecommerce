<template>
  <div class="min-h-screen w-full bg-gradient-to-br from-gray-50 via-white to-gray-100">
    <div class="fixed top-4 right-4 z-50 space-y-2 max-w-md flex flex-col items-end gap-2">
      <Link
        v-if="redirectUrl"
        :href="redirectUrl"
        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50"
      >
        ← Back to Admin Banners
      </Link>
      <Transition
        enter-active-class="transition ease-out duration-300"
        enter-from-class="opacity-0 translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-if="$page.props.flash?.success"
          class="flex items-start gap-3 rounded-lg border border-green-200 bg-white px-4 py-3 text-green-800 shadow-lg"
        >
          <span class="mt-0.5 inline-flex h-2 w-2 rounded-full bg-green-500" />
          <p class="text-sm font-medium">{{ $page.props.flash.success }}</p>
        </div>
      </Transition>
      <Transition
        enter-active-class="transition ease-out duration-300"
        enter-from-class="opacity-0 translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-if="$page.props.flash?.error || $page.props.errors?.error"
          class="flex items-start gap-3 rounded-lg border border-red-200 bg-white px-4 py-3 text-red-800 shadow-lg"
        >
          <span class="mt-0.5 inline-flex h-2 w-2 rounded-full bg-red-500" />
          <p class="text-sm font-medium">
            {{ $page.props.flash.error || $page.props.errors.error }}
          </p>
        </div>
      </Transition>
    </div>

    <BannerCustomizer
      :products="products"
      :existing-config="existingConfig"
      :dimensions="dimensions"
      :save-url="saveUrl"
      :redirect-url="redirectUrl"
    />
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import BannerCustomizer from '@/components/vendor/BannerCustomizer.vue'

defineProps({
  products: { type: Array, default: () => [] },
  existingConfig: { type: Object, default: null },
  dimensions: {
    type: Object,
    default: () => ({
      desktop: { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 },
      mobile: { minWidth: 360, maxWidth: 540, minHeight: 240, maxHeight: 360 },
      bannerId: null,
      slotCode: null,
    }),
  },
  saveUrl: { type: String, default: '' },
  redirectUrl: { type: String, default: '' },
})
</script>
