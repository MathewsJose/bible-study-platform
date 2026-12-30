<template>
  <div ref="root" class="relative w-full">
    <button
      ref="trigger"
      type="button"
      role="combobox"
      :aria-label="ariaLabel"
      :aria-expanded="isOpen"
      :aria-controls="listboxId"
      :aria-activedescendant="isOpen ? optionId(activeIndex) : undefined"
      aria-haspopup="listbox"
      class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-rose-200 bg-white px-3 text-left text-sm font-semibold text-rose-900 transition-colors hover:border-rose-300 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-300 focus-visible:ring-offset-2 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-200 dark:hover:border-rose-700 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-900"
      @click="toggle"
      @keydown="onTriggerKeydown"
    >
      <span class="truncate">{{ selectedOption?.label ?? '' }}</span>
      <svg
        aria-hidden="true"
        class="h-4 w-4 shrink-0 text-rose-900 transition-transform dark:text-rose-200"
        :class="isOpen ? 'rotate-180' : ''"
        viewBox="0 0 20 20"
        fill="none"
      >
        <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" />
      </svg>
    </button>

    <div
      v-if="isOpen"
      :id="listboxId"
      ref="listbox"
      role="listbox"
      :aria-label="ariaLabel"
      class="absolute right-0 top-full z-50 mt-1 max-h-80 w-full min-w-max overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-slate-900"
    >
      <div v-for="group in normalizedGroups" :key="group.label" role="group" :aria-label="group.label || undefined">
        <div
          v-if="group.label"
          class="px-2.5 pb-1 pt-2 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500 first:pt-1 dark:text-slate-400"
        >
          {{ group.label }}
        </div>
        <button
          v-for="option in group.options"
          :id="optionId(option.index)"
          :key="option.index"
          type="button"
          role="option"
          :aria-selected="option.value === modelValue"
          tabindex="-1"
          class="block w-full rounded-lg px-2.5 py-2 text-left text-sm transition-colors"
          :class="optionClass(option)"
          @mouseenter="activeIndex = option.index"
          @mousedown.prevent
          @click="select(option)"
        >
          {{ option.label }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: '',
  },
  options: {
    type: Array,
    default: () => [],
  },
  groups: {
    type: Array,
    default: () => [],
  },
  ariaLabel: {
    type: String,
    required: true,
  },
});

const emit = defineEmits(['update:modelValue']);
const root = ref(null);
const trigger = ref(null);
const listbox = ref(null);
const isOpen = ref(false);
const activeIndex = ref(0);
const baseId = `reader-select-${useId()}`;

const normalizedGroups = computed(() => {
  const groups = props.groups.length
    ? props.groups.map((group) => ({ label: group.label, options: group.options ?? group.books ?? [] }))
    : [{ label: '', options: props.options }];
  let index = 0;

  return groups.map((group) => ({
    label: group.label || '',
    options: group.options.map((option) => {
      const normalized = typeof option === 'object'
        ? { label: String(option.label ?? option.value), value: option.value }
        : { label: String(option), value: option };

      return { ...normalized, index: index++ };
    }),
  }));
});

const flatOptions = computed(() => normalizedGroups.value.flatMap((group) => group.options));
const selectedOption = computed(() => flatOptions.value.find((option) => option.value === props.modelValue));

function optionId(index) {
  return `${baseId}-option-${index}`;
}

function optionClass(option) {
  const selected = option.value === props.modelValue;
  const active = option.index === activeIndex.value;

  if (selected && !active) return 'bg-rose-900 text-white';
  if (active) return 'bg-rose-100 text-rose-900 dark:bg-rose-950/70 dark:text-rose-100';
  return 'text-slate-700 hover:bg-rose-50 hover:text-rose-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-rose-100';
}

async function show(index = selectedOption.value?.index ?? 0) {
  if (!flatOptions.value.length) return;
  activeIndex.value = Math.max(0, Math.min(index, flatOptions.value.length - 1));
  isOpen.value = true;
  await nextTick();
  listbox.value?.querySelector(`#${optionId(activeIndex.value)}`)?.scrollIntoView({ block: 'nearest' });
}

function close(restoreFocus = false) {
  isOpen.value = false;
  if (restoreFocus) nextTick(() => trigger.value?.focus());
}

function toggle() {
  if (isOpen.value) {
    close();
    return;
  }

  void show();
}

function select(option) {
  emit('update:modelValue', option.value);
  close(true);
}

function moveActive(offset) {
  const lastIndex = flatOptions.value.length - 1;
  activeIndex.value = Math.max(0, Math.min(activeIndex.value + offset, lastIndex));
  listbox.value?.querySelector(`#${optionId(activeIndex.value)}`)?.scrollIntoView({ block: 'nearest' });
}

function onTriggerKeydown(event) {
  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault();
    if (!isOpen.value) {
      void show(event.key === 'ArrowDown' ? selectedOption.value?.index ?? 0 : (selectedOption.value?.index ?? 0));
    } else {
      moveActive(event.key === 'ArrowDown' ? 1 : -1);
    }
    return;
  }

  if (event.key === 'Home' && isOpen.value) {
    event.preventDefault();
    activeIndex.value = 0;
  } else if (event.key === 'End' && isOpen.value) {
    event.preventDefault();
    activeIndex.value = flatOptions.value.length - 1;
  } else if (event.key === 'Enter' || event.key === ' ') {
    event.preventDefault();
    if (isOpen.value) {
      const option = flatOptions.value[activeIndex.value];
      if (option) select(option);
    } else {
      void show();
    }
  } else if (event.key === 'Escape' && isOpen.value) {
    event.preventDefault();
    close(true);
  } else if (event.key === 'Tab' && isOpen.value) {
    close();
  }
}

function onDocumentPointerDown(event) {
  if (isOpen.value && !root.value?.contains(event.target)) close();
}

function onDocumentKeydown(event) {
  if (event.key === 'Escape' && isOpen.value) close(true);
}

watch(() => props.modelValue, () => {
  if (isOpen.value) activeIndex.value = selectedOption.value?.index ?? 0;
});

onMounted(() => {
  document.addEventListener('pointerdown', onDocumentPointerDown);
  document.addEventListener('keydown', onDocumentKeydown);
});

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocumentPointerDown);
  document.removeEventListener('keydown', onDocumentKeydown);
});
</script>
