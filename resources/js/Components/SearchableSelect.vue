<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, useId, watch } from 'vue';
import { Check, ChevronDown, Search } from '@lucide/vue';

const props = defineProps({
  options: { type: Array, required: true },
  label: { type: String, required: true },
  placeholder: { type: String, default: 'Pilih' },
  required: Boolean,
  disabled: Boolean,
});
const value = defineModel({ type: [Number, String], default: '' });
const emit = defineEmits(['change']);
const id = useId();
const open = ref(false);
const query = ref('');
const active = ref(0);
const trigger = ref(null);
const search = ref(null);
const list = ref(null);
const root = ref(null);
function outside(event) {
  if (!root.value?.contains(event.target)) open.value = false;
}
onMounted(() => document.addEventListener('pointerdown', outside));
onUnmounted(() => document.removeEventListener('pointerdown', outside));
const matches = computed(() => {
  const terms = query.value.trim().toLocaleLowerCase('id-ID').split(/\s+/);
  const options = props.options.filter(item => {
    const text = item.label.toLocaleLowerCase('id-ID');
    return terms.every(term => text.includes(term));
  });
  return !props.required && !query.value.trim() ? [{ id: '', label: props.placeholder }, ...options] : options;
});
const selected = computed(() => props.options.find(item => item.id === value.value));

function close() {
  open.value = false;
  trigger.value?.focus();
}

async function show() {
  if (props.disabled) return;
  query.value = '';
  open.value = true;
  active.value = Math.max(0, matches.value.findIndex(item => item.id === value.value));
  await nextTick();
  search.value?.focus();
  list.value?.children[active.value]?.scrollIntoView({ block: 'nearest' });
}

function choose(item) {
  if (!item) return;
  value.value = item.id;
  close();
  emit('change', item.id);
}

function navigate(event) {
  if (event.isComposing) return;
  if (event.key === 'Escape') {
    event.preventDefault();
    event.stopPropagation();
    close();
  } else if (event.key === 'Enter') {
    event.preventDefault();
    choose(matches.value[active.value]);
  } else if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
    event.preventDefault();
    active.value = Math.max(0, Math.min(matches.value.length - 1, active.value + (event.key === 'ArrowDown' ? 1 : -1)));
    list.value?.children[active.value]?.scrollIntoView({ block: 'nearest' });
  }
}

watch(query, () => {
  active.value = 0;
  if (list.value) list.value.scrollTop = 0;
});
</script>

<template>
  <div ref="root" class="min-w-0 text-sm font-normal" @focusout="!$event.currentTarget.contains($event.relatedTarget) && (open = false)">
    <button ref="trigger" type="button" :disabled="disabled" :aria-label="label" :aria-expanded="open" aria-haspopup="listbox"
      class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-left dark:border-slate-700 dark:bg-slate-800 disabled:opacity-60"
      @click="open ? close() : show()" @keydown.down.prevent="show">
      <span class="truncate">{{ selected?.label || placeholder }}</span><ChevronDown class="h-4 w-4 shrink-0" />
    </button>
    <div v-if="open" class="mt-1 rounded-xl border border-slate-200 bg-white p-2 shadow-md dark:border-slate-700 dark:bg-slate-900">
      <div class="flex items-center gap-2"><Search class="h-4 w-4 shrink-0 text-slate-400" />
        <input ref="search" v-model="query" role="combobox" aria-expanded="true" aria-autocomplete="list" :aria-controls="id"
          :aria-activedescendant="matches.length ? `${id}-${active}` : undefined" :aria-label="`Cari ${label}`" autocomplete="off"
          class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm dark:bg-slate-800" placeholder="Ketik untuk mencari…" @keydown="navigate" />
      </div>
      <ul :id="id" ref="list" role="listbox" :aria-label="label" class="mt-1 max-h-48 overflow-y-auto overscroll-contain">
        <li v-for="(item, index) in matches" :id="`${id}-${index}`" :key="item.id" role="option" :aria-selected="item.id === value"
          class="flex cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 break-words" :class="active === index ? 'bg-teal-50 text-teal-900 dark:bg-teal-900 dark:text-white' : ''"
          @mousedown.prevent @click="choose(item)" @mousemove="active = index">
          <span class="min-w-0">{{ item.label }}</span><Check v-if="item.id === value" class="h-4 w-4 shrink-0" />
        </li>
      </ul>
      <p v-if="!matches.length" class="p-2 text-slate-500">Tidak ada hasil.</p>
    </div>
  </div>
</template>