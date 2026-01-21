<script setup>
import { ref, watch } from "vue";

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => []
  },
  accept: {
    type: String,
    default: "image/*"
  },
  multiple: {
    type: Boolean,
    default: true
  }
});

const emit = defineEmits(["update:modelValue"]);

const previews = ref([]);

// Sync preview if value changes externally
watch(
  () => props.modelValue,
  (files) => {
    previews.value = files.map(file =>
      file instanceof File ? URL.createObjectURL(file) : file
    );
  },
  { immediate: true }
);

const onFileChange = (e) => {
  const files = Array.from(e.target.files);
  const updated = props.multiple ? [...props.modelValue, ...files] : files;
  emit("update:modelValue", updated);
};

const removeImage = (index) => {
  const updated = [...props.modelValue];
  updated.splice(index, 1);
  emit("update:modelValue", updated);
  previews.value.splice(index, 1);
};
</script>

<template>
  <div class="space-y-3">
    <input
      type="file"
      :accept="accept"
      :multiple="multiple"
      @change="onFileChange"
      class="form-control"
    />

    <div class="d-flex flex-wrap gap-2">
      <div
        v-for="(src, index) in previews"
        :key="index"
        class="position-relative border rounded overflow-hidden"
        style="width: 90px; height: 90px;"
      >
        <img :src="src" class="w-100 h-100" style="object-fit: cover;" />
        <button
          @click.prevent="removeImage(index)"
          class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 p-1 rounded-circle"
          style="width:24px; height:24px;"
        >
          <i class="bi bi-x"></i>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
</style>
