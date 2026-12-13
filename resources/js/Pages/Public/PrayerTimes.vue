<script setup>
import { Head } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import {
  Bell,
  CalendarDays,
  Clock,
  ExternalLink,
  FileText,
  House,
  MapPin,
  Sun,
  User,
  Video,
  X,
} from 'lucide-vue-next'
import RollingDigits from '@/Components/Public/RollingDigits.vue'

const props = defineProps({
  error: { type: String, default: null },
  mosque: { type: Object, default: null },
  prayerTimes: { type: Object, default: null },
  todayPrayerTimes: { type: Object, default: null },
  media: { type: Array, default: () => [] },
  financeSummary: { type: [Object, Array], default: () => ({}) },
  upcomingEvents: { type: Array, default: () => [] },
})

/* ------------------------------------------------------------------ *
 * Constants
 * ------------------------------------------------------------------ */
const TZ = 'Asia/Jakarta'
const ACTIVE_WINDOW_SEC = 15 * 60 // "sedang berlangsung" lasts 15 minutes after adzan
const SOON_WINDOW_SEC = 15 * 60 // "sebentar lagi" starts 15 minutes before adzan
const PRAYERS = [
  { key: 'imsak', name: 'Imsak' },
  { key: 'subuh', name: 'Subuh' },
  { key: 'terbit', name: 'Terbit' },
  { key: 'dhuha', name: 'Dhuha' },
  { key: 'dzuhur', name: 'Dzuhur' },
  { key: 'ashar', name: 'Ashar' },
  { key: 'maghrib', name: 'Maghrib' },
  { key: 'isya', name: 'Isya' },
]
// Placeholder times shown only when no today-schedule is available (same as the old Blade page).
const FALLBACK_TIMES = {
  imsak: '04:00',
  subuh: '04:10',
  terbit: '05:29',
  dhuha: '05:58',
  dzuhur: '11:50',
  ashar: '15:16',
  maghrib: '18:04',
  isya: '19:20',
}

/* ------------------------------------------------------------------ *
 * Helpers
 * ------------------------------------------------------------------ */
function parseClock(value) {
  const match = /^(\d{1,2}):(\d{2})/.exec(String(value ?? ''))
  if (!match) return null
  return Number(match[1]) * 3600 + Number(match[2]) * 60
}

function formatHms(totalSec) {
  const s = Math.max(0, Math.floor(totalSec))
  const pad = (n) => String(n).padStart(2, '0')
  return `${pad(Math.floor(s / 3600))}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`
}

function jakartaParts(ms) {
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: TZ,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(new Date(ms))
  const get = (type) => parts.find((p) => p.type === type)?.value ?? '00'
  return {
    date: `${get('year')}-${get('month')}-${get('day')}`,
    sec: Number(get('hour')) * 3600 + Number(get('minute')) * 60 + Number(get('second')),
  }
}

// Laravel serialises timestamps with microseconds ("...00.000000Z"); normalise for JS parsing.
function parseDate(value) {
  if (!value) return null
  const normalised = String(value).replace(' ', 'T').replace(/(\.\d{3})\d+/, '$1')
  const d = new Date(normalised)
  return Number.isNaN(d.getTime()) ? null : d
}

const idDateLong = new Intl.DateTimeFormat('id-ID', {
  timeZone: TZ,
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
})
const idRowDate = new Intl.DateTimeFormat('id-ID', {
  timeZone: 'UTC',
  weekday: 'long',
  day: '2-digit',
  month: 'short',
})
const idEventDay = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, day: '2-digit' })
const idEventMonth = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, month: 'short' })
const idEventTime = new Intl.DateTimeFormat('id-ID', {
  timeZone: TZ,
  hour: '2-digit',
  minute: '2-digit',
  hourCycle: 'h23',
})
const idNumber = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 })

function formatRowDate(isoDate) {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(isoDate)
  if (!m) return isoDate
  return idRowDate.format(new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]))))
}

const prefersReducedMotion = ref(false)
let motionQuery = null
const onMotionChange = () => {
  prefersReducedMotion.value = !!motionQuery?.matches
}

/* ------------------------------------------------------------------ *
 * Clock + prayer status (client-side, Asia/Jakarta)
 * ------------------------------------------------------------------ */
const nowMs = ref(Date.now())
let clockTimer = null

const jakarta = computed(() => jakartaParts(nowMs.value))
const todayKey = computed(() => jakarta.value.date)
const nowSec = computed(() => jakarta.value.sec)
const todayLabel = computed(() => idDateLong.format(new Date(nowMs.value)))

const mosqueName = computed(() => props.mosque?.name || 'Masjid Utama')
const usingFallback = computed(() => !props.todayPrayerTimes)
const source = computed(() => props.todayPrayerTimes ?? FALLBACK_TIMES)

const cards = computed(() =>
  PRAYERS.map((p, index) => {
    const raw = source.value[p.key]
    const sec = parseClock(raw)
    return {
      ...p,
      index,
      sec,
      time: sec === null ? '--:--' : String(raw),
    }
  })
)

const status = computed(() => {
  const now = nowSec.value
  const list = cards.value.filter((c) => c.sec !== null).sort((a, b) => a.sec - b.sec)
  if (!list.length) {
    return { mode: 'normal', active: null, next: null, diff: 0 }
  }
  const active = list.find((c) => now >= c.sec && now < c.sec + ACTIVE_WINDOW_SEC) || null
  const next = list.find((c) => c.sec > now) || list[0]
  const diff = next.sec > now ? next.sec - now : next.sec + 86400 - now
  let mode = 'normal'
  if (active) mode = 'berlangsung'
  else if (diff <= SOON_WINDOW_SEC) mode = 'sebentar'
  return { mode, active, next, diff }
})

const countdown = computed(() => formatHms(status.value.diff))
const highlightKey = computed(() =>
  status.value.mode === 'berlangsung' ? status.value.active?.key : status.value.next?.key
)

const badge = computed(() => {
  const s = status.value
  if (s.mode === 'berlangsung') {
    return {
      cls: 'bg-emerald-100 text-emerald-800 ring-emerald-300 pt-pulse',
      icon: Bell,
      label: `Sedang Berlangsung: ${s.active.name}`,
    }
  }
  if (s.mode === 'sebentar') {
    return {
      cls: 'bg-amber-100 text-amber-800 ring-amber-300 pt-pulse',
      icon: Clock,
      label: `Sebentar Lagi: ${s.next.name}`,
    }
  }
  return {
    cls: 'bg-indigo-100 text-indigo-800 ring-indigo-200',
    icon: Sun,
    label: s.next ? `Akan Datang: ${s.next.name}` : 'Jadwal belum tersedia',
  }
})

const statusText = computed(() => {
  const s = status.value
  if (!s.next) return 'Jadwal sholat hari ini belum tersedia.'
  if (s.mode === 'berlangsung') {
    return `Waktu sholat ${s.active.name} sedang berlangsung. Menuju ${s.next.name} dalam ${countdown.value}.`
  }
  if (s.mode === 'sebentar') {
    return `Menjelang waktu ${s.next.name} (${s.next.time}) dalam ${countdown.value}.`
  }
  return `Sholat berikutnya ${s.next.name} pukul ${s.next.time} WIB (sisa ${countdown.value}).`
})

/* ------------------------------------------------------------------ *
 * Layout animation: one highlight marker glides to active/next card
 * ------------------------------------------------------------------ */
const gridRef = ref(null)
const cardEls = {}
const markerStyle = reactive({ transform: 'translate(0px, 0px)', width: '0px', height: '0px', opacity: 0 })

function updateMarker() {
  const el = cardEls[highlightKey.value]
  if (!el) {
    markerStyle.opacity = 0
    return
  }
  markerStyle.transform = `translate(${el.offsetLeft}px, ${el.offsetTop}px)`
  markerStyle.width = `${el.offsetWidth}px`
  markerStyle.height = `${el.offsetHeight}px`
  markerStyle.opacity = 1
}

watch(highlightKey, () => nextTick(updateMarker))
watch(
  () => cards.value.length,
  () => nextTick(updateMarker)
)

/* ------------------------------------------------------------------ *
 * Detail dialog (shared-element style: animates from the tapped card)
 * ------------------------------------------------------------------ */
const isOpen = ref(false)
const isClosing = ref(false)
const selected = ref(null)
const dialogRef = ref(null)
const backdropRef = ref(null)
const closeBtnRef = ref(null)
let triggerEl = null
let previousBodyOverflow = ''

const selectedDetail = computed(() => {
  const card = selected.value
  if (!card) return ''
  const s = status.value
  if (card.sec === null) return 'Jadwal untuk waktu ini belum tersedia.'
  if (s.active?.key === card.key) return 'Sedang berlangsung.'
  if (s.next?.key === card.key) return `Berikutnya, dalam ${countdown.value}.`
  return card.sec < nowSec.value ? 'Sudah lewat untuk hari ini.' : 'Akan datang hari ini.'
})

function rectOf(el) {
  const r = el.getBoundingClientRect()
  return { cx: r.left + r.width / 2, cy: r.top + r.height / 2, w: r.width, h: r.height }
}

function animateIn() {
  const panel = dialogRef.value
  const backdrop = backdropRef.value
  if (!panel || !backdrop) return
  backdrop.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 220, easing: 'ease-out' })
  if (prefersReducedMotion.value || !triggerEl || !triggerEl.isConnected) {
    panel.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: 'linear' })
    return
  }
  const from = rectOf(triggerEl)
  const to = rectOf(panel)
  const dx = from.cx - to.cx
  const dy = from.cy - to.cy
  const sx = Math.max(from.w / to.w, 0.2)
  const sy = Math.max(from.h / to.h, 0.2)
  panel.animate(
    [
      { transform: `translate(${dx}px, ${dy}px) scale(${sx}, ${sy})`, opacity: 0.4, offset: 0 },
      { transform: 'translate(0px, 0px) scale(1, 1)', opacity: 1, offset: 1 },
    ],
    { duration: 420, easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)' }
  )
}

function animateOut() {
  const panel = dialogRef.value
  const backdrop = backdropRef.value
  const anims = []
  if (backdrop) {
    anims.push(backdrop.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 150, easing: 'ease-in', fill: 'forwards' }))
  }
  if (panel) {
    if (prefersReducedMotion.value || !triggerEl || !triggerEl.isConnected) {
      anims.push(panel.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, easing: 'linear', fill: 'forwards' }))
    } else {
      const from = rectOf(triggerEl)
      const to = rectOf(panel)
      const dx = from.cx - to.cx
      const dy = from.cy - to.cy
      const sx = Math.max(from.w / to.w, 0.2)
      const sy = Math.max(from.h / to.h, 0.2)
      anims.push(
        panel.animate(
          [
            { transform: 'translate(0px, 0px) scale(1, 1)', opacity: 1 },
            { transform: `translate(${dx}px, ${dy}px) scale(${sx}, ${sy})`, opacity: 0 },
          ],
          { duration: 200, easing: 'cubic-bezier(0.4, 0, 1, 1)', fill: 'forwards' }
        )
      )
    }
  }
  return Promise.all(anims.map((a) => a.finished.catch(() => {})))
}

async function openDetail(card, event) {
  if (isOpen.value || isClosing.value) return
  triggerEl = event?.currentTarget ?? null
  selected.value = card
  isOpen.value = true
  previousBodyOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden'
  await nextTick()
  animateIn()
  closeBtnRef.value?.focus({ preventScroll: true })
}

async function closeDetail() {
  if (!isOpen.value || isClosing.value) return
  isClosing.value = true
  await animateOut()
  isOpen.value = false
  isClosing.value = false
  selected.value = null
  document.body.style.overflow = previousBodyOverflow
  // Wait for Vue to drop `inert` from <main>; focus cannot land on an inert element.
  await nextTick()
  if (triggerEl?.isConnected) triggerEl.focus({ preventScroll: true })
  triggerEl = null
}

function focusableInDialog() {
  const root = dialogRef.value
  if (!root) return []
  return Array.from(
    root.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), [tabindex]:not([tabindex="-1"])')
  )
}

function onGlobalKeydown(e) {
  if (!isOpen.value) return
  if (e.key === 'Escape') {
    e.preventDefault()
    closeDetail()
    return
  }
  if (e.key === 'Tab') {
    const items = focusableInDialog()
    if (!items.length) return
    const first = items[0]
    const last = items[items.length - 1]
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault()
      last.focus()
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault()
      first.focus()
    }
  }
}

function onBackdropClick(e) {
  if (e.target === backdropRef.value) closeDetail()
}

/* ------------------------------------------------------------------ *
 * Derived page data (all null/empty safe)
 * ------------------------------------------------------------------ */
const monthRows = computed(() => {
  const jadwal = props.prayerTimes?.jadwal
  if (!jadwal || typeof jadwal !== 'object') return []
  return Object.entries(jadwal).map(([date, t]) => ({
    date,
    label: formatRowDate(date),
    times: t ?? {},
    isToday: date === todayKey.value,
  }))
})

const mediaItems = computed(() =>
  (props.media ?? []).map((item) => {
    const url = String(item.url ?? '')
    const isYoutube = item.type === 'youtube' && url.includes('youtube.com')
    let kind = 'other'
    if (isYoutube) kind = 'youtube'
    else if (item.type === 'image') kind = 'image'
    return {
      ...item,
      kind,
      embed: isYoutube ? url.replaceAll('watch?v=', 'embed/') : null,
    }
  })
)

const finance = computed(() => {
  const f = props.financeSummary ?? {}
  const income = f.income ?? {}
  const expense = f.expense ?? {}
  const incomeTotal = Number(income.total ?? 0)
  const expenseTotal = Number(expense.total ?? 0)
  return {
    income: { total: incomeTotal, count: Number(income.count ?? 0) },
    expense: { total: expenseTotal, count: Number(expense.count ?? 0) },
    balance: incomeTotal - expenseTotal,
  }
})

const eventItems = computed(() =>
  (props.upcomingEvents ?? []).map((event) => {
    const d = parseDate(event.start_at)
    return {
      ...event,
      day: d ? idEventDay.format(d) : '--',
      month: d ? idEventMonth.format(d) : '',
      time: d ? idEventTime.format(d) : '',
    }
  })
)

/* ------------------------------------------------------------------ *
 * Lifecycle
 * ------------------------------------------------------------------ */
function onResize() {
  updateMarker()
}

onMounted(() => {
  if (typeof window !== 'undefined' && window.matchMedia) {
    motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
    onMotionChange()
    motionQuery.addEventListener?.('change', onMotionChange)
  }
  clockTimer = setInterval(() => {
    nowMs.value = Date.now()
  }, 1000)
  window.addEventListener('keydown', onGlobalKeydown)
  window.addEventListener('resize', onResize)
  updateMarker()
})

onBeforeUnmount(() => {
  clearInterval(clockTimer)
  window.removeEventListener('keydown', onGlobalKeydown)
  window.removeEventListener('resize', onResize)
  motionQuery?.removeEventListener?.('change', onMotionChange)
  document.body.style.overflow = previousBodyOverflow
})
</script>

<template>
  <Head :title="`Jadwal Sholat - ${mosqueName}`" />

  <div class="min-h-screen bg-gray-50 text-gray-900">
    <header class="bg-white shadow-sm">
      <div class="max-w-7xl mx-auto px-4 py-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <h1 class="text-2xl font-bold text-indigo-800">Jadwal Sholat Hari Ini</h1>
            <p class="mt-1 text-sm text-gray-600">{{ mosqueName }} • {{ todayLabel }}</p>
          </div>
          <a
            :href="route('dashboard')"
            class="pt-press inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700"
          >
            <House class="w-4 h-4" aria-hidden="true" />
            Dashboard Admin
          </a>
        </div>
      </div>
    </header>

    <main class="pb-12" :inert="isOpen">
      <div v-if="error" class="max-w-7xl mx-auto px-4 pt-6">
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4" role="alert">
          {{ error }}
        </div>
      </div>

      <!-- Status panel: mode morphs, countdown rolls -->
      <section class="max-w-7xl mx-auto px-4 py-8" aria-labelledby="status-heading">
        <h2 id="status-heading" class="sr-only">Status sholat saat ini</h2>
        <div class="bg-white rounded-xl shadow-md p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div class="min-w-0">
            <span
              class="pt-morph inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-sm font-semibold ring-1"
              :class="badge.cls"
              data-testid="prayer-mode"
              :data-mode="status.mode"
            >
              <Transition name="pt-swap" mode="out-in">
                <span :key="badge.label" class="inline-flex items-center gap-1.5">
                  <component :is="badge.icon" class="w-4 h-4" aria-hidden="true" />
                  {{ badge.label }}
                </span>
              </Transition>
            </span>
            <p class="mt-2 text-sm text-gray-600" data-testid="prayer-status-text">{{ statusText }}</p>
          </div>

          <div class="bg-indigo-50 px-4 py-3 rounded-xl border border-indigo-100 flex items-center gap-3 shrink-0">
            <Clock class="w-5 h-5 text-indigo-600" aria-hidden="true" />
            <div>
              <p class="text-xs text-indigo-500 font-medium uppercase">
                Menuju {{ status.next?.name ?? 'Sholat Berikutnya' }}
              </p>
              <p class="text-xl font-bold text-indigo-800 font-mono" data-testid="countdown">
                <RollingDigits :value="countdown" />
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Today's prayer cards -->
      <section class="max-w-7xl mx-auto px-4 pb-8" aria-labelledby="today-heading">
        <div class="bg-white rounded-xl shadow-md p-6 sm:px-6 sm:py-8">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
            <h2 id="today-heading" class="text-xl font-semibold text-indigo-800">Jadwal Sholat Hari Ini</h2>
            <p class="text-sm text-gray-500">Ketuk kartu untuk detail</p>
          </div>

          <p
            v-if="usingFallback"
            class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
            data-testid="fallback-notice"
          >
            Jadwal hari ini belum tersedia dari sumber data. Waktu yang ditampilkan adalah jadwal cadangan.
          </p>

          <div ref="gridRef" class="relative grid gap-4 md:grid-cols-2 lg:grid-cols-4" data-testid="prayer-grid">
            <div
              class="pt-marker pointer-events-none absolute left-0 top-0 rounded-xl border-2 border-indigo-500"
              :style="markerStyle"
              aria-hidden="true"
            />
            <button
              v-for="card in cards"
              :key="card.key"
              type="button"
              :ref="(el) => (cardEls[card.key] = el)"
              class="pt-card pt-card-enter relative z-10 text-left bg-indigo-50 rounded-xl p-4 flex items-center justify-between gap-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
              :class="status.mode === 'berlangsung' && status.active?.key === card.key ? 'pt-card-active' : ''"
              :style="{ '--i': card.index }"
              :data-prayer-name="card.name"
              :data-prayer-time="card.time"
              :data-prayer-key="card.key"
              :aria-label="`Detail waktu sholat ${card.name}, ${card.time} WIB`"
              aria-haspopup="dialog"
              @click="openDetail(card, $event)"
            >
              <span class="flex items-center gap-3 min-w-0">
                <span
                  class="w-10 h-10 shrink-0 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold"
                  aria-hidden="true"
                >
                  {{ card.name.charAt(0) }}
                </span>
                <span class="min-w-0">
                  <span class="font-medium text-indigo-900 block">{{ card.name }}</span>
                  <span class="text-xs text-gray-500">Waktu Adzan</span>
                </span>
              </span>
              <span class="pt-time text-2xl font-bold text-indigo-600 tabular-nums">{{ card.time }}</span>
            </button>
          </div>
        </div>
      </section>

      <!-- Monthly schedule -->
      <section class="max-w-7xl mx-auto px-4 py-8" aria-labelledby="monthly-heading">
        <div class="bg-white rounded-xl shadow-md p-6 sm:px-6 sm:py-8">
          <h2 id="monthly-heading" class="text-xl font-semibold text-indigo-800 mb-6">Jadwal Sholat Bulan Ini</h2>

          <div v-if="monthRows.length" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200" data-testid="monthly-table">
              <caption class="sr-only">Jadwal sholat satu bulan</caption>
              <thead class="bg-indigo-50">
                <tr>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Tanggal</th>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Imsak</th>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Subuh</th>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Dzuhur</th>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Ashar</th>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Maghrib</th>
                  <th scope="col" class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-indigo-600 uppercase tracking-wider">Isya</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200">
                <tr
                  v-for="(row, index) in monthRows"
                  :key="row.date"
                  class="pt-row-enter hover:bg-indigo-50"
                  :class="row.isToday ? 'bg-indigo-50 font-semibold' : ''"
                  :style="{ '--row-i': Math.min(index, 12) }"
                  :data-today="row.isToday ? 'true' : null"
                >
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ row.label }}</td>
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 tabular-nums">{{ row.times.imsak ?? '-' }}</td>
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 tabular-nums">{{ row.times.subuh ?? '-' }}</td>
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 tabular-nums">{{ row.times.dzuhur ?? '-' }}</td>
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 tabular-nums">{{ row.times.ashar ?? '-' }}</td>
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 tabular-nums">{{ row.times.maghrib ?? '-' }}</td>
                  <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 tabular-nums">{{ row.times.isya ?? '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="py-8 text-center text-gray-500">Tidak ada data jadwal sholat untuk bulan ini.</div>
        </div>
      </section>

      <!-- Media & study -->
      <section class="max-w-7xl mx-auto px-4 py-8" aria-labelledby="media-heading">
        <div class="bg-white rounded-xl shadow-md p-6 sm:px-6 sm:py-8">
          <h2 id="media-heading" class="text-xl font-semibold text-indigo-800 mb-6">Media dan Pengajian</h2>

          <div v-if="mediaItems.length" class="space-y-6">
            <article v-for="item in mediaItems" :key="item.id ?? item.url" class="border rounded-lg overflow-hidden shadow-sm">
              <div v-if="item.kind === 'youtube'" class="relative w-full pb-[56.25%]">
                <iframe
                  class="absolute inset-0 w-full h-full"
                  :src="item.embed"
                  :title="item.title"
                  frameborder="0"
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                  allowfullscreen
                />
              </div>
              <img v-else-if="item.kind === 'image'" :src="item.url" :alt="item.title" class="w-full h-48 object-cover" />
              <div v-else class="bg-gray-50 p-4">
                <div class="flex items-center gap-3">
                  <FileText class="w-5 h-5 text-indigo-400" aria-hidden="true" />
                  <div>
                    <h3 class="font-medium text-indigo-800">{{ item.title }}</h3>
                    <p class="text-sm text-gray-500">{{ item.type }}</p>
                  </div>
                </div>
              </div>

              <div class="p-4">
                <h3 class="font-medium text-indigo-800 mb-2">{{ item.title }}</h3>
                <p v-if="item.description" class="text-sm text-gray-600 mb-3">{{ item.description }}</p>
                <a
                  :href="item.url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-100 text-indigo-800 text-xs font-medium rounded-full hover:bg-indigo-200"
                >
                  <ExternalLink class="w-3 h-3" aria-hidden="true" />
                  Buka
                </a>
              </div>
            </article>
          </div>
          <div v-else class="py-8 text-center text-gray-500">
            <Video class="w-8 h-8 mx-auto mb-4 text-indigo-200" aria-hidden="true" />
            <p>Belum ada media yang ditambahkan.</p>
          </div>
        </div>
      </section>

      <!-- Finance -->
      <section class="max-w-7xl mx-auto px-4 py-8" aria-labelledby="finance-heading">
        <div class="bg-white rounded-xl shadow-md p-6 sm:px-6 sm:py-8">
          <h2 id="finance-heading" class="text-xl font-semibold text-indigo-800 mb-6">Laporan Keuangan (30 Hari Terakhir)</h2>

          <div class="grid gap-4 md:grid-cols-3">
            <div class="bg-indigo-50 rounded-xl p-4">
              <h3 class="font-semibold text-indigo-800 mb-2">Pemasukan</h3>
              <p class="text-2xl font-bold text-indigo-600 tabular-nums">{{ idNumber.format(finance.income.total) }}</p>
              <p class="text-sm text-gray-500">{{ finance.income.count }} transaksi</p>
            </div>
            <div class="bg-indigo-50 rounded-xl p-4">
              <h3 class="font-semibold text-indigo-800 mb-2">Pengeluaran</h3>
              <p class="text-2xl font-bold text-indigo-600 tabular-nums">{{ idNumber.format(finance.expense.total) }}</p>
              <p class="text-sm text-gray-500">{{ finance.expense.count }} transaksi</p>
            </div>
            <div class="bg-indigo-50 rounded-xl p-4">
              <h3 class="font-semibold text-indigo-800 mb-2">Saldo Kas</h3>
              <p class="text-2xl font-bold text-indigo-600 tabular-nums">{{ idNumber.format(finance.balance) }}</p>
              <p class="text-sm text-gray-500">Seluruh transaksi</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Upcoming events -->
      <section class="max-w-7xl mx-auto px-4 py-8" aria-labelledby="events-heading">
        <div class="bg-white rounded-xl shadow-md p-6 sm:px-6 sm:py-8">
          <h2 id="events-heading" class="text-xl font-semibold text-indigo-800 mb-6">Kegiatan Terdekat</h2>

          <div v-if="eventItems.length" class="space-y-4">
            <article
              v-for="event in eventItems"
              :key="event.id ?? event.title"
              class="pt-row-enter border-l-4 border-indigo-500 bg-indigo-50 p-4 rounded-r-lg"
              :style="{ '--row-i': 0 }"
            >
              <div class="flex justify-between items-start gap-4">
                <div class="min-w-0">
                  <h3 class="font-medium text-indigo-800">{{ event.title }}</h3>
                  <p class="text-sm text-gray-600 mb-2 flex items-center gap-1">
                    <MapPin class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>{{ event.location || '-' }}</span>
                  </p>
                  <p v-if="event.pic_name" class="text-sm text-gray-600 mb-2 flex items-center gap-1">
                    <User class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>{{ event.pic_name }}</span>
                  </p>
                  <p v-if="event.time" class="text-sm text-gray-600 flex items-center gap-1">
                    <Clock class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>{{ event.time }} WIB</span>
                  </p>
                </div>
                <div class="text-center shrink-0">
                  <p class="text-xs font-medium text-indigo-600 uppercase">{{ event.day }}</p>
                  <p class="text-2xl font-bold text-indigo-600">{{ event.month }}</p>
                </div>
              </div>
            </article>
          </div>
          <div v-else class="py-8 text-center text-gray-500">
            <CalendarDays class="w-8 h-8 mx-auto mb-4 text-indigo-200" aria-hidden="true" />
            <p>Belum ada kegiatan yang dijadwalkan.</p>
          </div>
        </div>
      </section>
    </main>

    <!-- Detail dialog -->
    <div
      v-if="isOpen"
      ref="backdropRef"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
      data-testid="prayer-backdrop"
      @mousedown="onBackdropClick"
    >
      <div
        ref="dialogRef"
        role="dialog"
        aria-modal="true"
        aria-labelledby="prayer-detail-title"
        aria-describedby="prayer-detail-desc"
        class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-6 sm:p-8"
        data-testid="prayer-dialog"
      >
        <div class="flex items-center justify-between mb-4">
          <h3 id="prayer-detail-title" class="text-xl font-bold text-indigo-800">
            Detail Sholat: {{ selected?.name }}
          </h3>
          <button
            ref="closeBtnRef"
            type="button"
            class="text-gray-400 hover:text-gray-600 p-2 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
            aria-label="Tutup detail"
            @click="closeDetail"
          >
            <X class="w-5 h-5" aria-hidden="true" />
          </button>
        </div>

        <p class="text-lg font-semibold text-indigo-600 mb-1 tabular-nums">
          Waktu Adzan: {{ selected?.time }}<span v-if="selected?.sec !== null"> WIB</span>
        </p>
        <p id="prayer-detail-desc" class="text-sm text-gray-600 mb-6">{{ selectedDetail }}</p>

        <div class="flex items-center justify-between gap-4 pt-4 border-t border-gray-100">
          <span class="text-sm font-medium text-gray-500">Pengingat adzan belum tersedia</span>
          <input
            type="checkbox"
            role="switch"
            class="sr-only"
            disabled
            aria-label="Pengingat adzan (belum tersedia)"
          />
          <span class="w-12 h-6 rounded-full bg-slate-300 relative opacity-60" aria-hidden="true">
            <span class="absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow" />
          </span>
        </div>
      </div>
    </div>

    <footer class="bg-white border-t border-gray-200">
      <div class="max-w-7xl mx-auto px-4 py-6 text-center text-sm text-gray-500">
        &copy; {{ new Date().getFullYear() }} {{ mosqueName }}. Hak cipta dilindungi undang-undang.
      </div>
    </footer>
  </div>
</template>

<style scoped>
/* Motion tokens */
.pt-card,
.pt-marker {
  --spring: cubic-bezier(0.34, 1.56, 0.64, 1);
  --ease-out-expo: cubic-bezier(0.16, 1, 0.3, 1);
}

/* Staggered card entry: 40ms between cards, backwards fill so hover transforms still work afterwards */
.pt-card-enter {
  animation: pt-card-in 460ms var(--ease-out-expo) backwards;
  animation-delay: calc(var(--i, 0) * 40ms);
}

@keyframes pt-card-in {
  from {
    opacity: 0;
    transform: translateY(14px) scale(0.98);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

.pt-card {
  transition:
    transform 320ms var(--spring),
    box-shadow 260ms ease,
    background-color 320ms ease,
    color 320ms ease;
}

.pt-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.15);
}

.pt-card:active {
  transform: scale(0.98);
  transition-duration: 120ms;
}

.pt-card-active {
  background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
}

.pt-card-active .pt-time,
.pt-card-active span,
.pt-card-active i {
  color: #fff !important;
}

.pt-card-active .pt-time {
  color: #fff;
}

/* Layout marker glides between cards */
.pt-marker {
  transition:
    transform 520ms var(--spring),
    width 420ms var(--ease-out-expo),
    height 420ms var(--ease-out-expo),
    opacity 240ms ease;
  will-change: transform;
}

/* Morphing status pill */
.pt-morph {
  transition:
    background-color 420ms ease,
    color 420ms ease,
    box-shadow 420ms ease;
}

.pt-pulse {
  animation: pt-pulse 1.8s ease-in-out infinite;
}

@keyframes pt-pulse {
  0%,
  100% {
    box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.25);
  }
  50% {
    box-shadow: 0 0 0 8px rgba(79, 70, 229, 0);
  }
}

/* Text swap inside the pill: out fast, in with spring */
.pt-swap-enter-active,
.pt-swap-leave-active {
  transition:
    opacity 180ms ease,
    transform 260ms var(--spring);
}
.pt-swap-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
.pt-swap-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* Table rows */
.pt-row-enter {
  animation: pt-row-in 320ms var(--ease-out-expo) backwards;
  animation-delay: calc(var(--row-i, 0) * 35ms);
}

@keyframes pt-row-in {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

.pt-press {
  transition: transform 160ms ease;
}
.pt-press:active {
  transform: scale(0.96);
}

/* Reduced motion: keep fades, drop movement, scale and pulses */
@media (prefers-reduced-motion: reduce) {
  .pt-card-enter,
  .pt-row-enter {
    animation: pt-fade 200ms linear backwards;
    animation-delay: 0ms;
  }
  .pt-card,
  .pt-card:hover,
  .pt-card:active,
  .pt-marker,
  .pt-morph,
  .pt-press,
  .pt-press:active {
    transition-duration: 1ms;
    transform: none;
  }
  .pt-pulse {
    animation: none;
  }
  .pt-swap-enter-active,
  .pt-swap-leave-active {
    transition: opacity 120ms linear;
  }
  .pt-swap-enter-from,
  .pt-swap-leave-to {
    transform: none;
  }
}

@keyframes pt-fade {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}
</style>
