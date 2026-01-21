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
import Textarea from "@/components/ui/textarea.vue"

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
  },
  categories: {
    type: Array,
    default: () => []
  }
})


const name = ref("")
const slug = ref("")
const description = ref("")
const parentId = ref(null)
const isActive = ref(true)

watch(() => [props.initialData, props.isOpen], () => {
  if (props.initialData) {
    name.value = props.initialData.name || ""
    slug.value = props.initialData.slug || ""
    description.value = props.initialData.description || ""
    parentId.value = props.initialData.parent_id || null
    isActive.value = props.initialData.is_active !== undefined ? props.initialData.is_active : true
  } else {
    name.value = ""
    slug.value = ""
    description.value = ""
    parentId.value = null
    isActive.value = true
  }
})

const generateSlug = (inputName) => {
  return inputName
    .toLowerCase()
    .replace(/[^a-z0-9\s-]/g, "")
    .trim()
    .replace(/\s+/g, "-")
}

watch(name, (newName) => {
  if (newName && !props.initialData) {
    slug.value = generateSlug(newName)
  }
})

const handleSubmit = () => {
  if (!name.value.trim()) {
    return
  }

  const newItem = {
    id: props.initialData?.id,
    name: name.value.trim(),
    slug: slug.value.trim() || generateSlug(name.value),
    description: description.value.trim(),
    parent_id: parentId.value || null,
    is_active: isActive.value
  }
  props.onSave(newItem)
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="onClose">
    <DialogContent 
      class="sm:max-w-[500px] shadow-lg"
    >
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">{{ initialData ? 'Edit Category' : 'Create New Category' }}</DialogTitle>
        <DialogDescription>
          {{ initialData ? 'Modify the details of this category.' : 'Add a new category to organize your products.' }}
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="name" class="text-right text-gray-700 dark:text-gray-300">
            Name <span class="text-red-500">*</span>
          </Label>
          <Input id="name" v-model="name" class="col-span-3" placeholder="e.g., Electronics" required />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="parent" class="text-right text-gray-700 dark:text-gray-300">
            Parent Category
          </Label>
          <Select :model-value="parentId" @update:model-value="parentId = $event" class="col-span-3">
            <SelectTrigger>
              <SelectValue placeholder="None (Top Level)" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem :value="null">None (Top Level)</SelectItem>
              <SelectItem 
                v-for="cat in categories.filter(c => !initialData || c.id !== initialData.id)" 
                :key="cat.id" 
                :value="cat.id"
              >
                {{ cat.name }}
              </SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="slug" class="text-right text-gray-700 dark:text-gray-300">
            Slug
          </Label>
          <Input id="slug" v-model="slug" class="col-span-3" placeholder="Auto-generated from name" />
        </div>
        <div class="grid grid-cols-4 items-start gap-4">
          <Label for="description" class="text-right pt-2 text-gray-700 dark:text-gray-300">
            Description
          </Label>
          <Textarea id="description" v-model="description" class="col-span-3" :rows="3" placeholder="Optional description for this category" />
        </div>
        <div class="grid grid-cols-4 items-center gap-4">
          <Label for="is_active" class="text-right text-gray-700 dark:text-gray-300">
            Status
          </Label>
          <div class="col-span-3 flex items-center space-x-2">
            <input
              type="checkbox"
              id="is_active"
              v-model="isActive"
              class="w-4 h-4 text-jumia-yellow bg-gray-100 border-gray-300 rounded focus:ring-jumia-yellow focus:ring-2"
            />
            <Label for="is_active" class="text-sm text-gray-600 dark:text-gray-400 cursor-pointer">
              Active (visible in product creation)
            </Label>
          </div>
        </div>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Cancel</Button>
        <Button type="submit" @click="handleSubmit" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
          {{ initialData ? 'Save Changes' : 'Create Item' }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


