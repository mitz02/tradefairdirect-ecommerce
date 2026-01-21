<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Star, CheckCircle, EyeOff, MessageSquareText } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  reviews: {
    type: Array,
    required: true
  },
  onApprove: {
    type: Function,
    required: true
  },
  onHide: {
    type: Function,
    required: true
  },
  onRespond: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "pending":
      return "bg-jumia-orange text-white"
    case "approved":
      return "bg-green-500 text-white"
    case "hidden":
      return "bg-gray-500 text-white"
    default:
      return ""
  }
}

const renderStars = (rating) => {
  return Array.from({ length: 5 }, (_, i) => i).map(i => ({
    filled: i < rating
  }))
}
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Product</TableHead>
          <TableHead>Reviewer</TableHead>
          <TableHead>Rating</TableHead>
          <TableHead>Comment</TableHead>
          <TableHead>Date</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-if="reviews.length === 0">
          <TableCell :colspan="7" class="text-center text-muted-foreground py-8">
            No reviews found matching your criteria.
          </TableCell>
        </TableRow>
        <TableRow v-for="review in reviews" :key="review.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ review.productName }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ review.reviewerName }}</TableCell>
          <TableCell>
            <div class="flex items-center">
              <Star
                v-for="(_, i) in renderStars(review.rating)"
                :key="i"
                :class="cn(
                  'h-4 w-4',
                  i < review.rating ? 'text-jumia-yellow fill-jumia-yellow' : 'text-gray-300 dark:text-gray-600'
                )"
              />
            </div>
          </TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300 max-w-[250px] truncate">{{ review.comment }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ review.date }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(review.status))">
              {{ review.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button v-if="review.status !== 'approved'" variant="ghost" size="icon" @click="() => onApprove(review.id)" class="hover:bg-green-500/20" title="Approve Review">
              <CheckCircle class="h-4 w-4 text-green-600" />
            </Button>
            <Button v-if="review.status !== 'hidden'" variant="ghost" size="icon" @click="() => onHide(review.id)" class="hover:bg-jumia-red/20" title="Hide Review">
              <EyeOff class="h-4 w-4 text-jumia-red" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onRespond(review)" class="hover:bg-blue-500/20" title="Respond to Review">
              <MessageSquareText class="h-4 w-4 text-blue-600" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


