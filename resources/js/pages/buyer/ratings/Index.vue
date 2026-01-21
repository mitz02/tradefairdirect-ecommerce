<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Star, Edit, Trash2, Package } from 'lucide-vue-next'

const props = defineProps({
  ratings: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}

const deleteRating = (ratingId) => {
  if (confirm('Are you sure you want to delete this rating?')) {
    router.delete(`/buyer/ratings/${ratingId}`, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Store & Vendor Reviews</h1>
        <p class="text-gray-600 dark:text-gray-400">View and manage your ratings and reviews</p>
      </div>

      <div v-if="ratings.data && ratings.data.length > 0" class="space-y-4">
        <Card
          v-for="rating in ratings.data"
          :key="rating.id"
          class="hover:shadow-lg transition-shadow"
        >
          <CardContent class="pt-6">
            <div class="flex justify-between items-start">
              <div class="flex-1">
                <div class="flex items-center gap-4 mb-4">
                  <div class="flex items-center gap-1">
                    <Star
                      v-for="i in 5"
                      :key="i"
                      :class="[
                        'h-5 w-5',
                        i <= rating.rating ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300'
                      ]"
                    />
                  </div>
                  <span class="px-2 py-1 bg-gray-100 dark:bg-gray-800 rounded text-xs">
                    {{ rating.rating_type }}
                  </span>
                </div>
                <p class="font-semibold text-gray-900 dark:text-white mb-2">
                  Order #{{ rating.order?.order_number || 'N/A' }}
                </p>
                <p v-if="rating.review" class="text-gray-600 dark:text-gray-400 mb-4">
                  {{ rating.review }}
                </p>
                <div v-if="rating.media && rating.media.length > 0" class="flex gap-2 mb-4">
                  <img
                    v-for="(media, index) in rating.media"
                    :key="index"
                    :src="media"
                    alt="Review media"
                    class="w-20 h-20 object-cover rounded"
                  />
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                  {{ new Date(rating.created_at).toLocaleDateString() }}
                </p>
              </div>
              <div class="flex gap-2">
                <Button variant="outline" size="sm" @click="router.visit(`/buyer/ratings/${rating.id}/edit`)">
                  <Edit class="h-4 w-4 mr-2" />
                  Edit
                </Button>
                <Button variant="outline" size="sm" @click="deleteRating(rating.id)">
                  <Trash2 class="h-4 w-4 mr-2" />
                  Delete
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <Star class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Ratings Yet</h3>
          <p class="text-gray-500 dark:text-gray-400">You haven't submitted any ratings or reviews.</p>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="ratings.links && ratings.links.length > 3" class="flex justify-center gap-2 mt-6">
        <Button
          v-for="link in ratings.links"
          :key="link.label"
          variant="outline"
          size="sm"
          :disabled="!link.url"
          :class="{ 'bg-[#F68B1E] text-white': link.active }"
          @click="link.url && router.visit(link.url)"
          v-html="link.label"
        />
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

