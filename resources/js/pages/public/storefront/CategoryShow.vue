<script setup>
import { computed, ref } from 'vue'
import { Link, Head, router, usePage } from '@inertiajs/vue3'
import CategoryPageFeaturedHero from '@/components/storefront/category/CategoryPageFeaturedHero.vue'
import CategoryPageEcoFresh from '@/components/storefront/category/CategoryPageEcoFresh.vue'
import CategoryPageMotif from '@/components/storefront/category/CategoryPageMotif.vue'

const page = usePage()

const props = defineProps({
  vendor: { type: Object, required: true },
  category: { type: Object, required: true },
  products: { type: Object, required: true },
  all_products: { type: Array, default: () => [] },
  sections: { type: Object, default: () => ({}) },
  storefront_categories: { type: Array, default: () => [] },
  sidebar_categories: { type: Array, default: () => [] },
  category_custom: { type: Boolean, default: false },
  cartCount: { type: Number, default: 0 },
})

const accentColor = computed(() =>
  props.vendor?.theme_settings?.colors?.accent
  || props.vendor?.theme_settings?.colors?.primary
  || props.vendor?.accent_color
  || '#F68B1E'
)

const themeBackground = computed(() => {
  const colors = props.vendor?.theme_settings?.colors
  return colors?.background || '#FFFFFF'
})

const cartUrl = computed(() => {
  const auth = page?.props?.auth
  const admin = page?.props?.admin
  if (admin?.user || auth?.buyer || auth?.vendor) return '/buyer/cart'
  return '/guest/cart'
})

const cartCountLocal = ref(Math.max(0, props.cartCount))

const formatCurrency = (amount) =>
  new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(amount || 0)

const getProductImage = (p) => {
  if (p?.images && Array.isArray(p.images) && p.images.length) {
    const first = p.images[0]
    if (typeof first === 'string')
      return first.startsWith('http') || first.startsWith('/') ? first : `/storage/${first}`
  }
  return 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop'
}

const getStockStatus = (p) => {
  const q = p?.stock_quantity ?? 0
  return q > 0 ? 'in_stock' : 'out_of_stock'
}

const openQuickView = (product) => {
  selectedProduct.value = product
  showQuickView.value = true
  document.body.style.overflow = 'hidden'
}

const closeQuickView = () => {
  showQuickView.value = false
  document.body.style.overflow = 'auto'
  setTimeout(() => { selectedProduct.value = null }, 300)
}

const addToCart = (product) => {
  isAddingToCart.value = true
  cartMessage.value = ''
  router.post(cartUrl.value, { product_id: product.id, quantity: 1 }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (res) => {
      const n = res?.props?.cartCount
      if (typeof n === 'number') cartCountLocal.value = n
      cartMessage.value = `${product.name} added to cart!`
      setTimeout(() => { cartMessage.value = '' }, 3000)
    },
    onError: (e) => {
      cartMessage.value = e?.product?.[0] || 'Failed to add to cart'
    },
    onFinish: () => { isAddingToCart.value = false },
  })
}

const showQuickView = ref(false)
const selectedProduct = ref(null)
const isAddingToCart = ref(false)
const cartMessage = ref('')
</script>

<template>
  <Head :title="`${category.name} – ${vendor.store_name}`" />

  <div
    class="min-h-screen"
    :style="{ backgroundColor: themeBackground }"
  >
    <!-- Cart toast -->
    <div
      v-if="cartMessage"
      class="fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-2xl flex items-center gap-3 bg-green-500 text-white"
    >
      <span class="font-medium">{{ cartMessage }}</span>
    </div>

    <CategoryPageFeaturedHero
      v-if="vendor.store_design === 'featured_hero'"
      :vendor="vendor"
      :category="category"
      :products="products"
      :all-products="all_products"
      :sections="sections"
      :storefront-categories="storefront_categories"
      :sidebar-categories="sidebar_categories"
      :category-custom="category_custom"
      :cart-count="cartCountLocal"
      :cart-url="cartUrl"
      :accent-color="accentColor"
      @quick-view="openQuickView"
      @add-to-cart="addToCart"
    />

    <CategoryPageEcoFresh
      v-else-if="vendor.store_design === 'eco_fresh'"
      :vendor="vendor"
      :category="category"
      :products="products"
      :all-products="all_products"
      :sections="sections"
      :storefront-categories="storefront_categories"
      :sidebar-categories="sidebar_categories"
      :category-custom="category_custom"
      :cart-count="cartCountLocal"
      :cart-url="cartUrl"
      :accent-color="accentColor"
      @quick-view="openQuickView"
      @add-to-cart="addToCart"
    />

    <CategoryPageMotif
      v-else-if="vendor.store_design === 'motif'"
      :vendor="vendor"
      :category="category"
      :products="products"
      :all-products="all_products"
      :sections="sections"
      :storefront-categories="storefront_categories"
      :sidebar-categories="sidebar_categories"
      :category-custom="category_custom"
      :cart-count="cartCountLocal"
      :cart-url="cartUrl"
      :accent-color="accentColor"
      @quick-view="openQuickView"
      @add-to-cart="addToCart"
    />

    <CategoryPageEcoFresh
      v-else
      :vendor="vendor"
      :category="category"
      :products="products"
      :all-products="all_products"
      :sections="sections"
      :storefront-categories="storefront_categories"
      :sidebar-categories="sidebar_categories"
      :category-custom="category_custom"
      :cart-count="cartCountLocal"
      :cart-url="cartUrl"
      :accent-color="accentColor"
      @quick-view="openQuickView"
      @add-to-cart="addToCart"
    />

    <!-- Quick view modal (shared) -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-if="showQuickView && selectedProduct"
          class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
          @click.self="closeQuickView"
        >
          <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto"
            @click.stop
          >
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-8">
              <div class="aspect-square rounded-2xl overflow-hidden bg-gray-100 dark:bg-gray-700">
                <img
                  :src="getProductImage(selectedProduct)"
                  :alt="selectedProduct.name"
                  class="w-full h-full object-cover"
                />
              </div>
              <div class="flex flex-col">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">{{ selectedProduct.name }}</h2>
                <div class="flex items-baseline gap-3 mb-6">
                  <span class="text-2xl font-bold" :style="{ color: accentColor }">
                    {{ formatCurrency(selectedProduct.sale_price || selectedProduct.price) }}
                  </span>
                  <span
                    v-if="selectedProduct.sale_price"
                    class="text-lg text-gray-400 line-through"
                  >
                    {{ formatCurrency(selectedProduct.price) }}
                  </span>
                </div>
                <p class="text-gray-600 dark:text-gray-400 mb-6 line-clamp-4">
                  {{ selectedProduct.description || 'Quality product.' }}
                </p>
                <div class="flex gap-4 mt-auto">
                  <button
                    type="button"
                    @click="addToCart(selectedProduct); closeQuickView()"
                    :disabled="getStockStatus(selectedProduct) === 'out_of_stock' || isAddingToCart"
                    class="flex-1 px-6 py-3 rounded-xl font-semibold text-white transition-all disabled:opacity-50"
                    :style="{ background: accentColor }"
                  >
                    {{ isAddingToCart ? 'Adding...' : 'Add to Cart' }}
                  </button>
                  <Link
                    :href="`/products/${selectedProduct.slug}`"
                    class="px-6 py-3 rounded-xl border border-gray-300 dark:border-gray-600 font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                  >
                    View product
                  </Link>
                </div>
              </div>
            </div>
            <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end">
              <button
                type="button"
                @click="closeQuickView"
                class="px-4 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600"
              >
                Close
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
