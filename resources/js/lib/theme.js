import { ref, computed } from "vue";

export const THEME_STORAGE_KEY = "masjidos_theme";
export const PRAYER_STORAGE_KEY = "masjidos_prayer_times";

// Shared reactive state
const theme = ref("auto"); // 'auto' | 'light' | 'dark'
const prayerTimes = ref({
  maghrib: "17:55",
  terbit: "05:40",
  syuruq: "05:40",
  date: "",
});
const currentJakartaTime = ref("12:00");
let isInitialized = false;
let checkTimer = null;

/**
 * Get current time string (HH:mm) in Asia/Jakarta timezone
 */
export function getJakartaTimeString(date = new Date()) {
  try {
    return new Intl.DateTimeFormat("en-GB", {
      timeZone: "Asia/Jakarta",
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
    }).format(date);
  } catch (e) {
    // Fallback using UTC+7
    const utc = date.getTime() + date.getTimezoneOffset() * 60000;
    const wib = new Date(utc + 3600000 * 7);
    const h = String(wib.getHours()).padStart(2, "0");
    const m = String(wib.getMinutes()).padStart(2, "0");
    return `${h}:${m}`;
  }
}

/**
 * Check if given Jakarta time falls into night range (Maghrib -> Syuruq)
 */
export function checkIsNight(times, timeStr) {
  const maghrib = times?.maghrib || "17:55";
  const syuruq = times?.syuruq || times?.terbit || "05:40";
  return timeStr >= maghrib || timeStr < syuruq;
}

/**
 * Computed boolean: whether current Asia/Jakarta time is between Maghrib and Syuruq
 */
export const isNightMode = computed(() => {
  return checkIsNight(prayerTimes.value, currentJakartaTime.value);
});

/**
 * Computed active theme: 'light' or 'dark'
 */
export const effectiveTheme = computed(() => {
  if (theme.value === "dark") return "dark";
  if (theme.value === "light") return "light";
  return isNightMode.value ? "dark" : "light";
});

/**
 * Alias for effective theme
 */
export const currentTheme = computed(() => effectiveTheme.value);

/**
 * Human-readable status description for automatic mode
 */
export const prayerStatusText = computed(() => {
  const maghrib = prayerTimes.value?.maghrib || "17:55";
  const syuruq = prayerTimes.value?.syuruq || prayerTimes.value?.terbit || "05:40";
  if (isNightMode.value) {
    return `Mode Malam Aktif: Waktu Maghrib (${maghrib}) s/d Syuruq (${syuruq}) WIB`;
  }
  return `Mode Siang Aktif: Waktu Syuruq (${syuruq}) s/d Maghrib (${maghrib}) WIB`;
});

/**
 * Apply class & meta tag to document
 */
function applyToDocument(dark) {
  if (typeof document === "undefined") return;

  const docEl = document.documentElement;
  if (dark) {
    docEl.classList.add("dark");
    docEl.setAttribute("data-theme", "dark");
  } else {
    docEl.classList.remove("dark");
    docEl.setAttribute("data-theme", "light");
  }

  // Update browser header theme-color meta tag
  const meta = document.querySelector('meta[name="theme-color"]');
  if (meta) {
    meta.setAttribute("content", dark ? "#0f172a" : "#059669");
  }
}

/**
 * Update current state and DOM
 */
function refreshState() {
  currentJakartaTime.value = getJakartaTimeString();
  const dark = effectiveTheme.value === "dark";
  applyToDocument(dark);
}

/**
 * Set theme preference ('auto', 'light', or 'dark')
 */
export function setTheme(newTheme) {
  if (!["auto", "light", "dark"].includes(newTheme)) {
    newTheme = "auto";
  }
  theme.value = newTheme;

  if (typeof window !== "undefined") {
    try {
      localStorage.setItem(THEME_STORAGE_KEY, newTheme);
    } catch (e) {
      console.warn("Could not save theme to localStorage", e);
    }
  }

  refreshState();
}

/**
 * Toggle between themes in rotation: auto -> dark -> light -> auto
 */
export function toggleTheme() {
  if (theme.value === "auto") {
    setTheme("dark");
  } else if (theme.value === "dark") {
    setTheme("light");
  } else {
    setTheme("auto");
  }
}

/**
 * Fetch fresh prayer times from backend API
 */
export async function syncPrayerTimes() {
  try {
    const res = await fetch("/api/prayer-times/today");
    if (res.ok) {
      const json = await res.json();
      if (json?.data?.maghrib) {
        prayerTimes.value = {
          maghrib: json.data.maghrib,
          terbit: json.data.terbit || json.data.syuruq || "05:40",
          syuruq: json.data.syuruq || json.data.terbit || "05:40",
          date: json.data.date,
        };

        if (typeof window !== "undefined") {
          try {
            localStorage.setItem(
              PRAYER_STORAGE_KEY,
              JSON.stringify(prayerTimes.value)
            );
          } catch (e) {}
        }
        refreshState();
      }
    }
  } catch (err) {
    // Ignore fetch error, keep existing cached prayer times
  }
}

/**
 * Initialize theme manager
 */
export function initTheme(initialServerPrayer = null) {
  if (typeof window === "undefined") return;

  // 1. Read stored user preference
  try {
    const stored = localStorage.getItem(THEME_STORAGE_KEY);
    if (stored && ["auto", "light", "dark"].includes(stored)) {
      theme.value = stored;
    } else {
      theme.value = "auto";
    }
  } catch (e) {
    theme.value = "auto";
  }

  // 2. Read prayer times from props/parameter or localStorage
  if (initialServerPrayer?.maghrib) {
    prayerTimes.value = {
      maghrib: initialServerPrayer.maghrib,
      terbit: initialServerPrayer.terbit || initialServerPrayer.syuruq || "05:40",
      syuruq: initialServerPrayer.syuruq || initialServerPrayer.terbit || "05:40",
      date: initialServerPrayer.date || "",
    };
  } else {
    try {
      const cached = localStorage.getItem(PRAYER_STORAGE_KEY);
      if (cached) {
        const parsed = JSON.parse(cached);
        if (parsed?.maghrib) {
          prayerTimes.value = parsed;
        }
      }
    } catch (e) {}
  }

  refreshState();

  // 3. Background sync if initialized for the first time
  if (!isInitialized) {
    isInitialized = true;
    syncPrayerTimes();

    // Check time every 60 seconds to automatically switch at Maghrib or Syuruq
    if (!checkTimer) {
      checkTimer = setInterval(() => {
        refreshState();
      }, 60000);
    }
  }
}

/**
 * Composable for Vue components
 */
export function useTheme() {
  return {
    theme,
    effectiveTheme,
    currentTheme,
    isNightMode,
    prayerTimes,
    currentJakartaTime,
    prayerStatusText,
    setTheme,
    toggleTheme,
    initTheme,
    syncPrayerTimes,
  };
}
