// API-клиент миниаппа: каждый запрос подписан Telegram initData.
const tg = typeof window !== 'undefined' ? window.Telegram?.WebApp : null

function initData() {
  if (tg?.initData) return tg.initData
  // dev-режим в браузере: вставить через artisan agatha:test-initdata
  return localStorage.getItem('testInitData') || ''
}

// true, если миниапп открыт вне Telegram и без тестовой подписи
export function isInitDataMissing() {
  return initData() === ''
}

// Техническая диагностика (показывается на экране «Откройте меня через бота»)
export function telegramDebugInfo() {
  const t = typeof window !== 'undefined' ? window.Telegram : null
  const w = t && t.WebApp ? t.WebApp : null
  // компактный разбор location.hash
  const h = (typeof location !== 'undefined' ? location.hash || '' : '').replace(/^#/, '')
  const params = {}
  h.split('&').forEach(kv => { const [k, v] = kv.split('='); if (k) params[k] = v === undefined ? '' : v })
  let storedParams = null
  try { storedParams = sessionStorage.getItem('initParams') || '' } catch (e) {}
  return {
    hasWebApp: !!(t && t.WebApp),
    platform: w && w.platform ? w.platform : '—',
    initDataLen: w && w.initData ? w.initData.length : 0,
    version: w && w.version ? w.version : '—',
    hashKeys: Object.keys(params).join(',') || '—',
    tgWebAppDataLen: params.tgWebAppData !== undefined ? params.tgWebAppData.length : -1,
    storedParamsLen: storedParams.length,
  }
}

const BASE = (import.meta.env.VITE_API_BASE || '') + '/api/miniapp'

async function request(path, { method = 'GET', body } = {}) {
  const response = await fetch(BASE + path, {
    method,
    headers: {
      'Content-Type': 'application/json',
      'X-Telegram-Init-Data': initData(),
    },
    body: body ? JSON.stringify(body) : undefined,
  })

  const data = await response.json().catch(() => ({}))

  if (!response.ok) {
    const error = new Error(data.detail || data.error || `HTTP ${response.status}`)
    error.status = response.status
    error.payload = data
    throw error
  }
  return data
}

export const api = {
  me: () => request('/me'),
  cardOfDay: () => request('/card-of-day'),
  history: () => request('/history'),
  reading: (type, question) => request('/reading', { method: 'POST', body: { type, question } }),
  purchase: () => request('/explanations/purchase', { method: 'POST', body: {} }),
  explanation: (readingId) => request('/explanation', { method: 'POST', body: { reading_id: readingId } }),
}
