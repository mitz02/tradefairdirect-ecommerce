<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import PublicHeader from '@/components/layout/PublicHeader.vue'
import { Link } from '@inertiajs/vue3'
import { ref } from 'vue'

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

const form = useForm({
  name: '',
  email: '',
  phone: '',
  subject: '',
  message: '',
})

const submit = () => {
  form.post('/contact', {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
    }
  })
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head title="Contact Us - Jumia Nigeria" />
    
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
          <span class="text-gray-900">Contact Us</span>
        </nav>
      </div>
    </div>

    <!-- Contact Content -->
    <div class="container mx-auto px-4 py-12 max-w-[1200px]">
      <!-- Hero Section -->
      <div class="text-center mb-12">
        <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">Contact Us</h1>
        <p class="text-xl text-gray-600 max-w-3xl mx-auto">
          We're here to help! Get in touch with us for any questions, concerns, or feedback.
        </p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Contact Form -->
        <div class="lg:col-span-2">
          <div class="bg-white rounded-lg shadow-sm p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Send us a Message</h2>
            
            <div v-if="$page.props.flash?.success" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
              <p class="text-green-800">{{ $page.props.flash.success }}</p>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                    Full Name <span class="text-red-500">*</span>
                  </label>
                  <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                    placeholder="John Doe"
                  />
                  <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                </div>

                <div>
                  <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                    Email Address <span class="text-red-500">*</span>
                  </label>
                  <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                    placeholder="john@example.com"
                  />
                  <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                </div>
              </div>

              <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                  Phone Number (Optional)
                </label>
                <input
                  id="phone"
                  v-model="form.phone"
                  type="tel"
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                  placeholder="+234 800 000 0000"
                />
                <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</p>
              </div>

              <div>
                <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">
                  Subject <span class="text-red-500">*</span>
                </label>
                <input
                  id="subject"
                  v-model="form.subject"
                  type="text"
                  required
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                  placeholder="How can we help you?"
                />
                <p v-if="form.errors.subject" class="mt-1 text-sm text-red-600">{{ form.errors.subject }}</p>
              </div>

              <div>
                <label for="message" class="block text-sm font-medium text-gray-700 mb-2">
                  Message <span class="text-red-500">*</span>
                </label>
                <textarea
                  id="message"
                  v-model="form.message"
                  required
                  rows="6"
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                  placeholder="Please provide details about your inquiry..."
                ></textarea>
                <p v-if="form.errors.message" class="mt-1 text-sm text-red-600">{{ form.errors.message }}</p>
              </div>

              <button
                type="submit"
                :disabled="form.processing"
                class="w-full bg-orange-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-orange-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <span v-if="!form.processing">Send Message</span>
                <span v-else>Sending...</span>
              </button>
            </form>
          </div>
        </div>

        <!-- Contact Information -->
        <div class="space-y-6">
          <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Get in Touch</h3>
            <div class="space-y-4">
              <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                  <i class="bi bi-envelope text-orange-500"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-gray-900 mb-1">Email</h4>
                  <a href="mailto:support@jumia.com" class="text-gray-600 hover:text-orange-500">
                    support@jumia.com
                  </a>
                </div>
              </div>

              <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                  <i class="bi bi-telephone text-orange-500"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-gray-900 mb-1">Phone</h4>
                  <a href="tel:+2348000000000" class="text-gray-600 hover:text-orange-500">
                    +234 800 000 0000
                  </a>
                </div>
              </div>

              <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                  <i class="bi bi-clock text-orange-500"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-gray-900 mb-1">Business Hours</h4>
                  <p class="text-gray-600 text-sm">
                    Monday - Friday: 8:00 AM - 6:00 PM<br>
                    Saturday: 9:00 AM - 4:00 PM<br>
                    Sunday: Closed
                  </p>
                </div>
              </div>

              <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center flex-shrink-0">
                  <i class="bi bi-geo-alt text-orange-500"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-gray-900 mb-1">Address</h4>
                  <p class="text-gray-600 text-sm">
                    123 E-commerce Street<br>
                    Lagos, Nigeria<br>
                    100001
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg p-6 text-white">
            <h3 class="text-lg font-bold mb-3">Need Immediate Help?</h3>
            <p class="text-sm mb-4 opacity-90">
              Check out our Help Center for answers to frequently asked questions.
            </p>
            <Link 
              href="#" 
              class="inline-block bg-white text-orange-500 px-4 py-2 rounded font-semibold hover:bg-gray-100 transition-colors"
            >
              Visit Help Center
            </Link>
          </div>

          <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Follow Us</h3>
            <div class="flex gap-4 text-2xl">
              <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                <i class="bi bi-facebook"></i>
              </a>
              <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                <i class="bi bi-twitter"></i>
              </a>
              <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                <i class="bi bi-instagram"></i>
              </a>
              <a href="#" class="text-gray-600 hover:text-orange-500 transition-colors">
                <i class="bi bi-youtube"></i>
              </a>
            </div>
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

