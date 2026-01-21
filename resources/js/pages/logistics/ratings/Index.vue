<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Star, User } from 'lucide-vue-next'

const props = defineProps({
  ratings: {
    type: Object,
    default: () => ({ data: [] })
  },
  averageRating: {
    type: Number,
    default: 0
  },
  totalRatings: {
    type: Number,
    default: 0
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const renderStars = (rating) => {
  return Array.from({ length: 5 }, (_, i) => i < rating)
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Ratings & Reviews</h1>
        <p class="text-gray-600 dark:text-gray-400">View feedback from buyers</p>
      </div>

      <!-- Average Rating Card -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="text-center">
            <div class="text-5xl font-bold text-gray-900 dark:text-white mb-2">{{ averageRating.toFixed(1) }}</div>
            <div class="flex justify-center gap-1 mb-2">
              <Star
                v-for="i in 5"
                :key="i"
                class="h-5 w-5"
                :class="i <= Math.round(averageRating) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'"
              />
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Based on {{ totalRatings }} review(s)</p>
          </div>
        </CardContent>
      </Card>

      <!-- Filter -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <select
            v-model="filters.rating"
            @change="router.visit(`/logistics/ratings${filters.rating ? '?rating=' + filters.rating : ''}`)"
            class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
          >
            <option value="">All Ratings</option>
            <option value="5">5 Stars</option>
            <option value="4">4 Stars</option>
            <option value="3">3 Stars</option>
            <option value="2">2 Stars</option>
            <option value="1">1 Star</option>
          </select>
        </CardContent>
      </Card>

      <!-- Ratings List -->
      <div class="space-y-4">
        <Card v-for="rating in ratings.data" :key="rating.id">
          <CardContent class="pt-6">
            <div class="flex items-start gap-4">
              <div class="w-12 h-12 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center">
                <User class="h-6 w-6 text-gray-500" />
              </div>
              <div class="flex-1">
                <div class="flex items-center justify-between mb-2">
                  <div>
                    <p class="font-semibold text-gray-900 dark:text-white">
                      {{ rating.buyer?.name || 'Anonymous' }}
                    </p>
                    <div class="flex items-center gap-1 mt-1">
                      <Star
                        v-for="i in 5"
                        :key="i"
                        class="h-4 w-4"
                        :class="i <= rating.rating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'"
                      />
                    </div>
                  </div>
                  <span class="text-sm text-gray-500 dark:text-gray-400">
                    {{ new Date(rating.created_at).toLocaleDateString() }}
                  </span>
                </div>
                <p v-if="rating.review" class="text-gray-700 dark:text-gray-300 mt-2">{{ rating.review }}</p>
                <div v-if="rating.order" class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                  Order: {{ rating.order.order_number }}
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card v-if="ratings.data.length === 0">
          <CardContent class="pt-12 pb-12 text-center">
            <Star class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Ratings Yet</h3>
            <p class="text-gray-500 dark:text-gray-400">Complete deliveries to receive ratings from buyers</p>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="ratings.links && ratings.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in ratings.links"
            :key="link.label"
            @click="link.url ? router.visit(link.url) : null"
            :disabled="!link.url"
            variant="outline"
            :class="{ 'bg-[#F68B1E] text-white': link.active }"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

