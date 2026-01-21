<script setup>
import { ref, watch } from 'vue'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  onClose: {
    type: Function,
    required: true
  },
  onSave: {
    type: Function,
    required: true
  },
  initialData: {
    type: Object,
    default: null
  }
})

const name = ref("")
const type = ref("discount")
const discountValue = ref("")
const startDate = ref("")
const endDate = ref("")
const status = ref("active")

watch(() => [props.initialData, props.isOpen], () => {
  if (props.initialData) {
    name.value = props.initialData.name
    type.value = props.initialData.type
    discountValue.value = props.initialData.discountValue
    startDate.value = props.initialData.startDate
    endDate.value = props.initialData.endDate
    status.value = props.initialData.status
  } else {
    name.value = ""
    type.value = "discount"
    discountValue.value = ""
    startDate.value = ""
    endDate.value = ""
    status.value = "active"
  }
})

const handleSubmit = () => {
  if (!name.value || !discountValue.value || !startDate.value || !endDate.value) {
    return
  }

  const newPromotion = {
    id: props.initialData?.id || `promo-${Date.now()}`,
    name: name.value,
    type: type.value,
    discountValue: discountValue.value,
    startDate: startDate.value,
    endDate: endDate.value,
    status: status.value,
  }
  props.onSave(newPromotion)
  props.onClose()
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="onClose">
    <DialogContent class="sm:max-w-[425px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">{{ initialData ? 'Edit Promotion/Deal' : 'Create New Promotion/Deal' }}</DialogTitle>
        <DialogDescription>
          {{ initialData ? 'Modify promotion details.' : 'Add a new promotion or special deal.' }}
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="name" class="text-right text-gray-700 dark:text-gray-300">
            Name
          </Label>
          <Input id="name" v-model="name" class="col-span-3" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="type" class="text-right text-gray-700 dark:text-gray-300">
            Type
          </Label>
          <Select :model-value="type" @update:model-value="type = $event" class="col-span-3">
            <SelectTrigger>
              <SelectValue placeholder="Select promotion type" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="discount">Discount</SelectItem>
              <SelectItem value="bogo">Buy One Get One</SelectItem>
              <SelectItem value="free_shipping">Free Shipping</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="discountValue" class="text-right text-gray-700 dark:text-gray-300">
            Discount Value
          </Label>
          <Input id="discountValue" v-model="discountValue" class="col-span-3" placeholder="e.g., 20% off, $10 off" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="startDate" class="text-right text-gray-700 dark:text-gray-300">
            Start Date
          </Label>
          <Input id="startDate" type="date" v-model="startDate" class="col-span-3" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="endDate" class="text-right text-gray-700 dark:text-gray-300">
            End Date
          </Label>
          <Input id="endDate" type="date" v-model="endDate" class="col-span-3" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="status" class="text-right text-gray-700 dark:text-gray-300">
            Status
          </Label>
          <Select :model-value="status" @update:model-value="status = $event" class="col-span-3">
            <SelectTrigger>
              <SelectValue placeholder="Select status" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="active">Active</SelectItem>
              <SelectItem value="inactive">Inactive</SelectItem>
              <SelectItem value="scheduled">Scheduled</SelectItem>
              <SelectItem value="expired">Expired</SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Cancel</Button>
        <Button type="submit" @click="handleSubmit" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
          {{ initialData ? 'Save Changes' : 'Create Promotion' }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


