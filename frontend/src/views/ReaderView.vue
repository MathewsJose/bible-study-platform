<template>
  <div class="flex min-h-0 flex-1 flex-col">
    <section class="reader-columns min-h-0 flex-1" :style="gridStyle">
      <div class="xl:min-h-0" :class="showHistorical ? 'min-w-0 xl:h-full' : 'flex justify-center xl:items-start'">
        <HistoricalPanel
          v-if="!fullScreenHistorical"
          v-show="showHistorical"
          @collapse="collapseHistorical"
          @toggle-fullscreen="fullScreenHistorical = true"
        />
        <button
          v-if="!showHistorical"
          type="button"
          class="panel-surface soft-ring flex h-11 w-11 items-center justify-center rounded-xl text-rose-900 transition hover:bg-rose-50 dark:text-rose-200 dark:hover:bg-rose-950/40"
          aria-label="Expand Historical Context"
          aria-controls="historical-context-panel"
          title="Expand Historical Context"
          @click="showHistorical = true"
        >
          <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5">
            <path d="m8 4 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
      </div>
      <div
        v-show="showHistorical"
        class="reader-column-resizer"
        role="separator"
        aria-orientation="vertical"
        aria-label="Resize Historical Context panel"
        :aria-valuemin="minPanelWidth"
        :aria-valuemax="maxPanelWidth"
        :aria-valuenow="historicalWidth"
        :aria-disabled="!showHistorical"
        :tabindex="showHistorical ? 0 : -1"
        :data-resizing="resizeState?.side === 'historical'"
        @pointerdown="startResize('historical', $event)"
        @pointermove="moveResize($event)"
        @pointerup="stopResize($event)"
        @pointercancel="stopResize($event)"
        @keydown="resizeWithKeyboard('historical', $event)"
      />
      <BibleReader :wide="!showHistorical || !showTeachings" />
      <div
        v-show="showTeachings"
        class="reader-column-resizer"
        role="separator"
        aria-orientation="vertical"
        aria-label="Resize Church Teachings panel"
        :aria-valuemin="minPanelWidth"
        :aria-valuemax="maxPanelWidth"
        :aria-valuenow="teachingsWidth"
        :aria-disabled="!showTeachings"
        :tabindex="showTeachings ? 0 : -1"
        :data-resizing="resizeState?.side === 'teachings'"
        @pointerdown="startResize('teachings', $event)"
        @pointermove="moveResize($event)"
        @pointerup="stopResize($event)"
        @pointercancel="stopResize($event)"
        @keydown="resizeWithKeyboard('teachings', $event)"
      />
      <div class="xl:min-h-0" :class="showTeachings ? 'min-w-0 xl:h-full' : 'flex justify-center xl:items-start'">
        <TeachingPanel
          v-if="!fullScreenTeachings"
          v-show="showTeachings"
          @collapse="collapseTeachings"
          @toggle-fullscreen="fullScreenTeachings = true"
        />
        <button
          v-if="!showTeachings"
          type="button"
          class="panel-surface soft-ring flex h-11 w-11 items-center justify-center rounded-xl text-rose-900 transition hover:bg-rose-50 dark:text-rose-200 dark:hover:bg-rose-950/40"
          aria-label="Expand Church Teachings"
          aria-controls="church-teachings-panel"
          title="Expand Church Teachings"
          @click="showTeachings = true"
        >
          <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5">
            <path d="m12 4-6 6 6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
      </div>
    </section>

    <div
      v-if="fullScreenHistorical"
      class="fixed inset-0 z-[70] overflow-y-auto bg-slate-950/40 p-3 sm:p-4"
      role="dialog"
      aria-modal="true"
      aria-label="Historical Context full screen"
      @keydown.esc="fullScreenHistorical = false"
    >
      <HistoricalPanel
        :fullscreen="true"
        @collapse="collapseHistorical"
        @toggle-fullscreen="fullScreenHistorical = false"
      />
    </div>
    <div
      v-if="fullScreenTeachings"
      class="fixed inset-0 z-[70] overflow-y-auto bg-slate-950/40 p-3 sm:p-4"
      role="dialog"
      aria-modal="true"
      aria-label="Church Teachings full screen"
      @keydown.esc="fullScreenTeachings = false"
    >
      <TeachingPanel
        :fullscreen="true"
        @collapse="collapseTeachings"
        @toggle-fullscreen="fullScreenTeachings = false"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import HistoricalPanel from '../components/panels/HistoricalPanel.vue';
import TeachingPanel from '../components/panels/TeachingPanel.vue';
import BibleReader from '../components/bible/BibleReader.vue';
import { useReaderData } from '../composables/useReaderData';

useReaderData();

const showHistorical = ref(true);
const showTeachings = ref(true);
const fullScreenHistorical = ref(false);
const fullScreenTeachings = ref(false);

function collapseHistorical() {
  showHistorical.value = false;
  fullScreenHistorical.value = false;
}

function collapseTeachings() {
  showTeachings.value = false;
  fullScreenTeachings.value = false;
}

const minPanelWidth = 220;
const maxPanelWidth = 560;
const historicalWidth = ref(320);
const teachingsWidth = ref(320);
const resizeState = ref(null);

const gridStyle = computed(() => ({
  '--historical-column': showHistorical.value ? `${historicalWidth.value}px` : '44px',
  '--historical-resizer-width': showHistorical.value ? '12px' : '0px',
  '--teachings-column': showTeachings.value ? `${teachingsWidth.value}px` : '44px',
  '--teachings-resizer-width': showTeachings.value ? '12px' : '0px',
}));

function setPanelWidth(side, nextWidth) {
  const width = Math.max(minPanelWidth, Math.min(maxPanelWidth, nextWidth));
  if (side === 'historical') {
    historicalWidth.value = width;
  } else {
    teachingsWidth.value = width;
  }
}

function startResize(side, event) {
  if (event.button !== 0 || (side === 'historical' && !showHistorical.value) || (side === 'teachings' && !showTeachings.value)) {
    return;
  }

  resizeState.value = {
    side,
    startX: event.clientX,
    startWidth: side === 'historical' ? historicalWidth.value : teachingsWidth.value,
  };
  event.currentTarget.setPointerCapture(event.pointerId);
  event.preventDefault();
}

function moveResize(event) {
  if (!resizeState.value) return;

  const direction = resizeState.value.side === 'historical' ? 1 : -1;
  setPanelWidth(
    resizeState.value.side,
    resizeState.value.startWidth + (event.clientX - resizeState.value.startX) * direction,
  );
}

function stopResize(event) {
  if (event.currentTarget.hasPointerCapture?.(event.pointerId)) {
    event.currentTarget.releasePointerCapture(event.pointerId);
  }
  resizeState.value = null;
}

function resizeWithKeyboard(side, event) {
  const currentWidth = side === 'historical' ? historicalWidth.value : teachingsWidth.value;
  const direction = side === 'historical' ? 1 : -1;
  let nextWidth;

  if (event.key === 'ArrowRight') nextWidth = currentWidth + direction * 20;
  else if (event.key === 'ArrowLeft') nextWidth = currentWidth - direction * 20;
  else if (event.key === 'Home') nextWidth = minPanelWidth;
  else if (event.key === 'End') nextWidth = maxPanelWidth;
  else return;

  event.preventDefault();
  setPanelWidth(side, nextWidth);
}
</script>
