<script setup lang="ts">
import { ref, watch, nextTick, onUnmounted } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { BarcodeDetector as BarcodeDetectorPonyfill } from 'barcode-detector/ponyfill'
import {
  SyncOutlined,
  WarningOutlined,
  BulbOutlined,
  SwapOutlined,
  AimOutlined,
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
const TAP_FOCUS_LOCK_MS = 1500
const isAndroid = typeof navigator !== 'undefined' && /android/i.test(navigator.userAgent)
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
const supportsPointsOfInterest = ref(false)
const supportsFocusDistance = ref(false)
const focusDistanceMin = ref(0)
const focusDistanceMax = ref(0)
const focusDistanceStep = ref(0.1)
const currentFocusDistance = ref(0)
const isManualFocus = ref(false)
const showFocusSlider = ref(false)
const backCameras = ref<MediaDeviceInfo[]>([])
const activeCameraIndex = ref(0)
const focusRing = ref<{ x: number; y: number; visible: boolean }>({ x: 0, y: 0, visible: false })
let focusRingTimer: ReturnType<typeof setTimeout> | null = null
let tapFocusResetTimer: ReturnType<typeof setTimeout> | null = null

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

  if (tapFocusResetTimer) {
    clearTimeout(tapFocusResetTimer)
    tapFocusResetTimer = null
  }
  if (focusRingTimer) {
    clearTimeout(focusRingTimer)
    focusRingTimer = null
  }
  focusRing.value.visible = false

  supportsZoom.value = false
  supportsTorch.value = false
  torchEnabled.value = false
  supportedFocusModes.value = []
  supportsPointsOfInterest.value = false
  supportsFocusDistance.value = false
  isManualFocus.value = false
  showFocusSlider.value = false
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

const AUXILIARY_LENS_RE =
  /ultra[\s-]?wide|0\.5x|macro|tele|telephoto|depth|tof|lidar|mono|bokeh|fisheye|\bir\b/i

function scoreBackCamera(device: MediaDeviceInfo, index: number): number {
  const label = (device.label || '').toLowerCase()
  let score = 100 - index

  if (AUXILIARY_LENS_RE.test(label)) {
    score -= 80
  }

  if (/\bcamera2?\s*0\b|^0[,:\s]|\bmain\b|\bprimary\b|\bstandard\b/i.test(label)) {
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

function getBackCameraCandidates(devices: MediaDeviceInfo[]): MediaDeviceInfo[] {
  const videoDevices = devices.filter((d) => d.kind === 'videoinput')
  if (videoDevices.length === 0) return []

  const backDevices = videoDevices.filter(
    (d) =>
      /back|rear|environment|sau/i.test(d.label) ||
      (d.label && !/front|user|trước|selfie|facetime/i.test(d.label))
  )
  const pool = backDevices.length > 0 ? backDevices : videoDevices

  return [...pool]
    .map((device, idx) => ({ device, score: scoreBackCamera(device, idx) }))
    .sort((a, b) => b.score - a.score)
    .map((item) => item.device)
}

function trackSupportsAutofocus(track: MediaStreamTrack | undefined): boolean {
  if (!track || typeof track.getCapabilities !== 'function') return false
  try {
    const caps = track.getCapabilities() as MediaTrackCapabilities & { focusMode?: string[] }
    const modes = caps?.focusMode ?? []
    return modes.includes('continuous') || modes.includes('single-shot')
  } catch {
    return false
  }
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

async function getUserMediaWithFallback(
  extraConstraints: MediaTrackConstraints
): Promise<MediaStream> {
  const presets: MediaTrackConstraints[] = [
    { ...extraConstraints, width: { min: 1280, ideal: 1920 }, height: { min: 720, ideal: 1080 } },
    { ...extraConstraints, width: { min: 640, ideal: 1280 }, height: { min: 480, ideal: 720 } },
    extraConstraints,
  ]

  let lastError: unknown
  for (const video of presets) {
    try {
      return await navigator.mediaDevices.getUserMedia({ video, audio: false })
    } catch (err) {
      lastError = err
      const name = err instanceof DOMException ? err.name : ''
      if (name !== 'OverconstrainedError' && name !== 'ConstraintNotSatisfiedError') {
        throw err
      }
    }
  }
  throw lastError
}

async function openBestCameraStream(preferredDeviceId?: string): Promise<MediaStream> {
  if (preferredDeviceId) {
    const stream = await getUserMediaWithFallback({
      deviceId: { exact: preferredDeviceId },
    })
    const idx = backCameras.value.findIndex((d) => d.deviceId === preferredDeviceId)
    if (idx >= 0) activeCameraIndex.value = idx
    return stream
  }

  let stream = await getUserMediaWithFallback({
    facingMode: { ideal: 'environment' },
  })

  try {
    const devices = await navigator.mediaDevices.enumerateDevices()
    const candidates = getBackCameraCandidates(devices)
    backCameras.value = candidates

    const currentTrack = stream.getVideoTracks()[0]
    const currentDeviceId = currentTrack?.getSettings().deviceId
    const currentLabel = (currentTrack?.label || '').toLowerCase()
    const currentHasAf = trackSupportsAutofocus(currentTrack)

    const matchedIdx = candidates.findIndex((d) => d.deviceId === currentDeviceId)
    if (matchedIdx >= 0) activeCameraIndex.value = matchedIdx

    // If the default environment camera already supports autofocus and is not an auxiliary lens, keep it.
    if (currentHasAf && !AUXILIARY_LENS_RE.test(currentLabel)) {
      return stream
    }

    for (let i = 0; i < candidates.length; i++) {
      const candidate = candidates[i]!
      if (!candidate.deviceId || candidate.deviceId === currentDeviceId) continue
      try {
        const candidateStream = await getUserMediaWithFallback({
          deviceId: { exact: candidate.deviceId },
        })
        const candidateTrack = candidateStream.getVideoTracks()[0]
        const candidateLabel = (candidateTrack?.label || candidate.label || '').toLowerCase()
        const candidateHasAf = trackSupportsAutofocus(candidateTrack)

        if (candidateHasAf && !AUXILIARY_LENS_RE.test(candidateLabel)) {
          stream.getTracks().forEach((t) => t.stop())
          activeCameraIndex.value = i
          return candidateStream
        }

        // If current stream was an auxiliary lens and this one is not, prefer it even without AF
        if (AUXILIARY_LENS_RE.test(currentLabel) && !AUXILIARY_LENS_RE.test(candidateLabel)) {
          stream.getTracks().forEach((t) => t.stop())
          stream = candidateStream
          activeCameraIndex.value = i
        } else {
          candidateStream.getTracks().forEach((t) => t.stop())
        }
      } catch {
        // Try next candidate
      }
    }
  } catch {
    // Keep the initial environment stream if device enumeration/upgrade fails
  }

  return stream
}

async function startScanner(preferredDeviceId?: string) {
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
      openBestCameraStream(preferredDeviceId),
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
          pointsOfInterest?: unknown
          focusDistance?: { min: number; max: number; step?: number }
          zoom?: { min: number; max: number; step: number }
          torch?: boolean
        }

        supportedFocusModes.value = capabilities?.focusMode ?? []
        supportsPointsOfInterest.value = Boolean(capabilities?.pointsOfInterest)

        if (
          capabilities?.focusDistance &&
          capabilities.focusDistance.max > capabilities.focusDistance.min &&
          supportedFocusModes.value.includes('manual')
        ) {
          supportsFocusDistance.value = true
          focusDistanceMin.value = capabilities.focusDistance.min
          focusDistanceMax.value = capabilities.focusDistance.max
          focusDistanceStep.value = capabilities.focusDistance.step || 0.05
          const settings = activeTrack.getSettings() as MediaTrackSettings & { focusDistance?: number }
          currentFocusDistance.value =
            typeof settings.focusDistance === 'number'
              ? settings.focusDistance
              : Number(((focusDistanceMin.value + focusDistanceMax.value) / 2).toFixed(2))
        }

        if (capabilities?.zoom && capabilities.zoom.max > capabilities.zoom.min) {
          supportsZoom.value = true
          zoomMin.value = capabilities.zoom.min
          zoomMax.value = capabilities.zoom.max
          // Android main sensors often have a ~10-15cm minimum focus distance; 1.5x zoom keeps barcodes sharp at natural distance.
          const defaultZoom = isAndroid && capabilities.zoom.max >= 1.5 ? 1.5 : 1
          currentZoom.value = Number(
            Math.min(capabilities.zoom.max, Math.max(defaultZoom, capabilities.zoom.min)).toFixed(1)
          )
        }

        if (capabilities?.torch) {
          supportsTorch.value = true
        }

        // Apply focusMode and zoom separately so one unsupported constraint never blocks the other
        if (supportedFocusModes.value.includes('continuous')) {
          try {
            await activeTrack.applyConstraints({
              advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
            })
          } catch {
            // Ignore focusMode apply error
          }
        } else if (supportedFocusModes.value.includes('single-shot')) {
          try {
            await activeTrack.applyConstraints({
              advanced: [{ focusMode: 'single-shot' } as MediaTrackConstraintSet],
            })
          } catch {
            // Ignore focusMode apply error
          }
        }

        if (supportsZoom.value && currentZoom.value > 1) {
          try {
            await activeTrack.applyConstraints({
              advanced: [{ zoom: currentZoom.value } as MediaTrackConstraintSet],
            })
          } catch {
            // Ignore zoom apply error
          }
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
  if (supportsZoom.value && !('zoom' in merged)) {
    merged.zoom = currentZoom.value
  }
  if (supportsTorch.value && torchEnabled.value && !('torch' in merged)) {
    merged.torch = true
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

function getNormalizedFocusPoint(e: MouseEvent, videoEl: HTMLVideoElement): { x: number; y: number } {
  const rect = videoEl.getBoundingClientRect()
  const vw = videoEl.videoWidth || rect.width
  const vh = videoEl.videoHeight || rect.height
  const scale = Math.max(rect.width / vw, rect.height / vh)
  const renderedW = vw * scale
  const renderedH = vh * scale
  const offsetX = (renderedW - rect.width) / 2
  const offsetY = (renderedH - rect.height) / 2
  const x = Math.min(1, Math.max(0, (e.clientX - rect.left + offsetX) / renderedW))
  const y = Math.min(1, Math.max(0, (e.clientY - rect.top + offsetY) / renderedH))
  return { x: Number(x.toFixed(3)), y: Number(y.toFixed(3)) }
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

  if (tapFocusResetTimer) {
    clearTimeout(tapFocusResetTimer)
    tapFocusResetTimer = null
  }

  isManualFocus.value = false

  const poi =
    supportsPointsOfInterest.value && videoRef.value
      ? [getNormalizedFocusPoint(e, videoRef.value)]
      : undefined

  try {
    if (supportedFocusModes.value.includes('single-shot')) {
      const constraint: Record<string, unknown> = { focusMode: 'single-shot' }
      if (poi) constraint.pointsOfInterest = poi
      try {
        await activeTrack.applyConstraints({
          advanced: [constraint as MediaTrackConstraintSet],
        })
      } catch {
        if (poi) {
          await activeTrack.applyConstraints({
            advanced: [{ focusMode: 'single-shot' } as MediaTrackConstraintSet],
          })
        }
      }

      if (supportedFocusModes.value.includes('continuous')) {
        tapFocusResetTimer = setTimeout(() => {
          tapFocusResetTimer = null
          activeTrack
            ?.applyConstraints({
              advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
            })
            .catch(() => {})
        }, TAP_FOCUS_LOCK_MS)
      }
    } else if (
      supportedFocusModes.value.includes('manual') &&
      supportedFocusModes.value.includes('continuous')
    ) {
      // Android Chrome often exposes ['continuous', 'manual'] without 'single-shot'.
      // Briefly switching to manual and back to continuous forces Camera2 HAL to re-run AF.
      const manualConstraint: Record<string, unknown> = { focusMode: 'manual' }
      if (supportsFocusDistance.value) {
        manualConstraint.focusDistance = currentFocusDistance.value
      }
      await activeTrack.applyConstraints({
        advanced: [manualConstraint as MediaTrackConstraintSet],
      })
      tapFocusResetTimer = setTimeout(() => {
        tapFocusResetTimer = null
        activeTrack
          ?.applyConstraints({
            advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
          })
          .catch(() => {})
      }, 180)
    } else if (supportedFocusModes.value.includes('continuous')) {
      const constraint: Record<string, unknown> = { focusMode: 'continuous' }
      if (poi) constraint.pointsOfInterest = poi
      await activeTrack.applyConstraints({
        advanced: [constraint as MediaTrackConstraintSet],
      })
    }
  } catch {
    // Ignore if device/browser does not support focusMode re-trigger
  }
}

async function switchBackCamera() {
  if (backCameras.value.length <= 1 || isStarting.value) return
  const nextIndex = (activeCameraIndex.value + 1) % backCameras.value.length
  const nextDevice = backCameras.value[nextIndex]
  if (!nextDevice?.deviceId) return
  activeCameraIndex.value = nextIndex
  await startScanner(nextDevice.deviceId)
}

async function applyManualFocusDistance(value: number) {
  currentFocusDistance.value = value
  isManualFocus.value = true
  if (!activeTrack || !supportsFocusDistance.value) return
  try {
    await activeTrack.applyConstraints({
      advanced: [{ focusMode: 'manual', focusDistance: value } as MediaTrackConstraintSet],
    })
  } catch {
    // Ignore unsupported manual focusDistance
  }
}

async function resetAutoFocus() {
  isManualFocus.value = false
  if (!activeTrack) return
  try {
    if (supportedFocusModes.value.includes('continuous')) {
      await activeTrack.applyConstraints({
        advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
      })
    } else if (supportedFocusModes.value.includes('single-shot')) {
      await activeTrack.applyConstraints({
        advanced: [{ focusMode: 'single-shot' } as MediaTrackConstraintSet],
      })
    }
  } catch {
    // Ignore unsupported focus reset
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

          <!-- Overlay Camera Controls (Switch Camera, Focus, Zoom & Torch) -->
          <div
            v-if="
              !isStarting &&
              !errorMessage &&
              (backCameras.length > 1 || supportsFocusDistance || supportsZoom || supportsTorch)
            "
            class="absolute bottom-2.5 right-2.5 flex items-center gap-1.5 z-10"
            @click.stop
          >
            <button
              v-if="backCameras.length > 1"
              type="button"
              @click="switchBackCamera"
              class="h-8 px-2.5 rounded-full bg-slate-900/70 hover:bg-slate-900/90 text-white text-xs font-bold backdrop-blur-xs border border-white/15 cursor-pointer transition-colors flex items-center gap-1"
              aria-label="Đổi camera sau"
            >
              <SwapOutlined class="text-xs" />
              <span>{{ activeCameraIndex + 1 }}/{{ backCameras.length }}</span>
            </button>
            <button
              v-if="supportsFocusDistance"
              type="button"
              @click="showFocusSlider = !showFocusSlider"
              class="h-8 px-2.5 rounded-full text-xs font-bold backdrop-blur-xs border cursor-pointer transition-colors flex items-center gap-1"
              :class="
                showFocusSlider || isManualFocus
                  ? 'bg-sky-400 text-slate-900 border-sky-300'
                  : 'bg-slate-900/70 hover:bg-slate-900/90 text-white border-white/15'
              "
              aria-label="Chỉnh nét"
            >
              <AimOutlined class="text-xs" />
              <span>{{ isManualFocus ? 'MF' : 'AF' }}</span>
            </button>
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

        <!-- Manual Focus Slider (Android fallback when AF is stubborn) -->
        <div
          v-if="!isStarting && !errorMessage && showFocusSlider && supportsFocusDistance"
          class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white border border-slate-200/80 shadow-xs"
        >
          <button
            type="button"
            @click="resetAutoFocus"
            class="px-2 py-1 rounded-lg text-[11px] font-bold cursor-pointer shrink-0 transition-colors"
            :class="
              !isManualFocus
                ? 'bg-sky-500 text-white'
                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
            "
          >
            AF
          </button>
          <input
            type="range"
            :min="focusDistanceMin"
            :max="focusDistanceMax"
            :step="focusDistanceStep"
            :value="currentFocusDistance"
            @input="applyManualFocusDistance(Number(($event.target as HTMLInputElement).value))"
            class="w-full accent-sky-500 cursor-pointer"
          />
          <span class="text-[11px] font-mono text-slate-500 shrink-0 w-10 text-right">
            {{ currentFocusDistance.toFixed(2) }}
          </span>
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
