<script setup>
import { computed } from 'vue'

const props = defineProps({
  content: {
    type: Object,
    required: true,
  },
})

const fitMode = computed(() => (props.content?.fit === 'cover' ? 'cover' : 'contain'))
const bgColor = computed(() => props.content?.bgColor || '#120905')
</script>

<template>
  <div class="krakow-poster-4k" :style="{ backgroundColor: bgColor }">
    <img
      v-if="content?.imageUrl"
      :src="content.imageUrl"
      :alt="content.caption || 'Plakat promocyjny'"
      :style="{ objectFit: fitMode }"
    />
    <div
      v-else
      style="color: #e8c67f; font-family: 'Cinzel', Georgia, serif; font-size: 72px; text-align: center; padding: 80px;"
    >
      Wgraj grafikę plakatu (JPG / PNG / WebP)
    </div>

    <div v-if="content?.caption" class="krakow-poster-caption">
      {{ content.caption }}
    </div>
  </div>
</template>
