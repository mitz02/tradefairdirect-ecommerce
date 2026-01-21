<script setup>
import Sidebar from "./Sidebar.vue"
import Navbar from "./Navbar.vue"
</script>

<template>
  <div class="grid min-h-screen w-full lg:grid-cols-[280px_1fr]">
    <Sidebar />
    <div class="flex flex-col">
      <Navbar />
      <main class="flex flex-1 flex-col gap-4 p-4 lg:gap-6 lg:p-6 bg-white dark:bg-gray-900 transition-colors duration-200">
        <slot />
      </main>
    </div>
  </div>
</template>


