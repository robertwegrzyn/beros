<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import ObiadyDomoweSlide from './ObiadyDomoweSlide.vue'
import PromocjaSlide from './PromocjaSlide.vue'
import PlakatSlide from './PlakatSlide.vue'
import './krakow-board.css'

defineProps({
  slide: {
    type: Object,
    required: true,
  },
})

const containerRef = ref(null)
const scale = ref(0.25)
let observer = null

function recalculateScale() {
  const el = containerRef.value
  if (!el) return
  const rect = el.getBoundingClientRect()
  if (rect.width <= 0 || rect.height <= 0) return
  scale.value = Math.min(rect.width / 3840, rect.height / 2160)
}

onMounted(() => {
  recalculateScale()
  if (typeof ResizeObserver !== 'undefined' && containerRef.value) {
    observer = new ResizeObserver(recalculateScale)
    observer.observe(containerRef.value)
  }
  window.addEventListener('resize', recalculateScale)
})

onUnmounted(() => {
  if (observer) observer.disconnect()
  window.removeEventListener('resize', recalculateScale)
})
</script>

<template>
  <div ref="containerRef" class="krakow-viewport">
    <div :style="{ transform: `scale(${scale})`, transformOrigin: 'center center' }">
      <ObiadyDomoweSlide
        v-if="slide.type === 'obiady_domowe'"
        :content="slide.content || {}"
      />
      <PromocjaSlide
        v-else-if="slide.type === 'promocja'"
        :content="slide.content || {}"
      />
      <PlakatSlide
        v-else-if="slide.type === 'plakat'"
        :content="slide.content || {}"
      />
    </div>
  </div>
</template>
