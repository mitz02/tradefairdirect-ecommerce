<script setup>
import { ref, watch } from 'vue'
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import { PlusCircle, Trash2 } from 'lucide-vue-next'
import Separator from "@/components/ui/separator.vue"
import { toast } from "sonner"

// ----- Props -----
const props = defineProps({
  initialZones: {
    type: Array,
    default: () => [] // Prevent crash if undefined!
  },
  onSave: {
    type: Function,
    required: true
  }
})

// ----- State -----
const shippingZones = ref([...props.initialZones])

// Sync when parent updates remote data
watch(
  () => props.initialZones,
  (newZones) => {
    shippingZones.value = [...(newZones ?? [])]
  },
  { deep: true }
)

// ----- Actions -----
const handleAddZone = () => {
  shippingZones.value.push({
    id: `zone_${crypto.randomUUID()}`,
    name: "",
    regions: "",
    methods: []
  })
}

const handleUpdateZone = (id, field, value) => {
  const zone = shippingZones.value.find((z) => z.id === id)
  if (zone) zone[field] = value
}

const handleDeleteZone = (id) => {
  shippingZones.value = shippingZones.value.filter(z => z.id !== id)
  toast.info("Shipping zone removed")
}

const handleAddMethod = (zoneId) => {
  const zone = shippingZones.value.find(z => z.id === zoneId)
  if (!zone) return

  zone.methods.push({
    id: `method_${crypto.randomUUID()}`,
    name: "",
    type: "flat_rate",
    cost: 0
  })
}

const handleUpdateMethod = (zoneId, methodId, field, value) => {
  const zone = shippingZones.value.find(z => z.id === zoneId)
  if (!zone) return

  const method = zone.methods.find(m => m.id === methodId)
  if (method) method[field] = value
}

const handleDeleteMethod = (zoneId, methodId) => {
  const zone = shippingZones.value.find(z => z.id === zoneId)
  if (!zone) return

  zone.methods = zone.methods.filter(m => m.id !== methodId)
  toast.info("Shipping method removed")
}

const handleSubmit = () => {
  props.onSave(shippingZones.value)
  toast.success("Shipping settings saved successfully!")
}
</script>


<template>
  <Card class="shadow-lg">
    <CardHeader>
      <CardTitle class="text-gray-900 dark:text-gray-50">Shipping Zones & Methods</CardTitle>
      <CardDescription>Define where you ship and how much it costs.</CardDescription>
    </CardHeader>
    <CardContent class="grid gap-6">
      <div v-for="zone in shippingZones" :key="zone.id" class="border p-4 rounded-md shadow-sm bg-gray-50 dark:bg-gray-800">
        <div class="flex justify-between items-center mb-4">
          <h4 class="font-semibold text-lg text-gray-900 dark:text-gray-50">Zone: {{ zone.name || 'New Zone' }}</h4>
          <Button variant="destructive" size="sm" @click="() => handleDeleteZone(zone.id)">
            <Trash2 class="h-4 w-4 mr-2" /> Delete Zone
          </Button>
        </div>
        <div class="grid gap-2 mb-4">
          <Label :for="`zone-name-${zone.id}`" class="text-gray-700 dark:text-gray-300">Zone Name</Label>
          <Input
            :id="`zone-name-${zone.id}`"
            :value="zone.name"
            @input="(e) => handleUpdateZone(zone.id, 'name', e.target.value)"
            placeholder="e.g., North America"
          />
        </div>
        <div class="grid gap-2 mb-4">
          <Label :for="`zone-regions-${zone.id}`" class="text-gray-700 dark:text-gray-300">Regions (comma-separated country codes or names)</Label>
          <Input
            :id="`zone-regions-${zone.id}`"
            :value="zone.regions"
            @input="(e) => handleUpdateZone(zone.id, 'regions', e.target.value)"
            placeholder="e.g., US, CA, Mexico"
          />
        </div>
        <Separator class="my-4" />
        <h5 class="font-medium mb-3 text-gray-800 dark:text-gray-200">Shipping Methods:</h5>
        <div class="grid gap-3">
          <div v-for="method in zone.methods" :key="method.id" class="flex items-center gap-3 border p-3 rounded-md bg-white dark:bg-gray-900">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
              <div class="grid gap-1">
                <Label :for="`method-name-${method.id}`" class="text-xs text-muted-foreground">Method Name</Label>
                <Input
                  :id="`method-name-${method.id}`"
                  :value="method.name"
                  @input="(e) => handleUpdateMethod(zone.id, method.id, 'name', e.target.value)"
                  placeholder="e.g., Standard Shipping"
                />
              </div>
              <div class="grid gap-1">
                <Label :for="`method-type-${method.id}`" class="text-xs text-muted-foreground">Type</Label>
                <Select :model-value="method.type" @update:model-value="(value) => handleUpdateMethod(zone.id, method.id, 'type', value)">
                  <SelectTrigger :id="`method-type-${method.id}`">
                    <SelectValue placeholder="Select type" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="flat_rate">Flat Rate</SelectItem>
                    <SelectItem value="free_shipping">Free Shipping</SelectItem>
                    <SelectItem value="local_pickup">Local Pickup</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div v-if="method.type === 'flat_rate'" class="grid gap-1">
                <Label :for="`method-cost-${method.id}`" class="text-xs text-muted-foreground">Cost ($)</Label>
                <Input
                  :id="`method-cost-${method.id}`"
                  type="number"
                  :value="method.cost || 0"
                  @input="(e) => handleUpdateMethod(zone.id, method.id, 'cost', parseFloat(e.target.value))"
                />
              </div>
              <div v-if="method.type === 'free_shipping'" class="grid gap-1">
                <Label :for="`method-min-order-${method.id}`" class="text-xs text-muted-foreground">Min. Order for Free Shipping ($)</Label>
                <Input
                  :id="`method-min-order-${method.id}`"
                  type="number"
                  :value="method.minOrder || 0"
                  @input="(e) => handleUpdateMethod(zone.id, method.id, 'minOrder', parseFloat(e.target.value))"
                />
              </div>
            </div>
            <Button variant="ghost" size="icon" @click="() => handleDeleteMethod(zone.id, method.id)" class="text-jumia-red">
              <Trash2 class="h-4 w-4" />
            </Button>
          </div>
        </div>
        <Button variant="outline" size="sm" @click="() => handleAddMethod(zone.id)" class="mt-4">
          <PlusCircle class="h-4 w-4 mr-2" /> Add Shipping Method
        </Button>
      </div>
      <Button variant="outline" @click="handleAddZone" class="w-fit">
        <PlusCircle class="h-4 w-4 mr-2" /> Add Shipping Zone
      </Button>
      <Button @click="handleSubmit" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md w-fit">
        Save Shipping Settings
      </Button>
    </CardContent>
  </Card>
</template>


