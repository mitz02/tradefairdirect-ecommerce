<script setup>
import { defineProps, computed, watch } from 'vue'
import { Line } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  LineElement,
  CategoryScale,
  LinearScale,
  PointElement,
} from 'chart.js'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"

// Register Chart.js components
ChartJS.register(Title, Tooltip, Legend, LineElement, CategoryScale, LinearScale, PointElement)

// Props
const props = defineProps({
  salesData: {
    type: Array,
    default: () => []
  }
})

// Dark mode detection
const isDark = computed(() => {
  if (typeof window !== 'undefined') {
    return document.documentElement.classList.contains('dark')
  }
  return false
})

// Transform sales data for Chart.js
const chartData = computed(() => {
  const borderColor = isDark.value ? '#F97316' : '#FFD700'
  const backgroundColor = isDark.value ? 'rgba(249, 115, 22, 0.2)' : 'rgba(255, 215, 0, 0.2)'
  
  return {
    labels: props.salesData.map(item =>
      item.date ? new Date(item.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : ''
    ),
    datasets: [
      {
        label: 'Sales',
        data: props.salesData.map(item => parseFloat(item.total || 0)),
        borderColor: borderColor,
        backgroundColor: backgroundColor,
        tension: 0.3,
        fill: true,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointBackgroundColor: borderColor,
        pointBorderColor: isDark.value ? '#1f2937' : '#fff',
        pointBorderWidth: 2,
      }
    ]
  }
})

const chartOptions = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { 
      display: true, 
      position: 'top',
      labels: {
        color: isDark.value ? '#e5e7eb' : '#374151',
        font: { size: 12 }
      }
    },
    tooltip: { 
      mode: 'index', 
      intersect: false,
      backgroundColor: isDark.value ? 'rgba(31, 41, 55, 0.95)' : 'rgba(255, 255, 255, 0.95)',
      titleColor: isDark.value ? '#e5e7eb' : '#111827',
      bodyColor: isDark.value ? '#d1d5db' : '#374151',
      borderColor: isDark.value ? '#4b5563' : '#e5e7eb',
      borderWidth: 1
    },
  },
  scales: {
    x: { 
      grid: { 
        display: false,
        color: isDark.value ? 'rgba(75, 85, 99, 0.2)' : 'rgba(229, 231, 235, 0.5)'
      },
      ticks: {
        color: isDark.value ? '#9ca3af' : '#6b7280'
      }
    },
    y: { 
      grid: { 
        display: true,
        color: isDark.value ? 'rgba(75, 85, 99, 0.2)' : 'rgba(229, 231, 235, 0.5)'
      },
      ticks: {
        color: isDark.value ? '#9ca3af' : '#6b7280'
      }
    }
  }
}))
</script>

<template>
  <Card class="shadow-md hover:shadow-lg transition-shadow duration-200 border bg-white dark:bg-gray-800 dark:border-gray-700">
    <CardHeader>
      <CardTitle class="text-gray-900 dark:text-gray-50">Sales Trends</CardTitle>
      <CardDescription class="dark:text-gray-400">Monthly sales performance</CardDescription>
    </CardHeader>
    <CardContent>
      <div class="h-[300px]">
        <Line v-if="props.salesData.length > 0" :chart-data="chartData" :chart-options="chartOptions" />
        <div v-else class="flex items-center justify-center h-full text-gray-500 dark:text-gray-400">
          No sales data available
        </div>
      </div>
    </CardContent>
  </Card>
</template>
