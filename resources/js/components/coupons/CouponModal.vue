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
import Switch from "@/components/ui/switch.vue"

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

const code = ref("")
const discountType = ref("percentage")
const value = ref("")
const expirationDate = ref("")
const isActive = ref(true)

watch(() => [props.initialData, props.isOpen], () => {
  if (props.initialData) {
    code.value = props.initialData.code
    discountType.value = props.initialData.discountType
    value.value = props.initialData.value.toString()
    expirationDate.value = props.initialData.expirationDate
    isActive.value = props.initialData.isActive
  } else {
    code.value = ""
    discountType.value = "percentage"
    value.value = ""
    expirationDate.value = ""
    isActive.value = true
  }
})

const handleSubmit = () => {
  const newCoupon = {
    id: props.initialData?.id || `coup-${Date.now()}`,
    code: code.value,
    discountType: discountType.value,
    value: parseFloat(value.value),
    expirationDate: expirationDate.value,
    isActive: isActive.value,
  }
  props.onSave(newCoupon)
  props.onClose()
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="onClose">
    <DialogContent class="sm:max-w-[425px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">{{ initialData ? 'Edit Coupon' : 'Create New Coupon' }}</DialogTitle>
        <DialogDescription>
          {{ initialData ? 'Modify coupon details.' : 'Add a new discount coupon.' }}
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="code" class="text-right text-gray-700 dark:text-gray-300">
            Code
          </Label>
          <Input id="code" v-model="code" class="col-span-3" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="discountType" class="text-right text-gray-700 dark:text-gray-300">
            Type
          </Label>
          <Select :model-value="discountType" @update:model-value="discountType = $event" class="col-span-3">
            <SelectTrigger>
              <SelectValue placeholder="Select discount type" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="percentage">Percentage</SelectItem>
              <SelectItem value="fixed">Fixed Amount</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="value" class="text-right text-gray-700 dark:text-gray-300">
            Value
          </Label>
          <Input id="value" type="number" v-model="value" class="col-span-3" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="expirationDate" class="text-right text-gray-700 dark:text-gray-300">
            Expires
          </Label>
          <Input id="expirationDate" type="date" v-model="expirationDate" class="col-span-3" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="isActive" class="text-right text-gray-700 dark:text-gray-300">
            Active
          </Label>
          <Switch
            id="isActive"
            :checked="isActive"
            @update:checked="isActive = $event"
            class="col-span-3 justify-self-start"
          />
        </div>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Cancel</Button>
        <Button type="submit" @click="handleSubmit" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
          {{ initialData ? 'Save Changes' : 'Create Coupon' }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


