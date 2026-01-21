<template>
  <div class="min-h-screen bg-[#F5F3EE] font-sans">
    <!-- Header -->
    <header class="border-b border-black/10 bg-[#F5F3EE] sticky top-0 z-50">
      <div class="container mx-auto px-4 py-4">
        <div class="flex items-center justify-between">
          <div class="text-2xl font-bold tracking-tight text-black">
            <span class="block text-xs font-normal tracking-widest">LUXURY</span>
            COLLECTIONS
          </div>
          
          <nav class="hidden md:flex items-center gap-8 text-sm tracking-wider">
            <a href="#" class="hover:opacity-60 transition-opacity">NEW ARRIVALS</a>
            <a href="#" class="hover:opacity-60 transition-opacity">COLLECTIONS</a>
            <a href="#" class="hover:opacity-60 transition-opacity">ABOUT</a>
          </nav>
          
          <div class="flex items-center gap-4">
            <button class="hover:opacity-60 transition-opacity">
              <i class="bi bi-search text-xl"></i>
            </button>
            <button @click="toggleCart" class="relative hover:opacity-60 transition-opacity">
              <i class="bi bi-bag text-xl"></i>
              <span v-if="cartCount" class="absolute -top-2 -right-2 bg-black text-white text-xs w-5 h-5 rounded-full flex items-center justify-center">{{ cartCount }}</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Hero Section -->
    <section class="relative h-[70vh] overflow-hidden">
      <img src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=1600&h=900&fit=crop" alt="Hero" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-black/20 flex items-center justify-center">
        <div class="text-center text-white px-4">
          <h1 class="text-6xl md:text-8xl font-light tracking-tight mb-6">
            Optimal organization<br>meets exquisite design
          </h1>
          <p class="text-lg md:text-xl font-light tracking-wide mb-8">Transform your wardrobe into functional works of art</p>
          <button class="border border-white px-12 py-4 hover:bg-white hover:text-black transition-all text-sm tracking-widest">
            EXPLORE COLLECTION
          </button>
        </div>
      </div>
    </section>

    <!-- Products Grid -->
    <section class="container mx-auto px-4 py-20">
      <div class="text-center mb-16">
        <p class="text-xs tracking-widest mb-3">DISCOVER</p>
        <h2 class="text-4xl md:text-5xl font-light tracking-tight">Featured Products</h2>
      </div>
      
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <div v-for="product in products" :key="product.id" class="group cursor-pointer">
          <div class="relative overflow-hidden mb-4 aspect-[3/4] bg-gray-100">
            <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <button @click="addToCart(product)" class="absolute bottom-4 left-1/2 -translate-x-1/2 bg-white text-black px-8 py-3 opacity-0 group-hover:opacity-100 transition-all text-sm tracking-widest whitespace-nowrap">
              ADD TO BAG
            </button>
          </div>
          <div class="text-center">
            <h3 class="text-sm tracking-wider mb-2">{{ product.name }}</h3>
            <p class="text-lg font-light">${{ product.price }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Cart Sidebar -->
    <transition name="slide">
      <div v-if="showCart" class="fixed inset-0 z-50">
        <div class="absolute inset-0 bg-black/50" @click="toggleCart"></div>
        <div class="absolute right-0 top-0 bottom-0 w-full md:w-96 bg-white shadow-2xl overflow-y-auto">
          <div class="p-6">
            <div class="flex items-center justify-between mb-8">
              <h2 class="text-2xl font-light tracking-tight">Shopping Bag</h2>
              <button @click="toggleCart" class="hover:opacity-60">
                <i class="bi bi-x-lg text-xl"></i>
              </button>
            </div>
            
            <div v-if="cart.length === 0" class="text-center py-12 text-gray-500">
              <i class="bi bi-bag text-5xl mb-4 block"></i>
              <p>Your bag is empty</p>
            </div>
            
            <div v-else>
              <div v-for="item in cart" :key="item.id" class="flex gap-4 mb-6 pb-6 border-b">
                <img :src="item.image" :alt="item.name" class="w-24 h-32 object-cover">
                <div class="flex-1">
                  <h3 class="text-sm tracking-wide mb-2">{{ item.name }}</h3>
                  <p class="text-sm text-gray-600 mb-4">${{ item.price }}</p>
                  <div class="flex items-center gap-3">
                    <button @click="decreaseQuantity(item)" class="w-8 h-8 border flex items-center justify-center hover:bg-gray-100">-</button>
                    <span class="w-8 text-center">{{ item.quantity }}</span>
                    <button @click="increaseQuantity(item)" class="w-8 h-8 border flex items-center justify-center hover:bg-gray-100">+</button>
                  </div>
                </div>
                <button @click="removeFromCart(item)" class="hover:opacity-60">
                  <i class="bi bi-trash text-sm"></i>
                </button>
              </div>
              
              <div class="mt-8 pt-6 border-t">
                <div class="flex items-center justify-between mb-6">
                  <span class="text-lg tracking-wide">Total</span>
                  <span class="text-2xl font-light">${{ cartTotal }}</span>
                </div>
                <button class="w-full bg-black text-white py-4 text-sm tracking-widest hover:bg-gray-800 transition-colors">
                  CHECKOUT
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </transition>

    <!-- Footer -->
    <footer class="bg-black text-white py-16">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
          <div>
            <h3 class="text-sm tracking-widest mb-4">ABOUT</h3>
            <p class="text-sm text-gray-400 leading-relaxed">Luxury fashion for the modern individual</p>
          </div>
          <div>
            <h3 class="text-sm tracking-widest mb-4">CUSTOMER SERVICE</h3>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-white transition-colors">Contact Us</a></li>
              <li><a href="#" class="hover:text-white transition-colors">Shipping</a></li>
              <li><a href="#" class="hover:text-white transition-colors">Returns</a></li>
            </ul>
          </div>
          <div>
            <h3 class="text-sm tracking-widest mb-4">FOLLOW US</h3>
            <div class="flex gap-4">
              <a href="#" class="text-gray-400 hover:text-white transition-colors"><i class="bi bi-instagram text-xl"></i></a>
              <a href="#" class="text-gray-400 hover:text-white transition-colors"><i class="bi bi-facebook text-xl"></i></a>
              <a href="#" class="text-gray-400 hover:text-white transition-colors"><i class="bi bi-twitter text-xl"></i></a>
            </div>
          </div>
          <div>
            <h3 class="text-sm tracking-widest mb-4">NEWSLETTER</h3>
            <input type="email" placeholder="Enter your email" class="w-full bg-transparent border-b border-gray-600 py-2 text-sm focus:outline-none focus:border-white">
          </div>
        </div>
        <div class="text-center text-xs text-gray-500 tracking-wider">
          © 2025 LUXURY COLLECTIONS. ALL RIGHTS RESERVED.
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const showCart = ref(false)
const cart = ref([])

const products = ref([
  { id: 1, name: 'Cashmere Sweater', price: 189, image: 'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=600&h=800&fit=crop' },
  { id: 2, name: 'Silk Blouse', price: 149, image: 'https://images.unsplash.com/photo-1485968579580-b6d095142e6e?w=600&h=800&fit=crop' },
  { id: 3, name: 'Wool Coat', price: 399, image: 'https://images.unsplash.com/photo-1539533113208-f6df8cc8b543?w=600&h=800&fit=crop' },
  { id: 4, name: 'Leather Handbag', price: 299, image: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&h=800&fit=crop' },
  { id: 5, name: 'Designer Dress', price: 259, image: 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=600&h=800&fit=crop' },
  { id: 6, name: 'Tailored Pants', price: 179, image: 'https://images.unsplash.com/photo-1506629082955-511b1aa562c8?w=600&h=800&fit=crop' }
])

const cartCount = computed(() => {
  return cart.value.reduce((sum, item) => sum + item.quantity, 0)
})

const cartTotal = computed(() => {
  return cart.value.reduce((sum, item) => sum + (item.price * item.quantity), 0).toFixed(2)
})

const toggleCart = () => {
  showCart.value = !showCart.value
}

const addToCart = (product) => {
  const existingItem = cart.value.find(item => item.id === product.id)
  if (existingItem) {
    existingItem.quantity++
  } else {
    cart.value.push({ ...product, quantity: 1 })
  }
  showCart.value = true
}

const removeFromCart = (item) => {
  const index = cart.value.findIndex(i => i.id === item.id)
  if (index > -1) {
    cart.value.splice(index, 1)
  }
}

const increaseQuantity = (item) => {
  item.quantity++
}

const decreaseQuantity = (item) => {
  if (item.quantity > 1) {
    item.quantity--
  } else {
    removeFromCart(item)
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=Montserrat:wght@300;400;600&display=swap');
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

.font-sans {
  font-family: 'Montserrat', sans-serif;
}

h1, h2 {
  font-family: 'Cormorant Garamond', serif;
}

.slide-enter-active, .slide-leave-active {
  transition: all 0.3s ease;
}

.slide-enter-from, .slide-leave-to {
  opacity: 0;
}

.slide-enter-from .absolute.right-0,
.slide-leave-to .absolute.right-0 {
  transform: translateX(100%);
}
</style>