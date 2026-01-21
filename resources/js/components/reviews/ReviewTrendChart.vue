<script setup>
import {
  ResponsiveContainer,
  LineChart,
  XAxis,
  YAxis,
  Line,
  Tooltip,
  Legend,
  CartesianGrid,
} from "vue3-charts"

defineProps({
  data: {
    type: Array,
    required: true
  }
})
</script>

<template>
  <div class="h-[350px]">
    <ResponsiveContainer width="100%" height="100%">
      <LineChart :data="data" :margin="{ top: 5, right: 30, left: 20, bottom: 5 }">
        <CartesianGrid stroke-dasharray="3 3" stroke="hsl(var(--border))" />
        <XAxis data-key="month" stroke="hsl(var(--muted-foreground))" :font-size="12" :tick-line="false" :axis-line="false" />
        <YAxis y-axis-id="left" stroke="hsl(var(--muted-foreground))" :font-size="12" :tick-line="false" :axis-line="false" :label="{ value: 'Reviews', angle: -90, position: 'insideLeft', fill: 'hsl(var(--muted-foreground))' }" />
        <YAxis y-axis-id="right" orientation="right" stroke="hsl(var(--muted-foreground))" :font-size="12" :tick-line="false" :axis-line="false" :domain="[1, 5]" :label="{ value: 'Avg. Rating', angle: 90, position: 'insideRight', fill: 'hsl(var(--muted-foreground))' }" />
        <Tooltip
          :content-style="{ backgroundColor: 'hsl(var(--background))', border: '1px solid hsl(var(--border))', borderRadius: '0.5rem' }"
          :label-style="{ color: 'hsl(var(--foreground))' }"
          :item-style="{ color: 'hsl(var(--foreground))' }"
          :formatter="(value, name) => {
            if (name === 'avgRating') return [`${value.toFixed(1)} Stars`, 'Avg. Rating']
            return [value.toLocaleString(), name]
          }"
        />
        <Legend />
        <Line y-axis-id="left" type="monotone" data-key="reviews" stroke="#FF8C00" :stroke-width="2" :active-dot="{ r: 8, fill: '#FF8C00', stroke: '#FF8C00' }" name="Total Reviews" />
        <Line y-axis-id="right" type="monotone" data-key="avgRating" stroke="#FFD700" :stroke-width="2" :active-dot="{ r: 8, fill: '#FFD700', stroke: '#FFD700' }" name="Average Rating" />
      </LineChart>
    </ResponsiveContainer>
  </div>
</template>


