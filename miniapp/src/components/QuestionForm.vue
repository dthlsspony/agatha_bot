<script setup>
import { ref } from 'vue'

defineProps({
  disabled: { type: Boolean, default: false },
  submitLabel: { type: String, default: 'Открыть карты' },
})

const emit = defineEmits(['submit'])
const question = ref('')

function submit() {
  emit('submit', question.value.trim())
}
</script>

<template>
  <div>
    <textarea
      v-model="question"
      rows="3"
      maxlength="500"
      placeholder="Например: стоит ли мне менять работу?"
      class="mb-3 w-full rounded-xl bg-[#1a1230]/80 p-3 text-[#ece7f7] ring-1 ring-[#7c5cff]/30 outline-none placeholder:text-[#7f74a8] focus:ring-[#d4a24c]/60"
    ></textarea>
    <button class="btn-gold w-full" :disabled="disabled" @click="submit">{{ submitLabel }}</button>
  </div>
</template>
