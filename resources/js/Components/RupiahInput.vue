<script setup>
import { nextTick } from 'vue';

defineOptions({ inheritAttrs: false });
const model = defineModel({ type: [Number, String], default: '' });
const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const display = value => value === '' || value == null ? '' : formatter.format(value);

async function formatInput(event) {
  const input = event.target;
  const raw = input.value;
  const beforeCaret = raw.slice(0, input.selectionStart).replace(/\D/g, '').length;
  const digits = raw.replace(/\D/g, '');
  const valid = /^(?:Rp\s*)?[\d.\s]*$/i.test(raw) && digits.length <= 13
    && (event.inputType !== 'insertFromPaste' || !raw.includes('.') || /^(?:Rp\s*)?\d{1,3}(?:\.\d{3})+$/i.test(raw.trim()));
  if (valid) model.value = digits ? Number(digits) : '';
  await nextTick();
  input.value = display(model.value);
  let caret = 0;
  let remaining = beforeCaret;
  while (caret < input.value.length && remaining > 0) {
    if (/\d/.test(input.value[caret++])) remaining--;
  }
  input.setSelectionRange(caret, caret);
}
</script>

<template>
  <span class="relative block min-w-0">
    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-500 dark:text-slate-300">Rp</span>
    <input v-bind="$attrs" :value="display(model)" type="text" inputmode="numeric" autocomplete="off" placeholder="0" required
      class="w-full rounded-xl border-slate-300 pl-10 text-sm dark:border-slate-700 dark:bg-slate-800" @input="formatInput" />
  </span>
</template>