<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Top Header -->
    <div class="bg-green-600 text-white py-2 text-sm">
      <div class="container mx-auto px-4 flex justify-between items-center">
        <div class="flex gap-6">
          <span>Help Center</span>
          <span>Sell on Store</span>
        </div>
        <div class="flex gap-4 items-center">
          <span>Call: 1-800-SHOP</span>
        </div>
      </div>
    </div>

    <!-- Main Header -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
      <div class="container mx-auto px-4 py-4">
        <div class="flex items-center justify-between gap-4">
          <!-- Logo -->
          <div class="text-2xl font-bold text-green-600 flex-shrink-0">
            <i class="bi bi-shop"></i> FreshMart
          </div>

          <!-- Search Bar -->
          <div class="flex-1 max-w-2xl">
            <div class="relative">
              <input
                type="text"
                v-model="searchQuery"
                placeholder="Search products, brands and categories..."
                class="w-full px-4 py-3 pr-12 border-2 border-green-600 rounded-lg focus:outline-none focus:border-green-700"
              />
              <button class="absolute right-2 top-1/2 -translate-y-1/2 bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">
                <i class="bi bi-search"></i>
              </button>
            </div>
          </div>

          <!-- Cart & Account -->
          <div class="flex items-center gap-4">
            <button class="flex items-center gap-2 hover:text-green-600">
              <i class="bi bi-person text-2xl"></i>
              <div class="hidden md:block text-left text-sm">
                <div class="text-xs text-gray-500">Account</div>
                <div class="font-semibold">Sign In</div>
              </div>
            </button>
            
            <button @click="showCart = !showCart" class="relative flex items-center gap-2 hover:text-green-600">
              <i class="bi bi-cart3 text-2xl"></i>
              <div class="hidden md:block text-left text-sm">
                <div class="text-xs text-gray-500">Cart</div>
                <div class="font-semibold">${{ cartTotal.toFixed(2) }}</div>
              </div>
              <span v-if="cartItems.length > 0" class="absolute -top-2 -right-2 bg-orange-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                {{ cartItems.length }}
              </span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-6">
      <div class="flex gap-6">
        <!-- Sidebar -->
        <aside class="w-64 flex-shrink-0 hidden lg:block">
          <!-- Categories Card -->
          <div class="bg-white rounded-lg shadow-sm mb-4 overflow-hidden">
            <div class="bg-green-600 text-white px-4 py-3 font-bold flex items-center gap-2">
              <i class="bi bi-list"></i>
              CATEGORIES
            </div>
            <div class="py-2">
              <button
                v-for="category in categories"
                :key="category.name"
                @click="selectedCategory = category.name"
                :class="[
                  'w-full text-left px-4 py-2.5 hover:bg-orange-50 flex items-center justify-between transition-colors',
                  selectedCategory === category.name ? 'bg-orange-50 text-orange-600 font-semibold' : ''
                ]"
              >
                <span class="flex items-center gap-3">
                  <i :class="category.icon" class="text-lg w-5"></i>
                  {{ category.name }}
                </span>
                <i class="bi bi-chevron-right text-xs"></i>
              </button>
            </div>
          </div>

          <!-- Deals Banner -->
          <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-sm p-6 text-white mb-4">
            <div class="text-2xl font-bold mb-2">HOT DEALS</div>
            <div class="text-3xl font-bold mb-3">UP TO 50% OFF</div>
            <div class="text-sm mb-4">Limited time offers on selected items</div>
            <button class="bg-white text-orange-600 px-4 py-2 rounded-lg font-semibold hover:bg-gray-100 w-full">
              Shop Now
            </button>
          </div>

          <!-- Quick Links -->
          <div class="bg-white rounded-lg shadow-sm p-4">
            <div class="font-bold mb-3 text-gray-700">QUICK LINKS</div>
            <div class="space-y-2 text-sm">
              <a href="#" class="block text-gray-600 hover:text-green-600">Track Order</a>
              <a href="#" class="block text-gray-600 hover:text-green-600">Return Policy</a>
              <a href="#" class="block text-gray-600 hover:text-green-600">Customer Service</a>
              <a href="#" class="block text-gray-600 hover:text-green-600">Contact Us</a>
            </div>
          </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1">
          <!-- Hero Banner -->
          <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow-sm p-8 md:p-12 mb-6 text-white relative overflow-hidden">
            <div class="relative z-10 max-w-xl">
              <div class="text-sm font-semibold mb-2 text-green-100">SEASONAL SALE</div>
              <h1 class="text-4xl md:text-5xl font-bold mb-4 text-balance">Fresh Deals Every Day!</h1>
              <p class="text-lg mb-6 text-green-50">Discover amazing products at unbeatable prices</p>
              <button class="bg-white text-green-600 px-8 py-3 rounded-lg font-bold hover:bg-gray-100 transition-all shadow-lg">
                Shop Collection
              </button>
            </div>
            <div class="absolute right-0 top-0 bottom-0 w-1/2 opacity-10">
              <i class="bi bi-cart-fill text-[300px]"></i>
            </div>
          </div>

          <!-- Flash Sales -->
          <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
              <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                <i class="bi bi-lightning-fill text-orange-500"></i>
                Flash Sales
              </h2>
              <div class="flex items-center gap-2 text-sm">
                <span class="text-gray-600">Time Left:</span>
                <div class="bg-orange-500 text-white px-3 py-1 rounded font-bold">{{ flashTimer }}</div>
              </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div v-for="product in flashSaleProducts" :key="product.id" class="border rounded-lg p-3 hover:shadow-md transition-shadow">
                <div class="aspect-square bg-gray-100 rounded-lg mb-3 overflow-hidden">
                  <img :src="product.image" :alt="product.name" class="w-full h-full object-cover" />
                </div>
                <div class="text-sm text-gray-800 font-medium mb-2 line-clamp-2">{{ product.name }}</div>
                <div class="flex items-center gap-2 mb-2">
                  <span class="text-lg font-bold text-green-600">${{ product.price }}</span>
                  <span class="text-sm text-gray-400 line-through">${{ product.oldPrice }}</span>
                </div>
                <div class="bg-orange-100 text-orange-600 text-xs font-bold px-2 py-1 rounded inline-block">
                  {{ product.discount }}% OFF
                </div>
              </div>
            </div>
          </div>

          <!-- Category Filter Pills -->
          <div class="flex gap-2 mb-6 overflow-x-auto pb-2">
            <button
              v-for="cat in categories"
              :key="cat.name"
              @click="selectedCategory = cat.name"
              :class="[
                'px-4 py-2 rounded-full font-semibold whitespace-nowrap transition-all',
                selectedCategory === cat.name
                  ? 'bg-green-600 text-white'
                  : 'bg-white text-gray-700 hover:bg-gray-100'
              ]"
            >
              {{ cat.name }}
            </button>
          </div>

          <!-- Products Grid -->
          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <div
              v-for="product in filteredProducts"
              :key="product.id"
              class="bg-white rounded-lg shadow-sm hover:shadow-md transition-all overflow-hidden group"
            >
              <div class="aspect-square bg-gray-100 relative overflow-hidden">
                <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" />
                <div v-if="product.badge" class="absolute top-2 left-2 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">
                  {{ product.badge }}
                </div>
              </div>
              <div class="p-4">
                <div class="text-xs text-gray-500 mb-1">{{ product.category }}</div>
                <h3 class="font-semibold text-gray-800 mb-2 line-clamp-2 text-sm">{{ product.name }}</h3>
                <div class="flex items-center gap-1 mb-2">
                  <div class="flex text-orange-400 text-xs">
                    <i v-for="i in 5" :key="i" :class="i <= product.rating ? 'bi-star-fill' : 'bi-star'" class="bi"></i>
                  </div>
                  <span class="text-xs text-gray-500">({{ product.reviews }})</span>
                </div>
                <div class="flex items-center gap-2 mb-3">
                  <span class="text-xl font-bold text-green-600">${{ product.price }}</span>
                  <span v-if="product.oldPrice" class="text-sm text-gray-400 line-through">${{ product.oldPrice }}</span>
                </div>
                <button
                  @click="addToCart(product)"
                  class="w-full bg-green-600 text-white py-2 rounded-lg font-semibold hover:bg-green-700 transition-colors flex items-center justify-center gap-2"
                >
                  <i class="bi bi-cart-plus"></i>
                  Add to Cart
                </button>
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>

    <!-- Cart Sidebar -->
    <transition name="slide">
      <div v-if="showCart" class="fixed inset-0 z-50 overflow-hidden">
        <div class="absolute inset-0 bg-black bg-opacity-50" @click="showCart = false"></div>
        <div class="absolute right-0 top-0 bottom-0 w-full max-w-md bg-white shadow-2xl flex flex-col">
          <div class="bg-green-600 text-white p-4 flex justify-between items-center">
            <h3 class="text-xl font-bold">Shopping Cart ({{ cartItems.length }})</h3>
            <button @click="showCart = false" class="text-2xl hover:text-gray-200">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>

          <div v-if="cartItems.length === 0" class="flex-1 flex flex-col items-center justify-center text-gray-400 p-8">
            <i class="bi bi-cart-x text-6xl mb-4"></i>
            <p class="text-lg">Your cart is empty</p>
          </div>

          <div v-else class="flex-1 overflow-y-auto p-4">
            <div v-for="item in cartItems" :key="item.id" class="flex gap-4 mb-4 pb-4 border-b">
              <img :src="item.image" :alt="item.name" class="w-20 h-20 object-cover rounded" />
              <div class="flex-1">
                <h4 class="font-semibold text-sm mb-2">{{ item.name }}</h4>
                <div class="text-green-600 font-bold mb-2">${{ item.price }}</div>
                <div class="flex items-center gap-2">
                  <button @click="updateQuantity(item.id, -1)" class="w-7 h-7 border rounded flex items-center justify-center hover:bg-gray-100">
                    <i class="bi bi-dash"></i>
                  </button>
                  <span class="w-8 text-center font-semibold">{{ item.quantity }}</span>
                  <button @click="updateQuantity(item.id, 1)" class="w-7 h-7 border rounded flex items-center justify-center hover:bg-gray-100">
                    <i class="bi bi-plus"></i>
                  </button>
                  <button @click="removeFromCart(item.id)" class="ml-auto text-red-500 hover:text-red-700">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="cartItems.length > 0" class="border-t p-4 bg-gray-50">
            <div class="flex justify-between items-center mb-4 text-lg">
              <span class="font-semibold">Total:</span>
              <span class="text-2xl font-bold text-green-600">${{ cartTotal.toFixed(2) }}</span>
            </div>
            <button class="w-full bg-orange-500 text-white py-3 rounded-lg font-bold hover:bg-orange-600 transition-colors mb-2">
              Proceed to Checkout
            </button>
            <button @click="showCart = false" class="w-full border-2 border-gray-300 py-3 rounded-lg font-semibold hover:bg-gray-100">
              Continue Shopping
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white mt-12">
      <div class="container mx-auto px-4 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
          <div>
            <h4 class="font-bold text-lg mb-4">About FreshMart</h4>
            <p class="text-gray-400 text-sm leading-relaxed">Your trusted online marketplace for quality products at the best prices.</p>
          </div>
          <div>
            <h4 class="font-bold text-lg mb-4">Customer Service</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-green-400">Help Center</a></li>
              <li><a href="#" class="hover:text-green-400">Track Order</a></li>
              <li><a href="#" class="hover:text-green-400">Returns</a></li>
              <li><a href="#" class="hover:text-green-400">Contact Us</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold text-lg mb-4">Quick Links</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-green-400">My Account</a></li>
              <li><a href="#" class="hover:text-green-400">Wishlist</a></li>
              <li><a href="#" class="hover:text-green-400">Sell on FreshMart</a></li>
              <li><a href="#" class="hover:text-green-400">Privacy Policy</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold text-lg mb-4">Download App</h4>
            <div class="space-y-2">
              <button class="w-full bg-white text-gray-800 py-2 px-4 rounded flex items-center justify-center gap-2 hover:bg-gray-100">
                <i class="bi bi-apple text-xl"></i>
                <span class="text-sm font-semibold">App Store</span>
              </button>
              <button class="w-full bg-white text-gray-800 py-2 px-4 rounded flex items-center justify-center gap-2 hover:bg-gray-100">
                <i class="bi bi-google-play text-xl"></i>
                <span class="text-sm font-semibold">Google Play</span>
              </button>
            </div>
          </div>
        </div>
        <div class="border-t border-gray-700 pt-8 text-center text-sm text-gray-400">
          <p>&copy; 2025 FreshMart. All rights reserved.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'

const searchQuery = ref('')
const showCart = ref(false)
const selectedCategory = ref('All Categories')
const flashTimer = ref('02:45:30')

const categories = ref([
  { name: 'All Categories', icon: 'bi-grid' },
  { name: 'Electronics', icon: 'bi-laptop' },
  { name: 'Fashion', icon: 'bi-bag' },
  { name: 'Home & Living', icon: 'bi-house' },
  { name: 'Sports', icon: 'bi-dribbble' },
  { name: 'Beauty', icon: 'bi-heart' },
  { name: 'Books', icon: 'bi-book' },
  { name: 'Toys', icon: 'bi-controller' },
  { name: 'Groceries', icon: 'bi-basket' },
])

const products = ref([
  { id: 1, name: 'Wireless Bluetooth Headphones', category: 'Electronics', price: 79.99, oldPrice: 129.99, rating: 5, reviews: 234, image: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=400&fit=crop', badge: 'HOT' },
  { id: 2, name: 'Smart Watch Pro Series 5', category: 'Electronics', price: 299.99, oldPrice: 499.99, rating: 5, reviews: 567, image: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=400&h=400&fit=crop', badge: 'NEW' },
  { id: 3, name: 'Leather Crossbody Bag', category: 'Fashion', price: 49.99, oldPrice: 89.99, rating: 4, reviews: 89, image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=400&h=400&fit=crop' },
  { id: 4, name: 'Running Shoes Air Max', category: 'Sports', price: 119.99, oldPrice: 179.99, rating: 5, reviews: 423, image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400&h=400&fit=crop', badge: 'SALE' },
  { id: 5, name: 'Minimalist Coffee Table', category: 'Home & Living', price: 199.99, oldPrice: 299.99, rating: 4, reviews: 156, image: 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?w=400&h=400&fit=crop' },
  { id: 6, name: 'Organic Face Serum Set', category: 'Beauty', price: 34.99, oldPrice: 59.99, rating: 5, reviews: 678, image: 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=400&h=400&fit=crop', badge: 'HOT' },
  { id: 7, name: 'Digital Camera DSLR', category: 'Electronics', price: 599.99, oldPrice: 899.99, rating: 5, reviews: 234, image: 'https://images.unsplash.com/photo-1606980629793-8a5d82c1b3c7?w=400&h=400&fit=crop' },
  { id: 8, name: 'Yoga Mat Premium', category: 'Sports', price: 29.99, oldPrice: 49.99, rating: 4, reviews: 345, image: 'https://images.unsplash.com/photo-1601925260368-ae2f83cf8b7f?w=400&h=400&fit=crop' },
])

const flashSaleProducts = ref([
  { id: 101, name: 'Portable Speaker', price: 39.99, oldPrice: 79.99, discount: 50, image: 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=300&h=300&fit=crop' },
  { id: 102, name: 'Fitness Tracker', price: 49.99, oldPrice: 99.99, discount: 50, image: 'https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?w=300&h=300&fit=crop' },
  { id: 103, name: 'Sunglasses Classic', price: 24.99, oldPrice: 59.99, discount: 58, image: 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=300&h=300&fit=crop' },
  { id: 104, name: 'Water Bottle Steel', price: 14.99, oldPrice: 29.99, discount: 50, image: 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=300&h=300&fit=crop' },
])

const cartItems = ref([])

const filteredProducts = computed(() => {
  if (selectedCategory.value === 'All Categories') {
    return products.value
  }
  return products.value.filter(p => p.category === selectedCategory.value)
})

const cartTotal = computed(() => {
  return cartItems.value.reduce((sum, item) => sum + item.price * item.quantity, 0)
})

const addToCart = (product) => {
  const existingItem = cartItems.value.find(item => item.id === product.id)
  if (existingItem) {
    existingItem.quantity++
  } else {
    cartItems.value.push({ ...product, quantity: 1 })
  }
}

const removeFromCart = (productId) => {
  cartItems.value = cartItems.value.filter(item => item.id !== productId)
}

const updateQuantity = (productId, change) => {
  const item = cartItems.value.find(item => item.id === productId)
  if (item) {
    item.quantity += change
    if (item.quantity <= 0) {
      removeFromCart(productId)
    }
  }
}

let timerInterval
onMounted(() => {
  timerInterval = setInterval(() => {
    const [h, m, s] = flashTimer.value.split(':').map(Number)
    let totalSeconds = h * 3600 + m * 60 + s - 1
    if (totalSeconds < 0) totalSeconds = 86399
    const hours = Math.floor(totalSeconds / 3600).toString().padStart(2, '0')
    const minutes = Math.floor((totalSeconds % 3600) / 60).toString().padStart(2, '0')
    const seconds = (totalSeconds % 60).toString().padStart(2, '0')
    flashTimer.value = `${hours}:${minutes}:${seconds}`
  }, 1000)
})

onUnmounted(() => {
  clearInterval(timerInterval)
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

* {
  font-family: 'Inter', sans-serif;
}

.slide-enter-active, .slide-leave-active {
  transition: all 0.3s ease;
}

.slide-enter-from {
  transform: translateX(100%);
}

.slide-leave-to {
  transform: translateX(100%);
}

.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>