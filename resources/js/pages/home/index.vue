<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import { Toaster } from 'vue-sonner'
import ProductCard from '@/components/products/ProductCard.vue'
import FeaturedProductCard from '@/components/products/FeaturedProductCard.vue'
import TopProductCard from '@/components/products/TopProductCard.vue'
import NewProductCard from '@/components/products/NewProductCard.vue'
import PublicHeader from '@/components/layout/PublicHeader.vue'

const page = usePage()

const props = defineProps({
  featuredProducts: {
    type: Array,
    default: () => []
  },
  topProducts: {
    type: Array,
    default: () => []
  },
  latestProducts: {
    type: Array,
    default: () => []
  },
  categories: {
    type: Array,
    default: () => []
  },
  banners: {
    type: Array,
    default: () => []
  },
  cartCount: {
    type: Number,
    default: 0
  },
  favoriteCount: {
    type: Number,
    default: 0
  },
  favoriteIds: {
    type: Array,
    default: () => []
  },
  compareIds: {
    type: Array,
    default: () => []
  },
  jobs: {
    type: Array,
    default: () => []
  },
  flashSales: {
    type: Array,
    default: () => []
  }
})

const cartCount = ref(props.cartCount)
const wishlistCount = ref(props.favoriteCount)
const favoriteIdsList = ref([...props.favoriteIds])
const compareIdsList = ref([...props.compareIds])
const selectedBrand = ref('All Brands')
const showBrandDropdown = ref(false)
const currentSlide = ref(0)
const showMobileNav = ref(true)

// Newsletter form
const newsletterEmail = ref('')
const newsletterName = ref('')
const newsletterSubmitting = ref(false)
const newsletterSuccess = ref(false)
const newsletterError = ref('')
const newsletterMessage = ref('')

const subscribeNewsletter = async () => {
  const email = (newsletterEmail.value || '').trim()
  if (!email) {
    newsletterError.value = 'Please enter your email address'
    return
  }

  newsletterSubmitting.value = true
  newsletterError.value = ''
  newsletterSuccess.value = false
  newsletterMessage.value = ''

  try {
    await router.post('/newsletter/subscribe', {
      email,
      name: (newsletterName.value || '').trim() || undefined,
    }, {
      preserveScroll: true,
      onSuccess: () => {
        const flash = page.props.flash || {}
        newsletterMessage.value = flash.success || flash.info || 'Thank you for subscribing! Check your email for updates.'
        newsletterSuccess.value = true
        newsletterEmail.value = ''
        newsletterName.value = ''
        setTimeout(() => {
          newsletterSuccess.value = false
          newsletterMessage.value = ''
        }, 5000)
      },
      onError: (errors) => {
        newsletterError.value = errors?.email?.[0] || 'Something went wrong. Please try again.'
      },
      onFinish: () => {
        newsletterSubmitting.value = false
      }
    })
  } catch (error) {
    newsletterError.value = 'Something went wrong. Please try again.'
    newsletterSubmitting.value = false
  }
}

// Watch for prop changes and update local state

watch(() => props.cartCount, (newVal) => {
  cartCount.value = newVal
})
watch(() => props.favoriteCount, (newVal) => {
  wishlistCount.value = newVal
})
watch(() => props.favoriteIds, (newVal) => {
  favoriteIdsList.value = [...newVal]
}, { deep: true })
watch(() => props.compareIds, (newVal) => {
  compareIdsList.value = [...newVal]
}, { deep: true })

// Handle favorite toggle
const handleFavoriteToggle = (data) => {
  const { productId, isFavorite, favoriteIds, favoriteCount } = data
  
  // Update from server response if available
  if (favoriteIds && Array.isArray(favoriteIds)) {
    favoriteIdsList.value = [...favoriteIds]
  } else {
    // Fallback to local update
    if (isFavorite) {
      if (!favoriteIdsList.value.includes(productId)) {
        favoriteIdsList.value.push(productId)
      }
    } else {
      favoriteIdsList.value = favoriteIdsList.value.filter(id => id !== productId)
    }
  }
  
  // Update count from server if available
  if (favoriteCount !== undefined) {
    wishlistCount.value = favoriteCount
  } else {
    // Fallback to local update
    if (isFavorite) {
      wishlistCount.value++
    } else {
      wishlistCount.value = Math.max(0, wishlistCount.value - 1)
    }
  }
}

// Handle compare toggle
const handleCompareToggle = (data) => {
  const { productId, inCompare, compareIds } = data
  
  // Update from server response if available
  if (compareIds && Array.isArray(compareIds)) {
    compareIdsList.value = [...compareIds]
  } else {
    // Fallback to local update
    if (inCompare) {
      if (!compareIdsList.value.includes(productId)) {
        compareIdsList.value.push(productId)
      }
    } else {
      compareIdsList.value = compareIdsList.value.filter(id => id !== productId)
    }
  }
}

// Listen for Inertia page updates to refresh cart count
router.on('success', () => {
  if (page.props.cartCount !== undefined) {
    cartCount.value = page.props.cartCount
  }
  if (page.props.favoriteIds) {
    favoriteIdsList.value = [...page.props.favoriteIds]
  }
  if (page.props.compareIds) {
    compareIdsList.value = [...page.props.compareIds]
  }
})

// Use banners from props, fallback to empty array
const banners = computed(() => props.banners && props.banners.length > 0 ? props.banners : [])

// Convert categories from props to categoryData format
const categoryData = computed(() => {
  const data = {}
  props.categories.forEach((category, index) => {
    const key = category.slug || `category-${index}`
    data[key] = {
      id: category.id,
      title: category.name,
      items: category.subcategories ? category.subcategories.map(sub => sub.name) : [],
      image: category.image || '/placeholder-category.jpg',
      slug: category.slug
    }
  })
  return data
})

const selectedCategory = ref(null)
const showCategoryModal = ref(false)
const showAllCategoriesModal = ref(false)
const hoveredCategory = ref(null)
const hoveredCategorySubcategories = ref(null)
const hoveredCategoryIndex = ref(null)

const openCategoryModal = (category) => {
  selectedCategory.value = categoryData.value[category]
  showCategoryModal.value = true
}

const handleCategoryHover = (categoryKey, index) => {
  hoveredCategory.value = categoryKey
  hoveredCategorySubcategories.value = categoryData.value[categoryKey]
  hoveredCategoryIndex.value = index
}

const handleCategoryLeave = () => {
  hoveredCategory.value = null
  hoveredCategorySubcategories.value = null
  hoveredCategoryIndex.value = null
}

const nextSlide = () => {
  if (banners.value.length > 0) {
    currentSlide.value = (currentSlide.value + 1) % banners.value.length
  }
}

const prevSlide = () => {
  if (banners.value.length > 0) {
    currentSlide.value = (currentSlide.value - 1 + banners.value.length) % banners.value.length
  }
}

onMounted(() => {
  // Auto-advance carousel if banners exist
  if (banners.value.length > 1) {
    setInterval(() => {
      nextSlide()
    }, 5000)
  }

  // Hide mobile nav on scroll
  let lastScrollTop = 0
  let scrollTimeout
  window.addEventListener('scroll', () => {
    showMobileNav.value = true
    if (scrollTimeout) clearTimeout(scrollTimeout)
    scrollTimeout = setTimeout(() => {
      showMobileNav.value = false
    }, 3000)
  })
})
</script>

<template>
  <div class="min-h-screen bg-gray-50 pb-20 md:pb-0">
    <Head title="Jumia | Online Shopping in Nigeria" />
    <Toaster position="top-right" richColors />

    <!-- Header -->
    <PublicHeader
      :cart-count="cartCount"
      :favorite-count="wishlistCount"
      :favorite-ids="favoriteIdsList"
      :compare-ids="compareIdsList"
    />

    <!-- Hero Section -->
    <section class="bg-green-50 py-8">
      <div class="container mx-auto px-4 max-w-[1400px]">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <!-- Categories Sidebar -->
          <div class="hidden md:block md:col-span-2 relative">
            <div class="bg-white rounded-lg shadow-sm overflow-hidden h-96 flex flex-col relative">
              <button
                @click="showAllCategoriesModal = true"
                class="bg-orange-500 text-white px-4 py-3 font-semibold hover:bg-orange-600 transition-colors w-full text-left flex items-center justify-between"
              >
                <span>
                  <i class="bi bi-list mr-2"></i> All Categories
                </span>
                <i class="bi bi-chevron-down"></i>
              </button>
              <div class="flex-1 overflow-y-auto sidebar-scroll relative">
                <button
                  v-for="(cat, key, index) in categoryData"
                  :key="key"
                  @click="openCategoryModal(key)"
                  @mouseenter="handleCategoryHover(key, index)"
                  @mouseleave="handleCategoryLeave"
                  class="w-full px-4 py-3 flex justify-between items-center hover:bg-gray-50 hover:text-orange-500 transition-colors border-b border-gray-100 last:border-b-0 relative"
                  :class="{ 'bg-orange-50': hoveredCategory === key }"
                >
                  <span>{{ cat.title }}</span>
                  <div class="flex items-center gap-2">
                    <span v-if="cat.items && cat.items.length > 0" class="text-xs text-gray-400">
                      ({{ cat.items.length }})
                    </span>
                    <i class="bi bi-chevron-right text-gray-400"></i>
                  </div>
                </button>
              </div>
              
              <!-- Subcategories Dropdown -->
              <div
                v-if="hoveredCategorySubcategories && hoveredCategorySubcategories.items && hoveredCategorySubcategories.items.length > 0"
                class="absolute left-full top-0 ml-2 bg-white rounded-lg shadow-xl border border-gray-200 z-50 min-w-[280px] max-h-96 overflow-y-auto"
                :style="{
                  top: hoveredCategoryIndex !== null ? `${hoveredCategoryIndex * 48}px` : '0px',
                  boxShadow: '0 10px 25px rgba(0,0,0,0.1)'
                }"
                @mouseenter="handleCategoryHover(hoveredCategory, hoveredCategoryIndex)"
                @mouseleave="handleCategoryLeave"
              >
                <div class="p-4 border-b bg-orange-50">
                  <h4 class="font-semibold text-gray-900 flex items-center gap-2">
                    <i class="bi bi-grid-3x3-gap text-orange-500"></i>
                    {{ hoveredCategorySubcategories.title }}
                  </h4>
                  <p class="text-xs text-gray-600 mt-1">{{ hoveredCategorySubcategories.items.length }} subcategories</p>
                </div>
                <div class="p-2">
                  <Link
                    v-for="(subcat, idx) in hoveredCategorySubcategories.items"
                    :key="idx"
                    :href="`/?category=${hoveredCategorySubcategories.slug || hoveredCategory}`"
                    class="block px-4 py-2.5 hover:bg-orange-50 hover:text-orange-600 rounded transition-colors text-sm border-b border-gray-100 last:border-b-0"
                  >
                    <i class="bi bi-chevron-right text-xs mr-2 text-gray-400"></i>
                    {{ subcat }}
                  </Link>
                </div>
              </div>
            </div>
          </div>

          <!-- Banner Area -->
          <div class="md:col-span-7">
            <div v-if="banners.length > 0" class="relative h-64 md:h-96 rounded-lg overflow-hidden">
              <div
                v-for="(banner, index) in banners"
                :key="banner.id || index"
                v-show="currentSlide === index"
                class="absolute inset-0 transition-opacity duration-500"
                :class="{ 'opacity-100': currentSlide === index, 'opacity-0': currentSlide !== index }"
              >
                <img :src="banner.image" :alt="banner.title || 'Banner'" class="w-full h-full object-cover" />
                <div v-if="banner.title || banner.description" class="absolute inset-0 bg-black bg-opacity-40 flex flex-col justify-center items-center text-white p-8">
                  <h3 v-if="banner.title" class="text-3xl font-bold mb-2">{{ banner.title }}</h3>
                  <p v-if="banner.description" class="text-lg">{{ banner.description }}</p>
                </div>
              </div>
              <button
                @click="prevSlide"
                class="absolute left-4 top-1/2 -translate-y-1/2 bg-white bg-opacity-80 hover:bg-opacity-100 p-2 rounded-full"
              >
                <i class="bi bi-chevron-left text-xl"></i>
              </button>
              <button
                @click="nextSlide"
                class="absolute right-4 top-1/2 -translate-y-1/2 bg-white bg-opacity-80 hover:bg-opacity-100 p-2 rounded-full"
              >
                <i class="bi bi-chevron-right text-xl"></i>
              </button>
              <div v-if="banners.length > 1" class="absolute bottom-4 left-1/2 -translate-x-1/2 flex gap-2">
                <button
                  v-for="(_, index) in banners"
                  :key="index"
                  @click="currentSlide = index"
                  class="w-2 h-2 rounded-full"
                  :class="currentSlide === index ? 'bg-white' : 'bg-white bg-opacity-50'"
                ></button>
              </div>
            </div>
            <div v-else class="relative h-64 md:h-96 rounded-lg overflow-hidden bg-gray-200 flex items-center justify-center">
              <p class="text-gray-500">No banners available</p>
            </div>
          </div>

          <!-- Side Banners -->
          <div class="md:col-span-3 space-y-2">
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg p-6 text-white h-48 flex flex-col justify-center">
              <h5 class="text-2xl font-bold mb-2">Enjoy 50% Off</h5>
              <p class="text-gray-100 mb-3">On your first 3 orders</p>
              <Link href="#" class="bg-gray-900 text-white px-4 py-2 rounded text-sm w-fit hover:bg-gray-800">
                Shop Now
              </Link>
            </div>
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg p-6 text-white h-48 flex flex-col justify-center">
              <h5 class="text-xl font-bold mb-2">Free Delivery</h5>
              <p class="text-gray-100 mb-3">Lagos & Abuja only on orders above ₦1,999</p>
              <Link href="#" class="bg-white text-orange-500 px-4 py-2 rounded text-sm font-bold w-fit hover:bg-gray-100">
                Learn More
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Brands Section -->
    <section class="bg-white py-8 my-8 rounded-lg shadow-sm">
      <div class="container mx-auto px-4 max-w-[1400px]">
        <h3 class="text-2xl font-bold mb-6">Popular Brands</h3>
        <div class="grid grid-cols-3 md:grid-cols-6 gap-4">
          <div
            v-for="brand in ['Samsung', 'Apple', 'HP', 'Nokia', 'Xiaomi', 'Sony']"
            :key="brand"
            class="border border-gray-200 rounded-lg p-4 hover:border-orange-500 hover:shadow-md transition-all flex items-center justify-center"
          >
            <img
              :src="`https://upload.wikimedia.org/wikipedia/commons/2/24/Samsung_Logo.svg`"
              :alt="brand"
              class="max-h-12 max-w-full opacity-70 hover:opacity-100 transition-opacity grayscale hover:grayscale-0"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- Flash Sales Section -->
    <section v-if="flashSales && flashSales.length > 0" class="container mx-auto px-4 my-8 max-w-[1400px]">
      <div v-for="flashSale in flashSales" :key="flashSale.id" class="mb-12">
        <div class="bg-gradient-to-r from-orange-500 to-red-500 rounded-lg p-6 mb-6 text-white">
          <div>
            <h2 class="text-3xl font-bold mb-2">{{ flashSale.title }}</h2>
            <p v-if="flashSale.description" class="text-orange-100">{{ flashSale.description }}</p>
          </div>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
          <div
            v-for="product in flashSale.products"
            :key="product.id"
            class="bg-white rounded-lg shadow-md hover:shadow-xl transition-shadow overflow-hidden border border-gray-200"
          >
            <Link :href="`/products/${product.slug}`" class="block">
              <div class="relative">
                <img
                  :src="product.images && product.images.length > 0 
                    ? (typeof product.images[0] === 'string' 
                        ? (product.images[0].startsWith('http') ? product.images[0] : `/storage/${product.images[0]}`)
                        : `/storage/${product.images[0].url || product.images[0]}`)
                    : '/placeholder-product.jpg'"
                  :alt="product.name"
                  class="w-full h-48 object-cover"
                />
                <span class="absolute top-2 right-2 bg-red-500 text-white px-2 py-1 rounded text-xs font-bold">
                  {{ parseFloat(product.discount_percentage || 0).toFixed(0) }}% OFF
                </span>
              </div>
              <div class="p-4">
                <h3 class="font-semibold text-gray-900 mb-2 line-clamp-2 text-sm">{{ product.name }}</h3>
                <div class="flex items-center gap-2 mb-2">
                  <span class="text-gray-400 line-through text-xs">₦{{ parseFloat(product.original_price || 0).toFixed(2) }}</span>
                  <span class="text-orange-600 font-bold">₦{{ parseFloat(product.flash_sale_price || 0).toFixed(2) }}</span>
                </div>
                <p v-if="product.quantity_remaining > 0" class="text-xs text-gray-500">Only {{ product.quantity_remaining }} left!</p>
                <p v-else class="text-xs text-red-500 font-semibold">Sold Out</p>
              </div>
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Products Section -->
    <section v-if="featuredProducts.length > 0" class="container mx-auto px-4 my-8 max-w-[1400px]">
      <div class="flex justify-between items-center mb-6 pb-2 border-b-2 border-purple-200">
        <h3 class="text-3xl font-bold text-gray-900 flex items-center gap-2">
          <span class="text-purple-500">⭐</span>
          <span>Featured Products</span>
        </h3>
        <Link href="#" class="text-purple-600 font-semibold hover:text-purple-700 hover:underline">See All →</Link>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <FeaturedProductCard
          v-for="product in featuredProducts"
          :key="product.id"
          :product="product"
          :is-favorite="favoriteIdsList.includes(product.id)"
          :in-compare="compareIdsList.includes(product.id)"
          @cart-updated="cartCount = $event"
          @favorite-toggled="handleFavoriteToggle($event)"
          @compare-toggled="handleCompareToggle($event)"
        />
      </div>
    </section>

    <!-- Top Products Section -->
    <section v-if="topProducts.length > 0" class="container mx-auto px-4 my-8 max-w-[1400px]">
      <div class="flex justify-between items-center mb-6 pb-2 border-b-2 border-yellow-200">
        <h3 class="text-3xl font-bold text-gray-900 flex items-center gap-2">
          <span class="text-yellow-500">🏆</span>
          <span>Top Products</span>
        </h3>
        <Link href="#" class="text-yellow-600 font-semibold hover:text-yellow-700 hover:underline">See All →</Link>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <TopProductCard
          v-for="product in topProducts"
          :key="product.id"
          :product="product"
          :is-favorite="favoriteIdsList.includes(product.id)"
          :in-compare="compareIdsList.includes(product.id)"
          @cart-updated="cartCount = $event"
          @favorite-toggled="handleFavoriteToggle($event)"
          @compare-toggled="handleCompareToggle($event)"
        />
      </div>
    </section>

    <!-- New Products Section -->
    <section v-if="latestProducts.length > 0" class="container mx-auto px-4 my-8 max-w-[1400px]">
      <div class="flex justify-between items-center mb-6 pb-2 border-b-2 border-green-200">
        <h3 class="text-3xl font-bold text-gray-900 flex items-center gap-2">
          <span class="text-green-500">🆕</span>
          <span>New Products</span>
        </h3>
        <Link href="#" class="text-green-600 font-semibold hover:text-green-700 hover:underline">See All →</Link>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <NewProductCard
          v-for="product in latestProducts"
          :key="product.id"
          :product="product"
          :is-favorite="favoriteIdsList.includes(product.id)"
          :in-compare="compareIdsList.includes(product.id)"
          @cart-updated="cartCount = $event"
          @favorite-toggled="handleFavoriteToggle($event)"
          @compare-toggled="handleCompareToggle($event)"
        />
      </div>
    </section>

    <!-- Jobs Section -->
    <section v-if="jobs && jobs.length > 0" class="container mx-auto px-4 my-12 max-w-[1400px]">
      <div class="flex justify-between items-center mb-6 pb-2 border-b-2 border-blue-200">
        <h3 class="text-3xl font-bold text-gray-900 flex items-center gap-2">
          <span class="text-blue-500">💼</span>
          <span>Available Jobs</span>
        </h3>
        <Link href="/buyer/jobs" class="text-blue-600 font-semibold hover:text-blue-700 hover:underline">See All Jobs →</Link>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div
          v-for="job in jobs"
          :key="job.id"
          class="bg-white rounded-lg shadow-md hover:shadow-xl transition-shadow duration-300 overflow-hidden border border-gray-200"
        >
          <div class="p-6">
            <div class="flex items-start justify-between mb-3">
              <h4 class="text-xl font-bold text-gray-900 line-clamp-2">{{ job.title }}</h4>
              <span v-if="job.department" class="ml-2 px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full whitespace-nowrap">
                {{ job.department }}
              </span>
            </div>
            <p class="text-gray-600 text-sm mb-4 line-clamp-3">{{ job.description }}</p>
            <div class="flex items-center justify-between mb-4">
              <div class="flex items-center text-sm text-gray-500">
                <i class="bi bi-building mr-2"></i>
                <span>{{ job.vendor?.store_name || 'N/A' }}</span>
              </div>
              <div class="flex items-center text-sm text-gray-500">
                <i class="bi bi-people mr-2"></i>
                <span>{{ job.applicants_count || 0 }} applicants</span>
              </div>
            </div>
            <Link
              :href="`/jobs/${job.id}`"
              class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors"
            >
              View Details
            </Link>
          </div>
        </div>
      </div>
    </section>

    <!-- Newsletter Section -->
    <section class="relative my-8 overflow-hidden">
      <div class="absolute inset-0 bg-gradient-to-r from-orange-500 to-orange-600"></div>
      <div class="relative container mx-auto px-4 max-w-[1400px] py-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-center">
          <!-- Image Side -->
          <div class="hidden lg:block">
            <div class="relative">
              <div class="absolute inset-0 bg-white opacity-20 rounded-xl transform rotate-2"></div>
              <div class="relative bg-white rounded-xl p-4 shadow-xl">
                <div class="aspect-square bg-gradient-to-br from-orange-100 to-orange-200 rounded-lg flex items-center justify-center max-w-[200px]">
                  <div class="text-center">
                    <i class="bi bi-envelope-heart text-5xl text-orange-500 mb-2"></i>
                    <p class="text-orange-600 font-semibold text-sm">Stay Updated</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Content Side -->
          <div class="text-white">
            <h2 class="text-2xl md:text-3xl font-bold mb-2">Subscribe to Our Newsletter</h2>
            <p class="text-base text-orange-100 mb-4">
              Get the latest updates, exclusive offers, and special deals delivered straight to your inbox!
            </p>
            
            <form @submit.prevent="subscribeNewsletter" class="space-y-3">
              <div v-if="newsletterSuccess" class="bg-green-500 text-white p-3 rounded-lg mb-3 flex items-center gap-2 text-sm">
                <i class="bi bi-check-circle"></i>
                <span>{{ newsletterMessage || 'Thank you for subscribing! Check your email for confirmation.' }}</span>
              </div>
              
              <div v-if="newsletterError" class="bg-red-500 text-white p-3 rounded-lg mb-3 flex items-center gap-2 text-sm">
                <i class="bi bi-exclamation-circle"></i>
                <span>{{ newsletterError }}</span>
              </div>
              
              <div class="flex flex-col sm:flex-row gap-2">
                <input
                  v-model="newsletterName"
                  type="text"
                  placeholder="Your Name (Optional)"
                  class="flex-1 px-3 py-2 rounded-lg text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-white"
                />
                <input
                  v-model="newsletterEmail"
                  type="email"
                  placeholder="Enter your email address"
                  required
                  class="flex-1 px-3 py-2 rounded-lg text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-white"
                />
                <button
                  type="submit"
                  :disabled="newsletterSubmitting"
                  class="px-6 py-2 bg-white text-orange-600 font-semibold rounded-lg hover:bg-gray-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 text-sm"
                >
                  <span v-if="!newsletterSubmitting">Subscribe</span>
                  <span v-else class="flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Subscribing...
                  </span>
                </button>
              </div>
              <p class="text-xs text-orange-100">
                <i class="bi bi-shield-check mr-1"></i>
                We respect your privacy. Unsubscribe at any time.
              </p>
            </form>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white mt-12 py-12">
      <div class="container mx-auto px-4 max-w-[1400px]">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div>
            <h5 class="text-lg font-semibold mb-4">About Jumia</h5>
            <div class="space-y-2 text-gray-300">
              <Link href="/about" class="block hover:text-orange-400">About Us</Link>
              <Link href="/contact" class="block hover:text-orange-400">Contact Us</Link>
              <Link href="#" class="block hover:text-orange-400">Terms and Conditions</Link>
              <Link href="#" class="block hover:text-orange-400">Privacy Policy</Link>
            </div>
          </div>
          <div>
            <h5 class="text-lg font-semibold mb-4">Customer Service</h5>
            <div class="space-y-2 text-gray-300">
              <Link href="#" class="block hover:text-orange-400">Help Center</Link>
              <Link href="#" class="block hover:text-orange-400">How to Shop</Link>
              <Link href="#" class="block hover:text-orange-400">Delivery & Returns</Link>
            </div>
          </div>
          <div>
            <h5 class="text-lg font-semibold mb-4">Make Money with Jumia</h5>
            <div class="space-y-2 text-gray-300">
              <Link href="/vendor/register" class="block hover:text-orange-400">Sell on Jumia</Link>
              <Link href="#" class="block hover:text-orange-400">Become a Sales Consultant</Link>
            </div>
          </div>
          <div>
            <h5 class="text-lg font-semibold mb-4">Follow Us</h5>
            <div class="flex gap-4 text-2xl">
              <a href="#" class="hover:text-orange-400"><i class="bi bi-facebook"></i></a>
              <a href="#" class="hover:text-orange-400"><i class="bi bi-twitter"></i></a>
              <a href="#" class="hover:text-orange-400"><i class="bi bi-instagram"></i></a>
              <a href="#" class="hover:text-orange-400"><i class="bi bi-youtube"></i></a>
            </div>
          </div>
        </div>
        <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
          <p>&copy; 2023 Jumia Nigeria. All rights reserved.</p>
        </div>
      </div>
    </footer>

    <!-- Mobile Bottom Navigation -->
    <div
      v-show="showMobileNav"
      class="fixed bottom-0 left-0 right-0 bg-white shadow-lg md:hidden z-50 transition-transform"
    >
      <div class="container mx-auto px-4 py-3 max-w-[1400px]">
        <div class="grid grid-cols-4 gap-2 text-center">
          <Link href="/" class="flex flex-col items-center text-orange-500">
            <i class="bi bi-house-door text-xl"></i>
            <span class="text-xs mt-1">Home</span>
          </Link>
          <Link href="#" class="flex flex-col items-center text-gray-600">
            <i class="bi bi-grid text-xl"></i>
            <span class="text-xs mt-1">Categories</span>
          </Link>
          <Link href="#" class="flex flex-col items-center text-gray-600">
            <i class="bi bi-search text-xl"></i>
            <span class="text-xs mt-1">Search</span>
          </Link>
          <Link href="/buyer/cart" class="flex flex-col items-center text-gray-600 relative">
            <i class="bi bi-cart3 text-xl"></i>
            <span class="text-xs mt-1">Cart</span>
            <span v-if="cartCount > 0" class="absolute -top-1 -right-2 bg-orange-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
              {{ cartCount }}
            </span>
          </Link>
        </div>
      </div>
    </div>

    <!-- All Categories Modal -->
    <div
      v-if="showAllCategoriesModal"
      @click.self="showAllCategoriesModal = false"
      class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
    >
      <div class="bg-white rounded-lg max-w-5xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center p-6 border-b sticky top-0 bg-white z-10">
          <h3 class="text-2xl font-bold">All Categories</h3>
          <button @click="showAllCategoriesModal = false" class="text-gray-500 hover:text-gray-700">
            <i class="bi bi-x-lg text-2xl"></i>
          </button>
        </div>
        <div class="p-6">
          <div v-if="Object.keys(categoryData).length > 0" class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="(cat, key) in categoryData"
              :key="key"
              @click="openCategoryModal(key); showAllCategoriesModal = false"
              class="p-4 border border-gray-200 rounded-lg hover:border-orange-500 hover:shadow-md transition-all cursor-pointer group"
            >
              <div class="flex items-center justify-between mb-3">
                <h4 class="font-semibold text-gray-900 group-hover:text-orange-500">{{ cat.title }}</h4>
                <i class="bi bi-chevron-right text-gray-400 group-hover:text-orange-500"></i>
              </div>
              <ul class="space-y-1">
                <li
                  v-for="(item, idx) in cat.items.slice(0, 5)"
                  :key="idx"
                  class="text-sm text-gray-600"
                >
                  • {{ item }}
                </li>
                <li v-if="cat.items.length > 5" class="text-sm text-orange-500 font-medium">
                  +{{ cat.items.length - 5 }} more
                </li>
              </ul>
            </div>
          </div>
          <div v-else class="text-center py-8 text-gray-500">
            <p>No categories available</p>
          </div>
        </div>
        <div class="p-6 border-t flex justify-end">
          <button @click="showAllCategoriesModal = false" class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-50">
            Close
          </button>
        </div>
      </div>
    </div>

    <!-- Category Detail Modal -->
    <div
      v-if="showCategoryModal"
      @click.self="showCategoryModal = false"
      class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
    >
      <div class="bg-white rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center p-6 border-b">
          <h3 class="text-xl font-bold">{{ selectedCategory?.title }}</h3>
          <button @click="showCategoryModal = false" class="text-gray-500 hover:text-gray-700">
            <i class="bi bi-x-lg text-2xl"></i>
          </button>
        </div>
        <div class="grid md:grid-cols-2 gap-6 p-6">
          <div>
            <ul class="space-y-2">
              <li
                v-for="item in selectedCategory?.items"
                :key="item"
                class="p-3 border border-gray-200 rounded hover:bg-gray-50 cursor-pointer"
              >
                {{ item }}
              </li>
            </ul>
          </div>
          <div>
            <img 
              v-if="selectedCategory?.image" 
              :src="selectedCategory?.image" 
              :alt="selectedCategory?.title" 
              class="w-full h-64 object-cover rounded-lg" 
            />
            <div v-else class="w-full h-64 bg-gray-200 rounded-lg flex items-center justify-center">
              <p class="text-gray-500">No image available</p>
            </div>
          </div>
        </div>
        <div class="p-6 border-t flex justify-end gap-4">
          <button @click="showCategoryModal = false" class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-50">
            Close
          </button>
          <Link href="#" class="px-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600">
            View All Products
          </Link>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Custom scrollbar for sidebar - very tiny and unnoticeable */
.sidebar-scroll::-webkit-scrollbar {
  width: 3px;
}

.sidebar-scroll::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar-scroll::-webkit-scrollbar-thumb {
  background: rgba(156, 163, 175, 0.3);
  border-radius: 3px;
  transition: background 0.2s ease;
}

.sidebar-scroll::-webkit-scrollbar-thumb:hover {
  background: rgba(156, 163, 175, 0.5);
}

/* Firefox scrollbar */
.sidebar-scroll {
  scrollbar-width: thin;
  scrollbar-color: rgba(156, 163, 175, 0.3) transparent;
}
</style>
