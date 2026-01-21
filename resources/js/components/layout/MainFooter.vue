<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const logoSrc = computed(() => {
  const base = (import.meta?.env?.BASE_URL || '/')
  const normalized = base.endsWith('/') ? base : `${base}/`
  return `${normalized}images/logo2.png`
})
</script>

<template>
  <footer class="mt-14 bg-gray-900 text-gray-200 footer-padding">
    <div class="imart-container">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
        <div>
          <div class="flex items-center gap-3">
            <img :src="logoSrc" alt="Website Logo" class="h-10 w-auto object-contain" />
            <span class="text-sm text-gray-400">Online marketplace</span>
          </div>
          <p class="mt-4 text-sm text-gray-400 leading-relaxed">
            Shop smarter with curated deals, trusted sellers, and fast delivery options — all in one place.
          </p>
          <div class="mt-5 flex items-center gap-4 text-xl">
            <a href="#" class="text-gray-300 hover:text-white transition-colors"><i class="bi bi-facebook"></i></a>
            <a href="#" class="text-gray-300 hover:text-white transition-colors"><i class="bi bi-instagram"></i></a>
            <a href="#" class="text-gray-300 hover:text-white transition-colors"><i class="bi bi-twitter-x"></i></a>
            <a href="#" class="text-gray-300 hover:text-white transition-colors"><i class="bi bi-youtube"></i></a>
          </div>
        </div>

        <div>
          <h4 class="text-white font-extrabold tracking-tight mb-3">Company</h4>
          <div class="space-y-2 text-sm">
            <Link href="/about" class="footer-link">About us</Link>
            <Link href="/contact" class="footer-link">Contact</Link>
            <Link href="#" class="footer-link">Careers</Link>
            <Link href="#" class="footer-link">Terms &amp; Conditions</Link>
            <Link href="#" class="footer-link">Privacy Policy</Link>
            <Link href="/cookie-policy" class="footer-link">Cookie Policy</Link>
          </div>
        </div>

        <div>
          <h4 class="text-white font-extrabold tracking-tight mb-3">Customer Service</h4>
          <div class="space-y-2 text-sm">
            <Link href="#" class="footer-link">Help Center</Link>
            <Link href="#" class="footer-link">Returns &amp; Refunds</Link>
            <Link href="#" class="footer-link">Shipping Info</Link>
            <Link href="#" class="footer-link">Track Order</Link>
            <Link href="#" class="footer-link">Support</Link>
          </div>
        </div>

        <div>
          <h4 class="text-white font-extrabold tracking-tight mb-3">Quick Links</h4>
          <div class="space-y-2 text-sm">
            <Link href="/products" class="footer-link">Shop all</Link>
            <Link href="/homepage2" class="footer-link">Flash Deals</Link>
            <Link href="/jobs" class="footer-link">Jobs</Link>
            <Link href="/vendor/register" class="footer-link">Become a seller</Link>
            <Link href="/logistics" class="footer-link">Hire logistics agent</Link>
          </div>
        </div>
      </div>

      <div class="mt-12 pt-10 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-3">
        <p class="text-xs text-gray-500">
          © {{ new Date().getFullYear() }}. All rights reserved.
        </p>
        <div class="flex items-center gap-3 text-xs text-gray-500">
          <span class="flex items-center gap-2"><i class="bi bi-lock"></i> Secure checkout</span>
          <span class="opacity-40">|</span>
          <span class="flex items-center gap-2"><i class="bi bi-truck"></i> Fast delivery</span>
        </div>
      </div>
    </div>
  </footer>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

.footer-padding {
  padding-top: 96px !important;
  padding-bottom: 128px !important;
}

@media (min-width: 768px) {
  .footer-padding {
    padding-top: 128px !important;
    padding-bottom: 160px !important;
  }
}

.footer-padding > div {
  padding-top: 0;
  padding-bottom: 0;
}

:global(.footer-link) {
  color: rgba(209, 213, 219, 0.9);
  display: inline-block;
  transition: all 180ms ease;
}

:global(.footer-link:hover) {
  color: #fff;
  text-decoration: underline;
  text-underline-offset: 3px;
}
</style>


