<template>
  <div class="min-h-screen bg-gradient-to-br from-pink-50 via-white to-teal-50 font-sans">
    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 shadow-sm">
      <div class="container mx-auto px-4 py-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-10 h-10 bg-gradient-to-br from-pink-500 to-teal-500 rounded-full"></div>
            <span class="text-2xl font-bold bg-gradient-to-r from-pink-600 to-teal-600 bg-clip-text text-transparent">FunShop</span>
          </div>
          
          <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
            <a href="#" class="hover:text-pink-600 transition-colors">Home</a>
            <a href="#" class="hover:text-pink-600 transition-colors">Shop</a>
            <a href="#" class="hover:text-pink-600 transition-colors">Deals</a>
            <a href="#" class="hover:text-pink-600 transition-colors">Contact</a>
          </nav>
          
          <div class="flex items-center gap-3">
            <button class="hover:text-pink-600 transition-colors">
              <i class="bi bi-search text-xl"></i>
            </button>
            <button class="hover:text-pink-600 transition-colors">
              <i class="bi bi-heart text-xl"></i>
            </button>
            <button @click="toggleCart" class="relative bg-gradient-to-r from-pink-500 to-teal-500 text-white px-4 py-2 rounded-full hover:shadow-lg transition-shadow">
              <i class="bi bi-bag-heart"></i>
              <span v-if="cartCount" class="ml-2 font-bold">{{ cartCount }}</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Hero Section -->
    <section class="container mx-auto px-4 py-12">
      <div class="bg-gradient-to-r from-pink-500 to-teal-500 rounded-3xl p-8 md:p-16 text-white relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 left-0 w-96 h-96 bg-white/10 rounded-full blur-3xl"></div>
        <div class="relative z-10 max-w-2xl">
          <span class="inline-block bg-white/20 px-4 py-2 rounded-full text-sm mb-4">✨ New Arrivals</span>
          <h1 class="text-5xl md:text-7xl font-bold mb-6 leading-tight">
            Shop Happy, Live Colorful! 🌈
          </h1>
          <p class="text-xl mb-8 text-white/90">
            Discover products that bring joy to your everyday life
          </p>
          <button class="bg-white text-pink-600 px-8 py-4 rounded-full font-bold hover:scale-105 transition-transform shadow-xl">
            Explore Now 🚀
          </button>
        </div>
      </div>
    </section>

    <!-- Featured Categories -->
    <section class="container mx-auto px-4 py-12">
      <h2 class="text-3xl font-bold mb-8 text-center">Shop by Vibe ✨</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div v-for="(cat, idx) in categories" :key="idx" class="bg-white rounded-2xl p-6 text-center hover:shadow-xl transition-shadow cursor-pointer group">
          <div class="text-5xl mb-3 group-hover:scale-110 transition-transform">{{ cat.emoji }}</div>
          <h3 class="font-bold">{{ cat.name }}</h3>
        </div>
      </div>
    </section>

    <!-- Products Grid -->
    <section class="container mx-auto px-4 py-12">
      <div class="flex items-center justify-between mb-8">
        <h2 class="text-3xl font-bold">Trending Now 🔥</h2>
        <button class="text-pink-600 font-medium hover:underline">View All →</button>
      </div>
      
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="product in products" :key="product.id" class="bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all hover:-translate-y-2 group">
          <div class="relative aspect-square overflow-hidden bg-gradient-to-br from-pink-100 to-teal-100">
            <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
            <span class="absolute top-3 left-3 bg-pink-500 text-white px-3 py-1 rounded-full text-xs font-bold">
              {{ product.badge }}
            </span>
            <button @click="addToCart(product)" class="absolute bottom-3 right-3 bg-white text-pink-600 w-12 h-12 rounded-full flex items-center justify-center shadow-lg opacity-0 group-hover:opacity-100 transition-all hover:scale-110">
              <i class="bi bi-cart-plus-fill text-xl"></i>
            </button>
          </div>
          <div class="p-4">
            <h3 class="font-bold mb-2">{{ product.name }}</h3>
            <div class="flex items-center gap-1 mb-2">
              <i v-for="n in 5" :key="n" class="bi bi-star-fill text-yellow-400 text-xs"></i>
              <span class="text-xs text-gray-600 ml-1">({{ product.reviews }})</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-2xl font-bold text-pink-600">${{ product.price }}</span>
              <span v-if="product.oldPrice" class="text-sm text-gray-400 line-through">${{ product.oldPrice }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Cart Sidebar -->
    <transition name="slide">
      <div v-if="showCart" class="fixed inset-0 z-50">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="toggleCart"></div>
        <div class="absolute right-0 top-0 bottom-0 w-full md:w-96 bg-white shadow-2xl overflow-y-auto">
          <div class="p-6">
            <div class="flex items-center justify-between mb-8">
              <h2 class="text-2xl font-bold">Your Cart 🛍️</h2>
              <button @click="toggleCart" class="hover:text-pink-600">
                <i class="bi bi-x-lg text-2xl"></i>
              </button>
            </div>
            
            <div v-if="cart.length === 0" class="text-center py-12">
              <div class="text-7xl mb-4">🛒</div>
              <p class="text-gray-500">Your cart is empty</p>
              <button @click="toggleCart" class="mt-4 text-pink-600 font-medium hover:underline">
                Start Shopping
              </button>
            </div>
            
            <div v-else>
              <div v-for="item in cart" :key="item.id" class="flex gap-4 mb-6 pb-6 border-b">
                <img :src="item.image" :alt="item.name" class="w-24 h-24 object-cover rounded-xl">
                <div class="flex-1">
                  <h3 class="font-bold mb-1">{{ item.name }}</h3>
                  <p class="text-pink-600 font-bold mb-3">${{ item.price }}</p>
                  <div class="flex items-center gap-2">
                    <button @click="decreaseQuantity(item)" class="w-8 h-8 bg-gray-100 rounded-full hover:bg-pink-100">-</button>
                    <span class="w-8 text-center font-bold">{{ item.quantity }}</span>
                    <button @click="increaseQuantity(item)" class="w-8 h-8 bg-gray-100 rounded-full hover:bg-pink-100">+</button>
                  </div>
                </div>
                <button @click="removeFromCart(item)" class="hover:text-red-500">
                  <i class="bi bi-trash-fill"></i>
                </button>
              </div>
              
              <div class="mt-8 space-y-4">
                <div class="bg-gradient-to-r from-pink-50 to-teal-50 p-4 rounded-xl">
                  <div class="flex items-center justify-between mb-2">
                    <span class="text-sm text-gray-600">Subtotal</span>
                    <span class="font-bold">${{ cartTotal }}</span>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">Shipping</span>
                    <span class="text-green-600 font-medium">FREE 🎉</span>
                  </div>
                </div>
                <div class="flex items-center justify-between text-xl font-bold">
                  <span>Total</span>
                  <span class="text-pink-600">${{ cartTotal }}</span>
                </div>
                <button class="w-full bg-gradient-to-r from-pink-500 to-teal-500 text-white py-4 rounded-xl font-bold hover:shadow-xl transition-shadow">
                  Checkout 💳
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </transition>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-16 mt-20">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
          <div>
            <div class="flex items-center gap-2 mb-4">
              <div class="w-8 h-8 bg-gradient-to-br from-pink-500 to-teal-500 rounded-full"></div>
              <span class="text-xl font-bold">FunShop</span>
            </div>
            <p class="text-gray-400 text-sm">Making shopping fun and colorful! 🌈</p>
          </div>
          <div>
            <h4 class="font-bold mb-4">Quick Links</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-pink-400 transition-colors">About Us</a></li>
              <li><a href="#" class="hover:text-pink-400 transition-colors">Contact</a></li>
              <li><a href="#" class="hover:text-pink-400 transition-colors">FAQs</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold mb-4">Customer Care</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-pink-400 transition-colors">Shipping</a></li>
              <li><a href="#" class="hover:text-pink-400 transition-colors">Returns</a></li>
              <li><a href="#" class="hover:text-pink-400 transition-colors">Track Order</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold mb-4">Follow Us</h4>
            <div class="flex gap-3">
              <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-pink-500 transition-colors">
                <i class="bi bi-instagram"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-pink-500 transition-colors">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="#" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-pink-500 transition-colors">
                <i class="bi bi-twitter"></i>
              </a>
            </div>
          </div>
        </div>
        <div class="text-center text-sm text-gray-500 pt-8 border-t border-gray-800">
          © 2025 FunShop. Made with 💖
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const showCart = ref(false)
const cart = ref([])

const categories = ref([
  { name: 'Fashion', emoji: '👗' },
  { name: 'Tech', emoji: '📱' },
  { name: 'Home', emoji: '🏠' },
  { name: 'Beauty', emoji: '💄' }
])

const products = ref([
  { id: 1, name: 'Colorful Sneakers', price: 79, oldPrice: 99, badge: 'SALE', reviews: 234, image: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&h=500&fit=crop' },
  { id: 2, name: 'Wireless Earbuds', price: 129, badge: 'NEW', reviews: 456, image: 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=500&h=500&fit=crop' },
  { id: 3, name: 'Stylish Backpack', price: 59, oldPrice: 79, badge: 'HOT', reviews: 189, image: 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&h=500&fit=crop' },
  { id: 4, name: 'Smart Watch', price: 199, badge: 'NEW', reviews: 567, image: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=500&h=500&fit=crop' },
  { id: 5, name: 'Summer Dress', price: 49, oldPrice: 69, badge: 'SALE', reviews: 345, image: 'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=500&h=500&fit=crop' },
  { id: 6, name: 'Coffee Maker', price: 89, badge: 'HOT', reviews: 278, image: 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?w=500&h=500&fit=crop' },
  { id: 7, name: 'Yoga Mat', price: 39, badge: 'NEW', reviews: 423, image: 'https://images.unsplash.com/photo-1601925260368-ae2f83cf8b7f?w=500&h=500&fit=crop' },
  { id: 8, name: 'Desk Lamp', price: 45, oldPrice: 65, badge: 'SALE', reviews: 156, image: 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=500&h=500&fit=crop' }
])

const cartCount = computed(() => cart.value.reduce((sum, item) => sum + item.quantity, 0))
const cartTotal = computed(() => cart.value.reduce((sum, item) => sum + (item.price * item.quantity), 0).toFixed(2))

const toggleCart = () => showCart.value = !showCart.value
const addToCart = (product) => {
  const existingItem = cart.value.find(item => item.id === product.id)
  if (existingItem) {
    existingItem.quantity++
  } else {
    cart.value.push({ ...product, quantity: 1 })
  }
  showCart.value = true
}
const removeFromCart = (item) => cart.value = cart.value.filter(i => i.id !== item.id)
const increaseQuantity = (item) => item.quantity++
const decreaseQuantity = (item) => {
  if (item.quantity > 1) item.quantity--
  else removeFromCart(item)
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap');
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

.font-sans {
  font-family: 'Poppins', sans-serif;
}

.slide-enter-active, .slide-leave-active {
  transition: all 0.3s ease;
}

.slide-enter-from .absolute.right-0,
.slide-leave-to .absolute.right-0 {
  transform: translateX(100%);
}
</style>