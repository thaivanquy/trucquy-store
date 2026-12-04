<script setup lang="ts">
import { ref, watch, nextTick, onUnmounted } from 'vue'
import { Html5Qrcode, type CameraDevice } from 'html5-qrcode'
import {
  SyncOutlined,
  CheckCircleOutlined,
  WarningOutlined,
  CloseOutlined,
} from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { usePosStore } from '../stores/posStore'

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
const posStore = usePosStore()

const READER_ELEMENT_ID = 'pos-barcode-reader'
const DUPLICATE_COOLDOWN_MS = 1500

const isStarting = ref(false)
const errorMessage = ref<string>('')
const cameras = ref<CameraDevice[]>([])
const currentCameraIndex = ref(0)
const lastScannedCode = ref<string>('')
const scanStatus = ref<'idle' | 'success' | 'not_found'>('idle')

let scanner: Html5Qrcode | null = null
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
  if (!scanner) return
  const activeScanner = scanner
  scanner = null
  try {
    if (activeScanner.isScanning) {
      await activeScanner.stop()
    }
    activeScanner.clear()
  } catch {
    // Ignore cleanup errors when modal closes quickly
  }
}

async function handleDecodedText(decodedText: string) {
  const code = decodedText.trim()
  if (!code || isProcessing) return

  const now = Date.now()
  if (code === lastCode && now - lastScanAt < DUPLICATE_COOLDOWN_MS) {
    return
  }

  isProcessing = true
  lastCode = code
  lastScanAt = now
  lastScannedCode.value = code

  try {
    if (props.mode === 'single') {
      playBeep(true)
      if ('vibrate' in navigator) {
        navigator.vibrate(60)
      }
      emit('scanned', code)
      emit('update:open', false)
      return
    }

    const found = await posStore.handleBarcodeScan(code)
    scanStatus.value = found ? 'success' : 'not_found'
    playBeep(found)
    if (found && 'vibrate' in navigator) {
      navigator.vibrate(60)
    }
  } finally {
    isProcessing = false
  }
}

async function startScanner(cameraConstraint?: string | MediaTrackConstraints) {
  const token = ++sessionToken
  isStarting.value = true
  errorMessage.value = ''

  await stopScanner()
  await nextTick()

  if (!props.open || token !== sessionToken) {
    isStarting.value = false
    return
  }

  try {
    const devices = await Html5Qrcode.getCameras()
    if (token !== sessionToken || !props.open) return

    cameras.value = devices
    if (devices.length === 0) {
      errorMessage.value = t('pos.cameraNoDevice')
      isStarting.value = false
      return
    }

    const instance = new Html5Qrcode(READER_ELEMENT_ID, {
      verbose: false,
      useBarCodeDetectorIfSupported: true,
    })
    scanner = instance

    const targetCamera = cameraConstraint ?? { facingMode: 'environment' }

    await instance.start(
      targetCamera,
      {
        fps: 10,
        qrbox: (viewfinderWidth, viewfinderHeight) => {
          const width = Math.min(Math.floor(viewfinderWidth * 0.8), 320)
          const height = Math.min(Math.floor(viewfinderHeight * 0.55), 180)
          return { width: Math.max(width, 180), height: Math.max(height, 110) }
        },
        aspectRatio: 1.333,
        videoConstraints: {
          ...(typeof targetCamera === 'string'
            ? { deviceId: { exact: targetCamera } }
            : targetCamera),
          width: { ideal: 1280 },
          height: { ideal: 720 },
        },
      },
      handleDecodedText,
      () => {
        // Per-frame decode miss is expected; ignore
      }
    )

    if (token !== sessionToken || !props.open) {
      await stopScanner()
      return
    }

    try {
      const capabilities = instance.getRunningTrackCapabilities() as MediaTrackCapabilities & {
        focusMode?: string[]
      }
      if (capabilities?.focusMode?.includes('continuous')) {
        await instance.applyVideoConstraints({
          advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
        })
      }
    } catch {
      // Ignore if device/browser does not support focusMode constraint
    }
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

async function switchCamera() {
  if (cameras.value.length <= 1 || isStarting.value) return
  currentCameraIndex.value = (currentCameraIndex.value + 1) % cameras.value.length
  const nextCam = cameras.value[currentCameraIndex.value]
  if (nextCam) {
    await startScanner(nextCam.id)
  }
}

function closeModal() {
  emit('update:open', false)
}

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      lastScannedCode.value = ''
      scanStatus.value = 'idle'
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
  <a-modal
    :open="open"
    :title="null"
    :footer="null"
    :closable="false"
    :width="460"
    centered
    destroyOnClose
    @cancel="closeModal"
  >
    <div class="py-1 space-y-3">
      <!-- Header -->
      <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
        <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight !mb-0">
          {{ t('pos.cameraScannerTitle') }}
        </h3>
        <button
          type="button"
          @click="closeModal"
          class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
          :aria-label="t('pos.closeBtn')"
        >
          <CloseOutlined class="text-xs" />
        </button>
      </div>

      <!-- Camera Viewport -->
      <div class="relative rounded-2xl overflow-hidden bg-slate-900 min-h-[260px] flex items-center justify-center">
        <div :id="READER_ELEMENT_ID" class="w-full" />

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

      <!-- Last Scanned Feedback -->
      <div
        v-if="lastScannedCode"
        class="px-3 py-2 rounded-xl text-xs font-medium flex items-center gap-2 border"
        :class="
          scanStatus === 'success'
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
            : 'bg-amber-50 text-amber-700 border-amber-200'
        "
      >
        <CheckCircleOutlined v-if="scanStatus === 'success'" class="text-sm shrink-0" />
        <WarningOutlined v-else class="text-sm shrink-0" />
        <span v-if="scanStatus === 'success'" class="truncate">
          {{ t('pos.cameraLastScanned') }} <strong class="font-mono">{{ lastScannedCode }}</strong>
        </span>
        <span v-else class="truncate">
          {{ t('pos.cameraNotFound', { code: lastScannedCode }) }}
        </span>
      </div>

      <p v-if="mode === 'pos'" class="text-[11px] text-slate-400 text-center">
        {{ t('pos.cameraContinuousHint') }}
      </p>

      <!-- Actions -->
      <div class="flex items-center justify-between gap-2 pt-1">
        <button
          v-if="cameras.length > 1"
          type="button"
          @click="switchCamera"
          :disabled="isStarting"
          class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs flex items-center gap-1.5 transition-colors cursor-pointer disabled:opacity-50"
        >
          <SyncOutlined />
          <span>{{ t('pos.cameraSwitchBtn') }}</span>
        </button>
        <div v-else />

        <button
          type="button"
          @click="closeModal"
          class="px-5 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs shadow-md shadow-sky-500/25 transition-all cursor-pointer"
        >
          {{ t('pos.closeBtn') }}
        </button>
      </div>
    </div>
  </a-modal>
</template>
