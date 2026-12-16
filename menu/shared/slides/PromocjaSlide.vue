<script setup>
import { computed } from 'vue'
import KrakowHeader from './KrakowHeader.vue'

const props = defineProps({
  content: {
    type: Object,
    required: true,
  },
  weather: {
    type: Object,
    default: null,
  },
})

const hasImage = computed(() => Boolean(props.content?.imageUrl && props.content.imageUrl.trim() !== ''))
</script>

<template>
  <div class="krakow-stage-4k">
    <div class="sukiennice-arches-layer" aria-hidden="true"></div>

    <main class="signboard-frame">
      <div class="corner-ornament corner-tl"></div>
      <div class="corner-ornament corner-tr"></div>
      <div class="corner-ornament corner-bl"></div>
      <div class="corner-ornament corner-br"></div>

      <KrakowHeader
        :kicker="content.kicker || 'Oferta Specjalna'"
        :main-title="content.badge || 'PROMOCJA'"
        :medallion-label="content.medallionLabel || 'Kram Krakowski'"
        :medallion-sub="content.medallionSub || 'Poleca Szef Kuchni'"
        :weather="weather"
      />

      <section class="promo-body" :class="{ 'no-image': !hasImage }">
        <div class="stall-recess">
          <div class="sandstone-card brass-rivets promo-main-card">
            <div v-if="content.badge" class="promo-badge">
              {{ content.badge }}
            </div>
            <h2 class="promo-title">{{ content.title || 'Oferta specjalna' }}</h2>
            <p v-if="content.subtitle" class="promo-subtitle">{{ content.subtitle }}</p>
            <p v-if="content.details" class="promo-details">{{ content.details }}</p>
          </div>
        </div>

        <div class="promo-side">
          <div v-if="hasImage" class="stall-recess" style="flex: 1; min-height: 0;">
            <div class="promo-image-frame" style="flex: 1;">
              <img :src="content.imageUrl" :alt="content.title || 'Promocja'" />
            </div>
          </div>

          <div class="stall-recess" :style="{ flex: hasImage ? '0 0 auto' : '1' }">
            <div class="price-card brass-rivets promo-price-card">
              <div v-if="content.oldPrice" class="promo-old-price">
                {{ content.oldPrice }} {{ content.currency || 'zł' }}
              </div>
              <div v-if="content.price" class="promo-new-price-row">
                <span class="promo-new-price">{{ content.price }}</span>
                <span class="promo-currency">{{ content.currency || 'zł' }}</span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>
