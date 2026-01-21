<script setup>
import { computed } from 'vue'
import { Doughnut, Bar } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  ArcElement,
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
ChartJS.register(Title, Tooltip, Legend, ArcElement, CategoryScale, LinearScale, BarElement)

const props = defineProps({
  demographicsData: {
    type: Object,
    default: () => ({
      labels: [],
      values: []
    })
  }
})

const COLORS = ['#FFD700', '#FF8C00', '#FF0000', '#0088FE', '#00C49F']

const pieChartData = computed(() => {
  if (!props.demographicsData.labels || props.demographicsData.labels.length === 0) {
    return {
      labels: ["New Customers", "Repeat Customers"],
      datasets: [{
        data: [0, 0],
        backgroundColor: COLORS.slice(0, 2),
        borderWidth: 2,
        borderColor: '#fff'
      }]
    }
  }
  return {
    labels: props.demographicsData.labels,
    datasets: [{
      data: props.demographicsData.values,
      backgroundColor: COLORS.slice(0, props.demographicsData.labels.length),
      borderWidth: 2,
      borderColor: '#fff'
    }]
  }
})

const barChartData = computed(() => {
  const values = props.demographicsData.values || [0, 0]
  const labels = props.demographicsData.labels || ["New Customers", "Repeat Customers"]
  
  return {
    labels: labels,
    datasets: [{
      label: 'Customers',
      data: values,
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
      position: 'bottom',
    },
    tooltip: {
      callbacks: {
        label: function(context) {
          const label = context.label || ''
          const value = context.parsed || 0
          const total = context.dataset.data.reduce((a, b) => a + b, 0)
          const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0
          return `${label}: ${value} (${percentage}%)`
        }
      }
    }
  }
}

const barChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      display: false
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
      <CardTitle class="text-gray-900 dark:text-gray-50">Customer Demographics & Segmentation</CardTitle>
      <CardDescription>Customer distribution and segmentation.</CardDescription>
    </CardHeader>
    <CardContent class="grid gap-8 md:grid-cols-2">
      <div>
        <h4 class="text-md font-semibold mb-4 text-gray-800 dark:text-gray-200">Customer Distribution</h4>
        <div class="h-[250px]">
          <Doughnut :data="pieChartData" :options="chartOptions" />
        </div>
      </div>
      <div>
        <h4 class="text-md font-semibold mb-4 text-gray-800 dark:text-gray-200">Customer Comparison</h4>
        <div class="h-[250px]">
          <Bar :data="barChartData" :options="barChartOptions" />
        </div>
      </div>
    </CardContent>
  </Card>
</template>


