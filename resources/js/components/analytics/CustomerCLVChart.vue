<script setup>
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  CategoryScale,
  LinearScale,
  BarElement,
} from 'chart.js'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"

// Register Chart.js components
ChartJS.register(Title, Tooltip, Legend, CategoryScale, LinearScale, BarElement)

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const props = defineProps({
  clvDistribution: {
    type: Object,
    default: () => ({})
  },
  customerLTV: {
    type: Number,
    default: 0
  }
})

const chartData = computed(() => {
  const distribution = props.clvDistribution || {}
  return {
    labels: ['0-100', '100-500', '500-1000', '1000+'],
    datasets: [{
      label: 'Number of Customers',
      data: [
        distribution['0-100'] || 0,
        distribution['100-500'] || 0,
        distribution['500-1000'] || 0,
        distribution['1000+'] || 0,
      ],
      backgroundColor: '#FF8C00',
      borderColor: '#FF8C00',
      borderWidth: 1
    }]
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      display: false
    },
    tooltip: {
      callbacks: {
        label: function(context) {
          return `Customers: ${context.parsed.y}`
        }
      }
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      ticks: {
        stepSize: 1
      }
    }
  }
}
</script>

<template>
  <Card class="shadow-md hover:shadow-lg transition-shadow duration-200">
    <CardHeader>
      <CardTitle class="text-gray-900 dark:text-gray-50">Customer Lifetime Value Distribution</CardTitle>
      <CardDescription>Average CLV: {{ formatCurrency(customerLTV) }} | Distribution by spending range</CardDescription>
    </CardHeader>
    <CardContent>
      <div class="h-[300px]">
        <Bar :data="chartData" :options="chartOptions" />
      </div>
    </CardContent>
  </Card>
</template>


