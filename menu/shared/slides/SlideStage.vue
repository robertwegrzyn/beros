<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue'
import ObiadyDomoweSlide from './ObiadyDomoweSlide.vue'
import PromocjaSlide from './PromocjaSlide.vue'
import PlakatSlide from './PlakatSlide.vue'
import './krakow-board.css'

const props = defineProps({
  slide: {
    type: Object,
    required: true,
  },
  weather: {
    type: Object,
    default: null,
  },
  fullViewport: {
    type: Boolean,
    default: false,
  },
})

const containerRef = ref(null)
const scale = ref(0.5)
let observer = null

function recalculateScale() {
  let width = 0
  let height = 0

  if (props.fullViewport) {
    width = window.innerWidth
    height = window.innerHeight
  } else {
    const el = containerRef.value
    if (!el) return
    const rect = el.getBoundingClientRect()
    width = rect.width
    height = rect.height
  }

  if (width <= 0 || height <= 0) return
  scale.value = Math.min(width / 3840, height / 2160)
}

onMounted(async () => {
  recalculateScale()
  await nextTick()
  recalculateScale()
  requestAnimationFrame(recalculateScale)

  if (!props.fullViewport && typeof ResizeObserver !== 'undefined' && containerRef.value) {
    observer = new ResizeObserver(recalculateScale)
    observer.observe(containerRef.value)
  }
  window.addEventListener('resize', recalculateScale)
  document.addEventListener('fullscreenchange', recalculateScale)
})

onUnmounted(() => {
  if (observer) observer.disconnect()
  window.removeEventListener('resize', recalculateScale)
  document.removeEventListener('fullscreenchange', recalculateScale)
})
</script>

<template>
  <div ref="containerRef" class="krakow-viewport">
    <div
      class="krakow-stage-scaler"
      :style="{ transform: `translate(-50%, -50%) scale(${scale})` }"
    >
      <ObiadyDomoweSlide
        v-if="slide.type === 'obiady_domowe'"
        :content="slide.content || {}"
        :weather="weather"
      />
      <PromocjaSlide
        v-else-if="slide.type === 'promocja'"
        :content="slide.content || {}"
        :weather="weather"
      />
      <PlakatSlide
        v-else-if="slide.type === 'plakat'"
        :content="slide.content || {}"
      />
    </div>
  </div>
</template>
