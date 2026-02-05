<script setup>
import { computed } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import Progress from "@/components/ui/progress.vue"
import { Star } from 'lucide-vue-next'
import { cn } from "@/lib/utils"

const props = defineProps({
  overallRating: {
    type: Number,
    required: true
  },
  totalReviews: {
    type: Number,
    required: true
  },
  onTimeShippingRate: {
    type: Number,
    required: true
  },
  customerSatisfaction: {
    type: Number,
    required: true
  },
  ratingDistribution: {
    type: Object,
    default: () => ({ 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 })
  }
})

const dist = computed(() => props.ratingDistribution || { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 })
const totalForDistribution = computed(() => {
  const d = dist.value
  return (d[5] || 0) + (d[4] || 0) + (d[3] || 0) + (d[2] || 0) + (d[1] || 0)
})
const getBarPercent = (star) => {
  if (totalForDistribution.value === 0) return 0
  return ((dist.value[star] || 0) / totalForDistribution.value) * 100
}

const renderStars = (rating) => {
  return Array.from({ length: 5 }, (_, i) => i).map(i => ({
    filled: i < Math.floor(rating)
  }))
}
</script>

<template>
  <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
    <Card class="shadow-sm p-4 flex flex-col items-center justify-center bg-white dark:bg-gray-800">
      <Star class="h-10 w-10 text-jumia-yellow fill-jumia-yellow mb-2" />
      <p class="text-4xl font-bold text-gray-900 dark:text-gray-50">{{ overallRating.toFixed(1) }}</p>
      <div class="flex items-center gap-1 mb-2">
        <Star
          v-for="(_, i) in renderStars(overallRating)"
          :key="i"
          :class="cn(
            'h-6 w-6',
            i < Math.floor(overallRating) ? 'text-jumia-yellow fill-jumia-yellow' : 'text-gray-300 dark:text-gray-600'
          )"
        />
      </div>
      <p class="text-sm text-muted-foreground">{{ totalReviews.toLocaleString() }} Total Reviews</p>
    </Card>

    <Card class="shadow-sm p-4 bg-white dark:bg-gray-800">
      <h3 class="font-semibold text-lg mb-3 text-gray-900 dark:text-gray-50">Performance Metrics</h3>
      <div class="grid gap-4">
        <div>
          <div class="flex justify-between items-center mb-1">
            <span class="text-sm text-gray-700 dark:text-gray-300">On-Time Shipping</span>
            <span class="text-sm font-medium text-gray-900 dark:text-gray-50">{{ onTimeShippingRate.toFixed(1) }}%</span>
          </div>
          <Progress :value="onTimeShippingRate" class="h-2 bg-gray-200 dark:bg-gray-700 [&>*]:bg-green-500" />
        </div>
        <div>
          <div class="flex justify-between items-center mb-1">
            <span class="text-sm text-gray-700 dark:text-gray-300">Customer Satisfaction</span>
            <span class="text-sm font-medium text-gray-900 dark:text-gray-50">{{ customerSatisfaction }}%</span>
          </div>
          <Progress :value="customerSatisfaction" class="h-2 bg-gray-200 dark:bg-gray-700 [&>*]:bg-blue-500" />
        </div>
      </div>
    </Card>

    <Card class="shadow-sm p-4 bg-white dark:bg-gray-800">
      <h3 class="font-semibold text-lg mb-3 text-gray-900 dark:text-gray-50">Rating Breakdown</h3>
      <div class="grid gap-2">
        <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-2">
          <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-16">{{ star }} <Star class="h-4 w-4 inline-block text-jumia-yellow fill-jumia-yellow" /></span>
          <Progress :value="getBarPercent(star)" class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 [&>*]:bg-jumia-yellow" />
          <span class="text-sm text-muted-foreground w-10 text-right">{{ dist[star] || 0 }}</span>
        </div>
      </div>
    </Card>
  </div>
</template>


