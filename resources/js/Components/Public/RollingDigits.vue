<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
  value: { type: String, default: '00:00:00' },
})

// Under prefers-reduced-motion the digits fade instead of rolling.
const reduced = ref(false)
let mql = null
const onMotionChange = () => {
  reduced.value = !!mql?.matches
}

onMounted(() => {
  if (typeof window === 'undefined' || !window.matchMedia) return
  mql = window.matchMedia('(prefers-reduced-motion: reduce)')
  onMotionChange()
  mql.addEventListener?.('change', onMotionChange)
})

onUnmounted(() => {
  mql?.removeEventListener?.('change', onMotionChange)
})

const chars = computed(() => Array.from(String(props.value ?? '')))
const isDigit = (ch) => /\d/.test(ch)
</script>

<template>
  <span class="rolling-number" role="text" :aria-label="value">
    <template v-for="(ch, i) in chars" :key="i">
      <span v-if="isDigit(ch)" class="rolling-digit" :data-digit="ch" aria-hidden="true">
        <span
          v-if="!reduced"
          class="rolling-strip"
          :style="{ transform: `translateY(-${Number(ch)}em)` }"
        >
          <span v-for="d in 10" :key="d - 1">{{ d - 1 }}</span>
        </span>
        <span v-else :key="ch" class="rolling-fade">{{ ch }}</span>
      </span>
      <span v-else class="rolling-sep" aria-hidden="true">{{ ch }}</span>
    </template>
  </span>
</template>

<style scoped>
.rolling-number {
  display: inline-flex;
  align-items: flex-start;
  font-variant-numeric: tabular-nums;
  line-height: 1em;
}

.rolling-digit {
  position: relative;
  display: inline-block;
  width: 0.62em;
  height: 1em;
  overflow: hidden;
  text-align: center;
}

.rolling-strip {
  display: flex;
  flex-direction: column;
  transition: transform 520ms cubic-bezier(0.34, 1.56, 0.64, 1);
  will-change: transform;
}

.rolling-strip > span {
  display: block;
  height: 1em;
  line-height: 1em;
}

.rolling-sep {
  display: inline-block;
  height: 1em;
  line-height: 1em;
  width: 0.3em;
  text-align: center;
}

.rolling-fade {
  display: block;
  height: 1em;
  line-height: 1em;
  animation: rolling-fade-in 220ms ease-out both;
}

@keyframes rolling-fade-in {
  from { opacity: 0; }
  to { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .rolling-strip {
    transition-duration: 0.01ms;
  }
}
</style>
