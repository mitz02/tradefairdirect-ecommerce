<script setup>
import { Head } from '@inertiajs/vue3'
import PublicHeader from '@/components/layout/PublicHeader.vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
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
  }
})
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head title="About Us - Jumia Nigeria" />
    
    <!-- Header -->
    <PublicHeader
      :cart-count="cartCount"
      :favorite-count="favoriteCount"
      :favorite-ids="favoriteIds"
      :compare-ids="compareIds"
    />

    <!-- Breadcrumb -->
    <div class="bg-white border-b">
      <div class="container mx-auto px-4 py-3 max-w-[1200px]">
        <nav class="flex items-center space-x-2 text-sm">
          <Link href="/" class="text-gray-500 hover:text-orange-500">Home</Link>
          <span class="text-gray-400">/</span>
          <span class="text-gray-900">About Us</span>
        </nav>
      </div>
    </div>

    <!-- About Content -->
    <div class="container mx-auto px-4 py-12 max-w-[1200px]">
      <!-- Hero Section -->
      <div class="text-center mb-12">
        <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">About Jumia</h1>
        <p class="text-xl text-gray-600 max-w-3xl mx-auto">
          Nigeria's leading online marketplace, connecting millions of buyers and sellers across the country.
        </p>
      </div>

      <!-- Main Content -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Main Story -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-white rounded-lg shadow-sm p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Our Story</h2>
            <div class="prose max-w-none text-gray-700 space-y-4">
              <p>
                Jumia is Nigeria's number one online shopping destination. We pride ourselves in having everything that could be on your shopping list. 
                Whether you're looking for electronics, fashion, home appliances, or groceries, we have it all.
              </p>
              <p>
                Founded with a vision to revolutionize online shopping in Nigeria, Jumia has grown to become the most trusted e-commerce platform 
                in the country. We connect millions of buyers with thousands of verified vendors, ensuring a seamless shopping experience.
              </p>
              <p>
                Our commitment to quality, customer service, and innovation has made us the preferred choice for millions of Nigerians who shop online. 
                We continue to expand our product range and improve our services to meet the evolving needs of our customers.
              </p>
            </div>
          </div>

          <div class="bg-white rounded-lg shadow-sm p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Our Mission</h2>
            <p class="text-gray-700">
              To make online shopping accessible, convenient, and enjoyable for everyone in Nigeria. We strive to provide the best prices, 
              widest selection, and excellent customer service to ensure every shopping experience is a great one.
            </p>
          </div>

          <div class="bg-white rounded-lg shadow-sm p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Our Values</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <h3 class="font-semibold text-gray-900 mb-2">Customer First</h3>
                <p class="text-gray-600 text-sm">Our customers are at the heart of everything we do. We listen, learn, and continuously improve to serve you better.</p>
              </div>
              <div>
                <h3 class="font-semibold text-gray-900 mb-2">Trust & Transparency</h3>
                <p class="text-gray-600 text-sm">We build trust through transparency, honest communication, and reliable service delivery.</p>
              </div>
              <div>
                <h3 class="font-semibold text-gray-900 mb-2">Innovation</h3>
                <p class="text-gray-600 text-sm">We embrace technology and innovation to enhance your shopping experience and stay ahead of the curve.</p>
              </div>
              <div>
                <h3 class="font-semibold text-gray-900 mb-2">Quality</h3>
                <p class="text-gray-600 text-sm">We maintain high standards in product quality, vendor verification, and service delivery.</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Quick Stats</h3>
            <div class="space-y-4">
              <div>
                <div class="text-3xl font-bold text-orange-500">1M+</div>
                <div class="text-sm text-gray-600">Active Customers</div>
              </div>
              <div>
                <div class="text-3xl font-bold text-orange-500">10K+</div>
                <div class="text-sm text-gray-600">Verified Vendors</div>
              </div>
              <div>
                <div class="text-3xl font-bold text-orange-500">500K+</div>
                <div class="text-sm text-gray-600">Products Available</div>
              </div>
              <div>
                <div class="text-3xl font-bold text-orange-500">36</div>
                <div class="text-sm text-gray-600">States Covered</div>
              </div>
            </div>
          </div>

          <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg p-6 text-white">
            <h3 class="text-lg font-bold mb-3">Join Us</h3>
            <p class="text-sm mb-4 opacity-90">
              Are you a vendor looking to expand your business? Join thousands of successful sellers on Jumia.
            </p>
            <Link 
              href="/vendor/register" 
              class="inline-block bg-white text-orange-500 px-4 py-2 rounded font-semibold hover:bg-gray-100 transition-colors"
            >
              Become a Vendor
            </Link>
          </div>
        </div>
      </div>

      <!-- Why Choose Us Section -->
      <div class="bg-white rounded-lg shadow-sm p-8 mb-12">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 text-center">Why Choose Jumia?</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="text-center">
            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <i class="bi bi-shield-check text-2xl text-orange-500"></i>
            </div>
            <h3 class="font-semibold text-gray-900 mb-2">Secure Shopping</h3>
            <p class="text-sm text-gray-600">Your payment and personal information are protected with industry-leading security.</p>
          </div>
          <div class="text-center">
            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <i class="bi bi-truck text-2xl text-orange-500"></i>
            </div>
            <h3 class="font-semibold text-gray-900 mb-2">Fast Delivery</h3>
            <p class="text-sm text-gray-600">Quick and reliable delivery to your doorstep across Nigeria.</p>
          </div>
          <div class="text-center">
            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <i class="bi bi-arrow-return-left text-2xl text-orange-500"></i>
            </div>
            <h3 class="font-semibold text-gray-900 mb-2">Easy Returns</h3>
            <p class="text-sm text-gray-600">Hassle-free returns and refunds if you're not satisfied with your purchase.</p>
          </div>
        </div>
      </div>
    </div>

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
          <p>&copy; {{ new Date().getFullYear() }} Jumia Nigeria. All rights reserved.</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');
</style>

