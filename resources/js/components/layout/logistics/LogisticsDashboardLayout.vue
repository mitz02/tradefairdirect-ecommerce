<script setup>
import LogisticsSidebar from "./LogisticsSidebar.vue"
import LogisticsNavbar from "./LogisticsNavbar.vue"
</script>

<template>
  <div class="min-h-screen w-full bg-white dark:bg-gray-900">
    <!-- Sidebar -->
    <LogisticsSidebar />
    
    <!-- Main Content Area -->
    <div class="flex flex-col flex-1 lg:ml-[280px]">
      <!-- Header - Sticky at top -->
      <LogisticsNavbar />
      
      <!-- Main Content -->
      <main class="flex-1 overflow-auto">
        <slot />
      </main>
    </div>
  </div>
</template>

