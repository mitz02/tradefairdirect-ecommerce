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
  </VendorDashboardLayout>
</template>


