<template>
  <div class="min-h-screen bg-black text-white font-sans">
    <!-- Header -->
    <header class="border-b border-gray-800 sticky top-0 z-50 bg-black/95 backdrop-blur-md">
      <div class="container mx-auto px-4">
        <div class="flex items-center justify-between py-6">
          <div class="text-2xl font-bold tracking-wide">
            <span class="text-yellow-500">ELITE</span> NOIR
          </div>
          
          <nav class="hidden md:flex items-center gap-8 text-sm tracking-wider">
            <a href="#" class="hover:text-yellow-500 transition-colors">COLLECTIONS</a>
            <a href="#" class="hover:text-yellow-500 transition-colors">EXCLUSIVES</a>
            <a href="#" class="hover:text-yellow-500 transition-colors">ABOUT</a>
          </nav>
          
          <div class="flex items-center gap-4">
            <button class="hover:text-yellow-500 transition-colors">
              <i class="bi bi-search text-xl"></i>
            </button>
            <button class="hover:text-yellow-500 transition-colors">
              <i class="bi bi-person text-xl"></i>
            </button>
            <button @click="toggleCart" class="relative hover:text-yellow-500 transition-colors">
              <i class="bi bi-bag text-xl"></i>
              <span v-if="cartCount" class="absolute -top-2 -right-2 bg-yellow-500 text-black text-xs w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ cartCount }}</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Hero Section -->
    <section class="relative h-screen">
      <img src="https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=1920&h=1080&fit=crop" alt="Hero" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-black via-black/50 to-transparent"></div>
      <div class="absolute inset-0 flex items-end pb-20">
        <div class="container mx-auto px-4">
          <div class="max-w-2xl">
            <span class="inline-block text-yellow-500 text-sm tracking-widest mb-4">PREMIUM COLLECTION 2025</span>
            <h1 class="text-6xl md:text-8xl font-bold mb-6 leading-none">
              Exclusive.<br/>Elegant.<br/><span class="text-yellow-500">Elite.</span>
            </h1>
            <p class="text-xl text-gray-300 mb-8 max-w-xl">
              Discover curated luxury pieces for those who demand excellence
            </p>
            <button class="bg-yellow-500 text-black px-10 py-4 font-bold tracking-wider hover:bg-yellow-400 transition-colors">
              EXPLORE NOW
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Bar -->
    <section class="bg-gradient-to-r from-yellow-500/10 to-yellow-500/5 border-y border-yellow-500/20 py-6">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
          <div>
            <i class="bi bi-award text-3xl text-yellow-500 mb-2 block"></i>
            <p class="text-sm">Premium Quality</p>
          </div>
          <div>
            <i class="bi bi-truck text-3xl text-yellow-500 mb-2 block"></i>
            <p class="text-sm">Free Shipping</p>
          </div>
          <div>
            <i class="bi bi-shield-check text-3xl text-yellow-500 mb-2 block"></i>
            <p class="text-sm">Secure Payment</p>
          </div>
          <div>
            <i class="bi bi-headset text-3xl text-yellow-500 mb-2 block"></i>
            <p class="text-sm">24/7 Support</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Products Grid -->
    <section class="container mx-auto px-4 py-20">
      <div class="text-center mb-16">
        <span class="text-yellow-500 text-sm tracking-widest">CURATED FOR YOU</span>
        <h2 class="text-4xl md:text-5xl font-bold mt-4 mb-6">Signature Collection</h2>
        <p class="text-gray-400 max-w-2xl mx-auto">
          Each piece is meticulously selected to embody sophistication and timeless elegance
        </p>
      </div>
      
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <div v-for="product in products" :key="product.id" class="group cursor-pointer">
          <div class="relative overflow-hidden mb-6 aspect-[3/4] bg-gray-900">
            <img :src="product.image" :alt="product.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300">
              <div class="absolute bottom-0 left-0 right-0 p-6">
                <button @click="addToCart(product)" class="w-full bg-yellow-500 text-black py-3 font-bold tracking-wider hover:bg-yellow-400 transition-colors">
                  ADD TO CART
                </button>
              </div>
            </div>
            <span v-if="product.exclusive" class="absolute top-4 left-4 bg-yellow-500 text-black px-3 py-1 text-xs font-bold tracking-wider">
              EXCLUSIVE
            </span>
          </div>
          <div>
            <p class="text-xs text-gray-500 mb-2 tracking-wider">{{ product.category }}</p>
            <h3 class="text-lg font-bold mb-2 tracking-wide">{{ product.name }}</h3>
            <div class="flex items-center gap-3">
              <p class="text-2xl font-bold text-yellow-500">${{ product.price }}</p>
              <p v-if="product.oldPrice" class="text-gray-600 line-through">${{ product.oldPrice }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Cart Sidebar -->
    <transition name="slide">
      <div v-if="showCart" class="fixed inset-0 z-50">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" @click="toggleCart"></div>
        <div class="absolute right-0 top-0 bottom-0 w-full md:w-96 bg-gray-900 shadow-2xl overflow-y-auto">
          <div class="p-6">
            <div class="flex items-center justify-between mb-8 pb-6 border-b border-gray-800">
              <h2 class="text-2xl font-bold tracking-wide">YOUR CART</h2>
              <button @click="toggleCart" class="hover:text-yellow-500 transition-colors">
                <i class="bi bi-x-lg text-2xl"></i>
              </button>
            </div>
            
            <div v-if="cart.length === 0" class="text-center py-16">
              <i class="bi bi-bag text-6xl text-gray-700 mb-4 block"></i>
              <p class="text-gray-500 mb-6">Your cart is empty</p>
              <button @click="toggleCart" class="text-yellow-500 hover:underline">
                Continue Shopping
              </button>
            </div>
            
            <div v-else>
              <div v-for="item in cart" :key="item.id" class="flex gap-4 mb-6 pb-6 border-b border-gray-800">
                <img :src="item.image" :alt="item.name" class="w-24 h-32 object-cover">
                <div class="flex-1">
                  <h3 class="font-bold mb-1 text-sm">{{ item.name }}</h3>
                  <p class="text-xs text-gray-500 mb-3">{{ item.category }}</p>
                  <p class="text-yellow-500 font-bold mb-4">${{ item.price }}</p>
                  <div class="flex items-center gap-2">
                    <button @click="decreaseQuantity(item)" class="w-8 h-8 bg-gray-800 hover:bg-gray-700 flex items-center justify-center">-</button>
                    <span class="w-8 text-center">{{ item.quantity }}</span>
                    <button @click="increaseQuantity(item)" class="w-8 h-8 bg-gray-800 hover:bg-gray-700 flex items-center justify-center">+</button>
                  </div>
                </div>
                <button @click="removeFromCart(item)" class="hover:text-red-500 transition-colors">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
              
              <div class="mt-8 pt-6 border-t border-gray-800 space-y-4">
                <div class="flex items-center justify-between text-sm text-gray-400">
                  <span>Subtotal</span>
                  <span>${{ cartTotal }}</span>
                </div>
                <div class="flex items-center justify-between text-sm text-gray-400">
                  <span>Shipping</span>
                  <span>Complimentary</span>
                </div>
                <div class="flex items-center justify-between text-2xl font-bold pt-4 border-t border-gray-800">
                  <span>TOTAL</span>
                  <span class="text-yellow-500">${{ cartTotal }}</span>
                </div>
                <button class="w-full bg-yellow-500 text-black py-4 font-bold tracking-wider hover:bg-yellow-400 transition-colors">
                  PROCEED TO CHECKOUT
                </button>
                <p class="text-xs text-center text-gray-500">Secure checkout with encryption</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </transition>

    <!-- Footer -->
    <footer class="bg-gray-900 border-t border-gray-800 py-16 mt-20">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
          <div>
            <div class="text-2xl font-bold mb-4 tracking-wide">
              <span class="text-yellow-500">ELITE</span> NOIR
            </div>
            <p class="text-sm text-gray-400 leading-relaxed">
              Defining luxury through exclusive curated collections
            </p>
          </div>
          <div>
            <h4 class="font-bold mb-4 tracking-wider text-sm">SHOP</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-yellow-500 transition-colors">New Arrivals</a></li>
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Best Sellers</a></li>
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Limited Edition</a></li>
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Gift Cards</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold mb-4 tracking-wider text-sm">SUPPORT</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Contact Us</a></li>
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Shipping Policy</a></li>
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Returns</a></li>
              <li><a href="#" class="hover:text-yellow-500 transition-colors">Size Guide</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-bold mb-4 tracking-wider text-sm">CONNECT</h4>
            <div class="flex gap-4 mb-6">
              <a href="#" class="w-10 h-10 border border-gray-700 flex items-center justify-center hover:border-yellow-500 hover:text-yellow-500 transition-colors">
                <i class="bi bi-instagram"></i>
              </a>
              <a href="#" class="w-10 h-10 border border-gray-700 flex items-center justify-center hover:border-yellow-500 hover:text-yellow-500 transition-colors">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="#" class="w-10 h-10 border border-gray-700 flex items-center justify-center hover:border-yellow-500 hover:text-yellow-500 transition-colors">
                <i class="bi bi-twitter"></i>
              </a>
            </div>
            <p class="text-xs text-gray-500 tracking-wider">JOIN OUR NEWSLETTER</p>
            <input type="email" placeholder="Enter email" class="w-full bg-transparent border-b border-gray-700 py-2 mt-2 text-sm focus:outline-none focus:border-yellow-500 transition-colors">
          </div>
        </div>
        <div class="text-center text-xs text-gray-600 pt-8 border-t border-gray-800 tracking-wider">
          © 2025 ELITE NOIR. ALL RIGHTS RESERVED.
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
  { id: 1, name: 'Italian Leather Jacket', category: 'OUTERWEAR', price: 899, oldPrice: 1199, exclusive: true, image: 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=600&h=800&fit=crop' },
  { id: 2, name: 'Swiss Chronograph Watch', category: 'ACCESSORIES', price: 1299, exclusive: true, image: 'https://images.unsplash.com/photo-1523170335258-f5ed11844a49?w=600&h=800&fit=crop' },
  { id: 3, name: 'Cashmere Blazer', category: 'SUITS', price: 799, image: 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=600&h=800&fit=crop' },
  { id: 4, name: 'Designer Handbag', category: 'BAGS', price: 599, oldPrice: 799, image: 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=600&h=800&fit=crop' },
  { id: 5, name: 'Silk Evening Gown', category: 'DRESSES', price: 1099, exclusive: true, image: 'https://images.unsplash.com/photo-1566174053879-31528523f8ae?w=600&h=800&fit=crop' },
  { id: 6, name: 'Oxford Leather Shoes', category: 'FOOTWEAR', price: 449, image: 'https://images.unsplash.com/photo-1533867617858-e7b97e060509?w=600&h=800&fit=crop' }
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
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Roboto:wght@300;400;500;700&display=swap');
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

.font-sans {
  font-family: 'Roboto', sans-serif;
}

h1, h2, h3 {
  font-family: 'Playfair Display', serif;
}

.slide-enter-active, .slide-leave-active {
  transition: all 0.3s ease;
}

.slide-enter-from .absolute.right-0,
.slide-leave-to .absolute.right-0 {
  transform: translateX(100%);
}
</style>