<script setup lang="ts">
import { ref, watch, nextTick, onUnmounted } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { BarcodeDetector as BarcodeDetectorPonyfill } from 'barcode-detector/ponyfill'
import {
  SyncOutlined,
  WarningOutlined,
  BulbOutlined,
} from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { useToast } from '@/composables/useToast'
import { usePosStore } from '../stores/posStore'
import AppCloseButton from '@/components/common/AppCloseButton.vue'

const props = withDefaults(
  defineProps<{
    open: boolean
    mode?: 'pos' | 'single'
  }>(),
  {
    mode: 'pos',
  }
)

const emit = defineEmits<{
  'update:open': [value: boolean]
  scanned: [code: string]
}>()

const { t } = useI18n()
const toast = useToast()
const posStore = usePosStore()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

const DUPLICATE_COOLDOWN_MS = 3000
const SCAN_INTERVAL_MS = 80
const BARCODE_FORMATS = [
  'ean_13',
  'ean_8',
  'upc_a',
  'upc_e',
  'code_128',
  'code_39',
  'itf',
] as const

interface DetectedBarcodeItem {
  rawValue?: string
}

interface BarcodeDetectorLike {
  detect(source: ImageBitmapSource): Promise<DetectedBarcodeItem[]>
}

const videoRef = ref<HTMLVideoElement | null>(null)
const isStarting = ref(false)
const errorMessage = ref<string>('')

const supportsZoom = ref(false)
const zoomMin = ref(1)
const zoomMax = ref(1)
const currentZoom = ref(1)
const supportsTorch = ref(false)
const torchEnabled = ref(false)
const supportedFocusModes = ref<string[]>([])
const focusRing = ref<{ x: number; y: number; visible: boolean }>({ x: 0, y: 0, visible: false })
let focusRingTimer: ReturnType<typeof setTimeout> | null = null

let activeStream: MediaStream | null = null
let activeTrack: MediaStreamTrack | null = null
let detector: BarcodeDetectorLike | null = null
let scanRafId: number | null = null
let lastDetectAt = 0
let isDetecting = false
let isProcessing = false
let lastCode = ''
let lastScanAt = 0
let sessionToken = 0

function playBeep(success: boolean) {
  try {
    const AudioCtx = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext
    if (!AudioCtx) return
    const ctx = new AudioCtx()
    const osc = ctx.createOscillator()
    const gain = ctx.createGain()
    osc.type = 'sine'
    osc.frequency.value = success ? 1320 : 420
    gain.gain.value = 0.08
    osc.connect(gain)
    gain.connect(ctx.destination)
    osc.start()
    osc.stop(ctx.currentTime + (success ? 0.08 : 0.16))
    osc.onended = () => {
      ctx.close().catch(() => {})
    }
  } catch {
    // Ignore audio errors on restricted browsers
  }
}

async function stopScanner() {
  if (scanRafId !== null) {
    cancelAnimationFrame(scanRafId)
    scanRafId = null
  }
  isDetecting = false
  detector = null

  supportsZoom.value = false
  supportsTorch.value = false
  torchEnabled.value = false
  supportedFocusModes.value = []
  currentZoom.value = 1

  if (activeStream) {
    activeStream.getTracks().forEach((track) => track.stop())
    activeStream = null
  }
  activeTrack = null

  if (videoRef.value) {
    videoRef.value.srcObject = null
  }
}

async function handleDecodedText(decodedText: string) {
  const code = decodedText.trim()
  if (!code || isProcessing) return
  if (code === lastCode && Date.now() - lastScanAt < DUPLICATE_COOLDOWN_MS) return

  isProcessing = true
  lastCode = code

  try {
    if (props.mode === 'single') {
      playBeep(true)
      if ('vibrate' in navigator) navigator.vibrate(60)
      emit('scanned', code)
      emit('update:open', false)
      return
    }

    const found = await posStore.handleBarcodeScan(code)
    playBeep(found)
    if (found && 'vibrate' in navigator) {
      navigator.vibrate(60)
    } else if (!found) {
      toast.warning(t('pos.cameraNotFound', { code }))
    }
  } finally {
    lastScanAt = Date.now()
    isProcessing = false
  }
}

function scoreBackCamera(device: MediaDeviceInfo, index: number): number {
  const label = (device.label || '').toLowerCase()
  let score = 100 - index

  if (/ultra[\s-]?wide|0\.5x|macro|tele|telephoto|depth|tof|lidar|mono|bokeh|fisheye|\bir\b/i.test(label)) {
    score -= 80
  }

  if (/camera2?\s*0\b|\bmain\b|\bprimary\b|\bstandard\b/i.test(label)) {
    score += 40
  }
  if (/^(back|rear)\s+camera$/i.test(label.trim())) {
    score += 35
  }
  if (/dual[\s-]?wide|triple/i.test(label)) {
    score += 20
  }

  return score
}

function pickBestBackCamera(devices: MediaDeviceInfo[]): MediaDeviceInfo | null {
  const videoDevices = devices.filter((d) => d.kind === 'videoinput')
  if (videoDevices.length === 0) return null

  const backDevices = videoDevices.filter(
    (d) =>
      /back|rear|environment|sau/i.test(d.label) ||
      (d.label && !/front|user|trước|selfie|facetime/i.test(d.label))
  )
  const pool = backDevices.length > 0 ? backDevices : videoDevices

  let best = pool[0]!
  let bestScore = -Infinity
  pool.forEach((device, idx) => {
    const score = scoreBackCamera(device, idx)
    if (score > bestScore) {
      bestScore = score
      best = device
    }
  })

  return best
}

async function createDetector(): Promise<BarcodeDetectorLike> {
  const NativeDetector = (
    window as unknown as {
      BarcodeDetector?: new (opts: { formats: readonly string[] }) => BarcodeDetectorLike
    }
  ).BarcodeDetector

  if (NativeDetector) {
    return new NativeDetector({ formats: BARCODE_FORMATS })
  }

  return new BarcodeDetectorPonyfill({
    formats: [...BARCODE_FORMATS],
  }) as unknown as BarcodeDetectorLike
}

function startDetectLoop(token: number) {
  const tick = async (now: number) => {
    if (token !== sessionToken || !props.open) return

    const videoEl = videoRef.value
    if (
      videoEl &&
      detector &&
      !isDetecting &&
      !isProcessing &&
      videoEl.readyState >= 2 &&
      now - lastDetectAt >= SCAN_INTERVAL_MS
    ) {
      lastDetectAt = now
      isDetecting = true
      try {
        const barcodes = await detector.detect(videoEl)
        const firstValue = barcodes.find((b) => b.rawValue && b.rawValue.trim())?.rawValue
        if (firstValue && token === sessionToken && props.open) {
          await handleDecodedText(firstValue)
        }
      } catch {
        // Ignore transient decode frame errors
      } finally {
        isDetecting = false
      }
    }

    if (token === sessionToken && props.open) {
      scanRafId = requestAnimationFrame(tick)
    }
  }

  scanRafId = requestAnimationFrame(tick)
}

async function openBestCameraStream(): Promise<MediaStream> {
  const baseVideoConstraints: MediaTrackConstraints = {
    facingMode: { ideal: 'environment' },
    width: { min: 640, ideal: 1920 },
    height: { min: 480, ideal: 1080 },
  }

  let stream = await navigator.mediaDevices.getUserMedia({
    video: baseVideoConstraints,
    audio: false,
  })

  try {
    const devices = await navigator.mediaDevices.enumerateDevices()
    const best = pickBestBackCamera(devices)
    const currentDeviceId = stream.getVideoTracks()[0]?.getSettings().deviceId

    if (best && best.deviceId && best.deviceId !== currentDeviceId) {
      const upgraded = await navigator.mediaDevices.getUserMedia({
        video: {
          deviceId: { exact: best.deviceId },
          width: { min: 640, ideal: 1920 },
          height: { min: 480, ideal: 1080 },
        },
        audio: false,
      })
      stream.getTracks().forEach((t) => t.stop())
      stream = upgraded
    }
  } catch {
    // Keep the initial environment stream if device enumeration/upgrade fails
  }

  return stream
}

async function startScanner() {
  const token = ++sessionToken
  isStarting.value = true
  errorMessage.value = ''

  await stopScanner()
  await nextTick()

  if (!props.open || token !== sessionToken) {
    isStarting.value = false
    return
  }

  if (!navigator.mediaDevices?.getUserMedia) {
    errorMessage.value = t('pos.cameraNoDevice')
    isStarting.value = false
    return
  }

  try {
    const [stream, barcodeDetector] = await Promise.all([
      openBestCameraStream(),
      createDetector(),
    ])

    if (token !== sessionToken || !props.open) {
      stream.getTracks().forEach((t) => t.stop())
      return
    }

    activeStream = stream
    activeTrack = stream.getVideoTracks()[0] ?? null
    detector = barcodeDetector

    const videoEl = videoRef.value
    if (!videoEl) {
      await stopScanner()
      return
    }

    videoEl.srcObject = stream
    await videoEl.play()

    if (token !== sessionToken || !props.open) {
      await stopScanner()
      return
    }

    if (activeTrack && typeof activeTrack.getCapabilities === 'function') {
      try {
        const capabilities = activeTrack.getCapabilities() as MediaTrackCapabilities & {
          focusMode?: string[]
          zoom?: { min: number; max: number; step: number }
          torch?: boolean
        }

        supportedFocusModes.value = capabilities?.focusMode ?? []
        if (capabilities?.zoom && capabilities.zoom.max > capabilities.zoom.min) {
          supportsZoom.value = true
          zoomMin.value = capabilities.zoom.min
          zoomMax.value = capabilities.zoom.max
          currentZoom.value = Number(Math.max(1, capabilities.zoom.min).toFixed(1))
        }

        if (capabilities?.torch) {
          supportsTorch.value = true
        }

        if (supportedFocusModes.value.includes('continuous')) {
          await activeTrack.applyConstraints({
            advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
          })
        }
      } catch {
        // Ignore if device/browser does not support advanced track constraints
      }
    }

    startDetectLoop(token)
  } catch {
    if (token === sessionToken) {
      errorMessage.value = t('pos.cameraPermissionDenied')
    }
  } finally {
    if (token === sessionToken) {
      isStarting.value = false
    }
  }
}

function buildAdvancedConstraint(extra: Record<string, unknown>): MediaTrackConstraints {
  const merged: Record<string, unknown> = { ...extra }
  if (supportedFocusModes.value.includes('continuous') && !('focusMode' in merged)) {
    merged.focusMode = 'continuous'
  }
  return { advanced: [merged as MediaTrackConstraintSet] }
}

async function cycleZoom() {
  if (!activeTrack || !supportsZoom.value) return
  const presets = [1, 1.5, 2].filter((z) => z >= zoomMin.value && z <= zoomMax.value)
  if (presets.length === 0) return
  const idx = presets.findIndex((z) => Math.abs(z - currentZoom.value) < 0.15)
  const nextZoom = presets[(idx + 1) % presets.length] ?? presets[0]!
  currentZoom.value = nextZoom
  try {
    await activeTrack.applyConstraints(buildAdvancedConstraint({ zoom: nextZoom }))
  } catch {
    // Ignore unsupported zoom change
  }
}

async function toggleTorch() {
  if (!activeTrack || !supportsTorch.value) return
  const nextState = !torchEnabled.value
  try {
    await activeTrack.applyConstraints(buildAdvancedConstraint({ torch: nextState }))
    torchEnabled.value = nextState
  } catch {
    // Ignore unsupported torch change
  }
}

async function handleTapFocus(e: MouseEvent) {
  if (!activeTrack || isStarting.value || errorMessage.value) return
  const container = e.currentTarget as HTMLElement | null
  if (container) {
    const rect = container.getBoundingClientRect()
    focusRing.value = {
      x: e.clientX - rect.left,
      y: e.clientY - rect.top,
      visible: true,
    }
    if (focusRingTimer) clearTimeout(focusRingTimer)
    focusRingTimer = setTimeout(() => {
      focusRing.value.visible = false
    }, 650)
  }

  try {
    if (supportedFocusModes.value.includes('single-shot')) {
      await activeTrack.applyConstraints({
        advanced: [{ focusMode: 'single-shot' } as MediaTrackConstraintSet],
      })
    }
    if (supportedFocusModes.value.includes('continuous')) {
      setTimeout(() => {
        activeTrack?.applyConstraints({
          advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
        }).catch(() => {})
      }, 300)
    }
  } catch {
    // Ignore if device/browser does not support focusMode re-trigger
  }
}

function closeModal() {
  emit('update:open', false)
}

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      lastCode = ''
      lastScanAt = 0
      await startScanner()
    } else {
      sessionToken++
      await stopScanner()
    }
  }
)

onUnmounted(() => {
  sessionToken++
  void stopScanner()
})
</script>

<template>
  <component
    :is="isMobile ? 'a-drawer' : 'a-modal'"
    :open="open"
    v-bind="
      isMobile
        ? {
            placement: 'bottom',
            height: 'auto',
            closable: false,
            maskClosable: true,
            destroyOnClose: true,
            zIndex: 1100,
            headerStyle: { display: 'none' },
            footerStyle: { display: 'none' },
            bodyStyle: { padding: 0, display: 'flex', flexDirection: 'column', maxHeight: '92vh' },
            contentWrapperStyle: { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' },
          }
        : {
            title: null,
            footer: null,
            closable: false,
            width: 460,
            centered: true,
            destroyOnClose: true,
            zIndex: 1100,
          }
    "
    @cancel="closeModal"
    @close="closeModal"
  >
    <div class="flex flex-col" :class="isMobile ? 'bg-slate-50' : 'py-1 space-y-3'">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <!-- Header -->
      <div
        class="flex items-center justify-between gap-2 shrink-0"
        :class="isMobile ? 'px-4 py-3 border-b border-slate-200/80 bg-white' : 'pb-2.5 border-b border-slate-100'"
      >
        <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate !mb-0 pr-2">
          {{ t('pos.cameraScannerTitle') }}
        </h3>
        <AppCloseButton :aria-label="t('pos.closeBtn')" @click="closeModal" />
      </div>

      <!-- Body -->
      <div :class="isMobile ? 'p-3.5 space-y-3 overflow-y-auto pb-safe' : 'space-y-3'">
        <!-- Camera Viewport -->
        <div
          @click="handleTapFocus"
          class="relative rounded-2xl overflow-hidden bg-slate-900 h-[360px] sm:h-[280px] flex items-center justify-center select-none"
        >
          <video
            ref="videoRef"
            autoplay
            playsinline
            muted
            class="w-full h-full object-cover"
          />

          <!-- Lightweight visual scan guide -->
          <div
            v-if="!isStarting && !errorMessage"
            class="pointer-events-none absolute inset-0 flex items-center justify-center"
          >
            <div class="w-[280px] h-[140px] relative">
              <span class="absolute top-0 left-0 w-5 h-5 border-t-3 border-l-3 border-sky-400 rounded-tl-lg" />
              <span class="absolute top-0 right-0 w-5 h-5 border-t-3 border-r-3 border-sky-400 rounded-tr-lg" />
              <span class="absolute bottom-0 left-0 w-5 h-5 border-b-3 border-l-3 border-sky-400 rounded-bl-lg" />
              <span class="absolute bottom-0 right-0 w-5 h-5 border-b-3 border-r-3 border-sky-400 rounded-br-lg" />
            </div>
          </div>

          <!-- Tap-to-focus visual ring -->
          <div
            v-if="focusRing.visible"
            class="pointer-events-none absolute w-14 h-14 -ml-7 -mt-7 rounded-full border-2 border-amber-400 shadow-[0_0_0_2px_rgba(0,0,0,0.25)] animate-ping"
            :style="{ left: `${focusRing.x}px`, top: `${focusRing.y}px` }"
          />

          <!-- Overlay Camera Controls (Zoom & Torch) -->
          <div
            v-if="!isStarting && !errorMessage && (supportsZoom || supportsTorch)"
            class="absolute bottom-2.5 right-2.5 flex items-center gap-1.5 z-10"
            @click.stop
          >
            <button
              v-if="supportsZoom"
              type="button"
              @click="cycleZoom"
              class="h-8 px-2.5 rounded-full bg-slate-900/70 hover:bg-slate-900/90 text-white text-xs font-bold backdrop-blur-xs border border-white/15 cursor-pointer transition-colors"
            >
              {{ currentZoom }}x
            </button>
            <button
              v-if="supportsTorch"
              type="button"
              @click="toggleTorch"
              class="w-8 h-8 rounded-full flex items-center justify-center backdrop-blur-xs border cursor-pointer transition-colors"
              :class="
                torchEnabled
                  ? 'bg-amber-400 text-slate-900 border-amber-300'
                  : 'bg-slate-900/70 hover:bg-slate-900/90 text-white border-white/15'
              "
              aria-label="Đèn flash"
            >
              <BulbOutlined class="text-sm" />
            </button>
          </div>

          <div
            v-if="isStarting"
            class="absolute inset-0 bg-slate-900/80 text-white flex flex-col items-center justify-center gap-2 text-xs font-medium px-4 text-center"
          >
            <SyncOutlined spin class="text-2xl text-sky-400" />
            <span>{{ t('pos.cameraLoading') }}</span>
          </div>

          <div
            v-else-if="errorMessage"
            class="absolute inset-0 bg-slate-900/95 text-slate-200 flex flex-col items-center justify-center gap-2.5 px-5 text-center"
          >
            <WarningOutlined class="text-3xl text-amber-400" />
            <p class="text-xs sm:text-sm leading-relaxed">{{ errorMessage }}</p>
          </div>
        </div>

        <p v-if="mode === 'pos'" class="text-[11px] text-slate-400 text-center">
          {{ t('pos.cameraContinuousHint') }}
        </p>

        <!-- Actions -->
        <div class="flex items-center justify-end pt-1">
          <button
            type="button"
            @click="closeModal"
            class="px-5 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs shadow-md shadow-sky-500/25 transition-all cursor-pointer shrink-0"
          >
            {{ t('pos.closeBtn') }}
          </button>
        </div>
      </div>
    </div>
  </component>
</template>

<style scoped>
</style>
