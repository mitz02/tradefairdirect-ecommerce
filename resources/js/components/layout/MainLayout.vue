<script setup>
import MainHeader from './MainHeader.vue'
import MainFooter from './MainFooter.vue'

defineProps({
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  searchType: { type: String, default: 'products' },
  searchPlaceholder: { type: String, default: 'Search products, brands...' },
  searchRoute: { type: String, default: '/products' },
})
</script>

<template>
  <div class="min-h-screen imart-bg">
    <MainHeader
      :cart-count="cartCount"
      :favorite-count="favoriteCount"
      :compare-count="compareCount"
      :categories="categories"
      :jobs-preview="jobsPreview"
      :logistics-agents-preview="logisticsAgentsPreview"
      :search-type="searchType"
      :search-placeholder="searchPlaceholder"
      :search-route="searchRoute"
    />
    
    <main>
      <slot />
    </main>

    <MainFooter />
  </div>
</template>


