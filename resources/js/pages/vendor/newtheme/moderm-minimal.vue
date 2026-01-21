<template>
  <div class="min-h-screen bg-white font-sans">
    <!-- Top Bar -->
    <div class="bg-black text-white text-center py-2 text-xs tracking-wide">
      FREE SHIPPING ON ORDERS OVER $100
    </div>

    <!-- Header -->
    <header class="border-b sticky top-0 z-50 bg-white">
      <div class="container mx-auto px-4 py-4">
        <div class="flex items-center justify-between">
          <button class="md:hidden">
            <i class="bi bi-list text-2xl"></i>
          </button>
          
          <div class="text-2xl font-bold">
            MINIMALIST
          </div>
          
          <nav class="hidden md:flex items-center gap-8 text-sm absolute left-1/2 -translate-x-1/2">
            <a href="#" class="hover:text-blue-600 transition-colors">Shop</a>
            <a href="#" class="hover:text-blue-600 transition-colors">New</a>
            <a href="#" class="hover:text-blue-600 transition-colors">Sale</a>
            <a href="#" class="hover:text-blue-600 transition-colors">About</a>
          </nav>
          
          <div class="flex items-center gap-4">
            <button class="hover:text-blue-600 transition-colors">
              <i class="bi bi-person text-xl"></i>
            </button>
            <button @click="toggleCart" class="relative hover:text-blue-600 transition-colors">
              <i class="bi bi-cart3 text-xl"></i>
              <span v-if="cartCount" class="absolute -top-2 -right-2 bg-blue-600 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center">{{ cartCount }}</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Hero Section -->
    <section class="container mx-auto px-4 py-16">
      <div class="grid md:grid-cols-2 gap-12 items-center">
        <div>
          <p class="text-blue-600 text-sm mb-4 font-medium">NEW COLLECTION</p>
          <h1 class="text-5xl md:text-6xl font-bold mb-6 leading-tight">
            Simplicity is the ultimate sophistication
          </h1>
          <p class="text-gray-600 mb-8 text-lg leading-relaxed">
            Discover our curated collection of minimalist essentials designed for modern living.
          </p>
          <button class="bg-black text-white px-8 py-4 hover:bg-blue-600 transition-colors">
            Shop Now
          </button>
        </div>
        <div>
          <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&h=1000&fit=crop" alt="Hero" class="w-full rounded-lg shadow-xl">
        </div>
      </div>
    </section>

    <!-- Categories -->
    <section class="container mx-auto px-4 py-16">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div v-for="category in categories" :key="category" class="group cursor-pointer">
          <div class="bg-gray-100 rounded-lg p-8 text-center group-hover:bg-blue-50 transition-colors">
            <i :class="`bi ${category.icon} text-4xl mb-4 block group-hover:text-blue-600 transition-colors`"></i>
            <h3 class="font-medium">{{ category.name }}</h3>
          </div>
        </div>
      </div>
    </section>

    <!-- Products Grid -->
    <section class="container mx-auto px-4 py-16">
      <div class="flex items-center justify-between mb-12">
        <h2 class="text-3xl font-bold">Featured Products</h2>
        <select class="border rounded px-4 py-2 text-sm">
          <option>Sort by</option>
          <option>Price: Low to High</option>
          <option>Price: High to Low</option>
          <option>Newest</option>
        </select>
      </div>
      
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="product in products" :key="product.id" class="group cursor-pointer">
          <div class="relative overflow-hidden mb-4 rounded-lg bg-gray-50 aspect-square">
            <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
            <button @click="addToCart(product)" class="absolute bottom-4 right-4 bg-white text-black w-12 h-12 rounded-full flex items-center justify-center shadow-lg opacity-0 group-hover:opacity-100 transition-opacity hover:bg-blue-600 hover:text-white">
              <i class="bi bi-cart-plus"></i>
            </button>
          </div>
          <h3 class="font-medium mb-1">{{ product.name }}</h3>
          <p class="text-gray-600 text-sm mb-2">{{ product.category }}</p>
          <p class="font-bold text-lg">${{ product.price }}</p>
        </div>
      </div>
    </section>

    <!-- Cart Sidebar -->
    <transition name="slide">
      <div v-if="showCart" class="fixed inset-0 z-50">
        <div class="absolute inset-0 bg-black/40" @click="toggleCart"></div>
        <div class="absolute right-0 top-0 bottom-0 w-full md:w-96 bg-white shadow-2xl overflow-y-auto">
          <div class="p-6">
            <div class="flex items-center justify-between mb-8">
              <h2 class="text-2xl font-bold">Cart ({{ cartCount }})</h2>
              <button @click="toggleCart" class="hover:text-blue-600">
                <i class="bi bi-x-lg text-2xl"></i>
              </button>
            </div>
            
            <div v-if="cart.length === 0" class="text-center py-12">
              <i class="bi bi-cart3 text-6xl text-gray-300 mb-4 block"></i>
              <p class="text-gray-500">Your cart is empty</p>
            </div>
            
            <div v-else>
              <div v-for="item in cart" :key="item.id" class="flex gap-4 mb-6 pb-6 border-b">
                <img :src="item.image" :alt="item.name" class="w-20 h-20 object-cover rounded">
                <div class="flex-1">
                  <h3 class="font-medium mb-1">{{ item.name }}</h3>
                  <p class="text-sm text-gray-600 mb-3">${{ item.price }}</p>
                  <div class="flex items-center gap-2">
                    <button @click="decreaseQuantity(item)" class="w-8 h-8 border rounded hover:bg-gray-100">-</button>
                    <span class="w-8 text-center">{{ item.quantity }}</span>
                    <button @click="increaseQuantity(item)" class="w-8 h-8 border rounded hover:bg-gray-100">+</button>
                  </div>
                </div>
                <button @click="removeFromCart(item)" class="hover:text-red-500">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
              
              <div class="mt-8 pt-6 border-t space-y-4">
                <div class="flex items-center justify-between text-sm">
                  <span class="text-gray-600">Subtotal</span>
                  <span>${{ cartTotal }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                  <span class="text-gray-600">Shipping</span>
                  <span>Free</span>
                </div>
                <div class="flex items-center justify-between font-bold text-lg pt-4 border-t">
                  <span>Total</span>
                  <span>${{ cartTotal }}</span>
                </div>
                <button class="w-full bg-blue-600 text-white py-4 rounded hover:bg-blue-700 transition-colors font-medium">
                  Checkout
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </transition>

    <!-- Footer -->
    <footer class="bg-gray-50 py-16 mt-20">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
          <div>
            <h3 class="text-xl font-bold mb-4">MINIMALIST</h3>
            <p class="text-sm text-gray-600 leading-relaxed">Elevating everyday essentials with thoughtful design.</p>
          </div>
          <div>
            <h4 class="font-medium mb-4">Shop</h4>
            <ul class="space-y-2 text-sm text-gray-600">
              <li><a href="#" class="hover:text-blue-600 transition-colors">New Arrivals</a></li>
              <li><a href="#" class="hover:text-blue-600 transition-colors">Best Sellers</a></li>
              <li><a href="#" class="hover:text-blue-600 transition-colors">Sale</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-medium mb-4">Help</h4>
            <ul class="space-y-2 text-sm text-gray-600">
              <li><a href="#" class="hover:text-blue-600 transition-colors">Contact</a></li>
              <li><a href="#" class="hover:text-blue-600 transition-colors">Shipping Info</a></li>
              <li><a href="#" class="hover:text-blue-600 transition-colors">Returns</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-medium mb-4">Stay Connected</h4>
            <div class="flex gap-4 mb-4">
              <a href="#" class="text-gray-600 hover:text-blue-600 transition-colors"><i class="bi bi-instagram text-xl"></i></a>
              <a href="#" class="text-gray-600 hover:text-blue-600 transition-colors"><i class="bi bi-facebook text-xl"></i></a>
              <a href="#" class="text-gray-600 hover:text-blue-600 transition-colors"><i class="bi bi-twitter text-xl"></i></a>
            </div>
          </div>
        </div>
        <div class="text-center text-sm text-gray-500 pt-8 border-t">
          © 2025 Minimalist. All rights reserved.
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
  { name: 'Clothing', icon: 'bi-bag' },
  { name: 'Accessories', icon: 'bi-watch' },
  { name: 'Shoes', icon: 'bi-award' },
  { name: 'Home', icon: 'bi-house' }
])

const products = ref([
  { id: 1, name: 'Essential T-Shirt', category: 'Clothing', price: 29, image: 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=500&h=500&fit=crop' },
  { id: 2, name: 'Classic Sneakers', category: 'Shoes', price: 89, image: 'https://images.unsplash.com/photo-1460353581641-37baddab0fa2?w=500&h=500&fit=crop' },
  { id: 3, name: 'Minimal Watch', category: 'Accessories', price: 149, image: 'https://images.unsplash.com/photo-1524592094714-0f0654e20314?w=500&h=500&fit=crop' },
  { id: 4, name: 'Denim Jacket', category: 'Clothing', price: 119, image: 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=500&h=500&fit=crop' },
  { id: 5, name: 'Leather Bag', category: 'Accessories', price: 199, image: 'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=500&h=500&fit=crop' },
  { id: 6, name: 'White Sneakers', category: 'Shoes', price: 79, image: 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=500&h=500&fit=crop' },
  { id: 7, name: 'Basic Hoodie', category: 'Clothing', price: 59, image: 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=500&h=500&fit=crop' },
  { id: 8, name: 'Sunglasses', category: 'Accessories', price: 99, image: 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?w=500&h=500&fit=crop' }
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
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

.font-sans {
  font-family: 'Inter', sans-serif;
}

.slide-enter-active, .slide-leave-active {
  transition: all 0.3s ease;
}

.slide-enter-from .absolute.right-0,
.slide-leave-to .absolute.right-0 {
  transform: translateX(100%);
}
</style>