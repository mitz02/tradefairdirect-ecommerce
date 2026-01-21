<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const page = usePage()

const props = defineProps({
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  searchType: { type: String, default: 'products' }, // 'products', 'jobs', 'logistics'
  searchPlaceholder: { type: String, default: 'Search products, brands...' },
  searchRoute: { type: String, default: '/products' },
})

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})

const isMobileHeaderCollapsed = ref(false)
const showAccountMenu = ref(false)
const showCategoriesMenu = ref(false)
const showJobsMenu = ref(false)
const showLogisticsMenu = ref(false)
const showMobileCategoriesMenu = ref(false)

const updateMobileHeaderCollapsed = () => {
  if (window.innerWidth >= 768) {
    isMobileHeaderCollapsed.value = false
    return
  }
  isMobileHeaderCollapsed.value = window.scrollY > 64
}

onMounted(() => {
  updateMobileHeaderCollapsed()
  window.addEventListener('scroll', updateMobileHeaderCollapsed, { passive: true })
})

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateMobileHeaderCollapsed)
})

const hoverCloseTimers = {
  account: null,
  categories: null,
  jobs: null,
  logistics: null,
}

const openMenu = (name) => {
  if (hoverCloseTimers[name]) {
    clearTimeout(hoverCloseTimers[name])
    hoverCloseTimers[name] = null
  }
  showAccountMenu.value = name === 'account'
  showCategoriesMenu.value = name === 'categories'
  showJobsMenu.value = name === 'jobs'
  showLogisticsMenu.value = name === 'logistics'
}

const scheduleCloseMenu = (name, delay = 140) => {
  if (hoverCloseTimers[name]) clearTimeout(hoverCloseTimers[name])
  hoverCloseTimers[name] = setTimeout(() => {
    if (name === 'account') showAccountMenu.value = false
    if (name === 'categories') showCategoriesMenu.value = false
    if (name === 'jobs') showJobsMenu.value = false
    if (name === 'logistics') showLogisticsMenu.value = false
    hoverCloseTimers[name] = null
  }, delay)
}

const closeAllMenus = () => {
  showAccountMenu.value = false
  showCategoriesMenu.value = false
  showJobsMenu.value = false
  showLogisticsMenu.value = false
  showMobileCategoriesMenu.value = false
}

const onDocClick = (e) => {
  const el = e.target
  if (!(el instanceof Element)) return
  if (el.closest('[data-imart-menu-root="true"]')) return
  closeAllMenus()
}

onMounted(() => document.addEventListener('click', onDocClick))
onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  Object.values(hoverCloseTimers).forEach((t) => t && clearTimeout(t))
})

const userName = computed(() => page?.props?.auth?.user?.name || null)
const isLoggedIn = computed(() => !!page?.props?.auth?.user)

const initials = (name) => {
  const parts = String(name || '').trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return 'JV'
  const first = parts[0]?.[0] || 'J'
  const last = parts.length > 1 ? parts[parts.length - 1]?.[0] : (parts[0]?.[1] || '')
  return `${first}${last}`.toUpperCase()
}

const formatNaira = (amount) => {
  const n = Number(amount)
  if (Number.isNaN(n)) return '₦0'
  return `₦${n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })}`
}

const logisticsCoverageLabel = (coverage) => {
  const c = String(coverage || '').toLowerCase()
  if (c === 'nationwide') return 'Nationwide'
  if (c === 'southwest') return 'Southwest'
  return 'Lagos Only'
}

const jobsList = computed(() => {
  const list = Array.isArray(props.jobsPreview) ? props.jobsPreview : []
  if (list.length > 0) {
    return list.map((j, idx) => {
      const title = j.title || j.job_title || 'Job'
      const company = j.company || j.vendor?.store_name || j.vendor?.name || 'Vendor'
      const location = j.location || j.city || (j.remote ? 'Remote' : 'Nigeria')
      const type = j.type || j.job_type || 'Full-time'
      const logoText = initials(company)
      const storeLogo = j.vendor?.store_logo || null
      
      // Use salary_display if available, otherwise format based on salary_type
      let payLabel = j.salary_display || 'Negotiable'
      if (!j.salary_display) {
        const salaryType = j.salary_type || 'negotiable'
        const currency = j.salary_currency || 'NGN'
        const currencySymbol = currency === 'NGN' ? '₦' : (currency === 'USD' ? '$' : (currency === 'GBP' ? '£' : (currency === 'EUR' ? '€' : currency)))
        
        if (salaryType === 'fixed' && j.salary_amount) {
          payLabel = currencySymbol + Number(j.salary_amount).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })
        } else if (salaryType === 'range') {
          if (j.salary_min && j.salary_max) {
            if (j.salary_min == j.salary_max) {
              payLabel = currencySymbol + Number(j.salary_min).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })
            } else {
              payLabel = currencySymbol + Number(j.salary_min).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 }) + ' - ' + currencySymbol + Number(j.salary_max).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })
            }
          } else if (j.salary_min) {
            payLabel = currencySymbol + Number(j.salary_min).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 }) + '+'
          } else if (j.salary_max) {
            payLabel = 'Up to ' + currencySymbol + Number(j.salary_max).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 })
          }
        }
      }
      
      return {
        id: j.id ?? `db-${idx}`,
        title,
        company,
        location,
        type,
        payLabel,
        logoText,
        storeLogo,
      }
    })
  }
  return []
})

const jobsMenuItems = computed(() => jobsList.value.slice(0, 6))

const logisticsMenuItems = computed(() => {
  const list = Array.isArray(props.logisticsAgentsPreview) ? props.logisticsAgentsPreview : []
  return list.slice(0, 6).map((a) => ({
    id: a.id,
    name: a.name || 'Logistics Agent',
    coverage: logisticsCoverageLabel(a.delivery_coverage),
    rating: Number(a.average_rating || 0),
    online: !!a.is_online,
  }))
})

const slugify = (str) => {
  return String(str || '')
    .toLowerCase()
    .trim()
    .replace(/[^\w\s-]/g, '')
    .replace(/[\s_-]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

const categoryIcon = (name) => {
  const n = String(name || '').toLowerCase()
  if (n.includes('elect') || n.includes('gadget') || n.includes('phone')) return 'bi-phone'
  if (n.includes('fashion') || n.includes('cloth')) return 'bi-tshirt'
  if (n.includes('shoe') || n.includes('footwear')) return 'bi-cone-striped'
  if (n.includes('beauty') || n.includes('cosmetic')) return 'bi-palette'
  if (n.includes('home') || n.includes('furniture')) return 'bi-house'
  if (n.includes('sport') || n.includes('fitness')) return 'bi-trophy'
  if (n.includes('book')) return 'bi-book'
  if (n.includes('toy') || n.includes('kid')) return 'bi-truck'
  return 'bi-grid'
}

const menuCategories = computed(() => {
  const dbCats = (props.categories || []).map((c) => ({
    key: c.slug || slugify(c.name) || String(c.id),
    name: c.name,
    icon: categoryIcon(c.name),
  }))
  return dbCats.slice(0, 12)
})

// Search functionality
const searchQuery = ref('')
const currentPath = computed(() => {
  return String(page?.url || (typeof window !== 'undefined' ? window.location.pathname : '/'))
})

const handleSearch = () => {
  if (!searchQuery.value.trim()) return
  
  const params = new URLSearchParams()
  params.set('search', searchQuery.value.trim())
  
  router.get(`${props.searchRoute}?${params.toString()}`)
}

const handleSearchKeydown = (e) => {
  if (e.key === 'Enter') {
    e.preventDefault()
    handleSearch()
  }
}
</script>

<template>
  <div>
    <!-- Top black strip -->
    <div class="imart-topbar hidden md:block">
      <div class="imart-container">
        <div class="imart-topbar-inner">
          <div class="imart-topbar-left">
            <a href="mailto:support@imart.com" class="imart-topbar-item imart-topbar-link">
              <i class="bi bi-envelope"></i>
              <span>support@imart.com</span>
            </a>
            <span class="imart-topbar-sep">|</span>
            <a href="tel:+2348012345678" class="imart-topbar-item imart-topbar-link">
              <i class="bi bi-telephone"></i>
              <span>+234 801 234 5678</span>
            </a>
          </div>

          <div class="imart-topbar-center">
            <span class="imart-topbar-item">
              <i class="bi bi-truck"></i>
              <span>Free shipping on orders over ₦10,000</span>
            </span>
          </div>

          <div class="imart-topbar-right">
            <span class="imart-topbar-item" style="margin-right: 8px;">Follow us:</span>
            <a href="#" class="imart-topbar-social" aria-label="Facebook" title="Facebook">
              <i class="bi bi-facebook"></i>
            </a>
            <a href="#" class="imart-topbar-social" aria-label="Instagram" title="Instagram">
              <i class="bi bi-instagram"></i>
            </a>
            <a href="#" class="imart-topbar-social" aria-label="Twitter" title="Twitter">
              <i class="bi bi-twitter-x"></i>
            </a>
            <a href="#" class="imart-topbar-social" aria-label="WhatsApp" title="WhatsApp">
              <i class="bi bi-whatsapp"></i>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Header -->
    <header class="imart-header" :class="{ 'imart-mobile-collapsed': isMobileHeaderCollapsed }" data-imart-menu-root="true">
      <div class="imart-container">
        <!-- Mobile: logo + big search only -->
        <div class="imart-header-mobile md:hidden">
          <!-- Row 1: toggle + logo + categories dropdown -->
          <div class="imart-header-mobile-top">
            <div class="flex items-center gap-2">
              <button
                type="button"
                class="imart-mobile-toggle"
                aria-label="Toggle categories"
                @click.stop="showMobileCategoriesMenu = !showMobileCategoriesMenu"
              >
                <i class="bi bi-list"></i>
              </button>
              <Link href="/" class="imart-logo" aria-label="Home">
                <img :src="logoSrc" alt="Website Logo" class="imart-logo-img imart-logo-img--mobile" />
              </Link>
            </div>

            <div class="flex items-center gap-2">
              <template v-if="!isLoggedIn">
                <Link href="/buyer/register" class="imart-mobile-auth-btn imart-mobile-auth-btn-register">
                  <i class="bi bi-person-plus mr-1"></i>
                  <span class="hidden sm:inline">Register</span>
                </Link>
                <Link href="/buyer/login" class="imart-mobile-auth-btn imart-mobile-auth-btn-login">
                  <i class="bi bi-box-arrow-in-right mr-1"></i>
                  <span class="hidden sm:inline">Login</span>
                </Link>
              </template>
              <template v-else>
                <button
                  type="button"
                  class="imart-mobile-catbtn"
                  @click.stop="showMobileCategoriesMenu = !showMobileCategoriesMenu"
                  aria-label="Categories"
                >
                  <i class="bi bi-grid mr-2"></i>
                  <span>Categories</span>
                  <i class="bi bi-chevron-down text-xs ml-2"></i>
                </button>
                <div v-if="showMobileCategoriesMenu" class="imart-mobile-catmenu">
                  <Link
                    v-for="c in menuCategories"
                    :key="c.key"
                    :href="`/products?category=${encodeURIComponent(c.key)}`"
                    class="imart-mobile-catitem"
                    @click="showMobileCategoriesMenu = false"
                  >
                    <i class="bi text-gray-800" :class="c.icon"></i>
                    <span class="truncate">{{ c.name }}</span>
                  </Link>
                </div>
              </template>
            </div>
          </div>

          <!-- Row 2: big search (80% width) -->
          <div class="imart-header-mobile-searchrow">
            <div class="imart-search imart-search--mobile">
              <input 
                v-model="searchQuery"
                @keydown="handleSearchKeydown"
                class="imart-search-input" 
                type="text" 
                :placeholder="searchPlaceholder" 
              />
              <button type="button" @click="handleSearch" class="imart-search-btn" aria-label="Search">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Desktop -->
        <div class="imart-header-inner hidden md:grid">
          <div class="imart-header-left">
            <Link href="/" class="imart-logo" aria-label="Home">
              <img :src="logoSrc" alt="Website Logo" class="imart-logo-img" />
            </Link>
            <nav class="hidden lg:flex items-center gap-6 text-[15px]">
              <div
                class="relative"
                @mouseenter="openMenu('jobs')"
                @mouseleave="scheduleCloseMenu('jobs')"
              >
                <Link href="/jobs" class="imart-navlink">Jobs</Link>
                <div v-if="showJobsMenu" class="imart-menu imart-menu-left imart-dd imart-jobs-dd">
                  <div class="imart-dd-header">
                    <i class="bi bi-briefcase mr-2"></i>
                    <div class="min-w-0">
                      <div class="font-extrabold leading-tight">Find your next job</div>
                      <div class="text-xs text-gray-600 font-semibold">Fresh listings from verified vendors</div>
                    </div>
                  </div>

                  <div v-if="jobsMenuItems.length === 0" class="imart-menu-empty">
                    <div class="font-extrabold text-gray-900">No jobs right now</div>
                    <div class="text-sm text-gray-600 mt-1">Check back soon — new roles drop daily.</div>
                    <Link href="/jobs" class="imart-dd-btn mt-3 inline-flex">
                      Browse jobs <i class="bi bi-arrow-right ml-2"></i>
                    </Link>
                  </div>

                  <Link
                    v-for="job in jobsMenuItems"
                    :key="job.id"
                    :href="`/jobs/${job.id}`"
                    class="imart-jobs-dd-row"
                  >
                    <div class="imart-joblogo">
                      <img 
                        v-if="job.storeLogo" 
                        :src="job.storeLogo" 
                        :alt="job.company"
                        class="w-full h-full object-cover rounded-[12px]"
                      />
                      <span v-else>{{ job.logoText }}</span>
                    </div>
                    <div class="min-w-0">
                      <div class="imart-jobs-dd-title truncate">{{ job.title }}</div>
                      <div class="imart-jobs-dd-meta">
                        <span class="truncate">{{ job.company }}</span>
                        <span class="opacity-40">•</span>
                        <span class="truncate">{{ job.location }}</span>
                        <span class="opacity-40">•</span>
                        <span>{{ job.type }}</span>
                      </div>
                    </div>
                    <div class="imart-jobs-dd-right">
                      <div class="imart-jobs-dd-pay">{{ job.payLabel }}</div>
                      <div class="imart-jobs-dd-apply">View</div>
                    </div>
                  </Link>

                  <div class="imart-dd-footer">
                    <Link href="/jobs" class="imart-dd-btn">
                      See all jobs <i class="bi bi-arrow-right ml-2"></i>
                    </Link>
                  </div>
                </div>
              </div>
              <Link href="/vendor/register" class="imart-navlink">Become a seller</Link>
              <div
                class="relative"
                @mouseenter="openMenu('logistics')"
                @mouseleave="scheduleCloseMenu('logistics')"
              >
                <Link href="/logistics" class="imart-navlink">Hire Logistics Agent</Link>
                <div v-if="showLogisticsMenu" class="imart-menu imart-menu-left imart-dd">
                  <div class="imart-dd-header">
                    <i class="bi bi-truck mr-2"></i>
                    <span>Top Logistics Agents</span>
                  </div>
                  <div v-if="logisticsMenuItems.length === 0" class="imart-menu-empty">
                    No agents available right now
                  </div>
                  <div
                    v-for="agent in logisticsMenuItems"
                    :key="agent.id"
                    class="imart-dd-row imart-dd-row--static"
                  >
                    <div class="imart-dd-row-left">
                      <div class="imart-dd-title">
                        <i class="bi bi-person-badge mr-2 text-orange-500"></i>
                        <span class="truncate">{{ agent.name }}</span>
                        <span v-if="agent.online" class="imart-dot-online" title="Online"></span>
                      </div>
                      <div class="imart-dd-meta">
                        <i class="bi bi-geo-alt mr-1"></i>
                        <span>{{ agent.coverage }}</span>
                        <span class="mx-2 opacity-40">•</span>
                        <i class="bi bi-star-fill mr-1 text-yellow-400"></i>
                        <span>{{ agent.rating.toFixed(1) }}</span>
                      </div>
                    </div>
                    <div class="imart-dd-right">
                      <div class="imart-dd-morehint">Hire</div>
                    </div>
                  </div>
                  <div class="imart-dd-footer">
                    <Link href="/logistics" class="imart-dd-btn">
                      More <i class="bi bi-arrow-right ml-2"></i>
                    </Link>
                  </div>
                </div>
              </div>

              <div class="relative">
                <button
                  type="button"
                  class="imart-navpill"
                  @mouseenter="openMenu('categories')"
                  @click.stop="showCategoriesMenu = !showCategoriesMenu; showAccountMenu = false"
                >
                  Categories <i class="bi bi-chevron-down ml-1 text-xs"></i>
                </button>
                <div
                  class="relative"
                  @mouseenter="openMenu('categories')"
                  @mouseleave="scheduleCloseMenu('categories')"
                >
                  <div v-if="showCategoriesMenu" class="imart-menu imart-megamenu">
                    <div class="imart-megamenu-inner">
                      <div class="imart-megamenu-left imart-megamenu-left--solo">
                        <Link
                          v-for="c in menuCategories"
                          :key="c.key"
                          :href="`/products?category=${encodeURIComponent(c.key)}`"
                          class="imart-megamenu-cat"
                        >
                          <i class="bi text-gray-800" :class="c.icon"></i>
                          <span class="truncate">{{ c.name }}</span>
                        </Link>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </nav>
          </div>

          <div class="imart-header-center">
            <div class="imart-search">
              <input 
                v-model="searchQuery"
                @keydown="handleSearchKeydown"
                class="imart-search-input" 
                type="text" 
                :placeholder="searchPlaceholder" 
              />
              <button type="button" @click="handleSearch" class="imart-search-btn" aria-label="Search">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>

          <div class="imart-header-right">
            <Link href="/contact" class="imart-navlink hidden md:inline">Support</Link>

            <!-- account -->
            <div class="relative">
              <button
                type="button"
                class="imart-iconstack"
                @mouseenter="openMenu('account')"
                @click.stop="showAccountMenu = !showAccountMenu; showCategoriesMenu = false"
                aria-label="Account"
              >
                <span class="imart-iconchip">
                  <i class="bi bi-person"></i>
                </span>
                <span class="imart-iconlbl">Account</span>
              </button>
              <div
                class="relative"
                @mouseenter="openMenu('account')"
                @mouseleave="scheduleCloseMenu('account')"
              >
                <div v-if="showAccountMenu" class="imart-menu imart-menu-wide">
                  <template v-if="!isLoggedIn">
                    <!-- Not logged in - Show Register and Login -->
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">Welcome to iMart</div>
                      <div class="text-xs text-gray-600 mt-1">Sign in to access your account</div>
                    </div>
                    
                    <Link href="/buyer/register" class="imart-menu-link imart-menu-link-register">
                      <i class="bi bi-person-plus mr-2"></i> Create Account
                    </Link>
                    
                    <Link href="/buyer/login" class="imart-menu-link imart-menu-link-login">
                      <i class="bi bi-box-arrow-in-right mr-2"></i> Sign In
                    </Link>
                    
                    <div class="imart-menu-divider"></div>
                    
                    <Link href="/vendor/register" class="imart-menu-link">
                      <i class="bi bi-shop mr-2 text-gray-700"></i> Become a Seller
                    </Link>
                  </template>
                  
                  <template v-else>
                    <!-- Logged in - Show user menu -->
                    <div class="imart-menu-header">
                      <div class="font-semibold text-gray-900">{{ userName || 'Account' }}</div>
                    </div>

                    <Link href="/buyer/orders" class="imart-menu-link">
                      <i class="bi bi-box-seam mr-2 text-gray-700"></i> Your orders
                    </Link>
                    <Link href="/buyer/reviews" class="imart-menu-link">
                      <i class="bi bi-star-half mr-2 text-gray-700"></i> Your reviews
                    </Link>
                    <Link href="/buyer/profile" class="imart-menu-link">
                      <i class="bi bi-person-badge mr-2 text-gray-700"></i> Your profile
                    </Link>
                    <Link href="/buyer/coupons" class="imart-menu-link">
                      <i class="bi bi-ticket-perforated mr-2 text-gray-700"></i> Coupons &amp; offers
                    </Link>

                    <div class="px-4 py-3 text-sm text-orange-600 font-semibold border-t border-b border-black/5">
                      <i class="bi bi-exclamation-circle mr-2"></i>
                      You have 10 coupon(s) that will expire
                    </div>

                    <Link href="/buyer/wallet" class="imart-menu-link">
                      <i class="bi bi-credit-card mr-2 text-gray-700"></i> Credit balance
                    </Link>
                    <Link href="/buyer/followed-stores" class="imart-menu-link">
                      <i class="bi bi-heart mr-2 text-gray-700"></i> Followed stores
                    </Link>
                    <Link href="/buyer/compare" class="imart-menu-link">
                      <span class="flex items-center justify-between">
                        <span class="inline-flex items-center">
                          <i class="bi bi-arrow-left-right mr-2 text-gray-700"></i> Compare
                        </span>
                        <span v-if="compareCount > 0" class="imart-pillbadge">{{ compareCount }}</span>
                      </span>
                    </Link>
                    <Link href="/buyer/history" class="imart-menu-link">
                      <i class="bi bi-clock-history mr-2 text-gray-700"></i> Browsing history
                    </Link>
                    <Link href="/buyer/addresses" class="imart-menu-link">
                      <i class="bi bi-geo-alt mr-2 text-gray-700"></i> Addresses
                    </Link>
                    <Link href="/buyer/security" class="imart-menu-link">
                      <i class="bi bi-shield-lock mr-2 text-gray-700"></i> Account security
                    </Link>
                    <Link href="/buyer/permissions" class="imart-menu-link">
                      <i class="bi bi-key mr-2 text-gray-700"></i> Permissions
                    </Link>
                    <Link href="/buyer/notifications" class="imart-menu-link">
                      <i class="bi bi-bell mr-2 text-gray-700"></i> Notifications
                    </Link>
                    
                    <div class="imart-menu-divider"></div>
                    
                    <Link href="/buyer/logout" method="post" class="imart-menu-link imart-menu-link-logout">
                      <i class="bi bi-box-arrow-right mr-2"></i> Sign Out
                    </Link>
                  </template>
                </div>
              </div>
            </div>

            <!-- Wishlist -->
            <Link href="/buyer/favorites" class="imart-iconstack" aria-label="Wishlist">
              <span class="imart-iconchip relative">
                <i class="bi bi-heart"></i>
                <span v-if="favoriteCount > 0" class="imart-badge imart-badge--wish">{{ favoriteCount }}</span>
              </span>
              <span class="imart-iconlbl">Wishlist</span>
            </Link>

            <!-- cart -->
            <Link href="/buyer/cart" class="imart-iconstack relative" aria-label="Cart">
              <span class="imart-iconchip relative">
                <i class="bi bi-cart3"></i>
                <span v-if="cartCount > 0" class="imart-badge imart-badge--cart">{{ cartCount }}</span>
              </span>
              <span class="imart-iconlbl">Cart</span>
            </Link>
          </div>
        </div>
      </div>
    </header>
  </div>
</template>

<style>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

/* Container and Background */
.imart-container{
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 24px;
}
@media (max-width: 640px){
  .imart-container{ padding: 0 14px; }
}

.imart-bg{
  background: linear-gradient(180deg, #fff6ef 0%, #ffe2d7 10%, #ffb787 55%, #ffb6a7 100%);
}

/* Topbar */
.imart-topbar{
  background: #0b0b0b;
  color: #fff;
  font-size: 14px;
}
.imart-topbar-inner{
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: 12px;
  padding: 10px 0;
  align-items: center;
}
.imart-topbar-left,.imart-topbar-center,.imart-topbar-right{ display:flex; align-items:center; gap:12px; }
.imart-topbar-center{ justify-content:center; }
.imart-topbar-right{ justify-content:flex-end; }
.imart-topbar-item{ display:inline-flex; align-items:center; gap:10px; white-space:nowrap; }
.imart-topbar-link{ 
  transition: color 180ms ease;
}
.imart-topbar-link:hover{
  color: #f97316;
}
.imart-topbar-sep{ opacity:.55; }
.imart-topbar-social{
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: rgba(255,255,255,.10);
  color: #fff;
  transition: all 180ms ease;
  margin-left: 6px;
}
.imart-topbar-social:hover{
  background: rgba(255,255,255,.18);
  color: #f97316;
  transform: translateY(-2px);
}

/* Header */
.imart-header{
  position: sticky;
  top: 0;
  z-index: 50;
  background: linear-gradient(90deg, #ffb07a 0%, #ff7a62 38%, #ff6a5f 62%, #ff5c57 100%);
  border-bottom: 1px solid rgba(0,0,0,.08);
}
.imart-header-inner{
  gap: 20px;
  align-items: center;
  padding: 14px 0;
}
@media (min-width: 768px){
  .imart-header-inner{
    display: grid;
    grid-template-columns: auto 1fr auto;
  }
}
.imart-header-mobile{
  display: none;
}
.imart-header-mobile-top{ display: none; }
.imart-header-mobile-searchrow{ display: none; }
.imart-search--mobile{ width: 100%; }

@media (max-width: 767px){
  .imart-header-mobile{
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    padding: 12px 0;
  }
  .imart-header-mobile-top{
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .imart-header-mobile-searchrow{
    display: flex;
    justify-content: center;
  }
  .imart-search--mobile{
    width: calc(100vw - 28px);
    max-width: none;
  }
}
.imart-header.imart-mobile-collapsed .imart-header-mobile{
  gap: 0;
  padding: 10px 0;
}
.imart-header.imart-mobile-collapsed .imart-header-mobile-top{
  display: none;
}
.imart-logo-img--mobile{
  height: 38px;
}
.imart-mobile-toggle{
  width: 42px;
  height: 42px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.72);
  border: 1px solid rgba(0,0,0,.10);
  font-size: 20px;
}
.imart-mobile-catbtn{
  height: 42px;
  padding: 0 12px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  background: rgba(255,255,255,.55);
  border: 1px solid rgba(0,0,0,.08);
  font-weight: 700;
  color: rgba(17, 24, 39, .75);
  white-space: nowrap;
}
.imart-mobile-auth-btn{
  height: 42px;
  padding: 0 14px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 14px;
  white-space: nowrap;
  transition: all 180ms ease;
}
.imart-mobile-auth-btn-register{
  background: rgba(255,255,255,.75);
  border: 1px solid rgba(249,115,22,.3);
  color: #f97316;
}
.imart-mobile-auth-btn-register:hover{
  background: rgba(255,243,238,0.95);
  border-color: rgba(249,115,22,.4);
  color: #ea580c;
}
.imart-mobile-auth-btn-login{
  background: linear-gradient(135deg, #f97316, #ef4444);
  border: none;
  color: #fff;
  box-shadow: 0 4px 12px rgba(249,115,22,.25);
}
.imart-mobile-auth-btn-login:hover{
  background: linear-gradient(135deg, #ea580c, #dc2626);
  box-shadow: 0 6px 16px rgba(249,115,22,.35);
  transform: translateY(-1px);
}
.imart-mobile-catmenu{
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: min(360px, calc(100vw - 28px));
  max-height: 60vh;
  overflow: auto;
  background: rgba(255,255,255,.94);
  border: 1px solid rgba(0,0,0,.08);
  border-radius: 14px;
  box-shadow: 0 22px 56px rgba(0,0,0,.18);
  padding: 8px;
  z-index: 60;
}
.imart-mobile-catitem{
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 10px;
  border-radius: 12px;
  font-weight: 600;
  font-size: 14px;
  color: #374151;
}
.imart-mobile-catitem:hover{
  background: #fff3ee;
  color: #f97316;
}
.imart-header-mobile .imart-search-input{
  height: 48px;
  font-size: 14px;
  padding-left: 18px;
  padding-right: 54px;
  background: rgba(255,255,255,.92);
  border: 1px solid rgba(0,0,0,.10);
}
.imart-header-mobile .imart-search-btn{
  width: 38px;
  height: 38px;
  right: 8px;
  background: rgba(255,255,255,.98);
  box-shadow: 0 10px 22px rgba(0,0,0,.12);
}
.imart-logo{
  display: inline-flex;
  align-items: center;
  gap: 10px;
}
.imart-logo-img{
  height: 46px;
  width: auto;
  object-fit: contain;
}
.imart-navlink{
  color: #121212;
  font-weight: 600;
}
.imart-navlink:hover{ text-decoration: underline; }
.imart-navpill{
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background: rgba(255,255,255,.75);
  border-radius: 10px;
  font-weight: 700;
}
.imart-search{
  max-width: 720px;
  margin: 0 auto;
  position: relative;
}
.imart-search-input{
  width: 100%;
  height: 44px;
  border-radius: 9999px;
  padding: 0 50px 0 18px;
  outline: none;
  border: 1px solid rgba(0,0,0,.1);
  background: rgba(255,255,255,.85);
}
.imart-search-btn{
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
  height: 34px;
  border-radius: 9999px;
  background: rgba(255,255,255,.92);
  display: grid;
  place-items: center;
}
.imart-iconbtn{
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.72);
  border: 1px solid rgba(0,0,0,.08);
  font-size: 18px;
}
.imart-iconstack{
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}
.imart-iconchip{
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: rgba(255,255,255,.72);
  border: 1px solid rgba(0,0,0,.08);
  font-size: 18px;
}
.imart-iconstack:hover .imart-iconchip{
  background: rgba(255,255,255,.86);
  border-color: rgba(249,115,22,.25);
  color: #f97316;
}
.imart-iconlbl{
  font-size: 11px;
  font-weight: 800;
  color: rgba(17, 24, 39, .92);
  line-height: 1;
}
.imart-langbtn{
  display: inline-flex;
  align-items: center;
  gap: 10px;
  height: 44px;
  padding: 0 14px;
  border-radius: 12px;
  background: rgba(255,255,255,.55);
  border: 2px solid rgba(0,0,0,.85);
  font-weight: 700;
}
.imart-badge{
  position: absolute;
  top: -8px;
  right: -8px;
  min-width: 22px;
  height: 22px;
  border-radius: 9999px;
  padding: 0 6px;
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  font-size: 12px;
  font-weight: 900;
  display: grid;
  place-items: center;
  border: 2px solid rgba(255,255,255,.9);
  box-shadow: 0 10px 20px rgba(0,0,0,.18);
  animation: imart-badge-pop 420ms ease-out both;
}
@keyframes imart-badge-pop{
  from { transform: scale(.82); opacity: .75; }
  to { transform: scale(1); opacity: 1; }
}
.imart-badge--cart{
  background: linear-gradient(135deg, #f97316, #ef4444);
}
.imart-badge--wish{
  background: linear-gradient(135deg, #fb7185, #ef4444);
}
.imart-pillbadge{
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 22px;
  height: 22px;
  padding: 0 8px;
  border-radius: 9999px;
  background: rgba(17,24,39,.92);
  color: #fff;
  font-size: 12px;
  font-weight: 900;
  border: 1px solid rgba(0,0,0,.10);
}
.imart-header-left{ display:flex; align-items:center; gap:18px; }
.imart-header-right{ display:flex; align-items:center; gap:14px; justify-content:flex-end; }

/* Menus */
.imart-menu{
  position: absolute;
  top: calc(100% + 10px);
  left: 0;
  background: #fff;
  border-radius: 10px;
  min-width: 240px;
  box-shadow: 0 18px 40px rgba(0,0,0,.18);
  border: 1px solid rgba(0,0,0,.08);
  overflow: hidden;
}
.imart-megamenu{
  width: 360px;
  max-width: calc(100vw - 48px);
  min-width: 360px;
}
.imart-megamenu-inner{
  display: grid;
  grid-template-columns: 1fr;
  max-height: none;
}
.imart-megamenu-left{
  background: #fff;
  overflow: hidden;
}
.imart-megamenu-left--solo{ border-right: 0; }
.imart-megamenu-cat{
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  font-weight: 600;
  font-size: 14px;
  color: #6b7280;
  background: #fff;
}
.imart-megamenu-cat:hover{
  background: #fff3ee;
  color: #f97316;
}
@media (max-width: 1024px){
  .imart-megamenu{ min-width: 360px; }
}
@media (max-width: 860px){
  .imart-megamenu{ min-width: 0; width: calc(100vw - 48px); }
  .imart-megamenu-inner{ grid-template-columns: 1fr; }
  .imart-megamenu-left{ max-height: none; }
}
.imart-menu-wide{ min-width: 320px; left: auto; right: 0; }
.imart-menu-left{ left: 0; right: auto; }
.imart-dd{ min-width: 420px; }
.imart-dd-header{
  padding: 12px 14px;
  font-weight: 800;
  color: #111827;
  border-bottom: 1px solid rgba(0,0,0,.06);
  display: flex;
  align-items: center;
}
.imart-dd-row{
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.05);
}
.imart-dd-row:hover{ background: #fff3ee; }
.imart-dd-row--static:hover{ background: #fff; }
.imart-dd-row-left{ min-width: 0; }
.imart-dd-title{
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 700;
  color: #111827;
}
.imart-dd-meta{
  margin-top: 4px;
  display: flex;
  align-items: center;
  color: #6b7280;
  font-size: 12px;
}
.imart-dd-right{
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  justify-content: center;
  flex-shrink: 0;
}
.imart-dd-price{
  font-weight: 800;
  color: #f97316;
}
.imart-dd-morehint{
  font-size: 12px;
  color: #9ca3af;
  margin-top: 2px;
}
.imart-dd-footer{
  padding: 12px 14px;
  display: flex;
  justify-content: flex-end;
  background: rgba(249,115,22,.06);
}
.imart-dd-btn{
  display: inline-flex;
  align-items: center;
  height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  font-weight: 800;
  color: #fff;
  background: #f97316;
}
.imart-dd-btn:hover{ background: #ea580c; }
.imart-dot-online{
  width: 8px;
  height: 8px;
  border-radius: 9999px;
  background: #22c55e;
  margin-left: 8px;
  box-shadow: 0 0 0 3px rgba(34,197,94,.15);
}
@media (max-width: 1024px){
  .imart-dd{ min-width: 360px; }
}
.imart-menu-item{
  width: 100%;
  text-align: left;
  padding: 10px 14px;
  font-weight: 600;
  background: #fff;
}
.imart-menu-item:hover{ background: #fff3ee; }
.imart-menu-link{
  display:block;
  padding: 10px 14px;
  font-weight: 500;
  color: #6b7280;
}
.imart-menu-link:hover{
  background: #fff3ee;
  color: #f97316;
}
.imart-menu-link-register{
  background: linear-gradient(135deg, rgba(249,115,22,.08), rgba(239,68,68,.06));
  border: 1px solid rgba(249,115,22,.2);
  border-radius: 10px;
  margin: 8px 8px 0;
  font-weight: 700;
  color: #f97316;
}
.imart-menu-link-register:hover{
  background: linear-gradient(135deg, rgba(249,115,22,.12), rgba(239,68,68,.10));
  border-color: rgba(249,115,22,.3);
  color: #ea580c;
}
.imart-menu-link-login{
  background: linear-gradient(135deg, #f97316, #ef4444);
  color: #fff;
  border-radius: 10px;
  margin: 8px;
  font-weight: 700;
  border: none;
}
.imart-menu-link-login:hover{
  background: linear-gradient(135deg, #ea580c, #dc2626);
  color: #fff;
}
.imart-menu-link-logout{
  color: #dc2626;
}
.imart-menu-link-logout:hover{
  background: rgba(220,38,38,.08);
  color: #b91c1c;
}
.imart-menu-header{
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.06);
}
.imart-menu-divider{ height: 1px; background: rgba(0,0,0,.06); margin: 6px 0; }

/* Jobs dropdown */
.imart-joblogo{
  width: 34px;
  height: 34px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, rgba(249,115,22,.22), rgba(239,68,68,.18));
  border: 1px solid rgba(0,0,0,.06);
  color: rgba(17,24,39,.92);
  font-weight: 900;
  font-size: 12px;
  flex: 0 0 auto;
}
.imart-joblogo-lg{
  width: 44px;
  height: 44px;
  border-radius: 14px;
  font-size: 13px;
}
.imart-jobs-dd{
  min-width: 520px;
}
.imart-jobs-dd-row{
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-bottom: 1px solid rgba(0,0,0,.05);
  transition: background 140ms ease;
}
.imart-jobs-dd-row:hover{
  background: #fff3ee;
}
.imart-jobs-dd-title{
  font-weight: 900;
  color: #111827;
  font-size: 14px;
  line-height: 1.2;
}
.imart-jobs-dd-meta{
  margin-top: 3px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #6b7280;
  font-weight: 600;
}
.imart-jobs-dd-right{
  margin-left: auto;
  text-align: right;
}
.imart-jobs-dd-pay{
  font-weight: 900;
  color: #f97316;
  font-size: 13px;
  line-height: 1.1;
}
.imart-jobs-dd-apply{
  margin-top: 4px;
  font-size: 12px;
  font-weight: 900;
  color: #111827;
  opacity: .75;
}
@media (max-width: 860px){
  .imart-jobs-dd{ min-width: 0; width: calc(100vw - 48px); }
}
.imart-menu-empty{ padding: 12px 14px; color: #6b7280; font-size: 14px; }
</style>


