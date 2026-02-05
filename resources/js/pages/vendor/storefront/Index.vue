<script setup>
import { ref, computed, watch, nextTick, onMounted } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"
import { toast } from 'sonner'
import { Palette, Image, Store, Eye, Settings, ChevronDown, ChevronUp, ChevronLeft, ChevronRight, Plus, Trash2, Edit2, RotateCcw, Paintbrush } from 'lucide-vue-next'

const props = defineProps({
  vendor: {
    type: Object,
    required: true
  },
  designOptions: {
    type: Array,
    required: true
  },
  accentColorPalette: {
    type: Array,
    required: true
  },
  vendorProducts: {
    type: Array,
    default: () => []
  },
  motifHeroBanners: {
    type: Array,
    default: () => []
  },
  motifHeroActiveBannerId: {
    type: [Number, String],
    default: null
  }
})

// Bootstrap icons list for category selection
const bootstrapIcons = [
  'bi-bag', 'bi-tv', 'bi-house', 'bi-egg-fried', 'bi-chair', 'bi-basket', 'bi-watch', 'bi-controller', 'bi-gem',
  'bi-phone', 'bi-laptop', 'bi-headphones', 'bi-camera', 'bi-cup', 'bi-lamp', 'bi-smartwatch', 'bi-stars',
  'bi-book', 'bi-car-front', 'bi-bicycle', 'bi-truck', 'bi-heart', 'bi-gift', 'bi-flower1', 'bi-droplet',
  'bi-fire', 'bi-lightning', 'bi-music-note', 'bi-film', 'bi-gamepad', 'bi-palette', 'bi-scissors', 'bi-tools',
  'bi-wrench', 'bi-hammer', 'bi-paint-bucket', 'bi-brush', 'bi-pencil', 'bi-pen', 'bi-ruler', 'bi-clipboard',
  'bi-folder', 'bi-file-earmark', 'bi-image', 'bi-camera-reels', 'bi-mic', 'bi-speaker', 'bi-volume-up',
  'bi-battery-full', 'bi-wifi', 'bi-bluetooth', 'bi-usb', 'bi-hdd', 'bi-memory', 'bi-cpu', 'bi-motherboard'
]

const isPlainObject = (value) => value && typeof value === 'object' && !Array.isArray(value)

/** Default sidebar categories (store-specific). Vendors can edit, add, delete, assign products. */
const getDefaultSidebarCategories = () => [
  { id: 'cat-default-1', name: 'Electronics', slug: 'electronics', icon: 'bi-tv', product_ids: [] },
  { id: 'cat-default-2', name: 'Fashion', slug: 'fashion', icon: 'bi-bag', product_ids: [] },
  { id: 'cat-default-3', name: 'Home', slug: 'home', icon: 'bi-house', product_ids: [] },
  { id: 'cat-default-4', name: 'Kitchen', slug: 'kitchen', icon: 'bi-egg-fried', product_ids: [] },
  { id: 'cat-default-5', name: 'Health & Beauty', slug: 'health-beauty', icon: 'bi-gem', product_ids: [] },
]

const slugFromName = (name) =>
  String(name || '')
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '')
    .replace(/[\s_-]+/g, '-')
    .replace(/^-+|-+$/g, '') || 'category'

const normalizeSidebarCategory = (item, index, existingSlugs) => {
  if (!item || typeof item !== 'object') return null
  const name = item.name || 'Unnamed'
  let slug = item.slug || slugFromName(name) || `category-${index}`
  let base = slug
  let n = 0
  while (existingSlugs.has(slug)) {
    n += 1
    slug = `${base}-${n}`
  }
  existingSlugs.add(slug)
  return {
    id: item.id || `cat-${Date.now()}-${index}`,
    name,
    slug,
    icon: item.icon || 'bi-bag',
    product_ids: Array.isArray(item.product_ids) ? [...item.product_ids] : [],
  }
}

const ensureSidebarCategories = (settings) => {
  const list = settings?.sidebar_categories
  if (!Array.isArray(list) || list.length === 0) {
    settings.sidebar_categories = getDefaultSidebarCategories()
    return
  }
  const slugs = new Set()
  settings.sidebar_categories = list
    .map((item, i) => normalizeSidebarCategory(item, i, slugs))
    .filter(Boolean)
}

const mergeThemeSettings = (defaults, current) => {
  if (!isPlainObject(defaults)) {
    return current !== undefined ? current : defaults
  }

  const merged = { ...defaults }
  Object.keys(current || {}).forEach((key) => {
    const currentValue = current[key]
    if (isPlainObject(currentValue) && isPlainObject(defaults[key])) {
      merged[key] = mergeThemeSettings(defaults[key], currentValue)
    } else if (currentValue !== undefined) {
      merged[key] = currentValue
    }
  })

  return merged
}

// Get theme settings from vendor or use defaults
const getDefaultThemeSettings = (theme) => {
  if (theme === 'eco_fresh') {
    return {
      top_bar: {
        address: '24-26 London, UK',
        order_tracking_text: 'Order Tracking',
        promo_text: '30% OFF - Free shipping for order over $30',
        background_color: '#2D5016',
      },
      colors: {
        primary: '#82C43C',
        secondary: '#2D5016',
        accent: '#F68B1E',
        background: '#FFFFFF',
        text: '#1F2937',
      },
      header: {
        navigation_items: [
          { label: 'Home', href: '/' },
          { label: 'Shop', href: '/products' },
          { label: 'Products', href: '/products' },
          { label: 'Categories', href: '/products' },
          { label: 'Pages', href: '/jobs' },
          { label: 'Contact', href: '#' },
        ],
      },
      hero: {
        title_line1: 'Shopping Online Place',
        title_line2: 'Fresh Produce.',
        description: 'Discover the freshest organic produce delivered straight to your door. Quality ingredients for a healthier lifestyle.',
        button_text: 'Explore Products',
        image: null,
        small_image: null, // Small decorative image
      },
      featured_categories: {
        title: 'Featured Categories',
        view_all_text: 'View All',
        categories: [
          { name: 'Pastries', image: null, count: 12 },
          { name: 'Fresh Bakery', image: null, count: 18 },
          { name: 'Drinks', image: null, count: 24 },
          { name: 'Vegetable', image: null, count: 30 },
          { name: 'Strawberry', image: null, count: 25 },
          { name: 'Meat', image: null, count: 18 },
        ],
      },
      promotional_banners: [
        {
          title: 'Home Delivery of Fresh Fruits & Vegetables.',
          button_text: 'Shop Now',
          image: null,
          background_gradient_from: '#10B981',
          background_gradient_to: '#059669',
        },
        {
          title: 'Delicious Steaks From Our Top Chef.',
          button_text: 'Shop Now',
          image: null,
          background_gradient_from: '#A855F7',
          background_gradient_to: '#EC4899',
        },
      ],
      featured_products: {
        title: 'Featured Products',
        badge_text: 'Best Seller',
        filter_tabs: ['Show all', 'Food', 'Fruits', 'Season', 'Meat', 'Health'],
      },
      deals_section: {
        title: "Don't Miss The Last Deals",
        badge_text: 'Deals Of The Day',
      },
      top_rated_section: {
        title: 'Top Rated',
      },
      best_seller_section: {
        title: 'Best Seller',
      },
      sections: {
        featured_title: 'Featured Products',
        bestsellers_title: 'Bestsellers',
        bestsellers_subtitle: 'Our most popular products',
        new_arrivals_title: 'New Arrivals',
        new_arrivals_subtitle: 'Latest additions to our store',
        top_rated_title: 'Top Rated Products',
        top_rated_subtitle: 'Highest rated by customers',
        special_offer_title: 'Special Weekend Sale',
        special_offer_subtitle: 'Get up to 50% off on selected items. Limited time offer!',
        special_offer_button: 'Shop Now',
        latest_title: 'Latest Products',
        all_products_title: 'All Products',
        products_per_page: 12,
      },
      promotional_banner_mid: {
        title: 'Home Delivery of Fresh Fruits & Vegetables.',
        button_text: 'Shop Now',
        image: null,
        background_gradient_from: '#10B981',
        background_gradient_to: '#059669',
      },
      trending_section: {
        title: 'Trending Products',
        promotional_banner: {
          badge_text: 'Up to 25% off',
          title: 'Look Autumn Giant 45 Heirloom & Organic Canadian.',
          button_text: 'Shop Collection',
          image: null,
          background_gradient_from: '#10B981',
          background_gradient_to: '#059669',
        },
      },
      service_features: [
        { icon: 'Truck', title: 'Free Shipping', description: 'On orders over $30' },
        { icon: 'Phone', title: 'Helpline', description: '24/7 Support' },
        { icon: 'Shield', title: '24/7 Support', description: 'Always available' },
        { icon: 'RotateCcw', title: 'Returns', description: 'Easy returns' },
      ],
      footer: {
        store_description: 'Your trusted source for fresh, organic produce delivered to your door.',
        useful_pages: [
          { label: 'Home', href: '/' },
          { label: 'Shop', href: '/products' },
          { label: 'Products', href: '/products' },
          { label: 'Jobs', href: '/jobs' },
          { label: 'About Us', href: '#' },
        ],
        help_center: [
          { label: 'FAQs', href: '#' },
          { label: 'Shipping Info', href: '#' },
          { label: 'Returns', href: '#' },
          { label: 'Privacy Policy', href: '#' },
          { label: 'Terms & Conditions', href: '#' },
        ],
        contacts: {
          address: '24-26 London, UK',
          email: `info@${props.vendor.store_slug || 'store'}.com`,
          phone: '+1 234 567 890',
        },
        social_links: {
          facebook: '#',
          twitter: '#',
          linkedin: '#',
          pinterest: '#',
        },
      },
      custom_sections: [],
    }
  } else if (theme === 'featured_hero') {
    return {
      hero: {
        subtitle: 'Up to 70% of on Black Friday',
        title_line1: 'TRENDY',
        title_line2: 'FASHION',
        title_line3: 'COLLECTION',
        button_text: 'Buy Now',
        image: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&h=800&fit=crop',
      },
      header: {
        background: '#FFFFFF',
      },
      colors: {
        primary: '#2563EB',
        secondary: '#1E40AF',
        accent: '#9333EA',
        background: '#F8FAFC',
        text: '#111827',
      },
      promotional_banners: [
        { title: 'Gadget Store', subtitle: '30% Sale', button: 'Buy Now', bg_color: '#2563EB', text_color: '#FFFFFF', image: null },
        { title: 'Bundle Package', subtitle: 'Save 30%', button: 'See All', bg_color: '#FFFFFF', text_color: '#000000', image: null },
        { title: 'Valentines Offer', subtitle: '30% Sale', button: 'Buy Now', bg_color: '#FFFFFF', text_color: '#000000', image: null },
        { title: 'Relax Chair', subtitle: 'New Arrival', button: 'Buy Now', bg_color: '#FFFFFF', text_color: '#000000', image: null },
      ],
      sidebar_categories: getDefaultSidebarCategories(),
      sections: {
        featured_title: 'Featured Item',
        bestsellers_title: 'Bestsellers',
        bestsellers_subtitle: 'Our most popular products',
        new_arrivals_title: 'New Arrivals',
        new_arrivals_subtitle: 'Latest additions to our store',
        top_rated_title: 'Top Rated Products',
        top_rated_subtitle: 'Highest rated by customers',
        special_offer_title: 'Special Weekend Sale',
        special_offer_subtitle: 'Get up to 50% off on selected items. Limited time offer!',
        special_offer_button: 'Shop Now',
        latest_title: 'Latest Products',
        all_products_title: 'All Products',
        products_per_page: 12,
      },
      footer: {
        description: props.vendor.store_description || 'Your trusted online marketplace for quality products. Shop with confidence and enjoy the best deals.',
        address: '123 Shopping Street, City, Country',
        phone: '+1 (234) 567-8900',
        email: `support@${props.vendor.store_slug || 'store'}.com`,
        hours: 'Mon - Sat: 9:00 AM - 8:00 PM',
      },
      custom_sections: [],
    }
  } else if (theme === 'motif') {
    return {
      colors: {
        primary: props.vendor.accent_color || '#EC4899',
        secondary: '#F472B6',
        accent: props.vendor.accent_color || '#EC4899',
        background: '#FFFFFF',
        text: '#111827',
      },
      sections: {
        featured_title: 'Featured Products',
        bestsellers_title: 'Bestsellers',
        bestsellers_subtitle: 'Our most popular products',
        new_arrivals_title: 'New Arrivals',
        new_arrivals_subtitle: 'Latest additions to our store',
        all_products_title: 'All Products',
        products_per_page: 12,
      },
      // Motif hero slider: desktop 1200×400px, mobile 380×180px (vendor can upload & activate)
      hero_slides: [],
      hot_deals: [], // Up to 10 product cards: { product_id, title?, button_text?, bg_color? }
      custom_sections: [],
    }
  }
  return {}
}

const rowsOptions = [
  { value: 8, label: '2 rows (8 products)' },
  { value: 12, label: '3 rows (12 products)' },
  { value: 16, label: '4 rows (16 products)' },
  { value: 20, label: '5 rows (20 products)' },
  { value: 24, label: '6 rows (24 products)' },
]

const applyThemeDefaults = (theme, settings) => {
  const defaults = getDefaultThemeSettings(theme)
  if (!defaults || Object.keys(defaults).length === 0) {
    return settings || {}
  }
  return mergeThemeSettings(defaults, settings || {})
}

const themeSettings = ref(
  applyThemeDefaults(
    props.vendor.store_design || 'eco_fresh',
    props.vendor.theme_settings && typeof props.vendor.theme_settings === 'object' ? props.vendor.theme_settings : {}
  )
)
ensureSidebarCategories(themeSettings.value)

// Initialize filter tabs input ref before using it
const filterTabsInput = ref('')

const form = useForm({
  store_name: props.vendor.store_name || '',
  store_slug: props.vendor.store_slug || '',
  store_description: props.vendor.store_description || '',
  store_logo: null,
  store_design: props.vendor.store_design || 'eco_fresh',
  accent_color: props.vendor.accent_color || '#F68B1E',
  banner: null,
  theme_settings: themeSettings.value,
  hero_image: null,
  promo_banner_0: null,
  promo_banner_1: null,
  promo_banner_2: null,
  promo_banner_3: null,
  // Eco Fresh theme images
  eco_hero_image: null,
  eco_small_image: null,
  eco_mid_banner_image: null,
  eco_trending_banner_image: null,
})

// Auto-generate slug from store name
const generateSlug = (name) => {
  return name
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '')
    .replace(/[\s_-]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

watch(() => form.store_name, (newName) => {
  if (newName && !form.store_slug) {
    form.store_slug = generateSlug(newName)
  }
})

// Initialize filter tabs on mount
if (props.vendor.store_design === 'eco_fresh' && themeSettings.value.featured_products?.filter_tabs) {
  filterTabsInput.value = themeSettings.value.featured_products.filter_tabs.join(', ')
}

// Watch for theme changes and update theme settings
watch(() => form.store_design, (newTheme) => {
  if (newTheme === 'eco_fresh' || newTheme === 'featured_hero' || newTheme === 'motif') {
    form.theme_settings = applyThemeDefaults(newTheme, form.theme_settings)
    ensureSidebarCategories(form.theme_settings)
    ensureSectionsHaveCategories() // Ensure sections have categories
    themeSettings.value = form.theme_settings

    // Motif: default to 3 Hot Deal product cards from vendor's first 3 products when none set
    if (newTheme === 'motif') {
      const hotDeals = form.theme_settings.hot_deals
      if (!hotDeals || !Array.isArray(hotDeals) || hotDeals.length === 0) {
        const products = vendorProducts.value || []
        form.theme_settings.hot_deals = products.slice(0, 3).map((p) => ({
          product_id: p.id,
          title: '',
          button_text: 'Shop Now',
          bg_color: '#EF4444'
        }))
        motifHotDealPreviews.value = form.theme_settings.hot_deals.map(() => null)
      }
    }

    // Initialize filter tabs input for eco_fresh
    if (newTheme === 'eco_fresh' && form.theme_settings.featured_products) {
      filterTabsInput.value = form.theme_settings.featured_products.filter_tabs.join(', ')
    }
  }
})

// Watch for section changes and sync with sidebar category
watch(() => form.theme_settings.custom_sections, (sections) => {
  if (!sections || !Array.isArray(sections)) return
  
  sections.forEach((section, index) => {
    if (section.title || section.icon) {
      syncSectionToCategory(index)
    }
  })
}, { deep: true })

const featuredHeroHeaderBackground = computed({
  get() {
    if (!form.theme_settings.header) form.theme_settings.header = { background: '#FFFFFF' }
    return form.theme_settings.header.background || '#FFFFFF'
  },
  set(v) {
    if (!form.theme_settings.header) form.theme_settings.header = {}
    form.theme_settings.header.background = v
  },
})

const logoPreview = ref(props.vendor.store_logo || null)
const bannerPreview = ref(props.vendor.banner || null)
const showThemeCustomization = ref(false)
const showEcoFreshCustomization = ref(false)
const showMotifCustomization = ref(false)
const heroImagePreview = ref(null)
const promoBannerPreviews = ref([null, null, null, null])

// Eco Fresh theme image previews
const ecoHeroImagePreview = ref(null)
const ecoSmallImagePreview = ref(null)
const ecoCategoryPreviews = ref([])
const ecoPromoBannerPreviews = ref([null, null])
const ecoMidBannerPreview = ref(null)
const ecoTrendingBannerPreview = ref(null)

// Motif theme image previews (desktop + mobile per slide)
const motifHotDealPreviews = ref([])

const handleLogoChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.store_logo = file
    const reader = new FileReader()
    reader.onload = (e) => {
      logoPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleBannerChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.banner = file
    const reader = new FileReader()
    reader.onload = (e) => {
      bannerPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const vendorProducts = computed(() => props.vendorProducts || [])

const normalizeId = (value) => String(value ?? '')

const getProductNameById = (productId) => {
  const product = vendorProducts.value.find(p => normalizeId(p.id) === normalizeId(productId))
  return product?.name || 'Unknown'
}

// Ensure sections have IDs and corresponding sidebar categories
// This function must be defined after form is created since it uses form.theme_settings
const ensureSectionsHaveCategories = () => {
  if (!form.theme_settings.custom_sections) return
  
  ensureSidebarCategoriesList()
  
  form.theme_settings.custom_sections.forEach((section, index) => {
    // Ensure section has an ID
    if (!section.id) {
      section.id = `section-${Date.now()}-${index}-${Math.random().toString(36).substr(2, 9)}`
    }
    
    // Ensure section has icon, active status, and card style
    if (!section.icon) {
      section.icon = 'bi-stars'
    }
    if (section.active === undefined) {
      section.active = true
    }
    if (!section.card_style) {
      section.card_style = 'classic'
    }
    if (!section.slug) {
      section.slug = slugFromName(section.title || 'Custom Section')
    }
    
    // Check if corresponding sidebar category exists
    const existingCategory = form.theme_settings.sidebar_categories.find(
      cat => cat.section_id === section.id
    )
    
    // If no category exists, create one
    if (!existingCategory) {
      const slug = slugFromName(section.title || 'Custom Section')
      const slugs = new Set(form.theme_settings.sidebar_categories.map((c) => c.slug))
      let s = slug
      let n = 0
      while (slugs.has(s)) {
        n += 1
        s = `${slug}-${n}`
      }
      
      form.theme_settings.sidebar_categories.push({
        id: `cat-${Date.now()}-${index}-${Math.random().toString(36).substr(2, 9)}`,
        name: section.title || 'Custom Section',
        slug: s,
        icon: section.icon || 'bi-stars',
        product_ids: [],
        section_id: section.id // Link to the section
      })
    } else {
      // Sync category with section
      if (existingCategory.name !== section.title) {
        existingCategory.name = section.title || 'Custom Section'
        updateSidebarCategorySlugFromName(
          form.theme_settings.sidebar_categories.indexOf(existingCategory)
        )
      }
      if (existingCategory.icon !== section.icon) {
        existingCategory.icon = section.icon || 'bi-stars'
      }
    }
  })
}

// Sync section with sidebar category (name, icon, slug)
const syncSectionToCategory = (sectionIndex) => {
  const section = form.theme_settings.custom_sections?.[sectionIndex]
  if (!section || !section.id) return
  
  ensureSidebarCategoriesList()
  const category = form.theme_settings.sidebar_categories.find(
    cat => cat.section_id === section.id
  )
  
  if (category) {
    category.name = section.title || 'Custom Section'
    category.icon = section.icon || 'bi-stars'
    const categoryIndex = form.theme_settings.sidebar_categories.indexOf(category)
    updateSidebarCategorySlugFromName(categoryIndex)
    // Update section slug from category slug
    section.slug = category.slug
  }
}

// Sync section icon to category
const syncSectionIconToCategory = (sectionIndex) => {
  const section = form.theme_settings.custom_sections?.[sectionIndex]
  if (!section || !section.id) return
  
  ensureSidebarCategoriesList()
  const category = form.theme_settings.sidebar_categories.find(
    cat => cat.section_id === section.id
  )
  
  if (category) {
    category.icon = section.icon || 'bi-stars'
  }
}

// Initialize sections with categories after form is ready
nextTick(() => {
  ensureSectionsHaveCategories()
})

const addCustomSection = () => {
  if (!form.theme_settings.custom_sections) {
    form.theme_settings.custom_sections = []
  }
  
  const sectionTitle = 'Custom Section'
  const sectionId = `section-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`
  const defaultIcon = 'bi-stars'
  
  // Create the section with icon and active status
  form.theme_settings.custom_sections.push({
    id: sectionId,
    title: sectionTitle,
    subtitle: '',
    products: [],
    icon: defaultIcon, // Default icon
    active: true, // Active by default
    slug: slugFromName(sectionTitle),
    card_style: 'classic',
    display_type: '3-column' // Default display type
  })
  
  // Automatically create corresponding sidebar category
  ensureSidebarCategoriesList()
  const slug = slugFromName(sectionTitle)
  const slugs = new Set(form.theme_settings.sidebar_categories.map((c) => c.slug))
  let s = slug
  let n = 0
  while (slugs.has(s)) {
    n += 1
    s = `${slug}-${n}`
  }
  
  form.theme_settings.sidebar_categories.push({
    id: `cat-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`,
    name: sectionTitle,
    slug: s,
    icon: defaultIcon,
    product_ids: [],
    section_id: sectionId // Link to the section
  })
}

const removeCustomSection = (index) => {
  const section = form.theme_settings.custom_sections?.[index]
  if (section) {
    const sectionId = section.id
    
    // Remove corresponding sidebar category if it exists
    if (form.theme_settings.sidebar_categories) {
      const categoryIndex = form.theme_settings.sidebar_categories.findIndex(
        cat => cat.section_id === sectionId
      )
      if (categoryIndex > -1) {
        form.theme_settings.sidebar_categories.splice(categoryIndex, 1)
      }
    }
  }
  
  form.theme_settings.custom_sections.splice(index, 1)
}

const addProductToCustomSection = (sectionIndex, event) => {
  const productId = parseInt(event.target.value)
  if (!productId) return

  const section = form.theme_settings.custom_sections?.[sectionIndex]
  if (!section) return

  if (!Array.isArray(section.products)) {
    section.products = []
  }

  if (!section.products.includes(productId)) {
    section.products.push(productId)
    
    // Also add to corresponding sidebar category
    ensureSidebarCategoriesList()
    const category = form.theme_settings.sidebar_categories.find(
      cat => cat.section_id === section.id
    )
    if (category && !category.product_ids.includes(productId)) {
      category.product_ids.push(productId)
    }
  }

  event.target.value = ''
}

const removeProductFromCustomSection = (sectionIndex, productId) => {
  const section = form.theme_settings.custom_sections?.[sectionIndex]
  if (!section || !Array.isArray(section.products)) return

  const index = section.products.indexOf(productId)
  if (index > -1) {
    section.products.splice(index, 1)
    
    // Also remove from corresponding sidebar category
    ensureSidebarCategoriesList()
    const category = form.theme_settings.sidebar_categories.find(
      cat => cat.section_id === section.id
    )
    if (category) {
      const catIndex = category.product_ids.indexOf(productId)
      if (catIndex > -1) {
        category.product_ids.splice(catIndex, 1)
      }
    }
  }
}

const getAvailableProductsForCustomSection = (section) => {
  const selected = section?.products || []
  return vendorProducts.value.filter(product => !selected.some(id => normalizeId(id) === normalizeId(product.id)))
}

// Sidebar categories (general – store-specific, used by all themes)
const ensureSidebarCategoriesList = () => {
  if (!form.theme_settings.sidebar_categories) {
    form.theme_settings.sidebar_categories = getDefaultSidebarCategories()
  }
}

const addSidebarCategory = () => {
  ensureSidebarCategoriesList()
  const slug = slugFromName('New Category')
  const slugs = new Set(form.theme_settings.sidebar_categories.map((c) => c.slug))
  let s = slug
  let n = 0
  while (slugs.has(s)) {
    n += 1
    s = `${slug}-${n}`
  }
  form.theme_settings.sidebar_categories.push({
    id: `cat-${Date.now()}`,
    name: 'New Category',
    slug: s,
    icon: 'bi-bag',
    product_ids: [],
  })
}

const removeSidebarCategory = (index) => {
  form.theme_settings.sidebar_categories.splice(index, 1)
}

// Filter sidebar categories to only show those with products or linked to sections
const sidebarCategoriesWithProducts = computed(() => {
  if (!form.theme_settings.sidebar_categories) return []
  return form.theme_settings.sidebar_categories.filter(cat => {
    // Keep categories that have products
    if (cat.product_ids && Array.isArray(cat.product_ids) && cat.product_ids.length > 0) {
      return true
    }
    // Keep categories that are linked to sections (they're auto-generated)
    if (cat.section_id) {
      return true
    }
    // Remove empty categories that aren't linked to sections
    return false
  })
})

// Remove all empty categories (those without products and not linked to sections)
const removeEmptyCategories = () => {
  if (!form.theme_settings.sidebar_categories) return
  
  form.theme_settings.sidebar_categories = form.theme_settings.sidebar_categories.filter(cat => {
    // Keep categories that have products
    if (cat.product_ids && Array.isArray(cat.product_ids) && cat.product_ids.length > 0) {
      return true
    }
    // Keep categories that are linked to sections
    if (cat.section_id) {
      return true
    }
    // Remove empty categories
    return false
  })
  
  toast.success('Empty categories removed')
}

const addProductToSidebarCategory = (categoryIndex, event) => {
  const productId = parseInt(event.target.value)
  if (!productId) return
  ensureSidebarCategoriesList()
  const cat = form.theme_settings.sidebar_categories?.[categoryIndex]
  if (!cat) return
  if (!Array.isArray(cat.product_ids)) cat.product_ids = []
  if (!cat.product_ids.includes(productId)) cat.product_ids.push(productId)
  event.target.value = ''
}

const removeProductFromSidebarCategory = (categoryIndex, productId) => {
  const cat = form.theme_settings.sidebar_categories?.[categoryIndex]
  if (!cat || !Array.isArray(cat.product_ids)) return
  const i = cat.product_ids.indexOf(productId)
  if (i > -1) cat.product_ids.splice(i, 1)
}

const getAvailableProductsForSidebarCategory = (cat) => {
  const selected = cat?.product_ids || []
  return vendorProducts.value.filter((p) => !selected.some((id) => normalizeId(id) === normalizeId(p.id)))
}

const updateSidebarCategorySlugFromName = (index) => {
  const cat = form.theme_settings.sidebar_categories?.[index]
  if (!cat) return
  const base = slugFromName(cat.name) || 'category'
  const slugs = new Set(
    form.theme_settings.sidebar_categories
      .filter((_, i) => i !== index)
      .map((c) => c.slug)
  )
  let slug = base
  let n = 0
  while (slugs.has(slug)) {
    n += 1
    slug = `${base}-${n}`
  }
  cat.slug = slug
}

const resolveThemeImageUrl = (image) => {
  if (!image || typeof image !== 'string') {
    return null
  }
  if (image.startsWith('http') || image.startsWith('/') || image.startsWith('data:')) {
    return image
  }
  return `/storage/${image}`
}

const heroImageFile = ref(null)
const promoBannerFiles = ref([null, null, null, null])

// Navigation item management
const addNavItem = (theme) => {
  if (theme === 'eco_fresh') {
    form.theme_settings.header.navigation_items.push({
      label: 'New Item',
      href: '#'
    })
  }
}

const removeNavItem = (theme, index) => {
  if (theme === 'eco_fresh') {
    form.theme_settings.header.navigation_items.splice(index, 1)
  }
}

// Eco Fresh theme management functions
const addEcoCategory = () => {
  form.theme_settings.featured_categories.categories.push({
    name: 'New Category',
    image: null,
    count: 0
  })
  ecoCategoryPreviews.value.push(null)
}

const removeEcoCategory = (index) => {
  form.theme_settings.featured_categories.categories.splice(index, 1)
  ecoCategoryPreviews.value.splice(index, 1)
}

const addEcoServiceFeature = () => {
  form.theme_settings.service_features.push({
    icon: 'Truck',
    title: 'New Feature',
    description: 'Feature description'
  })
}

const removeEcoServiceFeature = (index) => {
  form.theme_settings.service_features.splice(index, 1)
}

const addEcoFooterPage = () => {
  form.theme_settings.footer.useful_pages.push({
    label: 'New Page',
    href: '#'
  })
}

const removeEcoFooterPage = (index) => {
  form.theme_settings.footer.useful_pages.splice(index, 1)
}

const addEcoHelpLink = () => {
  form.theme_settings.footer.help_center.push({
    label: 'New Link',
    href: '#'
  })
}

const removeEcoHelpLink = (index) => {
  form.theme_settings.footer.help_center.splice(index, 1)
}

const updateFilterTabs = () => {
  if (filterTabsInput.value) {
    form.theme_settings.featured_products.filter_tabs = filterTabsInput.value.split(',').map(t => t.trim()).filter(t => t)
  }
}

// Eco Fresh image handlers
const handleEcoHeroImageChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.eco_hero_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      ecoHeroImagePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleEcoSmallImageChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.eco_small_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      ecoSmallImagePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleEcoCategoryImageChange = (event, index) => {
  const file = event.target.files[0]
  if (file) {
    form[`eco_category_${index}`] = file
    const reader = new FileReader()
    reader.onload = (e) => {
      ecoCategoryPreviews.value[index] = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleEcoPromoBannerImageChange = (event, index) => {
  const file = event.target.files[0]
  if (file) {
    form[`eco_promo_banner_${index}`] = file
    const reader = new FileReader()
    reader.onload = (e) => {
      ecoPromoBannerPreviews.value[index] = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleEcoMidBannerImageChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.eco_mid_banner_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      ecoMidBannerPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleEcoTrendingBannerImageChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    form.eco_trending_banner_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      ecoTrendingBannerPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleHeroImageChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    heroImageFile.value = file
    form.hero_image = file
    const reader = new FileReader()
    reader.onload = (e) => {
      heroImagePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handlePromoBannerImageChange = (event, index) => {
  const file = event.target.files[0]
  if (file) {
    promoBannerFiles.value[index] = file
    form[`promo_banner_${index}`] = file
    const reader = new FileReader()
    reader.onload = (e) => {
      promoBannerPreviews.value[index] = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

// Restore hero section to default values
const restoreHeroToDefault = () => {
  const defaultHero = getDefaultThemeSettings('featured_hero').hero
  if (form.theme_settings.hero) {
    form.theme_settings.hero = {
      subtitle: defaultHero.subtitle,
      title_line1: defaultHero.title_line1,
      title_line2: defaultHero.title_line2,
      title_line3: defaultHero.title_line3,
      button_text: defaultHero.button_text,
      image: defaultHero.image,
    }
  }
  // Reset hero image preview and file
  heroImagePreview.value = null
  heroImageFile.value = null
  form.hero_image = null
}

// Motif theme handlers
// Recommended hero background dimensions (matches Motif default assets)
// Desktop: 1200 × 400, Mobile: 380 × 180 (smaller height for better layout)
// Motif hero slider: desktop 1200×400px, mobile 380×180px (smaller height)
const MOTIF_DESKTOP_MIN_WIDTH = 1200
const MOTIF_DESKTOP_MIN_HEIGHT = 400
const MOTIF_MOBILE_MIN_WIDTH = 380
const MOTIF_MOBILE_MIN_HEIGHT = 180

const handleMotifHotDealImageChange = (event, index) => {
  const file = event.target.files[0]
  if (file) {
    if (!form.theme_settings.hot_deals) {
      form.theme_settings.hot_deals = []
    }
    if (!form.theme_settings.hot_deals[index]) {
      form.theme_settings.hot_deals[index] = {}
    }
    form[`motif_hot_deal_${index}`] = file
    const reader = new FileReader()
    reader.onload = (e) => {
      motifHotDealPreviews.value[index] = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const MOTIF_HOT_DEALS_MAX = 10
const addMotifHotDeal = () => {
  if (!form.theme_settings.hot_deals) {
    form.theme_settings.hot_deals = []
  }
  if (form.theme_settings.hot_deals.length >= MOTIF_HOT_DEALS_MAX) return
  form.theme_settings.hot_deals.push({
    product_id: null,
    title: '',
    button_text: 'Shop Now',
    bg_color: '#EF4444'
  })
}

const removeMotifHotDeal = (index) => {
  if (form.theme_settings.hot_deals && form.theme_settings.hot_deals.length > index) {
    form.theme_settings.hot_deals.splice(index, 1)
    if (motifHotDealPreviews.value.length > index) {
      motifHotDealPreviews.value.splice(index, 1)
    }
  }
}

const motifHeroSlidePreviews = ref([])

// Initialize motif previews from existing data
watch(() => form.store_design, (newTheme) => {
  if (newTheme === 'motif') {
    if (form.theme_settings.hot_deals) {
      motifHotDealPreviews.value = form.theme_settings.hot_deals.map(() => null)
    }
    if (form.theme_settings.hero_slides) {
      motifHeroSlidePreviews.value = form.theme_settings.hero_slides.map(() => ({ desktop: null, mobile: null }))
    }
  }
}, { immediate: true })

// Motif hero dimensions (must match MOTIF_HERO banner slot)
const MOTIF_HERO_DESKTOP_W = 1200
const MOTIF_HERO_DESKTOP_H = 550
const MOTIF_HERO_MOBILE_W = 380
const MOTIF_HERO_MOBILE_H = 220

const motifHeroCustomizerUrl = computed(() => {
  const params = new URLSearchParams({
    slot_code: 'MOTIF_HERO',
    desktop_min_w: MOTIF_HERO_DESKTOP_W,
    desktop_max_w: MOTIF_HERO_DESKTOP_W,
    desktop_min_h: MOTIF_HERO_DESKTOP_H,
    desktop_max_h: MOTIF_HERO_DESKTOP_H,
    mobile_min_w: MOTIF_HERO_MOBILE_W,
    mobile_max_w: MOTIF_HERO_MOBILE_W,
    mobile_min_h: MOTIF_HERO_MOBILE_H,
    mobile_max_h: MOTIF_HERO_MOBILE_H,
  })
  return `/vendor/banner-customizer?${params.toString()}`
})

const MOTIF_HERO_SLIDES_MAX = 10
const addMotifHeroSlide = () => {
  if (!form.theme_settings.hero_slides) form.theme_settings.hero_slides = []
  if (form.theme_settings.hero_slides.length >= MOTIF_HERO_SLIDES_MAX) return
  form.theme_settings.hero_slides.push({
    image: null,
    image_mobile: null,
    title_line1: '',
    title_line2: '',
    button_text: 'Explore',
    link: '#products',
  })
  motifHeroSlidePreviews.value.push({ desktop: null, mobile: null })
}

const removeMotifHeroSlide = (index) => {
  if (form.theme_settings.hero_slides && form.theme_settings.hero_slides.length > index) {
    form.theme_settings.hero_slides.splice(index, 1)
    motifHeroSlidePreviews.value.splice(index, 1)
  }
}

const handleMotifHeroSlideDesktop = (event, index) => {
  const file = event.target.files[0]
  if (file) {
    if (!form.theme_settings.hero_slides[index]) form.theme_settings.hero_slides[index] = {}
    form[`motif_hero_slide_${index}`] = file
    const reader = new FileReader()
    reader.onload = (e) => {
      if (!motifHeroSlidePreviews.value[index]) motifHeroSlidePreviews.value[index] = { desktop: null, mobile: null }
      motifHeroSlidePreviews.value[index].desktop = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleMotifHeroSlideMobile = (event, index) => {
  const file = event.target.files[0]
  if (file) {
    if (!form.theme_settings.hero_slides[index]) form.theme_settings.hero_slides[index] = {}
    form[`motif_hero_slide_mobile_${index}`] = file
    const reader = new FileReader()
    reader.onload = (e) => {
      if (!motifHeroSlidePreviews.value[index]) motifHeroSlidePreviews.value[index] = { desktop: null, mobile: null }
      motifHeroSlidePreviews.value[index].mobile = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const deactivateMotifHeroBanner = () => {
  if (form.theme_settings) form.theme_settings.motif_hero_active_banner_id = null
  handleSubmit()
}
function activateMotifHeroBanner(bannerId) {
  if (!form.theme_settings) form.theme_settings = {}
  form.theme_settings.motif_hero_active_banner_id = bannerId
  handleSubmit()
}

const handleSubmit = () => {
  // Prepare theme settings for submission
  if (form.theme_settings) {
    // Create a copy of theme settings without File objects for JSON encoding
    const themeSettingsForSubmit = JSON.parse(JSON.stringify(form.theme_settings))
    
    // Remove File objects from Featured Hero theme
    if (form.store_design === 'featured_hero') {
      if (themeSettingsForSubmit.hero && themeSettingsForSubmit.hero.image instanceof File) {
        delete themeSettingsForSubmit.hero.image
      }
      
      if (themeSettingsForSubmit.promotional_banners) {
        themeSettingsForSubmit.promotional_banners.forEach(banner => {
          if (banner.image instanceof File) {
            delete banner.image
          }
        })
      }
    }
    
    // Remove File objects from Eco Fresh theme
    if (form.store_design === 'eco_fresh') {
      if (themeSettingsForSubmit.hero && themeSettingsForSubmit.hero.image instanceof File) {
        delete themeSettingsForSubmit.hero.image
      }
      if (themeSettingsForSubmit.hero && themeSettingsForSubmit.hero.small_image instanceof File) {
        delete themeSettingsForSubmit.hero.small_image
      }
      
      if (themeSettingsForSubmit.featured_categories?.categories) {
        themeSettingsForSubmit.featured_categories.categories.forEach(category => {
          if (category.image instanceof File) {
            delete category.image
          }
        })
      }
      
      if (themeSettingsForSubmit.promotional_banners) {
        themeSettingsForSubmit.promotional_banners.forEach(banner => {
          if (banner.image instanceof File) {
            delete banner.image
          }
        })
      }
      
      if (themeSettingsForSubmit.promotional_banner_mid && themeSettingsForSubmit.promotional_banner_mid.image instanceof File) {
        delete themeSettingsForSubmit.promotional_banner_mid.image
      }
      
      if (themeSettingsForSubmit.trending_section?.promotional_banner && themeSettingsForSubmit.trending_section.promotional_banner.image instanceof File) {
        delete themeSettingsForSubmit.trending_section.promotional_banner.image
      }
    }
    
    // Remove File objects from Motif theme
    if (form.store_design === 'motif') {
      if (themeSettingsForSubmit.hero_slides) {
        themeSettingsForSubmit.hero_slides.forEach((slide) => {
          if (slide.image instanceof File) delete slide.image
          if (slide.image_mobile instanceof File) delete slide.image_mobile
        })
      }
      if (themeSettingsForSubmit.hot_deals) {
        themeSettingsForSubmit.hot_deals.forEach((deal) => {
          if (deal.image instanceof File) delete deal.image
          // Keep product_id, title, button_text, bg_color; drop legacy image if not File
        })
      }
    }
    
    form.theme_settings = themeSettingsForSubmit
  }

  // Submit the form
  form.post('/vendor/storefront', {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => {
      toast.success('Storefront settings updated successfully!')
      // Reset image previews
      heroImagePreview.value = null
      promoBannerPreviews.value = [null, null, null, null]
      ecoHeroImagePreview.value = null
      ecoSmallImagePreview.value = null
      ecoCategoryPreviews.value = []
      ecoPromoBannerPreviews.value = [null, null]
      ecoMidBannerPreview.value = null
      ecoTrendingBannerPreview.value = null
      motifHotDealPreviews.value = []
    },
    onError: (errors) => {
      toast.error('Failed to update storefront settings. Please check the form.')
    }
  })
}

const previewStorefront = () => {
  const slug = form.store_slug || props.vendor.store_slug
  if (slug) {
    window.open(`/store/${slug}`, '_blank')
  } else {
    toast.warning('Please enter a store name to generate a store URL.')
  }
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Storefront Settings</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">Customize your store design and branding</p>
        </div>
        <Button 
          @click="previewStorefront" 
          variant="outline"
          class="flex items-center gap-2"
          :disabled="!form.store_slug && !vendor.store_slug"
        >
          <Eye class="h-4 w-4" />
          {{ form.store_slug || vendor.store_slug ? 'Preview Storefront' : 'Save to Preview' }}
        </Button>
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-6">
        <!-- Store Information -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Store class="h-5 w-5" />
              Store Information
            </CardTitle>
            <CardDescription>Basic information about your store</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="store_name">Store Name *</Label>
                <Input 
                  id="store_name" 
                  v-model="form.store_name" 
                  required
                  :class="{ 'border-red-500': form.errors.store_name }"
                />
                <p v-if="form.errors.store_name" class="text-sm text-red-500 mt-1">{{ form.errors.store_name }}</p>
              </div>
              <div>
                <Label for="store_slug">Store URL Slug</Label>
                <div class="flex items-center gap-2">
                  <Input 
                    id="store_slug" 
                    v-model="form.store_slug" 
                    placeholder="auto-generated"
                    class="flex-1"
                  />
                  <Button 
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="form.store_slug = generateSlug(form.store_name)"
                    class="whitespace-nowrap"
                  >
                    Regenerate
                  </Button>
                </div>
                <p class="text-xs text-gray-500 mt-1">Your store will be accessible at <span class="font-mono text-[#F68B1E]">/store/{{ form.store_slug || 'your-slug' }}</span></p>
                <p v-if="form.errors.store_slug" class="text-sm text-red-500 mt-1">{{ form.errors.store_slug }}</p>
              </div>
            </div>
            <div>
              <Label for="store_description">Store Description</Label>
              <Textarea 
                id="store_description" 
                v-model="form.store_description" 
                rows="3"
                placeholder="Tell customers about your store..."
              />
              <p v-if="form.errors.store_description" class="text-sm text-red-500 mt-1">{{ form.errors.store_description }}</p>
            </div>
          </CardContent>
        </Card>

        <!-- Design Selection -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Palette class="h-5 w-5" />
              Store Design
            </CardTitle>
            <CardDescription>Choose a pre-built design for your store</CardDescription>
          </CardHeader>
          <CardContent>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div 
                v-for="design in designOptions" 
                :key="design.value"
                @click="form.store_design = design.value"
                :class="[
                  'border-2 rounded-lg p-4 cursor-pointer transition-all',
                  form.store_design === design.value 
                    ? 'border-[#F68B1E] bg-orange-50 dark:bg-orange-900/20' 
                    : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'
                ]"
              >
                <div class="font-semibold text-gray-900 dark:text-white mb-1">{{ design.label }}</div>
                <div class="text-sm text-gray-600 dark:text-gray-400">{{ design.description }}</div>
              </div>
            </div>
            <p v-if="form.errors.store_design" class="text-sm text-red-500 mt-2">{{ form.errors.store_design }}</p>
          </CardContent>
        </Card>

        <!-- Branding -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Image class="h-5 w-5" />
              Branding
            </CardTitle>
            <CardDescription>Upload your logo and banner, choose accent color</CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label for="store_logo">Store Logo</Label>
                <Input 
                  id="store_logo" 
                  type="file" 
                  accept="image/*"
                  @change="handleLogoChange"
                />
                <div v-if="logoPreview" class="mt-2">
                  <img :src="logoPreview" alt="Logo preview" class="h-20 w-auto object-contain" />
                </div>
                <p v-if="form.errors.store_logo" class="text-sm text-red-500 mt-1">{{ form.errors.store_logo }}</p>
              </div>
              <div>
                <Label for="banner">Banner Image (Optional)</Label>
                <Input 
                  id="banner" 
                  type="file" 
                  accept="image/*"
                  @change="handleBannerChange"
                />
                <div v-if="bannerPreview" class="mt-2">
                  <img :src="bannerPreview" alt="Banner preview" class="h-32 w-full object-cover rounded" />
                </div>
                <p v-if="form.errors.banner" class="text-sm text-red-500 mt-1">{{ form.errors.banner }}</p>
              </div>
            </div>
            <div>
              <Label for="accent_color">Accent Color</Label>
              <div class="flex items-center gap-4">
                <Input 
                  id="accent_color" 
                  type="color" 
                  v-model="form.accent_color"
                  class="w-20 h-10"
                />
                <Input 
                  type="text" 
                  v-model="form.accent_color"
                  class="flex-1"
                  placeholder="#F68B1E"
                />
              </div>
              <div class="mt-2 flex gap-2">
                <button
                  v-for="color in accentColorPalette"
                  :key="color"
                  type="button"
                  @click="form.accent_color = color"
                  :class="[
                    'w-8 h-8 rounded-full border-2 transition-all',
                    form.accent_color === color ? 'border-gray-900 dark:border-white scale-110' : 'border-gray-300'
                  ]"
                  :style="{ backgroundColor: color }"
                />
              </div>
              <p v-if="form.errors.accent_color" class="text-sm text-red-500 mt-1">{{ form.errors.accent_color }}</p>
            </div>
          </CardContent>
        </Card>

        <!-- General Storefront Settings -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Settings class="h-5 w-5" />
              General Storefront Settings
            </CardTitle>
            <CardDescription>Shared colors and sections used across all themes</CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <!-- General Colors -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Theme Colors</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Primary Color</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="form.theme_settings.colors.primary" class="w-20" />
                    <Input type="text" v-model="form.theme_settings.colors.primary" class="flex-1" />
                  </div>
                </div>
                <div>
                  <Label>Secondary Color</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="form.theme_settings.colors.secondary" class="w-20" />
                    <Input type="text" v-model="form.theme_settings.colors.secondary" class="flex-1" />
                  </div>
                </div>
                <div>
                  <Label>Accent Color</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="form.theme_settings.colors.accent" class="w-20" />
                    <Input type="text" v-model="form.theme_settings.colors.accent" class="flex-1" />
                  </div>
                </div>
                <div>
                  <Label>Background Color</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="form.theme_settings.colors.background" class="w-20" />
                    <Input type="text" v-model="form.theme_settings.colors.background" class="flex-1" />
                  </div>
                </div>
                <div>
                  <Label>Text Color</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="form.theme_settings.colors.text" class="w-20" />
                    <Input type="text" v-model="form.theme_settings.colors.text" class="flex-1" />
                  </div>
                </div>
                <div class="md:col-span-2">
                  <Label>Header Background Color (All Themes)</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="featuredHeroHeaderBackground" class="w-20" />
                    <Input type="text" v-model="featuredHeroHeaderBackground" class="flex-1" placeholder="#FFFFFF" />
                  </div>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Used for the main header bar across all themes (home and category pages). Header image uploads (where available) will layer on top of this color.
                  </p>
                </div>
              </div>
            </div>

            <!-- Product Sections & Categories (Unified) -->
            <div class="pt-6">
              <div class="flex items-center justify-between mb-4">
                <div>
                  <h3 class="text-lg font-semibold">Product Sections & Categories</h3>
                  <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Create product sections that automatically become sidebar categories. Toggle active/inactive to control which sections appear on your homepage.
                  </p>
                </div>
                <Button
                  type="button"
                  size="sm"
                  @click="addCustomSection"
                  class="flex items-center gap-2"
                >
                  <Plus class="w-4 h-4" />
                  Add Section
                </Button>
              </div>

              <!-- Rows to show (applies to All Products + custom sections) -->
              <div class="mb-6 p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                <Label class="text-base font-medium">Rows to show per section</Label>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 mb-2">
                  Number of grid rows per page for All Products and custom sections. Remaining products use pagination.
                </p>
                <div class="max-w-md">
                  <select
                    v-model.number="form.theme_settings.sections.products_per_page"
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100"
                  >
                    <option v-for="opt in rowsOptions" :key="opt.value" :value="opt.value">
                      {{ opt.label }}
                    </option>
                  </select>
                </div>
              </div>

              <!-- All Products section (always present) -->
              <div class="mb-6 p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                <Label class="text-base font-medium">All Products</Label>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 mb-2">
                  Default section showing all your products. You can customize the title.
                </p>
                <div class="max-w-md">
                  <Label for="all_products_title">Section Title</Label>
                  <Input
                    id="all_products_title"
                    v-model="form.theme_settings.sections.all_products_title"
                    placeholder="All Products"
                    class="mt-1"
                  />
                </div>
              </div>

              <!-- Custom sections -->
              <div class="space-y-4">
                <div
                  v-for="(section, sectionIndex) in (form.theme_settings.custom_sections || [])"
                  :key="section.id || sectionIndex"
                  class="border rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50 space-y-4"
                >
                  <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                      <h4 class="font-semibold">{{ section.title || `Section ${sectionIndex + 1}` }}</h4>
                      <label class="flex items-center gap-2 cursor-pointer">
                        <input
                          type="checkbox"
                          v-model="section.active"
                          class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="text-sm" :class="section.active ? 'text-green-600 font-medium' : 'text-gray-500'">
                          {{ section.active ? 'Active' : 'Inactive' }}
                        </span>
                      </label>
                    </div>
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      @click="removeCustomSection(sectionIndex)"
                      class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                    >
                      <Trash2 class="w-4 h-4" />
                    </Button>
                  </div>
                  
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
                    <div>
                      <Label>Section Title</Label>
                      <Input 
                        v-model="section.title" 
                        placeholder="e.g. Best Sellers"
                        @input="syncSectionToCategory(sectionIndex)"
                        @blur="syncSectionToCategory(sectionIndex)"
                      />
                    </div>
                    <div>
                      <Label>Icon</Label>
                      <div class="flex gap-2">
                        <select
                          v-model="section.icon"
                          @change="syncSectionIconToCategory(sectionIndex)"
                          class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800"
                        >
                          <option v-for="icon in bootstrapIcons" :key="icon" :value="icon">{{ icon }}</option>
                        </select>
                        <div class="w-10 h-10 border border-gray-300 dark:border-gray-600 rounded-lg flex items-center justify-center bg-white dark:bg-gray-800 flex-shrink-0">
                          <i :class="`bi ${section.icon || 'bi-stars'} text-lg`"></i>
                        </div>
                      </div>
                    </div>
                    <div>
                      <Label>Subtitle (optional)</Label>
                      <Input v-model="section.subtitle" placeholder="Section subtitle" />
                    </div>
                    <div>
                      <Label>Slug (URL)</Label>
                      <Input 
                        v-model="section.slug" 
                        placeholder="best-sellers" 
                        class="font-mono text-sm"
                        @blur="syncSectionToCategory(sectionIndex)"
                      />
                    </div>
                    <div>
                      <Label>Card Style</Label>
                      <select
                        v-model="section.card_style"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800"
                      >
                        <option value="classic">Classic card</option>
                        <option value="overlay">Image with text overlay</option>
                        <option value="minimal">Minimal card</option>
                      </select>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Change anytime; applies to this section only.</p>
                    </div>
                    <div>
                      <Label>Display Type</Label>
                      <select
                        v-model="section.display_type"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800"
                      >
                        <option value="3-column">3 Column (Default - 3 products)</option>
                        <option value="2-column">2 Column (2 products)</option>
                        <option value="slider">Product Slider (All products sliding)</option>
                      </select>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Controls how products are displayed in this section.</p>
                    </div>
                  </div>
                  <div>
                    <Label class="mb-2 block">Products in this section</Label>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                      Products in this section will automatically appear in the sidebar category with the same name.
                    </p>
                    <div class="flex flex-wrap gap-2 mb-2">
                      <span
                        v-for="productId in (section.products || [])"
                        :key="productId"
                        class="px-3 py-1 bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 rounded-full text-sm flex items-center gap-2"
                      >
                        {{ getProductNameById(productId) }}
                        <button
                          type="button"
                          @click="removeProductFromCustomSection(sectionIndex, productId)"
                          class="hover:text-indigo-900 dark:hover:text-indigo-100"
                        >
                          ×
                        </button>
                      </span>
                    </div>
                    <select
                      @change="addProductToCustomSection(sectionIndex, $event)"
                      class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm bg-white dark:bg-gray-800"
                    >
                      <option value="">Select a product to add...</option>
                      <option
                        v-for="product in getAvailableProductsForCustomSection(section)"
                        :key="product.id"
                        :value="product.id"
                      >
                        {{ product.name }} — {{ new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(product.sale_price || product.price) }}
                      </option>
                    </select>
                  </div>
                </div>
                <p v-if="!(form.theme_settings.custom_sections || []).length" class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">
                  No product sections yet. Add one to create a section that will automatically appear as a category in your sidebar.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Theme Customization - Eco Fresh -->
        <Card v-if="form.store_design === 'eco_fresh'">
          <CardHeader>
            <button
              type="button"
              @click="showEcoFreshCustomization = !showEcoFreshCustomization"
              class="flex items-center justify-between w-full"
            >
              <CardTitle class="flex items-center gap-2">
                <Settings class="h-5 w-5" />
                Eco Fresh Theme Customization
              </CardTitle>
              <ChevronDown v-if="!showEcoFreshCustomization" class="h-5 w-5" />
              <ChevronUp v-else class="h-5 w-5" />
            </button>
            <CardDescription>Customize all sections, texts, colors, and content of your Eco Fresh theme</CardDescription>
          </CardHeader>
          <CardContent v-show="showEcoFreshCustomization" class="space-y-6">
            <!-- Top Utility Bar -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Top Utility Bar</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Address</Label>
                  <Input v-model="form.theme_settings.top_bar.address" />
                </div>
                <div>
                  <Label>Order Tracking Text</Label>
                  <Input v-model="form.theme_settings.top_bar.order_tracking_text" />
                </div>
                <div>
                  <Label>Promo Text</Label>
                  <Input v-model="form.theme_settings.top_bar.promo_text" />
                </div>
                <div>
                  <Label>Background Color</Label>
                  <div class="flex gap-2">
                    <Input type="color" v-model="form.theme_settings.top_bar.background_color" class="w-20" />
                    <Input type="text" v-model="form.theme_settings.top_bar.background_color" class="flex-1" />
                  </div>
                </div>
              </div>
            </div>

            <!-- Header Navigation -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Header Navigation Menu</h3>
                <Button type="button" size="sm" @click="addNavItem('eco_fresh')" class="flex items-center gap-2">
                  <Plus class="w-4 h-4" />
                  Add Item
                </Button>
              </div>
              <div class="space-y-3">
                <div
                  v-for="(item, index) in form.theme_settings.header.navigation_items"
                  :key="index"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                      <Label>Label</Label>
                      <Input v-model="item.label" />
                    </div>
                    <div>
                      <Label>Link URL</Label>
                      <Input v-model="item.href" />
                    </div>
                    <div class="flex items-end">
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeNavItem('eco_fresh', index)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                      >
                        <Trash2 class="w-4 h-4" />
                      </Button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Hero Section -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Hero Banner Section</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Title Line 1</Label>
                  <Input v-model="form.theme_settings.hero.title_line1" />
                </div>
                <div>
                  <Label>Title Line 2</Label>
                  <Input v-model="form.theme_settings.hero.title_line2" />
                </div>
                <div class="md:col-span-2">
                  <Label>Description</Label>
                  <Textarea v-model="form.theme_settings.hero.description" rows="3" />
                </div>
                <div>
                  <Label>Button Text</Label>
                  <Input v-model="form.theme_settings.hero.button_text" />
                </div>
                <div>
                  <Label>Hero Image</Label>
                  <Input type="file" accept="image/*" @change="handleEcoHeroImageChange" />
                  <div v-if="ecoHeroImagePreview" class="mt-2">
                    <img :src="ecoHeroImagePreview" alt="Hero preview" class="h-32 w-full object-cover rounded" />
                  </div>
                </div>
                <div>
                  <Label>Small Decorative Image</Label>
                  <Input type="file" accept="image/*" @change="handleEcoSmallImageChange" />
                  <div v-if="ecoSmallImagePreview" class="mt-2">
                    <img :src="ecoSmallImagePreview" alt="Small image preview" class="h-24 w-full object-cover rounded" />
                  </div>
                </div>
              </div>
            </div>

            <!-- Featured Categories -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Featured Categories</h3>
                <div class="flex gap-2">
                  <Button type="button" size="sm" @click="addEcoCategory" class="flex items-center gap-2">
                    <Plus class="w-4 h-4" />
                    Add Category
                  </Button>
                </div>
              </div>
              <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Section Title</Label>
                  <Input v-model="form.theme_settings.featured_categories.title" />
                </div>
                <div>
                  <Label>View All Text</Label>
                  <Input v-model="form.theme_settings.featured_categories.view_all_text" />
                </div>
              </div>
              <div class="space-y-3">
                <div
                  v-for="(category, index) in form.theme_settings.featured_categories.categories"
                  :key="index"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                      <Label>Category Name</Label>
                      <Input v-model="category.name" />
                    </div>
                    <div>
                      <Label>Product Count</Label>
                      <Input type="number" v-model.number="category.count" />
                    </div>
                    <div>
                      <Label>Category Image</Label>
                      <Input type="file" accept="image/*" @change="(e) => handleEcoCategoryImageChange(e, index)" />
                      <div v-if="ecoCategoryPreviews[index]" class="mt-2">
                        <img :src="ecoCategoryPreviews[index]" alt="Category preview" class="h-20 w-full object-cover rounded" />
                      </div>
                    </div>
                    <div class="flex items-end">
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeEcoCategory(index)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                      >
                        <Trash2 class="w-4 h-4" />
                      </Button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Promotional Banners -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Promotional Banners (2 Banners)</h3>
              <div class="space-y-4">
                <div
                  v-for="(banner, index) in form.theme_settings.promotional_banners"
                  :key="index"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <h4 class="font-semibold mb-3">Banner {{ index + 1 }}</h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <Label>Title</Label>
                      <Input v-model="banner.title" />
                    </div>
                    <div>
                      <Label>Button Text</Label>
                      <Input v-model="banner.button_text" />
                    </div>
                    <div>
                      <Label>Gradient From Color</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="banner.background_gradient_from" class="w-20" />
                        <Input type="text" v-model="banner.background_gradient_from" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Gradient To Color</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="banner.background_gradient_to" class="w-20" />
                        <Input type="text" v-model="banner.background_gradient_to" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Banner Image</Label>
                      <Input type="file" accept="image/*" @change="(e) => handleEcoPromoBannerImageChange(e, index)" />
                      <div v-if="ecoPromoBannerPreviews[index]" class="mt-2">
                        <img :src="ecoPromoBannerPreviews[index]" alt="Banner preview" class="h-24 w-full object-cover rounded" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Featured Products Section -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Featured Products Section</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Section Title</Label>
                  <Input v-model="form.theme_settings.featured_products.title" />
                </div>
                <div>
                  <Label>Badge Text</Label>
                  <Input v-model="form.theme_settings.featured_products.badge_text" />
                </div>
                <div class="md:col-span-2">
                  <Label>Filter Tabs (comma separated)</Label>
                  <Input v-model="filterTabsInput" @input="updateFilterTabs" placeholder="Show all, Food, Fruits, Season, Meat, Health" />
                  <p class="text-xs text-gray-500 mt-1">Enter filter names separated by commas</p>
                </div>
              </div>
            </div>

            <!-- Deals Section -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Deals Section</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Section Title</Label>
                  <Input v-model="form.theme_settings.deals_section.title" />
                </div>
                <div>
                  <Label>Badge Text</Label>
                  <Input v-model="form.theme_settings.deals_section.badge_text" />
                </div>
              </div>
            </div>

            <!-- Top Rated & Best Seller -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Top Rated & Best Seller Section</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Top Rated Title</Label>
                  <Input v-model="form.theme_settings.top_rated_section.title" />
                </div>
                <div>
                  <Label>Best Seller Title</Label>
                  <Input v-model="form.theme_settings.best_seller_section.title" />
                </div>
                <div class="md:col-span-2">
                  <h4 class="font-medium mb-2">Mid-Page Promotional Banner</h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <Label>Title</Label>
                      <Input v-model="form.theme_settings.promotional_banner_mid.title" />
                    </div>
                    <div>
                      <Label>Button Text</Label>
                      <Input v-model="form.theme_settings.promotional_banner_mid.button_text" />
                    </div>
                    <div>
                      <Label>Gradient From</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="form.theme_settings.promotional_banner_mid.background_gradient_from" class="w-20" />
                        <Input type="text" v-model="form.theme_settings.promotional_banner_mid.background_gradient_from" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Gradient To</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="form.theme_settings.promotional_banner_mid.background_gradient_to" class="w-20" />
                        <Input type="text" v-model="form.theme_settings.promotional_banner_mid.background_gradient_to" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Banner Image</Label>
                      <Input type="file" accept="image/*" @change="handleEcoMidBannerImageChange" />
                      <div v-if="ecoMidBannerPreview" class="mt-2">
                        <img :src="ecoMidBannerPreview" alt="Banner preview" class="h-24 w-full object-cover rounded" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Trending Section -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Trending Products Section</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Section Title</Label>
                  <Input v-model="form.theme_settings.trending_section.title" />
                </div>
                <div class="md:col-span-2">
                  <h4 class="font-medium mb-2">Promotional Banner</h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <Label>Badge Text</Label>
                      <Input v-model="form.theme_settings.trending_section.promotional_banner.badge_text" />
                    </div>
                    <div>
                      <Label>Title</Label>
                      <Input v-model="form.theme_settings.trending_section.promotional_banner.title" />
                    </div>
                    <div>
                      <Label>Button Text</Label>
                      <Input v-model="form.theme_settings.trending_section.promotional_banner.button_text" />
                    </div>
                    <div>
                      <Label>Gradient From</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="form.theme_settings.trending_section.promotional_banner.background_gradient_from" class="w-20" />
                        <Input type="text" v-model="form.theme_settings.trending_section.promotional_banner.background_gradient_from" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Gradient To</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="form.theme_settings.trending_section.promotional_banner.background_gradient_to" class="w-20" />
                        <Input type="text" v-model="form.theme_settings.trending_section.promotional_banner.background_gradient_to" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Banner Image</Label>
                      <Input type="file" accept="image/*" @change="handleEcoTrendingBannerImageChange" />
                      <div v-if="ecoTrendingBannerPreview" class="mt-2">
                        <img :src="ecoTrendingBannerPreview" alt="Banner preview" class="h-24 w-full object-cover rounded" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Service Features -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Service Features</h3>
                <Button type="button" size="sm" @click="addEcoServiceFeature" class="flex items-center gap-2">
                  <Plus class="w-4 h-4" />
                  Add Feature
                </Button>
              </div>
              <div class="space-y-3">
                <div
                  v-for="(feature, index) in form.theme_settings.service_features"
                  :key="index"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                      <Label>Icon (Lucide icon name)</Label>
                      <Input v-model="feature.icon" placeholder="Truck, Phone, Shield, etc." />
                    </div>
                    <div>
                      <Label>Title</Label>
                      <Input v-model="feature.title" />
                    </div>
                    <div>
                      <Label>Description</Label>
                      <Input v-model="feature.description" />
                    </div>
                    <div class="flex items-end">
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeEcoServiceFeature(index)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                      >
                        <Trash2 class="w-4 h-4" />
                      </Button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Footer -->
            <div>
              <h3 class="text-lg font-semibold mb-4">Footer Content</h3>
              <div class="space-y-4">
                <div>
                  <Label>Store Description</Label>
                  <Textarea v-model="form.theme_settings.footer.store_description" rows="2" />
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div>
                    <Label>Address</Label>
                    <Input v-model="form.theme_settings.footer.contacts.address" />
                  </div>
                  <div>
                    <Label>Email</Label>
                    <Input v-model="form.theme_settings.footer.contacts.email" type="email" />
                  </div>
                  <div>
                    <Label>Phone</Label>
                    <Input v-model="form.theme_settings.footer.contacts.phone" />
                  </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <Label>Facebook URL</Label>
                    <Input v-model="form.theme_settings.footer.social_links.facebook" />
                  </div>
                  <div>
                    <Label>Twitter URL</Label>
                    <Input v-model="form.theme_settings.footer.social_links.twitter" />
                  </div>
                  <div>
                    <Label>LinkedIn URL</Label>
                    <Input v-model="form.theme_settings.footer.social_links.linkedin" />
                  </div>
                  <div>
                    <Label>Pinterest URL</Label>
                    <Input v-model="form.theme_settings.footer.social_links.pinterest" />
                  </div>
                </div>
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <Label>Useful Pages</Label>
                    <Button type="button" size="sm" @click="addEcoFooterPage" class="flex items-center gap-1">
                      <Plus class="w-3 h-3" />
                      Add
                    </Button>
                  </div>
                  <div class="space-y-2">
                    <div
                      v-for="(page, index) in form.theme_settings.footer.useful_pages"
                      :key="index"
                      class="flex gap-2"
                    >
                      <Input v-model="page.label" placeholder="Label" class="flex-1" />
                      <Input v-model="page.href" placeholder="URL" class="flex-1" />
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeEcoFooterPage(index)"
                        class="text-red-600"
                      >
                        <Trash2 class="w-3 h-3" />
                      </Button>
                    </div>
                  </div>
                </div>
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <Label>Help Center Links</Label>
                    <Button type="button" size="sm" @click="addEcoHelpLink" class="flex items-center gap-1">
                      <Plus class="w-3 h-3" />
                      Add
                    </Button>
                  </div>
                  <div class="space-y-2">
                    <div
                      v-for="(link, index) in form.theme_settings.footer.help_center"
                      :key="index"
                      class="flex gap-2"
                    >
                      <Input v-model="link.label" placeholder="Label" class="flex-1" />
                      <Input v-model="link.href" placeholder="URL" class="flex-1" />
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeEcoHelpLink(index)"
                        class="text-red-600"
                      >
                        <Trash2 class="w-3 h-3" />
                      </Button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </CardContent>
        </Card>

        <!-- Theme Customization - Featured Hero -->
        <Card v-if="form.store_design === 'featured_hero'">
          <CardHeader>
            <button
              type="button"
              @click="showThemeCustomization = !showThemeCustomization"
              class="flex items-center justify-between w-full"
            >
              <CardTitle class="flex items-center gap-2">
                <Settings class="h-5 w-5" />
                Featured Hero Theme Customization
              </CardTitle>
              <ChevronDown v-if="!showThemeCustomization" class="h-5 w-5" />
              <ChevronUp v-else class="h-5 w-5" />
            </button>
            <CardDescription>Customize all sections, texts, colors, and content of your Featured Hero theme</CardDescription>
          </CardHeader>
          <CardContent v-show="showThemeCustomization" class="space-y-6">
            <!-- Hero Section -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Hero Banner Section</h3>
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  @click="restoreHeroToDefault"
                  class="flex items-center gap-2"
                >
                  <RotateCcw class="w-4 h-4" />
                  Restore to Default
                </Button>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Subtitle</Label>
                  <Input v-model="form.theme_settings.hero.subtitle" placeholder="Up to 70% of on Black Friday" />
                </div>
                <div>
                  <Label>Button Text</Label>
                  <Input v-model="form.theme_settings.hero.button_text" placeholder="Buy Now" />
                </div>
                <div>
                  <Label>Title Line 1</Label>
                  <Input v-model="form.theme_settings.hero.title_line1" placeholder="TRENDY" />
                </div>
                <div>
                  <Label>Title Line 2</Label>
                  <Input v-model="form.theme_settings.hero.title_line2" placeholder="FASHION" />
                </div>
                <div>
                  <Label>Title Line 3</Label>
                  <Input v-model="form.theme_settings.hero.title_line3" placeholder="COLLECTION" />
                </div>
                <div>
                  <Label>Hero Image</Label>
                  <Input type="file" accept="image/*" @change="handleHeroImageChange" />
                  <div v-if="heroImagePreview" class="mt-2">
                    <img :src="heroImagePreview" alt="Hero preview" class="h-32 w-full object-cover rounded" />
                  </div>
                  <div v-else-if="form.theme_settings.hero.image && typeof form.theme_settings.hero.image === 'string'" class="mt-2">
                    <img :src="resolveThemeImageUrl(form.theme_settings.hero.image)" alt="Current hero image" class="h-32 w-full object-cover rounded" />
                  </div>
                </div>
              </div>
            </div>

            <!-- Header -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Header</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Header background</Label>
                  <div class="flex gap-2 items-center mt-1">
                    <Input type="color" v-model="featuredHeroHeaderBackground" class="w-20 h-10 p-1" />
                    <Input type="text" v-model="featuredHeroHeaderBackground" class="flex-1" placeholder="#FFFFFF" />
                  </div>
                  <p class="text-xs text-gray-500 mt-1">Background color of the storefront header (top bar and nav).</p>
                </div>
              </div>
            </div>

            <!-- Promotional Banners -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Promotional Banners (4 Banners)</h3>
              <div class="space-y-4">
                <div
                  v-for="(banner, index) in form.theme_settings.promotional_banners"
                  :key="index"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <h4 class="font-semibold mb-3">Banner {{ index + 1 }}</h4>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <Label>Title</Label>
                      <Input v-model="banner.title" />
                    </div>
                    <div>
                      <Label>Subtitle</Label>
                      <Input v-model="banner.subtitle" />
                    </div>
                    <div>
                      <Label>Button Text</Label>
                      <Input v-model="banner.button" />
                    </div>
                    <div>
                      <Label>Background Color</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="banner.bg_color" class="w-20" />
                        <Input type="text" v-model="banner.bg_color" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Text Color</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="banner.text_color" class="w-20" />
                        <Input type="text" v-model="banner.text_color" class="flex-1" />
                      </div>
                    </div>
                    <div>
                      <Label>Banner Image</Label>
                      <Input type="file" accept="image/*" @change="(e) => handlePromoBannerImageChange(e, index)" />
                      <div v-if="promoBannerPreviews[index]" class="mt-2">
                        <img :src="promoBannerPreviews[index]" alt="Banner preview" class="h-24 w-full object-cover rounded" />
                      </div>
                      <div v-else-if="banner.image && typeof banner.image === 'string'" class="mt-2">
                        <img :src="resolveThemeImageUrl(banner.image)" alt="Current banner image" class="h-24 w-full object-cover rounded" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Section Titles -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Section Titles & Subtitles</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Featured Item Title</Label>
                  <Input v-model="form.theme_settings.sections.featured_title" />
                </div>
                <div>
                  <Label>Bestsellers Title</Label>
                  <Input v-model="form.theme_settings.sections.bestsellers_title" />
                </div>
                <div>
                  <Label>Bestsellers Subtitle</Label>
                  <Input v-model="form.theme_settings.sections.bestsellers_subtitle" />
                </div>
                <div>
                  <Label>New Arrivals Title</Label>
                  <Input v-model="form.theme_settings.sections.new_arrivals_title" />
                </div>
                <div>
                  <Label>New Arrivals Subtitle</Label>
                  <Input v-model="form.theme_settings.sections.new_arrivals_subtitle" />
                </div>
                <div>
                  <Label>Top Rated Title</Label>
                  <Input v-model="form.theme_settings.sections.top_rated_title" />
                </div>
                <div>
                  <Label>Top Rated Subtitle</Label>
                  <Input v-model="form.theme_settings.sections.top_rated_subtitle" />
                </div>
                <div>
                  <Label>Special Offer Title</Label>
                  <Input v-model="form.theme_settings.sections.special_offer_title" />
                </div>
                <div>
                  <Label>Special Offer Subtitle</Label>
                  <Textarea v-model="form.theme_settings.sections.special_offer_subtitle" rows="2" />
                </div>
                <div>
                  <Label>Special Offer Button</Label>
                  <Input v-model="form.theme_settings.sections.special_offer_button" />
                </div>
              </div>
            </div>

            <!-- Footer Content -->
            <div>
              <h3 class="text-lg font-semibold mb-4">Footer Content</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                  <Label>Footer Description</Label>
                  <Textarea v-model="form.theme_settings.footer.description" rows="3" />
                </div>
                <div>
                  <Label>Address</Label>
                  <Input v-model="form.theme_settings.footer.address" />
                </div>
                <div>
                  <Label>Phone</Label>
                  <Input v-model="form.theme_settings.footer.phone" />
                </div>
                <div>
                  <Label>Email</Label>
                  <Input v-model="form.theme_settings.footer.email" type="email" />
                </div>
                <div>
                  <Label>Business Hours</Label>
                  <Input v-model="form.theme_settings.footer.hours" />
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Motif Theme Customization -->
        <Card v-if="form.store_design === 'motif'">
          <CardHeader>
            <button
              type="button"
              @click="showMotifCustomization = !showMotifCustomization"
              class="flex items-center justify-between w-full"
            >
              <CardTitle class="flex items-center gap-2">
                <Settings class="h-5 w-5" />
                Motif Theme Customization
              </CardTitle>
              <ChevronDown v-if="!showMotifCustomization" class="h-5 w-5" />
              <ChevronUp v-else class="h-5 w-5" />
            </button>
            <CardDescription>Customize hero slider, hot deals, and other sections of your Motif theme</CardDescription>
          </CardHeader>
          <CardContent v-show="showMotifCustomization" class="space-y-6">
            <!-- Motif Hero Slider Settings -->
            <div class="rounded-xl border-2 border-pink-200 dark:border-pink-800 bg-pink-50/30 dark:bg-pink-900/10 p-4 mb-6">
              <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                <Image class="w-5 h-5 text-pink-600" />
                Hero Slider Settings
              </h3>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Upload images or use the Banner Customizer. <strong>Recommended dimensions:</strong>
                <br />
                <span class="font-mono text-xs bg-white dark:bg-gray-800 px-2 py-1 rounded">Desktop: {{ MOTIF_HERO_DESKTOP_W }} × {{ MOTIF_HERO_DESKTOP_H }}px</span>
                <span class="mx-2">|</span>
                <span class="font-mono text-xs bg-white dark:bg-gray-800 px-2 py-1 rounded">Mobile: {{ MOTIF_HERO_MOBILE_W }} × {{ MOTIF_HERO_MOBILE_H }}px</span>
                <br />
                <span class="text-xs text-gray-500">Upload exact dimensions for best results. With 2+ slides, a slider with auto-advance will appear.</span>
              </p>

              <!-- Option 1: Banner Customizer -->
              <div class="rounded-lg border border-pink-200 dark:border-pink-700 bg-white dark:bg-gray-800/50 p-4 mb-4">
                <h4 class="font-semibold flex items-center gap-2 mb-2">
                  <Paintbrush class="w-4 h-4 text-pink-600" />
                  Option A: Banner Customizer
                </h4>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                  Design a custom banner with text, images, and buttons. Save it, then activate below.
                </p>
                <Link
                  :href="motifHeroCustomizerUrl"
                  class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-pink-600 hover:bg-pink-700 text-white font-semibold text-sm"
                >
                  <Paintbrush class="w-4 h-4" />
                  Open Banner Customizer
                </Link>
                <div v-if="(motifHeroBanners || []).length > 0" class="mt-4 space-y-2">
                  <p class="text-sm font-medium">Saved banners — activate to show:</p>
                  <div
                    v-for="b in (motifHeroBanners || [])"
                    :key="b.id"
                    class="flex items-center justify-between gap-3 py-2 px-3 rounded-lg bg-gray-50 dark:bg-gray-800 border"
                  >
                    <span class="font-medium truncate">{{ b.title || 'Untitled' }}</span>
                    <div class="flex gap-2">
                      <Button
                        v-if="String(motifHeroActiveBannerId) === String(b.id)"
                        size="sm"
                        disabled
                        class="bg-green-600 text-white"
                      >
                        Active
                      </Button>
                      <Button v-else size="sm" @click="activateMotifHeroBanner(b.id)">Activate</Button>
                    </div>
                  </div>
                </div>
                <Button
                  v-if="motifHeroActiveBannerId"
                  variant="outline"
                  size="sm"
                  class="mt-2 text-amber-600 hover:text-amber-700"
                  @click="deactivateMotifHeroBanner"
                >
                  Deactivate customizer banner (use uploaded images)
                </Button>
              </div>

              <!-- Option 2: Upload Slider Images -->
              <div class="rounded-lg border border-pink-200 dark:border-pink-700 bg-white dark:bg-gray-800/50 p-4">
                <h4 class="font-semibold flex items-center gap-2 mb-2">
                  <Image class="w-4 h-4 text-pink-600" />
                  Option B: Upload Slider Images
                </h4>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                  Upload images directly. Add multiple for a slider. Desktop image is required; mobile is optional (desktop will be used if omitted).
                </p>
                <Button
                  type="button"
                  size="sm"
                  :disabled="(form.theme_settings.hero_slides || []).length >= MOTIF_HERO_SLIDES_MAX"
                  @click="addMotifHeroSlide"
                  class="mb-4"
                >
                  <Plus class="w-4 h-4 mr-2" />
                  Add Slide
                </Button>
                <div class="space-y-4">
                  <div
                    v-for="(slide, idx) in (form.theme_settings.hero_slides || [])"
                    :key="'heroslide-' + idx"
                    class="border rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50"
                  >
                    <div class="flex justify-between items-center mb-3">
                      <h5 class="font-medium">Slide {{ idx + 1 }}</h5>
                      <Button type="button" variant="outline" size="sm" @click="removeMotifHeroSlide(idx)" class="text-red-600">
                        <Trash2 class="w-4 h-4" />
                      </Button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div>
                        <Label>Desktop image ({{ MOTIF_HERO_DESKTOP_W }}×{{ MOTIF_HERO_DESKTOP_H }}px) *</Label>
                        <input
                          type="file"
                          accept="image/*"
                          class="mt-1 block w-full text-sm"
                          @change="handleMotifHeroSlideDesktop($event, idx)"
                        />
                        <div v-if="motifHeroSlidePreviews[idx]?.desktop || resolveThemeImageUrl(slide.image)" class="mt-2 h-24 rounded overflow-hidden bg-gray-200">
                          <img :src="motifHeroSlidePreviews[idx]?.desktop || resolveThemeImageUrl(slide.image)" alt="Desktop" class="h-full w-full object-cover" />
                        </div>
                      </div>
                      <div>
                        <Label>Mobile image ({{ MOTIF_HERO_MOBILE_W }}×{{ MOTIF_HERO_MOBILE_H }}px) — optional</Label>
                        <input
                          type="file"
                          accept="image/*"
                          class="mt-1 block w-full text-sm"
                          @change="handleMotifHeroSlideMobile($event, idx)"
                        />
                        <div v-if="motifHeroSlidePreviews[idx]?.mobile || resolveThemeImageUrl(slide.image_mobile)" class="mt-2 h-20 rounded overflow-hidden bg-gray-200">
                          <img :src="motifHeroSlidePreviews[idx]?.mobile || resolveThemeImageUrl(slide.image_mobile)" alt="Mobile" class="h-full w-full object-cover" />
                        </div>
                      </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
                      <div>
                        <Label>Title</Label>
                        <Input v-model="slide.title_line1" placeholder="e.g. Summer Sale" />
                      </div>
                      <div>
                        <Label>Subtitle</Label>
                        <Input v-model="slide.title_line2" placeholder="e.g. Up to 50% off" />
                      </div>
                      <div>
                        <Label>Button text</Label>
                        <Input v-model="slide.button_text" placeholder="Explore" />
                      </div>
                      <div>
                        <Label>Link</Label>
                        <Input v-model="slide.link" placeholder="#products" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Hot Deals Section: up to 10 product cards, each links to product detail -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Hot Deals (Product Cards)</h3>
                <Button
                  type="button"
                  size="sm"
                  :disabled="(form.theme_settings.hot_deals || []).length >= MOTIF_HOT_DEALS_MAX"
                  @click="addMotifHotDeal"
                  class="flex items-center gap-2"
                >
                  <Plus class="w-4 h-4" />
                  Add Card
                </Button>
              </div>
              <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Add up to 10 product cards. Each card shows a product you select; "Shop Now" links to that product’s detail page. You can edit, delete, and reorder cards.</p>
              <div class="space-y-4">
                <div
                  v-for="(deal, index) in form.theme_settings.hot_deals || []"
                  :key="'hotdeal-' + index"
                  class="border rounded-lg p-4 bg-gray-50 dark:bg-gray-800/50"
                >
                  <div class="flex items-center justify-between mb-3">
                    <h4 class="font-semibold flex items-center gap-2">
                      <Edit2 class="w-4 h-4 text-gray-500" />
                      Card {{ index + 1 }}
                    </h4>
                    <div class="flex gap-2">
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeMotifHotDeal(index)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                      >
                        <Trash2 class="w-4 h-4" />
                        Delete
                      </Button>
                    </div>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                      <Label>Product <span class="text-red-500">*</span></Label>
                      <select
                        v-model="deal.product_id"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                      >
                        <option :value="null">— Select a product —</option>
                        <option
                          v-for="p in vendorProducts"
                          :key="p.id"
                          :value="p.id"
                        >
                          {{ p.name }} {{ p.sku ? `(${p.sku})` : '' }}
                        </option>
                      </select>
                      <p class="text-xs text-gray-500 mt-1">The card image and link come from this product.</p>
                    </div>
                    <div v-if="deal.product_id" class="md:col-span-2 flex items-center gap-4 p-3 rounded-lg bg-white dark:bg-gray-800 border">
                      <img
                        :src="(vendorProducts.find(p => String(p.id) === String(deal.product_id)) || {}).image"
                        alt="Product"
                        class="h-16 w-16 object-cover rounded"
                      />
                      <div>
                        <p class="font-medium">{{ (vendorProducts.find(p => String(p.id) === String(deal.product_id)) || {}).name }}</p>
                        <p class="text-sm text-gray-500">This image and product will show on the card.</p>
                      </div>
                    </div>
                    <div>
                      <Label>Card title (optional)</Label>
                      <Input v-model="deal.title" placeholder="Leave empty to use product name" />
                    </div>
                    <div>
                      <Label>Button text</Label>
                      <Input v-model="deal.button_text" placeholder="Shop Now" />
                    </div>
                    <div>
                      <Label>Card background color</Label>
                      <div class="flex gap-2">
                        <Input type="color" v-model="deal.bg_color" class="w-20 h-10" />
                        <Input type="text" v-model="deal.bg_color" class="flex-1" placeholder="#EF4444" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Section Titles -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Section Titles</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <Label>Featured Products Title</Label>
                  <Input v-model="form.theme_settings.sections.featured_title" />
                </div>
                <div>
                  <Label>Bestsellers Title</Label>
                  <Input v-model="form.theme_settings.sections.bestsellers_title" />
                </div>
                <div>
                  <Label>Bestsellers Subtitle</Label>
                  <Input v-model="form.theme_settings.sections.bestsellers_subtitle" />
                </div>
                <div>
                  <Label>New Arrivals Title</Label>
                  <Input v-model="form.theme_settings.sections.new_arrivals_title" />
                </div>
                <div>
                  <Label>New Arrivals Subtitle</Label>
                  <Input v-model="form.theme_settings.sections.new_arrivals_subtitle" />
                </div>
                <div>
                  <Label>All Products Title</Label>
                  <Input v-model="form.theme_settings.sections.all_products_title" />
                </div>
                <div>
                  <Label>Products Per Page</Label>
                  <Input type="number" v-model.number="form.theme_settings.sections.products_per_page" min="4" max="48" />
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <div class="flex justify-end gap-2">
          <Button 
            type="button" 
            variant="outline" 
            @click="() => router.visit('/vendor/dashboard')"
          >
            Cancel
          </Button>
          <Button 
            type="submit" 
            :disabled="form.processing"
            class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white"
          >
            {{ form.processing ? 'Saving...' : 'Save Changes' }}
          </Button>
        </div>
      </form>
    </div>
  </VendorDashboardLayout>
</template>

