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

const danieDnia = computed(() => props.content?.danieDnia || { name: '', subtitle: '', price: '', soldOut: false })
const dishes = computed(() => Array.isArray(props.content?.dishes) ? props.content.dishes : [])
const zupa = computed(() => props.content?.zupa || { name: '', subtitle: '', price: '', soldOut: false })
const zupaWege = computed(() => props.content?.zupaWege || { name: '', subtitle: '', price: '', soldOut: false })

const dishesDensityClass = computed(() => {
  if (dishes.value.length >= 6) return 'dishes-dense-6'
  if (dishes.value.length === 5) return 'dishes-dense-5'
  return ''
})

function isLongPrice(price) {
  return String(price ?? '').trim().length >= 4
}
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
        :kicker="content.kicker"
        :main-title="content.mainTitle"
        :medallion-label="content.medallionLabel"
        :medallion-sub="content.medallionSub"
        :weather="weather"
      />

      <!-- 2. PAS "DANIE DNIA" -->
      <section class="danie-dnia-row" :class="{ 'is-sold-out': danieDnia.soldOut }">
        <div class="stall-recess">
          <div class="sandstone-card brass-rivets danie-dnia-card">
            <div class="danie-dnia-plaque">
              <span>DANIE DNIA</span>
            </div>
            <div class="dish-text-col">
              <div class="danie-dnia-title">{{ danieDnia.name }}</div>
              <div v-if="danieDnia.subtitle" class="danie-dnia-sub">
                {{ danieDnia.subtitle }}
              </div>
            </div>
            <span v-if="danieDnia.soldOut" class="sold-out-stamp">WYPRZEDANE</span>
          </div>
        </div>

        <div class="stall-recess">
          <div class="price-card brass-rivets">
            <template v-if="danieDnia.soldOut">
              <span class="sold-out-price-label">BRAK</span>
            </template>
            <template v-else>
              <span class="price-danie-dnia" :class="{ 'is-long-price': isLongPrice(danieDnia.price) }">{{ danieDnia.price }}</span>
              <span class="currency-danie-dnia">zł</span>
            </template>
          </div>
        </div>
      </section>

      <!-- 3. LISTA DAŃ GŁÓWNYCH -->
      <section class="dishes-list" :class="dishesDensityClass">
        <div
          v-for="(dish, index) in dishes"
          :key="dish.id ?? index"
          class="dish-row"
          :class="{ 'is-sold-out': dish.soldOut }"
        >
          <div class="stall-recess">
            <div class="sandstone-card brass-rivets dish-card">
              <span class="dish-number">{{ index + 1 }}.</span>

              <span v-if="dish.isWege" class="wege-badge">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M17 8C8 10 5.9 16.17 3.82 21.34l1.89.66.95-2.3c.48.17.98.3 1.34.3C19 20 22 3 22 3c-1 2-8 2.25-13 3.25S2 11.5 2 13.5s1.75 3.75 1.75 3.75C7 8 17 8 17 8Z" />
                </svg>
                <span>Wege</span>
              </span>

              <div class="dish-text-col">
                <div class="dish-title">{{ dish.name }}</div>
                <div v-if="dish.subtitle" class="dish-sub">{{ dish.subtitle }}</div>
              </div>

              <span v-if="dish.soldOut" class="sold-out-stamp">WYPRZEDANE</span>
            </div>
          </div>

          <div class="stall-recess">
            <div class="price-card brass-rivets">
              <template v-if="dish.soldOut">
                <span class="sold-out-price-label">BRAK</span>
              </template>
              <template v-else>
                <span class="price-dish" :class="{ 'is-long-price': isLongPrice(dish.price) }">{{ dish.price }}</span>
                <span class="currency-dish">zł</span>
              </template>
            </div>
          </div>
        </div>
      </section>

      <!-- 4. DOLNA SEKCJA — 2 ZUPY OBOK SIEBIE -->
      <section class="soups-section">
        <div class="soup-col">
          <div class="soup-banner">
            <div class="soup-banner-left">
              <h2>ZUPA</h2>
            </div>
            <span class="soup-banner-accent"></span>
          </div>

          <div class="soup-row" :class="{ 'is-sold-out': zupa.soldOut }">
            <div class="stall-recess">
              <div class="sandstone-card brass-rivets soup-card">
                <div class="soup-title">{{ zupa.name }}</div>
                <div v-if="zupa.subtitle" class="soup-sub">{{ zupa.subtitle }}</div>
              </div>
            </div>

            <div class="stall-recess">
              <div class="price-card brass-rivets">
                <template v-if="zupa.soldOut">
                  <span class="sold-out-price-label">BRAK</span>
                </template>
                <template v-else>
                  <span class="price-soup" :class="{ 'is-long-price': isLongPrice(zupa.price) }">{{ zupa.price }}</span>
                  <span class="currency-soup">zł</span>
                </template>
              </div>
            </div>
          </div>
        </div>

        <div class="soup-col">
          <div class="soup-banner">
            <div class="soup-banner-left">
              <h2>ZUPA WEGE</h2>
              <span class="soup-wege-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                  <path d="M17 8C8 10 5.9 16.17 3.82 21.34l1.89.66.95-2.3c.48.17.98.3 1.34.3C19 20 22 3 22 3c-1 2-8 2.25-13 3.25S2 11.5 2 13.5s1.75 3.75 1.75 3.75C7 8 17 8 17 8Z" />
                </svg>
              </span>
            </div>
            <span class="soup-banner-accent wege"></span>
          </div>

          <div class="soup-row" :class="{ 'is-sold-out': zupaWege.soldOut }">
            <div class="stall-recess">
              <div class="sandstone-card brass-rivets soup-card">
                <div class="soup-title">{{ zupaWege.name }}</div>
                <div v-if="zupaWege.subtitle" class="soup-sub">{{ zupaWege.subtitle }}</div>
              </div>
            </div>

            <div class="stall-recess">
              <div class="price-card brass-rivets">
                <template v-if="zupaWege.soldOut">
                  <span class="sold-out-price-label">BRAK</span>
                </template>
                <template v-else>
                  <span class="price-soup" :class="{ 'is-long-price': isLongPrice(zupaWege.price) }">{{ zupaWege.price }}</span>
                  <span class="currency-soup">zł</span>
                </template>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>
