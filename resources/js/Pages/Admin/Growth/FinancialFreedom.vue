<script setup>
import { ref, watch } from 'vue';
import RupiahInput from '@/Components/RupiahInput.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Wallet, Plus, Trash2, ShieldCheck, X } from '@lucide/vue';

const props = defineProps({
  month: String,
  default_date: String,
  categories: Object,
  records: Array,
  assets: Array,
  financial_goals: Array,
  metrics: Object,
});

const showRecordModal = ref(false);
const showAssetModal = ref(false);

const recordForm = useForm({
  type: 'income',
  category: 'salary',
  title: '',
  amount: '',
  record_date: props.default_date,
  notes: '',
});

const assetForm = useForm({
  name: '',
  asset_type: 'asset',
  category: 'emergency_fund',
  amount: '',
  valuation_date: props.default_date,
  notes: '',
});

watch(() => recordForm.type, type => { recordForm.category = Object.keys(props.categories[type])[0]; });
watch(() => props.month, () => {
  recordForm.record_date = props.default_date;
  assetForm.valuation_date = props.default_date;
});

const currency = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
});
const formatCurrency = val => currency.format(val || 0);

const changeMonth = (m) => {
  if (!m) return;
  router.get(route('admin.growth.finance'), { month: m }, { preserveScroll: true });
};

const submitRecord = () => {
  recordForm.post(route('admin.growth.finance.records.store'), {
    onSuccess: () => {
      recordForm.reset('title', 'amount', 'notes');
      showRecordModal.value = false;
    },
  });
};

const submitAsset = () => {
  assetForm.post(route('admin.growth.finance.assets.store'), {
    onSuccess: () => {
      assetForm.reset('name', 'amount', 'notes');
      showAssetModal.value = false;
    },
  });
};

const deleteRecord = (r) => {
  if (confirm(`Hapus transaksi "${r.title}"?`)) {
    router.delete(route('admin.growth.finance.records.destroy', r.id), { preserveScroll: true });
  }
};

const deleteAsset = (a) => {
  if (confirm(`Hapus item "${a.name}"?`)) {
    router.delete(route('admin.growth.finance.assets.destroy', a.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head title="Financial Freedom — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <Wallet class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Financial Freedom (Personal)</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1.5">
            <ShieldCheck class="w-3.5 h-3.5 text-emerald-600" />
            <span>Terpisah dari akuntansi perusahaan Synbarra. Fokus cashflow pribadi, tabungan, &amp; net worth.</span>
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <input type="month" :value="month" @change="changeMonth($event.target.value)" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-xs" />
          <button @click="showRecordModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">
            <Plus class="w-4 h-4" />
            <span>Catat Transaksi</span>
          </button>
          <button @click="showAssetModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold">
            <Plus class="w-4 h-4" />
            <span>Tambah Aset/Utang</span>
          </button>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 break-words">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
          <p class="text-[11px] uppercase text-slate-400 font-semibold">Income</p>
          <p class="text-lg font-extrabold text-emerald-600 mt-1">{{ formatCurrency(metrics.monthly_income) }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
          <p class="text-[11px] uppercase text-slate-400 font-semibold">Expenses</p>
          <p class="text-lg font-extrabold text-rose-600 mt-1">{{ formatCurrency(metrics.monthly_expenses) }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
          <p class="text-[11px] uppercase text-slate-400 font-semibold">Cashflow</p>
          <p class="text-lg font-extrabold text-slate-900 dark:text-white mt-1">{{ formatCurrency(metrics.monthly_cashflow) }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
          <p class="text-[11px] uppercase text-slate-400 font-semibold">Tabungan &amp; investasi / pendapatan</p>
          <p class="text-lg font-extrabold text-teal-600 dark:text-[#04D2C5] mt-1">{{ metrics.savings_rate }}%</p>
        </div>
        <div class="sm:col-span-2 xl:col-span-1 bg-[#01232B] text-white rounded-2xl p-4 border border-[#0A3B43]">
          <p class="text-[11px] uppercase text-[#00F1DE] font-semibold">Net Worth</p>
          <p class="text-lg font-extrabold mt-1">{{ formatCurrency(metrics.net_worth) }}</p>
        </div>
      </div>

      <!-- Transactions + Assets -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="min-w-0 lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <h2 class="text-sm font-bold mb-4">Transaksi Bulan {{ month }}</h2>
          <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
              <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-200 dark:border-slate-800">
                <tr>
                  <th class="py-2 pr-3">Tanggal</th>
                  <th class="py-2 pr-3">Judul</th>
                  <th class="py-2 pr-3">Kategori</th>
                  <th class="py-2 pr-3 text-right">Nominal</th>
                  <th class="py-2"></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="r in records" :key="r.id">
                  <td class="py-2.5 pr-3 text-slate-500 whitespace-nowrap">{{ r.record_date }}</td>
                  <td class="py-2.5 pr-3 font-semibold">{{ r.title }}</td>
                  <td class="py-2.5 pr-3 text-slate-500">{{ categories[r.type]?.[r.category] || r.category }}</td>
                  <td class="py-2.5 pr-3 text-right font-bold whitespace-nowrap" :class="r.type === 'expense' ? 'text-rose-600' : 'text-emerald-600'">
                    {{ r.type === 'expense' ? '-' : '+' }}{{ formatCurrency(r.amount) }}
                  </td>
                  <td class="py-2.5 text-right">
                    <button @click="deleteRecord(r)" class="p-1 text-slate-400 hover:text-rose-600"><Trash2 class="w-3.5 h-3.5" /></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="!records.length" class="text-xs text-slate-500 py-8 text-center">Belum ada transaksi di bulan ini.</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 space-y-4">
          <h2 class="text-sm font-bold">Aset &amp; Liabilitas</h2>
          <p class="text-xs text-slate-500">Valuasi sejak Januari hingga {{ month }}. Saldo tahun lalu tidak dibawa otomatis.</p>
          <p v-if="!assets.length" class="text-xs text-slate-500">Belum ada aset atau utang untuk periode ini.</p>
          <div class="space-y-2.5">
            <div v-for="a in assets" :key="a.id" class="flex flex-wrap gap-2 items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-xs break-words">
              <div>
                <p class="font-bold">{{ a.name }}</p>
                <p class="text-[10px] uppercase text-slate-400">{{ a.asset_type }} &bull; {{ a.category }} &bull; {{ a.valuation_date }}</p>
              </div>
              <div class="flex items-center gap-2">
                <span class="font-extrabold" :class="a.asset_type === 'liability' ? 'text-rose-600' : 'text-emerald-600'">
                  {{ formatCurrency(a.amount) }}
                </span>
                <button @click="deleteAsset(a)" class="text-slate-400 hover:text-rose-600"><Trash2 class="w-3.5 h-3.5" /></button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Record Modal -->
      <div v-if="showRecordModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showRecordModal = false">
        <form @submit.prevent="submitRecord" class="w-full max-w-md max-h-[90dvh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Catat Keuangan Pribadi</h3>
            <button type="button" @click="showRecordModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Tipe</label>
              <select v-model="recordForm.type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="income">Income</option>
                <option value="expense">Expense</option>
                <option value="savings">Savings</option>
                <option value="investment">Investment</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Kategori</label>
              <select v-model="recordForm.category" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option v-for="(label, key) in categories[recordForm.type]" :key="key" :value="key">{{ label }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Judul</label>
            <input v-model="recordForm.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="record-amount" class="block text-xs font-semibold mb-1">Nominal (IDR)</label>
              <RupiahInput id="record-amount" v-model="recordForm.amount" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Tanggal</label>
              <input v-model="recordForm.record_date" type="date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showRecordModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" :disabled="recordForm.processing" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan</button>
          </div>
          <p v-for="error in recordForm.errors" :key="error" role="alert" class="text-sm text-rose-600">{{ error }}</p>
        </form>
      </div>

      <!-- Asset Modal -->
      <div v-if="showAssetModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showAssetModal = false">
        <form @submit.prevent="submitAsset" class="w-full max-w-md max-h-[90dvh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Tambah Aset / Liabilitas</h3>
            <button type="button" @click="showAssetModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Nama</label>
            <input v-model="assetForm.name" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Jenis</label>
              <select v-model="assetForm.asset_type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="asset">Asset</option>
                <option value="liability">Liability (Utang)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Kategori</label>
              <input v-model="assetForm.category" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="asset-amount" class="block text-xs font-semibold mb-1">Nilai (IDR)</label>
              <RupiahInput id="asset-amount" v-model="assetForm.amount" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Tanggal Valuasi</label>
              <input v-model="assetForm.valuation_date" type="date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showAssetModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" :disabled="assetForm.processing" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan</button>
          </div>
          <p v-for="error in assetForm.errors" :key="error" role="alert" class="text-sm text-rose-600">{{ error }}</p>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
