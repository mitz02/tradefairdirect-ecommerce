<script setup>
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

const props = defineProps({
  currentPage: { type: Number, required: true },
  lastPage: { type: Number, required: true },
  total: { type: Number, required: true },
  perPage: { type: Number, required: true },
  accentColor: { type: String, default: '#F68B1E' },
  scrollTargetId: { type: String, default: '' },
})

const emit = defineEmits(['update:currentPage', 'page-change'])

const from = computed(() =>
  props.total === 0 ? 0 : (props.currentPage - 1) * props.perPage + 1
)
const to = computed(() =>
  Math.min(props.currentPage * props.perPage, props.total)
)

const pageNumbers = computed(() => {
  const total = props.lastPage
  const current = props.currentPage
  const delta = 2
  const range = []
  const rangeWithDots = []
  let l
  for (let i = 1; i <= total; i++) {
    if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
      range.push(i)
    }
  }
  for (const i of range) {
    if (l !== undefined && i - l !== 1) rangeWithDots.push(-1)
    rangeWithDots.push(i)
    l = i
  }
  return rangeWithDots
})

function goToPage(page) {
  if (page < 1 || page > props.lastPage) return
  emit('update:currentPage', page)
  emit('page-change', page)
  if (props.scrollTargetId) {
    requestAnimationFrame(() => {
      const el = document.getElementById(props.scrollTargetId)
      if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' })
    })
  }
}
</script>

<template>
  <div
    v-if="lastPage > 1"
    class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700"
  >
    <p class="text-sm text-gray-600 dark:text-gray-400 order-2 sm:order-1">
      Showing
      <span class="font-semibold text-gray-900 dark:text-white">{{ from }}</span>
      –
      <span class="font-semibold text-gray-900 dark:text-white">{{ to }}</span>
      of
      <span class="font-semibold text-gray-900 dark:text-white">{{ total }}</span>
      products
    </p>
    <nav class="flex items-center gap-1 order-1 sm:order-2" role="navigation" aria-label="Pagination">
      <button
        type="button"
        :disabled="currentPage <= 1"
        aria-label="Previous page"
        @click="goToPage(currentPage - 1)"
        class="inline-flex items-center justify-center w-10 h-10 rounded-lg border transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent hover:bg-gray-100 dark:hover:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300"
      >
        <ChevronLeft class="w-5 h-5" />
      </button>
      <div class="flex items-center gap-1 mx-1">
        <template v-for="(n, i) in pageNumbers" :key="i">
          <span
            v-if="n === -1"
            class="w-8 h-10 flex items-center justify-center text-gray-400 dark:text-gray-500"
            aria-hidden="true"
          >…</span>
          <button
            v-else
            type="button"
            :aria-label="`Page ${n}`"
            :aria-current="n === currentPage ? 'page' : undefined"
            @click="goToPage(n)"
            :class="[
              'min-w-[2.5rem] h-10 px-3 rounded-lg font-medium text-sm transition-all',
              n === currentPage ? 'text-white shadow-md' : 'border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800',
            ]"
            :style="n === currentPage ? { backgroundColor: accentColor, borderColor: accentColor } : {}"
          >
            {{ n }}
          </button>
        </template>
      </div>
      <button
        type="button"
        :disabled="currentPage >= lastPage"
        aria-label="Next page"
        @click="goToPage(currentPage + 1)"
        class="inline-flex items-center justify-center w-10 h-10 rounded-lg border transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent hover:bg-gray-100 dark:hover:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300"
      >
        <ChevronRight class="w-5 h-5" />
      </button>
    </nav>
  </div>
</template>
