<script setup>
defineProps({
  card: { type: Object, required: true }, // { image_url, name_ru, reversed }
  open: { type: Boolean, default: false },
  label: { type: String, default: '' },
  delay: { type: Number, default: 0 },
})

const isEmojiUrl = (url) => !url || url.includes('placeholder.svg')
</script>

<template>
  <div class="flex flex-col items-center gap-1.5">
    <div class="card-flip deal-in w-full" :class="{ 'is-open': open }" :style="{ animationDelay: delay + 'ms' }">
      <div class="card-flip-inner aspect-[3/5]">
        <!-- Рубашка -->
        <div class="card-face card-back-design">
          <div class="text-4xl select-none">🌙</div>
        </div>
        <!-- Лицо -->
        <div class="card-face card-face-back bg-[#241640] shadow-[0_0_18px_rgba(124,92,255,0.35)] ring-1 ring-[#d4a24c]/60">
          <img
            v-if="!isEmojiUrl(card.image_url)"
            :src="card.image_url"
            :alt="card.name_ru"
            class="h-full w-full object-cover"
            :class="card.reversed ? 'rotate-180' : ''"
            loading="lazy"
          />
          <div v-else class="flex h-full w-full items-center justify-center text-5xl">🃏</div>
        </div>
      </div>
    </div>
    <div v-if="label" class="text-[11px] uppercase tracking-widest text-[#d4a24c]/80">{{ label }}</div>
    <div v-if="open" class="text-center text-sm font-bold leading-tight">
      {{ card.name_ru }}
      <span v-if="card.reversed" class="block text-[11px] font-normal text-[#c9a7ff]">перевёрнутая</span>
    </div>
  </div>
</template>
