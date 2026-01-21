<script setup>
import { ref, computed, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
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
import { Palette, Image, Store, Eye, Settings, ChevronDown, ChevronUp, Plus, Trash2, Edit2, RotateCcw } from 'lucide-vue-next'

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
      sidebar_categories: [
        { name: 'Fashion Collection', icon: 'bi-bag', hasSub: true, active: false },
        { name: 'Electronics Item', icon: 'bi-tv', hasSub: true, active: true },
        { name: 'Home Applicance', icon: 'bi-house', hasSub: true, active: false },
        { name: 'Kitchen Item', icon: 'bi-egg-fried', hasSub: true, active: false },
        { name: 'Furniture', icon: 'bi-chair', hasSub: true, active: false },
        { name: 'Food', icon: 'bi-basket', hasSub: true, active: false },
        { name: 'Gadgets', icon: 'bi-watch', hasSub: true, active: false },
        { name: 'Toys and Games', icon: 'bi-controller', hasSub: true, active: false },
        { name: 'Health & beauty', icon: 'bi-gem', hasSub: true, active: false },
      ],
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
      },
      footer: {
        description: props.vendor.store_description || 'Your trusted online marketplace for quality products. Shop with confidence and enjoy the best deals.',
        address: '123 Shopping Street, City, Country',
        phone: '+1 (234) 567-8900',
        email: `support@${props.vendor.store_slug || 'store'}.com`,
        hours: 'Mon - Sat: 9:00 AM - 8:00 PM',
      },
      section_products: {
        featured: [],
        bestsellers: [],
        new_arrivals: [],
        top_rated: [],
      },
      custom_sections: [],
    }
  }
  return {}
}

const themeSettings = ref(
  props.vendor.theme_settings && typeof props.vendor.theme_settings === 'object' 
    ? props.vendor.theme_settings 
    : getDefaultThemeSettings(props.vendor.store_design || 'classic_grid')
)

const defaultThemeSettings = getDefaultThemeSettings(props.vendor.store_design || 'classic_grid')
if (!themeSettings.value.colors && defaultThemeSettings.colors) {
  themeSettings.value = {
    ...defaultThemeSettings,
    ...themeSettings.value,
    colors: themeSettings.value.colors || defaultThemeSettings.colors
  }
}

// Initialize filter tabs input ref before using it
const filterTabsInput = ref('')

const form = useForm({
  store_name: props.vendor.store_name || '',
  store_slug: props.vendor.store_slug || '',
  store_description: props.vendor.store_description || '',
  store_logo: null,
  store_design: props.vendor.store_design || 'classic_grid',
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
  if (newTheme === 'eco_fresh' || newTheme === 'featured_hero') {
    const defaultSettings = getDefaultThemeSettings(newTheme)
    // Merge with existing settings if they exist, preserving user customizations
    if (form.theme_settings && Object.keys(form.theme_settings).length > 0) {
      if (newTheme === 'featured_hero') {
        form.theme_settings = {
          ...defaultSettings,
          ...form.theme_settings,
          colors: form.theme_settings.colors || defaultSettings.colors,
          sidebar_categories: form.theme_settings.sidebar_categories || defaultSettings.sidebar_categories,
          section_products: form.theme_settings.section_products || defaultSettings.section_products,
          custom_sections: form.theme_settings.custom_sections || defaultSettings.custom_sections
        }
      } else {
        form.theme_settings = {
          ...defaultSettings,
          ...form.theme_settings,
          colors: form.theme_settings.colors || defaultSettings.colors
        }
      }
    } else {
      form.theme_settings = defaultSettings
    }
    themeSettings.value = form.theme_settings
    
    // Initialize filter tabs input for eco_fresh
    if (newTheme === 'eco_fresh' && form.theme_settings.featured_products) {
      filterTabsInput.value = form.theme_settings.featured_products.filter_tabs.join(', ')
    }
  }
})

const logoPreview = ref(props.vendor.store_logo || null)
const bannerPreview = ref(props.vendor.banner || null)
const showThemeCustomization = ref(false)
const showEcoFreshCustomization = ref(false)
const heroImagePreview = ref(null)
const promoBannerPreviews = ref([null, null, null, null])

// Eco Fresh theme image previews
const ecoHeroImagePreview = ref(null)
const ecoSmallImagePreview = ref(null)
const ecoCategoryPreviews = ref([])
const ecoPromoBannerPreviews = ref([null, null])
const ecoMidBannerPreview = ref(null)
const ecoTrendingBannerPreview = ref(null)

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

const isProductSelected = (section, productId) => {
  const selected = form.theme_settings.section_products?.[section] || []
  return selected.some(id => normalizeId(id) === normalizeId(productId))
}

const getAvailableProducts = (section) => {
  return vendorProducts.value.filter(product => !isProductSelected(section, product.id))
}

const addCustomSection = () => {
  if (!form.theme_settings.custom_sections) {
    form.theme_settings.custom_sections = []
  }
  form.theme_settings.custom_sections.push({
    title: 'Custom Section',
    subtitle: '',
    products: []
  })
}

const removeCustomSection = (index) => {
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
  }

  event.target.value = ''
}

const removeProductFromCustomSection = (sectionIndex, productId) => {
  const section = form.theme_settings.custom_sections?.[sectionIndex]
  if (!section || !Array.isArray(section.products)) return

  const index = section.products.indexOf(productId)
  if (index > -1) {
    section.products.splice(index, 1)
  }
}

const getAvailableProductsForCustomSection = (section) => {
  const selected = section?.products || []
  return vendorProducts.value.filter(product => !selected.some(id => normalizeId(id) === normalizeId(product.id)))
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

// Category management functions
const addCategory = () => {
  if (!form.theme_settings.sidebar_categories) {
    form.theme_settings.sidebar_categories = []
  }
  form.theme_settings.sidebar_categories.push({
    name: 'New Category',
    icon: 'bi-bag',
    hasSub: true,
    active: false
  })
}

const removeCategory = (index) => {
  form.theme_settings.sidebar_categories.splice(index, 1)
}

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

// Product selection functions for Featured Hero theme
const addProductToSection = (section, event) => {
  const productId = parseInt(event.target.value)
  if (!productId) return
  
  if (!form.theme_settings.section_products) {
    form.theme_settings.section_products = {
      featured: [],
      bestsellers: [],
      new_arrivals: [],
      top_rated: [],
    }
  }
  
  if (!form.theme_settings.section_products[section]) {
    form.theme_settings.section_products[section] = []
  }
  
  if (!form.theme_settings.section_products[section].includes(productId)) {
    form.theme_settings.section_products[section].push(productId)
  }
  
  // Reset select
  event.target.value = ''
}

const removeProductFromSection = (section, productId) => {
  if (!form.theme_settings.section_products || !form.theme_settings.section_products[section]) {
    return
  }
  
  const index = form.theme_settings.section_products[section].indexOf(productId)
  if (index > -1) {
    form.theme_settings.section_products[section].splice(index, 1)
  }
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

            <!-- Theme Colors -->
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

            <!-- Theme Colors -->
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

            <!-- Product Selection for Sections -->
            <div class="border-b pb-6">
              <h3 class="text-lg font-semibold mb-4">Product Selection for Sections</h3>
              <p class="text-sm text-gray-600 mb-4">
                Select products to display in each section. Leave empty to use all products.
                <span class="font-medium text-gray-800">Total available products: {{ vendorProducts.length }}</span>
              </p>
              
              <div class="space-y-6">
                <!-- Featured Products -->
                <div>
                  <Label class="mb-2 block">Featured Products</Label>
                  <div class="flex flex-wrap gap-2 mb-2">
                    <span
                      v-for="productId in (form.theme_settings.section_products?.featured || [])"
                      :key="productId"
                      class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm flex items-center gap-2"
                    >
                      {{ getProductNameById(productId) }}
                      <button
                        type="button"
                        @click="removeProductFromSection('featured', productId)"
                        class="hover:text-blue-900"
                      >
                        ×
                      </button>
                    </span>
                  </div>
                  <select
                    @change="addProductToSection('featured', $event)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                  >
                    <option value="">Select a product to add...</option>
                    <option
                      v-for="product in getAvailableProducts('featured')"
                      :key="product.id"
                      :value="product.id"
                    >
                      {{ product.name }} - {{ new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(product.sale_price || product.price) }}
                    </option>
                  </select>
                </div>

                <!-- Bestsellers -->
                <div>
                  <Label class="mb-2 block">Bestsellers</Label>
                  <div class="flex flex-wrap gap-2 mb-2">
                    <span
                      v-for="productId in (form.theme_settings.section_products?.bestsellers || [])"
                      :key="productId"
                      class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm flex items-center gap-2"
                    >
                      {{ getProductNameById(productId) }}
                      <button
                        type="button"
                        @click="removeProductFromSection('bestsellers', productId)"
                        class="hover:text-green-900"
                      >
                        ×
                      </button>
                    </span>
                  </div>
                  <select
                    @change="addProductToSection('bestsellers', $event)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                  >
                    <option value="">Select a product to add...</option>
                    <option
                      v-for="product in getAvailableProducts('bestsellers')"
                      :key="product.id"
                      :value="product.id"
                    >
                      {{ product.name }} - {{ new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(product.sale_price || product.price) }}
                    </option>
                  </select>
                </div>

                <!-- New Arrivals -->
                <div>
                  <Label class="mb-2 block">New Arrivals</Label>
                  <div class="flex flex-wrap gap-2 mb-2">
                    <span
                      v-for="productId in (form.theme_settings.section_products?.new_arrivals || [])"
                      :key="productId"
                      class="px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-sm flex items-center gap-2"
                    >
                      {{ getProductNameById(productId) }}
                      <button
                        type="button"
                        @click="removeProductFromSection('new_arrivals', productId)"
                        class="hover:text-purple-900"
                      >
                        ×
                      </button>
                    </span>
                  </div>
                  <select
                    @change="addProductToSection('new_arrivals', $event)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                  >
                    <option value="">Select a product to add...</option>
                    <option
                      v-for="product in getAvailableProducts('new_arrivals')"
                      :key="product.id"
                      :value="product.id"
                    >
                      {{ product.name }} - {{ new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(product.sale_price || product.price) }}
                    </option>
                  </select>
                </div>

                <!-- Top Rated -->
                <div>
                  <Label class="mb-2 block">Top Rated</Label>
                  <div class="flex flex-wrap gap-2 mb-2">
                    <span
                      v-for="productId in (form.theme_settings.section_products?.top_rated || [])"
                      :key="productId"
                      class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded-full text-sm flex items-center gap-2"
                    >
                      {{ getProductNameById(productId) }}
                      <button
                        type="button"
                        @click="removeProductFromSection('top_rated', productId)"
                        class="hover:text-yellow-900"
                      >
                        ×
                      </button>
                    </span>
                  </div>
                  <select
                    @change="addProductToSection('top_rated', $event)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                  >
                    <option value="">Select a product to add...</option>
                    <option
                      v-for="product in getAvailableProducts('top_rated')"
                      :key="product.id"
                      :value="product.id"
                    >
                      {{ product.name }} - {{ new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(product.sale_price || product.price) }}
                    </option>
                  </select>
                </div>
              </div>
            </div>

            <!-- Custom Sections -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Custom Sections</h3>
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
              <div class="space-y-4">
                <div
                  v-for="(section, sectionIndex) in form.theme_settings.custom_sections"
                  :key="sectionIndex"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <div class="flex items-center justify-between mb-4">
                    <h4 class="font-semibold">Section {{ sectionIndex + 1 }}</h4>
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      @click="removeCustomSection(sectionIndex)"
                      class="text-red-600 hover:text-red-700 hover:bg-red-50"
                    >
                      <Trash2 class="w-4 h-4" />
                    </Button>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                      <Label>Section Title</Label>
                      <Input v-model="section.title" placeholder="Section Title" />
                    </div>
                    <div>
                      <Label>Section Subtitle</Label>
                      <Input v-model="section.subtitle" placeholder="Section Subtitle (optional)" />
                    </div>
                  </div>
                  <div class="mb-3">
                    <Label class="mb-2 block">Selected Products</Label>
                    <div class="flex flex-wrap gap-2 mb-2">
                      <span
                        v-for="productId in (section.products || [])"
                        :key="productId"
                        class="px-3 py-1 bg-indigo-100 text-indigo-700 rounded-full text-sm flex items-center gap-2"
                      >
                        {{ getProductNameById(productId) }}
                        <button
                          type="button"
                          @click="removeProductFromCustomSection(sectionIndex, productId)"
                          class="hover:text-indigo-900"
                        >
                          ×
                        </button>
                      </span>
                    </div>
                    <select
                      @change="addProductToCustomSection(sectionIndex, $event)"
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                    >
                      <option value="">Select a product to add...</option>
                      <option
                        v-for="product in getAvailableProductsForCustomSection(section)"
                        :key="product.id"
                        :value="product.id"
                      >
                        {{ product.name }} - {{ new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(product.sale_price || product.price) }}
                      </option>
                    </select>
                  </div>
                </div>
                <p v-if="(form.theme_settings.custom_sections || []).length === 0" class="text-sm text-gray-500 text-center py-4">
                  No custom sections added. Click "Add Section" to create one.
                </p>
              </div>
            </div>

            <!-- Sidebar Categories -->
            <div class="border-b pb-6">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Sidebar Categories</h3>
                <Button
                  type="button"
                  size="sm"
                  @click="addCategory"
                  class="flex items-center gap-2"
                >
                  <Plus class="w-4 h-4" />
                  Add Category
                </Button>
              </div>
              <div class="space-y-3">
                <div
                  v-for="(category, index) in form.theme_settings.sidebar_categories"
                  :key="index"
                  class="border rounded-lg p-4 bg-gray-50"
                >
                  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                      <Label>Category Name</Label>
                      <Input v-model="category.name" placeholder="Category Name" />
                    </div>
                    <div>
                      <Label>Icon</Label>
                      <div class="flex gap-2">
                        <select v-model="category.icon" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
                          <option v-for="icon in bootstrapIcons" :key="icon" :value="icon">
                            {{ icon }}
                          </option>
                        </select>
                        <div class="w-10 h-10 border border-gray-300 rounded-lg flex items-center justify-center bg-white">
                          <i :class="`bi ${category.icon} text-lg`"></i>
                        </div>
                      </div>
                    </div>
                    <div class="flex items-end gap-2">
                      <div class="flex-1">
                        <Label class="flex items-center gap-2">
                          <input type="checkbox" v-model="category.hasSub" class="rounded" />
                          <span class="text-sm">Has Subcategories</span>
                        </Label>
                      </div>
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="removeCategory(index)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                      >
                        <Trash2 class="w-4 h-4" />
                      </Button>
                    </div>
                  </div>
                </div>
                <p v-if="form.theme_settings.sidebar_categories.length === 0" class="text-sm text-gray-500 text-center py-4">
                  No categories added. Click "Add Category" to get started.
                </p>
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

