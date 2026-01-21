<script setup>
import { ref } from 'vue'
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
import Textarea from "@/components/ui/textarea.vue"
import { toast } from "sonner"

const props = defineProps({
  onGenerate: {
    type: Function,
    required: true
  }
})

const keyName = ref("")
const permissions = ref("read_only")
const description = ref("")

const handleSubmit = (e) => {
  e.preventDefault()
  if (!keyName.value.trim()) {
    toast.error("Please enter a name for the API key.")
    return
  }

  const generatedKey = `sk_live_${Math.random().toString(36).substring(2, 15)}${Math.random().toString(36).substring(2, 15)}`
  
  props.onGenerate({
    name: keyName.value,
    key: generatedKey,
    permissions: permissions.value,
  })

  toast.success("New API key generated!")
  keyName.value = ""
  permissions.value = "read_only"
  description.value = ""
}
</script>

<template>
  <Card class="shadow-lg">
    <CardHeader>
      <CardTitle class="text-gray-900 dark:text-gray-50">Generate New API Key</CardTitle>
      <CardDescription>Create a new API key for external integrations.</CardDescription>
    </CardHeader>
    <CardContent>
      <form @submit.prevent="handleSubmit" class="grid gap-4">
        <div class="grid gap-2">
          <Label for="key-name" class="text-gray-700 dark:text-gray-300">Key Name</Label>
          <Input
            id="key-name"
            v-model="keyName"
            placeholder="e.g., My CRM Integration"
          />
        </div>
        <div class="grid gap-2">
          <Label for="permissions" class="text-gray-700 dark:text-gray-300">Permissions</Label>
          <Select :model-value="permissions" @update:model-value="permissions = $event">
            <SelectTrigger id="permissions">
              <SelectValue placeholder="Select permissions" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="read_only">Read Only</SelectItem>
              <SelectItem value="read_write">Read & Write</SelectItem>
              <SelectItem value="full_access">Full Access</SelectItem>
            </SelectContent>
          </Select>
        </div>
        <div class="grid gap-2">
          <Label for="description" class="text-gray-700 dark:text-gray-300">Description (Optional)</Label>
          <Textarea
            id="description"
            v-model="description"
            :rows="3"
            placeholder="Briefly describe the purpose of this API key."
          />
        </div>
        <Button type="submit" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md w-fit">
          Generate API Key
        </Button>
      </form>
    </CardContent>
  </Card>
</template>


