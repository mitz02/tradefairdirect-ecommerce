<template>
  <div class="min-h-screen bg-gray-100">
    <!-- Top Banner -->
    <div class="bg-gradient-to-r from-blue-900 to-blue-800 text-white py-2 text-sm">
      <div class="container mx-auto px-4 flex justify-between items-center">
        <div class="flex gap-6">
          <span class="flex items-center gap-1"><i class="bi bi-truck"></i> Free Shipping Over $50</span>
          <span class="flex items-center gap-1"><i class="bi bi-shield-check"></i> Secure Shopping</span>
        </div>
        <div class="flex gap-4">
          <a href="#" class="hover:text-blue-200">About</a>
          <a href="#" class="hover:text-blue-200">Contact</a>
        </div>
      </div>
    </div>

    <!-- Main Header -->
    <header class="bg-white shadow sticky top-0 z-40">
      <div class="container mx-auto px-4">
        <div class="flex items-center justify-between py-4">
          <!-- Logo -->
          <div class="flex items-center gap-2">
            <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center text-white text-xl font-bold">
              M
            </div>
            <div>
              <div class="text-xl font-bold text-gray-800">MEGA<span class="text-blue-600">STORE</span></div>
              <div class="text-xs text-gray-500">Professional Shopping</div>
            </div>
          </div>

          <!-- Search -->
          <div class="flex-1 max-w-2xl mx-8 hidden md:block">
            <div class="relative">
              <input
                type="text"
                v-model="searchQuery"
                placeholder="Search for products..."
                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600"
              />
              <button class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600">
                <i class="bi bi-search text-xl"></i>
              </button>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-4">
            <button class="hidden md:flex flex-col items-center text-gray-600 hover:text-blue-600">
              <i class="bi bi-person text-2xl"></i>
              <span class="text-xs">Account</span>
            </button>
            
            <button @click="showCart = !showCart" class="relative flex flex-col items-center text-gray-600 hover:text-blue-600">
              <i class="bi bi-bag text-2xl"></i>
              <span class="text-xs">Cart</span>
              <span v-if="cartItems.length > 0" class="absolute -top-1 -right-1 bg-blue-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-bold">
                {{ cartItems.length }}
              </span>
            </button>
          </div>
        </div>

        <!-- Navigation -->
        <nav class="border-t hidden md:block">
          <ul class="flex gap-8 py-3">
            <li><a href="#" class="text-gray-700 hover:text-blue-600 font-medium">Home</a></li>
            <li><a href="#" class="text-gray-700 hover:text-blue-600 font-medium">Shop</a></li>
            <li><a href="#" class="text-gray-700 hover:text-blue-600 font-medium">Deals</a></li>
            <li><a href="#" class="text-gray-700 hover:text-blue-600 font-medium">New Arrivals</a></li>
            <li><a href="#" class="text-gray-700 hover:text-blue-600 font-medium">Brands</a></li>
          </ul>
        </nav>
      </div>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-6">
      <div class="flex gap-6">
        <!-- Sidebar -->
        <aside class="w-72 flex-shrink-0 hidden lg:block space-y-6">
          <!-- Categories -->
          <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="bg-blue-600 text-white px-4 py-3 font-bold">
              <i class="bi bi-filter-left mr-2"></i>SHOP BY CATEGORY
            </div>
            <div class="divide-y">
              <button
                v-for="category in categories"
                :key="category.name"
                @click="selectedCategory = category.name"
                :class="[
                  'w-full text-left px-4 py-3 hover:bg-blue-50 flex items-center justify-between transition-colors group',
                  selectedCategory === category.name ? 'bg-blue-50 text-blue-600' : 'text-gray-700'
                ]"
              >
                <span class="flex items-center gap-3">
                  <i :class="category.icon" class="text-lg w-5"></i>
                  <span :class="selectedCategory === category.name ? 'font-semibold' : ''">{{ category.name }}</span>
                </span>
                <i class="bi bi-chevron-right text-xs opacity-0 group-hover:opacity-100 transition-opacity"></i>
              </button>
            </div>
          </div>

          <!-- Price Filter -->
          <div class="bg-white rounded-lg shadow-sm p-4">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
              <i class="bi bi-cash-stack"></i>
              PRICE RANGE
            </h3>
            <div class="space-y-3">
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 accent-blue-600" />
                <span class="text-sm text-gray-700">Under $25</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 accent-blue-600" />
                <span class="text-sm text-gray-700">$25 - $50</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 accent-blue-600" />
                <span class="text-sm text-gray-700">$50 - $100</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 accent-blue-600" />
                <span class="text-sm text-gray-700">$100 - $200</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 accent-blue-600" />
                <span class="text-sm text-gray-700">Over $200</span>
              </label>
            </div>
          </div>

          <!-- Brands -->
          <div class="bg-white rounded-lg shadow-sm p-4">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
              <i class="bi bi-award"></i>
              TOP BRANDS
            </h3>
            <div class="space-y-3">
              <label v-for="brand in ['Apple', 'Samsung', 'Nike', 'Adidas', 'Sony']" :key="brand" class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="w-4 h-4 accent-blue-600" />
                <span class="text-sm text-gray-700">{{ brand }}</span>
              </label>
            </div>
          </div>

          <!-- Banner -->
          <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-lg p-6 text-white">
            <div class="text-2xl font-bold mb-2">SPECIAL OFFER</div>
            <div class="text-sm mb-4">Get extra 20% off on your first order</div>
            <button class="bg-white text-blue-600 px-4 py-2 rounded font-semibold hover:bg-gray-100 w-full">
              Claim Now
            </button>
          </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1">
          <!-- Hero Banner -->
          <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-6">
            <div class="relative h-80 bg-gradient-to-r from-blue-600 to-blue-800">
              <div class="absolute inset-0 flex items-center">
                <div class="container mx-auto px-12">
                  <div class="max-w-xl">
                    <div class="text-blue-200 font-semibold mb-2">SUMMER COLLECTION 2024</div>
                    <h1 class="text-5xl font-bold text-white mb-4 text-balance">Premium Quality at Your Fingertips</h1>
                    <p class="text-blue-100 text-lg mb-6">Discover our curated selection of professional-grade products</p>
                    <button class="bg-white text-blue-600 px-8 py-3 rounded-lg font-bold hover:bg-gray-100 transition-all">
                      Explore Now
                    </button>
                  </div>
                </div>
              </div>
              <img src="https://images.unsplash.com/photo-1472851294608-062f824d29cc?w=1200&h=400&fit=crop" class="w-full h-full object-cover opacity-20" alt="Banner" />
            </div>
          </div>

          <!-- Featured Categories -->
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div v-for="cat in categories.slice(1, 5)" :key="cat.name" class="bg-white rounded-lg shadow-sm p-6 text-center hover:shadow-md transition-shadow cursor-pointer">
              <i :class="cat.icon" class="text-4xl text-blue-600 mb-3"></i>
              <div class="font-semibold text-gray-800">{{ cat.name }}</div>
            </div>
          </div>

          <!-- Toolbar -->
          <div class="bg-white rounded-lg shadow-sm p-4 mb-6 flex items-center justify-between">
            <div class="text-gray-600">
              Showing <span class="font-semibold">{{ filteredProducts.length }}</span> products
            </div>
            <div class="flex items-center gap-4">
              <select class="border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:border-blue-600">
                <option>Sort by: Featured</option>
                <option>Price: Low to High</option>
                <option>Price: High to Low</option>
                <option>Newest First</option>
              </select>
              <div class="flex gap-2">
                <button class="p-2 border border-gray-300 rounded hover:bg-gray-100">
                  <i class="bi bi-grid-3x3-gap"></i>
                </button>
                <button class="p-2 border border-gray-300 rounded hover:bg-gray-100">
                  <i class="bi bi-list"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- Products Grid -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
              v-for="product in filteredProducts"
              :key="product.id"
              class="bg-white rounded-lg shadow-sm hover:shadow-lg transition-all overflow-hidden group"
            >
              <div class="relative aspect-square bg-gray-100 overflow-hidden">
                <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                <div v-if="product.badge" class="absolute top-3 left-3 bg-blue-600 text-white text-xs font-bold px-3 py-1 rounded-full">
                  {{ product.badge }}
                </div>
                <div class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity">
                  <button class="w-10 h-10 bg-white rounded-full shadow-md flex items-center justify-center hover:bg-blue-600 hover:text-white transition-colors">
                    <i class="bi bi-heart"></i>
                  </button>
                </div>
              </div>
              <div class="p-5">
                <div class="text-xs text-blue-600 font-semibold mb-2">{{ product.category }}</div>
                <h3 class="font-bold text-gray-800 mb-2 line-clamp-2">{{ product.name }}</h3>
                <div class="flex items-center gap-1 mb-3">
                  <div class="flex text-yellow-400">
                    <i v-for="i in 5" :key="i" :class="i <= product.rating ? 'bi-star-fill' : 'bi-star'" class="bi text-sm"></i>
                  </div>
                  <span class="text-xs text-gray-500 ml-1">({{ product.reviews }} reviews)</span>
                </div>
                <div class="flex items-center justify-between mb-4">
                  <div>
                    <div class="text-2xl font-bold text-gray-900">${{ product.price }}</div>
                    <div v-if="product.oldPrice" class="text-sm text-gray-400 line-through">${{ product.oldPrice }}</div>
                  </div>
                  <div v-if="product.oldPrice" class="text-green-600 font-semibold text-sm">
                    Save {{ Math.round((1 - product.price / product.oldPrice) * 100) }}%
                  </div>
                </div>
                <button
                  @click="addToCart(product)"
                  class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors flex items-center justify-center gap-2"
                >
                  <i class="bi bi-cart-plus"></i>
                  Add to Cart
                </button>
              </div>
            </div>
          </div>

          <!-- Pagination -->
          <div class="mt-8 flex justify-center">
            <div class="flex gap-2">
              <button class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-100">
                <i class="bi bi-chevron-left"></i>
              </button>
              <button class="px-4 py-2 bg-blue-600 text-white rounded">1</button>
              <button class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-100">2</button>
              <button class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-100">3</button>
              <button class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-100">
                <i class="bi bi-chevron-right"></i>
              </button>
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
          <div class="bg-blue-600 text-white p-5 flex justify-between items-center">
            <h3 class="text-xl font-bold flex items-center gap-2">
              <i class="bi bi-bag-check"></i>
              Shopping Bag ({{ cartItems.length }})
            </h3>
            <button @click="showCart = false" class="text-2xl hover:text-blue-100">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>

          <div v-if="cartItems.length === 0" class="flex-1 flex flex-col items-center justify-center text-gray-400 p-8">
            <i class="bi bi-bag-x text-7xl mb-4"></i>
            <p class="text-lg font-semibold mb-2">Your bag is empty</p>
            <p class="text-sm text-center">Add some products to get started</p>
          </div>

          <div v-else class="flex-1 overflow-y-auto p-5">
            <div v-for="item in cartItems" :key="item.id" class="flex gap-4 mb-5 pb-5 border-b">
              <img :src="item.image" :alt="item.name" class="w-24 h-24 object-cover rounded-lg" />
              <div class="flex-1">
                <h4 class="font-bold text-gray-800 mb-1">{{ item.name }}</h4>
                <div class="text-sm text-gray-500 mb-2">{{ item.category }}</div>
                <div class="text-blue-600 font-bold text-lg mb-3">${{ (item.price * item.quantity).toFixed(2) }}</div>
                <div class="flex items-center gap-3">
                  <button @click="updateQuantity(item.id, -1)" class="w-8 h-8 border-2 border-gray-300 rounded-lg flex items-center justify-center hover:bg-gray-100 font-bold">
                    <i class="bi bi-dash"></i>
                  </button>
                  <span class="w-10 text-center font-bold text-gray-800">{{ item.quantity }}</span>
                  <button @click="updateQuantity(item.id, 1)" class="w-8 h-8 border-2 border-gray-300 rounded-lg flex items-center justify-center hover:bg-gray-100 font-bold">
                    <i class="bi bi-plus"></i>
                  </button>
                  <button @click="removeFromCart(item.id)" class="ml-auto text-red-500 hover:text-red-700">
                    <i class="bi bi-trash text-lg"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="cartItems.length > 0" class="border-t bg-gray-50 p-5">
            <div class="space-y-2 mb-4">
              <div class="flex justify-between text-gray-600">
                <span>Subtotal:</span>
                <span class="font-semibold">${{ cartTotal.toFixed(2) }}</span>
              </div>
              <div class="flex justify-between text-gray-600">
                <span>Shipping:</span>
                <span class="font-semibold text-green-600">Free</span>
              </div>
              <div class="flex justify-between text-xl font-bold text-gray-800 pt-2 border-t">
                <span>Total:</span>
                <span class="text-blue-600">${{ cartTotal.toFixed(2) }}</span>
              </div>
            </div>
            <button class="w-full bg-blue-600 text-white py-4 rounded-lg font-bold hover:bg-blue-700 transition-colors mb-3 flex items-center justify-center gap-2">
              <i class="bi bi-lock"></i>
              Secure Checkout
            </button>
            <button @click="showCart = false" class="w-full border-2 border-gray-300 py-3 rounded-lg font-semibold hover:bg-gray-100">
              Continue Shopping
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white mt-16">
      <div class="container mx-auto px-4 py-12">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-8 mb-8">
          <div class="md:col-span-2">
            <div class="flex items-center gap-2 mb-4">
              <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center text-xl font-bold">
                M
              </div>
              <div class="text-xl font-bold">MEGA<span class="text-blue-400">STORE</span></div>
            </div>
            <p class="text-gray-400 text-sm mb-4 leading-relaxed">Your trusted destination for premium quality products. We deliver excellence in every order.</p>
            <div class="flex gap-3">
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-twitter"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-instagram"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-blue-600 transition-colors">
                <i class="bi bi-linkedin"></i>
              </a>
            </div>
          </div>
          <div>
            <h4 class="font-bold mb-4">Company</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-blue-400">About Us</a></li>
              <li><a href="#" class="hover:text-blue-400">Careers</a></li>
              <li><a href="#" class="hover:text-blue-400">Press</a></li>
              <li><a href="#" class="hover:text-blue-400">Blog</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold mb-4">Support</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-blue-400">Help Center</a></li>
              <li><a href="#" class="hover:text-blue-400">Track Order</a></li>
              <li><a href="#" class="hover:text-blue-400">Returns</a></li>
              <li><a href="#" class="hover:text-blue-400">Shipping Info</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold mb-4">Legal</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-blue-400">Privacy Policy</a></li>
              <li><a href="#" class="hover:text-blue-400">Terms of Service</a></li>
              <li><a href="#" class="hover:text-blue-400">Cookie Policy</a></li>
              <li><a href="#" class="hover:text-blue-400">Sitemap</a></li>
            </ul>
          </div>
        </div>
        <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
          <p class="text-sm text-gray-400">&copy; 2025 MegaStore. All rights reserved.</p>
          <div class="flex gap-4">
            <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" alt="PayPal" class="h-6 opacity-70" />
            <img src="https://upload.wikimedia.org/wikipedia/commons/0/04/Visa.svg" alt="Visa" class="h-6 opacity-70" />
            <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" alt="Mastercard" class="h-6 opacity-70" />
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const searchQuery = ref('')
const showCart = ref(false)
const selectedCategory = ref('All Categories')

const categories = ref([
  { name: 'All Categories', icon: 'bi-grid-fill' },
  { name: 'Electronics', icon: 'bi-laptop' },
  { name: 'Fashion', icon: 'bi-bag-heart' },
  { name: 'Home & Living', icon: 'bi-house-door' },
  { name: 'Sports & Outdoors', icon: 'bi-bicycle' },
  { name: 'Beauty & Health', icon: 'bi-heart-pulse' },
  { name: 'Books & Media', icon: 'bi-book' },
  { name: 'Toys & Games', icon: 'bi-controller' },
  { name: 'Automotive', icon: 'bi-car-front' },
])

const products = ref([
  { id: 1, name: 'Premium Wireless Headphones', category: 'Electronics', price: 149.99, oldPrice: 249.99, rating: 5, reviews: 1234, image: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&h=500&fit=crop', badge: 'BESTSELLER' },
  { id: 2, name: 'Smart Watch Series X', category: 'Electronics', price: 399.99, oldPrice: 599.99, rating: 5, reviews: 2567, image: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=500&h=500&fit=crop', badge: 'NEW' },
  { id: 3, name: 'Designer Leather Handbag', category: 'Fashion', price: 89.99, oldPrice: 159.99, rating: 4, reviews: 456, image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=500&h=500&fit=crop' },
  { id: 4, name: 'Professional Running Shoes', category: 'Sports & Outdoors', price: 129.99, oldPrice: 189.99, rating: 5, reviews: 1890, image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&h=500&fit=crop', badge: 'POPULAR' },
  { id: 5, name: 'Modern Coffee Table Set', category: 'Home & Living', price: 249.99, oldPrice: 399.99, rating: 4, reviews: 234, image: 'https://images.unsplash.com/photo-1533090481720-856c6e3c1fdc?w=500&h=500&fit=crop' },
  { id: 6, name: 'Luxury Skincare Collection', category: 'Beauty & Health', price: 79.99, oldPrice: 129.99, rating: 5, reviews: 3456, image: 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=500&h=500&fit=crop', badge: 'TRENDING' },
  { id: 7, name: 'Professional DSLR Camera', category: 'Electronics', price: 899.99, oldPrice: 1299.99, rating: 5, reviews: 567, image: 'https://images.unsplash.com/photo-1606980629793-8a5d82c1b3c7?w=500&h=500&fit=crop' },
  { id: 8, name: 'Premium Yoga Mat & Accessories', category: 'Sports & Outdoors', price: 49.99, oldPrice: 79.99, rating: 4, reviews: 890, image: 'https://images.unsplash.com/photo-1601925260368-ae2f83cf8b7f?w=500&h=500&fit=crop' },
  { id: 9, name: 'Smart Home Speaker System', category: 'Electronics', price: 199.99, oldPrice: 299.99, rating: 5, reviews: 1567, image: 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=500&h=500&fit=crop' },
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
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');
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