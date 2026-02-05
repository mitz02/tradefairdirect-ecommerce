<script setup>
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import { Star, Truck, Smile, MessageSquare } from 'lucide-vue-next'
import StatCard from "@/components/dashboard/StatCard.vue"
import VendorRatingOverview from "@/components/reviews/VendorRatingOverview.vue"

const props = defineProps({
  overallRating: {
    type: Number,
    default: 0
  },
  totalReviews: {
    type: Number,
    default: 0
  },
  productReviewsCount: {
    type: Number,
    default: 0
  },
  onTimeShippingRate: {
    type: Number,
    default: 0
  },
  customerSatisfaction: {
    type: Number,
    default: 0
  },
  ratingDistribution: {
    type: Object,
    default: () => ({ 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 })
  },
  vendorRatings: {
    type: Array,
    default: () => []
  }
})
</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Vendor Ratings</h2>

    <Card class="shadow-lg mb-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Your Overall Performance</CardTitle>
        <CardDescription>An overview of your store's ratings and key performance indicators.</CardDescription>
      </CardHeader>
      <CardContent>
        <VendorRatingOverview
          :overall-rating="overallRating"
          :total-reviews="totalReviews"
          :on-time-shipping-rate="onTimeShippingRate"
          :customer-satisfaction="customerSatisfaction"
          :rating-distribution="ratingDistribution"
        />
      </CardContent>
    </Card>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
      <StatCard
        title="Overall Rating"
        :value="`${overallRating.toFixed(1)} / 5`"
        :description="`${totalReviews} reviews`"
        :icon="Star"
        variant="jumia-yellow"
      />
      <StatCard
        title="On-Time Shipping"
        :value="`${onTimeShippingRate.toFixed(1)}%`"
        description="Based on recent orders"
        :icon="Truck"
        variant="green"
      />
      <StatCard
        title="Customer Satisfaction"
        :value="`${customerSatisfaction}%`"
        description="Based on survey data"
        :icon="Smile"
        variant="blue"
      />
      <StatCard
        title="Product Reviews"
        :value="productReviewsCount.toLocaleString()"
        description="Across all products"
        :icon="MessageSquare"
        variant="jumia-orange"
      />
    </div>

    <!-- Individual Store Ratings from Customers -->
    <Card v-if="vendorRatings && vendorRatings.length > 0" class="shadow-lg mt-6">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Customer Ratings for Your Store</CardTitle>
        <CardDescription>Ratings given by buyers who purchased from your store.</CardDescription>
      </CardHeader>
      <CardContent>
        <ul class="space-y-4">
          <li
            v-for="rating in vendorRatings"
            :key="rating.id"
            class="flex items-start gap-4 p-4 rounded-lg border bg-gray-50/50 dark:bg-gray-800/50"
          >
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2 mb-1">
                <span class="font-medium text-gray-900 dark:text-gray-50">{{ rating.buyer?.name || 'Anonymous' }}</span>
                <span v-if="rating.is_verified_purchase" class="text-xs bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 px-2 py-0.5 rounded">Verified</span>
              </div>
              <div class="flex items-center gap-1 mb-2">
                <Star
                  v-for="i in 5"
                  :key="i"
                  :class="['h-4 w-4', i <= rating.rating ? 'text-jumia-yellow fill-jumia-yellow' : 'text-gray-300 dark:text-gray-600']"
                />
              </div>
              <p v-if="rating.review" class="text-sm text-gray-700 dark:text-gray-300">{{ rating.review }}</p>
              <p class="text-xs text-muted-foreground mt-2">{{ new Date(rating.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) }}</p>
            </div>
          </li>
        </ul>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


