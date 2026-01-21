<script setup>
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import { Star, ThumbsUp, ThumbsDown } from 'lucide-vue-next'
import { cn } from "@/lib/utils"

defineProps({
  topRated: {
    type: Array,
    required: true
  },
  lowRated: {
    type: Array,
    required: true
  }
})

const renderStars = (rating) => {
  return Array.from({ length: 5 }, (_, i) => i).map(i => ({
    filled: i < Math.floor(rating)
  }))
}
</script>

<template>
  <div class="grid gap-6 md:grid-cols-2">
    <Card class="shadow-sm bg-white dark:bg-gray-800">
      <CardHeader class="flex flex-row items-center gap-2 pb-3">
        <ThumbsUp class="h-5 w-5 text-green-500" />
        <CardTitle class="text-lg text-gray-900 dark:text-gray-50">Top-Rated Products</CardTitle>
      </CardHeader>
      <CardContent>
        <p v-if="topRated.length === 0" class="text-muted-foreground">No top-rated products yet.</p>
        <ul v-else class="grid gap-3">
          <li v-for="product in topRated" :key="product.id" class="flex items-center justify-between p-2 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700">
            <div>
              <p class="font-medium text-gray-900 dark:text-gray-50">{{ product.name }}</p>
              <div class="flex items-center gap-1 text-sm text-muted-foreground">
                <Star
                  v-for="(_, i) in renderStars(product.rating)"
                  :key="i"
                  :class="cn(
                    'h-4 w-4',
                    i < Math.floor(product.rating) ? 'text-jumia-yellow fill-jumia-yellow' : 'text-gray-300 dark:text-gray-600'
                  )"
                />
                <span>{{ product.rating.toFixed(1) }} ({{ product.reviews }} reviews)</span>
              </div>
            </div>
          </li>
        </ul>
      </CardContent>
    </Card>

    <Card class="shadow-sm bg-white dark:bg-gray-800">
      <CardHeader class="flex flex-row items-center gap-2 pb-3">
        <ThumbsDown class="h-5 w-5 text-jumia-red" />
        <CardTitle class="text-lg text-gray-900 dark:text-gray-50">Low-Rated Products</CardTitle>
      </CardHeader>
      <CardContent>
        <p v-if="lowRated.length === 0" class="text-muted-foreground">No low-rated products currently.</p>
        <ul v-else class="grid gap-3">
          <li v-for="product in lowRated" :key="product.id" class="flex items-center justify-between p-2 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700">
            <div>
              <p class="font-medium text-gray-900 dark:text-gray-50">{{ product.name }}</p>
              <div class="flex items-center gap-1 text-sm text-muted-foreground">
                <Star
                  v-for="(_, i) in renderStars(product.rating)"
                  :key="i"
                  :class="cn(
                    'h-4 w-4',
                    i < Math.floor(product.rating) ? 'text-jumia-yellow fill-jumia-yellow' : 'text-gray-300 dark:text-gray-600'
                  )"
                />
                <span>{{ product.rating.toFixed(1) }} ({{ product.reviews }} reviews)</span>
              </div>
            </div>
          </li>
        </ul>
      </CardContent>
    </Card>
  </div>
</template>


