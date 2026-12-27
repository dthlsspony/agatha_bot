<script setup>
import { computed, onMounted, ref } from 'vue'
import { api, isInitDataMissing, telegramDebugInfo } from './api.js'
import TarotCard from './components/TarotCard.vue'
import QuestionForm from './components/QuestionForm.vue'

const tg = typeof window !== 'undefined' ? window.Telegram?.WebApp : null

// ==== состояние ====
const screen = ref('home') // home | question | spread | explanation
const loading = ref(false)
const error = ref('')
const historyList = ref([])
const historyItem = ref(null)
const initDataMissing = ref(false)
const debug = telegramDebugInfo()

const me = ref(null) // { user, price_explanation_stars }
const daily = ref(null) // { card, daily_message, date }
const reading = ref(null) // { reading_id, type, question, cards[] }
const revealed = ref(0)
const explanationText = ref('')
const explanationState = ref('idle') // idle | loading | done | error
const paying = ref(false)

const lastType = ref(3)

const POSITION_LABELS = {
  3: ['Прошлое', 'Настоящее', 'Будущее'],
  5: ['Суть', 'Что мешает', 'Что помогает', 'Совет', 'Итог'],
}

const price = computed(() => me.value?.price_explanation_stars ?? 0)
const balance = computed(() => me.value?.user?.explanations_balance ?? 0)
const firstName = computed(() => me.value?.user?.first_name || 'странник')
const positionLabels = computed(() => POSITION_LABELS[reading.value?.type] || [])

// ==== Telegram интеграция ====
function setBackButton(visible) {
  if (!tg?.BackButton) return
  if (visible) {
    tg.BackButton.show()
    tg.BackButton.onClick(goBack)
  } else {
    tg.BackButton.offClick(goBack)
    tg.BackButton.hide()
  }
}

function goBack() {
  if (screen.value === 'history') toHome()
  else if (screen.value === 'question') toHome()
  else if (screen.value === 'spread') toHome()
  else if (screen.value === 'explanation') toSpread()
}

function watchScreen(value) {
  screen.value = value
  setBackButton(value !== 'home')
  if (tg) tg.HapticFeedback?.impactOccurred?.('light')
}

// ==== история ====
async function openHistory() {
  loading.value = true
  error.value = ''
  try {
    const res = await api.history()
    historyList.value = res.readings
    watchScreen('history')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

function openHistoryItem(item) {
  historyItem.value = item
  reading.value = {
    reading_id: item.id,
    type: item.type,
    question: item.question,
    has_explanation: item.has_explanation,
    cards: item.cards,
  }
  revealed.value = item.cards.length
  explanationText.value = ''
  explanationState.value = 'idle'
  watchScreen('spread')
  if (item.has_explanation) {
    getExplanation()
  }
}

// ==== данные ====
async function refreshMe() {
  try {
    me.value = await api.me()
  } catch (e) {
    error.value = 'Не удалось подключиться к серверу: ' + e.message
  }
}

async function loadDaily() {
  if (loading.value) return
  loading.value = true
  error.value = ''
  try {
    daily.value = await api.cardOfDay()
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

// ==== навигация ====
function toHome() {
  reading.value = null
  revealed.value = 0
  explanationText.value = ''
  explanationState.value = 'idle'
  watchScreen('home')
}

function startSpread(type) {
  lastType.value = type
  reading.value = null
  revealed.value = 0
  explanationText.value = ''
  explanationState.value = 'idle'
  watchScreen('question')
}

// ==== расклад ====
async function askQuestion(question) {
  loading.value = true
  error.value = ''
  try {
    const result = await api.reading(lastType.value, question)
    reading.value = result
    revealed.value = 0
    watchScreen('spread')
  } catch (e) {
    error.value = 'Колода не поддалась: ' + e.message
  } finally {
    loading.value = false
  }
}

function revealCard() {
  if (revealed.value < (reading.value?.cards.length || 0)) {
    revealed.value++
    tg?.HapticFeedback?.impactOccurred?.('medium')
  }
}

const allRevealed = computed(() => reading.value && revealed.value >= reading.value.cards.length)

// ==== объяснение и оплата ====
async function getExplanation() {
  if (!reading.value) return
  tg?.HapticFeedback?.impactOccurred?.('light')
  watchScreen('explanation')
  explanationState.value = 'loading'

  try {
    const result = await api.explanation(reading.value.reading_id)
    explanationText.value = result.explanation
    explanationState.value = 'done'
  } catch (e) {
    if (e.status === 402) {
      // нет баланса — запускаем оплату
      const paid = await runPurchase()
      if (paid) {
        try {
          const result = await api.explanation(reading.value.reading_id)
          explanationText.value = result.explanation
          explanationState.value = 'done'
          await refreshMe()
          return
        } catch (e2) {
          explanationState.value = 'error'
          error.value = e2.message
          return
        }
      }
      explanationState.value = 'error'
      error.value = 'Оплата не завершена. Попробуйте ещё раз.'
    } else {
      explanationState.value = 'error'
      error.value = 'Матушка Агата сейчас занята: ' + e.message
    }
  }
}

function waitForBalanceIncrease(prev) {
  return new Promise((resolve) => {
    let attempts = 0
    const timer = setInterval(async () => {
      attempts++
      try {
        const fresh = await api.me()
        if (fresh.user.explanations_balance > prev) {
          clearInterval(timer)
          me.value = fresh
          resolve(true)
          return
        }
      } catch { /* игнорируем сетевые ошибки поллинга */ }
      if (attempts > 30) {
        clearInterval(timer)
        resolve(false)
      }
    }, 1500)
  })
}

async function runPurchase() {
  paying.value = true
  const prev = balance.value
  try {
    const invoice = await api.purchase()
    if (tg?.openInvoice) {
      return await new Promise((resolve) => {
        tg.openInvoice(invoice.invoice_url, async (status) => {
          if (status === 'paid' || status === 'partial') {
            const ok = await waitForBalanceIncrease(prev)
            resolve(ok)
          } else {
            resolve(false)
          }
        })
      })
    }
    // Вне Telegram: просто ждём, пока бот начислит (тестовый сценарий)
    return await waitForBalanceIncrease(prev)
  } catch (e) {
    error.value = 'Не удалось создать счёт: ' + e.message
    return false
  } finally {
    paying.value = false
  }
}

// ==== старт ====
onMounted(async () => {
  tg?.ready()
  tg?.expand()
  if (isInitDataMissing()) {
    initDataMissing.value = true
    return
  }
  await Promise.all([refreshMe(), loadDaily()])
  setBackButton(false)
})
</script>

<template>
  <div class="starry min-h-screen px-4 pb-10 pt-5">
    <!-- ХЕДЕР -->
    <header v-if="screen === 'home'" class="mb-5 text-center">
      <div class="text-[#d4a24c] text-xs uppercase tracking-[0.35em]">матушка</div>
      <h1 class="text-3xl font-bold tracking-wide text-[#f0cf8a]">Агата</h1>
      <p class="mt-1 text-sm text-[#b9aee0]">Здравствуйте, {{ firstName }}! Что расскажут карты?</p>
    </header>

    <!-- ======== ГЛАВНАЯ ======== -->
    <section v-if="screen === 'home'">
      <div
        v-if="initDataMissing"
        class="mb-4 rounded-xl bg-[#1a1230]/80 p-4 text-center ring-1 ring-[#d4a24c]/40"
      >
        <div class="mb-2 text-3xl">🌙</div>
        <p class="mb-2 font-bold text-[#f0cf8a]">Откройте меня через бота</p>
        <p class="text-sm leading-relaxed text-[#b9aee0]">
          Миниапп работает внутри Telegram. Найдите бота «Матушка Агата»,
          отправьте /start и нажмите кнопку «Расклад».
        </p>
        <pre class="mt-3 overflow-hidden text-left text-[10px] leading-snug text-[#7f74a8]">{{ JSON.stringify(debug, null, 1) }}</pre>
      </div>

      <div v-if="error" class="mb-4 rounded-xl bg-red-900/40 p-3 text-sm text-red-200">{{ error }}</div>

      <!-- Карта дня -->
      <div class="mb-5 rounded-2xl bg-[#1a1230]/80 p-4 ring-1 ring-[#7c5cff]/30">
        <div class="mb-3 flex items-center justify-between">
          <h2 class="text-[#f0cf8a] font-bold">☀️ Карта дня</h2>
          <span v-if="daily" class="text-xs text-[#b9aee0]">{{ daily.date }}</span>
        </div>
        <div v-if="daily" class="flex gap-4">
          <div class="w-24 shrink-0">
            <TarotCard :card="daily.card" :open="true" class="glow-pulse rounded-xl" />
          </div>
          <div class="text-sm leading-relaxed">
            <p class="font-bold text-[#f0cf8a]">
              {{ daily.card.name_ru }}
              <span v-if="daily.card.reversed" class="text-xs font-normal text-[#c9a7ff]">перевёрнутая</span>
            </p>
            <p class="mt-1 text-[#d8d0f0]">{{ daily.daily_message }}</p>
          </div>
        </div>
        <div v-else class="flex justify-center py-4"><div class="spinner" /></div>
      </div>

      <!-- Расклады -->
      <button class="btn-gold mb-3 flex w-full items-center justify-between" @click="startSpread(3)">
        <span>🔮 Расклад на 3 карты</span>
        <span class="text-xs opacity-70">Прошлое · Настоящее · Будущее</span>
      </button>
      <button class="btn-gold mb-3 flex w-full items-center justify-between" @click="startSpread(5)">
        <span>🔮 Расклад на 5 карт</span>
        <span class="text-xs opacity-70">Суть · Препятствия · Совет</span>
      </button>

      <button class="btn-ghost w-full" @click="openHistory">📖 Мои расклады</button>

      <!-- Баланс -->
      <div class="mt-5 text-center text-sm text-[#b9aee0]">
        Баланс объяснений: <span class="text-[#f0cf8a] font-bold">{{ balance }}</span>
      </div>
    </section>

    <!-- ======== ВОПРОС ======== -->
    <section v-else-if="screen === 'question'">
      <h2 class="mb-2 text-xl font-bold text-[#f0cf8a]">Расклад на {{ lastType }} карты</h2>
      <p class="mb-4 text-sm text-[#b9aee0]">
        Сформулируйте вопрос — то, что тревожит. Карты уже перетасованы для вас на сегодня.
      </p>
      <QuestionForm :disabled="loading" :submit-label="loading ? 'Перетасовываю…' : 'Открыть карты'" @submit="askQuestion" />
      <div v-if="error" class="mt-4 rounded-xl bg-red-900/40 p-3 text-sm text-red-200">{{ error }}</div>
    </section>

    <!-- ======== РАСКЛАД ======== -->
    <section v-else-if="screen === 'spread' && reading">
      <h2 class="mb-1 text-center text-xl font-bold text-[#f0cf8a]">
        Расклад на {{ reading.type }} {{ reading.type === 3 ? 'карты' : 'карт' }}
      </h2>
      <p v-if="reading.question" class="mb-4 text-center text-sm italic text-[#b9aee0]">«{{ reading.question }}»</p>

      <div
        class="mb-5 flex items-start justify-center gap-2"
        :class="reading.type === 3 ? 'gap-4' : ''"
      >
        <div
          v-for="(card, i) in reading.cards"
          :key="i"
          :class="reading.type === 3 ? 'w-28' : 'w-20'"
          class="cursor-pointer"
          @click="revealCard()"
        >
          <TarotCard
            :card="card"
            :open="i < revealed"
            :label="positionLabels[i]"
            :delay="i * 180"
            class="glow-pulse"
          />
        </div>
      </div>

      <button v-if="!allRevealed" class="btn-ghost w-full" @click="revealed = reading.cards.length">
        Раскрыть все
      </button>

      <template v-if="allRevealed">
        <div class="mt-4 space-y-3">
          <div
            v-for="(card, i) in reading.cards"
            :key="'m' + i"
            class="rounded-xl bg-[#1a1230]/80 p-3 ring-1 ring-[#7c5cff]/25"
          >
            <div class="text-sm font-bold text-[#f0cf8a]">
              {{ positionLabels[i] }} — {{ card.name_ru }}
              <span v-if="card.reversed" class="text-xs font-normal text-[#c9a7ff]">перевёрнутая</span>
            </div>
            <p class="mt-1 text-sm leading-relaxed text-[#d8d0f0]">{{ card.meaning_short }}</p>
          </div>
        </div>

        <button
          v-if="!reading.explanation"
          class="btn-gold mt-5 flex w-full items-center justify-center gap-2"
          :disabled="paying"
          @click="getExplanation()"
        >
          <span>✨ Получить объяснение</span>
          <span v-if="balance > 0" class="text-xs opacity-70">({{ balance }} в запасе)</span>
          <span v-else class="text-xs opacity-70">за {{ price }} ★</span>
        </button>
      </template>
    </section>

    <!-- ======== ИСТОРИЯ ======== -->
    <section v-else-if="screen === 'history'">
      <h2 class="mb-4 text-xl font-bold text-[#f0cf8a]">📖 Мои расклады</h2>

      <div v-if="!historyList.length" class="rounded-xl bg-[#1a1230]/80 p-4 text-center text-sm text-[#b9aee0]">
        Пока нет раскладов. Сделайте первый — он останется здесь.
      </div>

      <div v-else class="space-y-2">
        <button
          v-for="item in historyList"
          :key="item.id"
          class="btn-ghost flex w-full flex-col items-start gap-0.5 text-left"
          @click="openHistoryItem(item)"
        >
          <span class="w-full truncate text-sm font-bold">{{ item.question || 'Без вопроса' }}</span>
          <span class="text-xs text-[#b9aee0]">{{ item.created_at }} · на {{ item.type }} {{ item.type === 3 ? 'карты' : 'карт' }} · {{ item.has_explanation ? 'с расшифровкой' : 'без расшифровки' }}</span>
        </button>
      </div>
    </section>

    <!-- ======== ОБЪЯСНЕНИЕ ======== -->
    <section v-else-if="screen === 'explanation'">
      <h2 class="mb-4 text-center text-xl font-bold text-[#f0cf8a]">✨ Объяснение Матушки Агаты</h2>

      <div v-if="explanationState === 'loading'" class="flex flex-col items-center gap-3 py-10">
        <div class="spinner"></div>
        <p class="text-sm text-[#b9aee0]">Агата читает карты…</p>
      </div>

      <div v-else-if="explanationState === 'done'" class="rounded-2xl bg-[#1a1230]/80 p-4 leading-relaxed ring-1 ring-[#d4a24c]/30">
        <p class="whitespace-pre-line text-[#ece7f7]">{{ explanationText }}</p>
      </div>

      <div v-else class="rounded-xl bg-red-900/40 p-3 text-sm text-red-200">{{ error }}</div>

      <button class="btn-ghost mt-4 w-full" @click="watchScreen('spread')">← К раскладу</button>
    </section>
  </div>
</template>
