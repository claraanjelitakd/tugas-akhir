<!--
  Halaman: Master Perguruan Tinggi (Superadmin)
  File: resources/js/Pages/SuperAdmin/PerguruanTinggi/Index.vue
  Fungsi: CRUD data referensi perguruan tinggi (ref_perguruan_tinggi) untuk F18B.
-->
<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Sidebar from '../Components/Sidebar.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', kode_provinsi: '' }) },
    provinces: { type: Array, default: () => [] },
    kabupatens: { type: Array, default: () => [] },
    negaras: { type: Array, default: () => [] },
});

const search = ref(props.filters.search || '');
const filterProvinsi = ref(props.filters.kode_provinsi || '');
const showModal = ref(false);
const editingItem = ref(null);

const form = useForm({
    kode_pt: '',
    nama_pt: '',
    singkatan: '',
    status_pt: 'Aktif',
    kode_negara: 'ID',
    kode_provinsi: '',
    kode_kabupaten: '',
    is_active: true,
});

// Daftar kabupaten terfilter sesuai provinsi yang dipilih di modal
const filteredModalKabupatens = computed(() => {
    if (!form.kode_provinsi) return [];
    return (props.kabupatens || []).filter((k) => String(k.kode_provinsi) === String(form.kode_provinsi));
});

const applySearch = () => {
    router.get(
        '/superadmin/perguruan-tinggi',
        { search: search.value, kode_provinsi: filterProvinsi.value },
        { preserveState: true, replace: true },
    );
};

const openCreateModal = () => {
    editingItem.value = null;
    form.reset();
    form.status_pt = 'Aktif';
    form.kode_negara = 'ID';
    form.kode_provinsi = '';
    form.kode_kabupaten = '';
    form.is_active = true;
    showModal.value = true;
};

const openEditModal = (item) => {
    editingItem.value = item;
    form.kode_pt = item.kode_pt || '';
    form.nama_pt = item.nama_pt || '';
    form.singkatan = item.singkatan || '';
    form.status_pt = item.status_pt || 'Aktif';
    form.kode_negara = item.kode_negara || 'ID';
    form.kode_provinsi = item.kode_provinsi || '';
    form.kode_kabupaten = item.kode_kabupaten || '';
    form.is_active = Boolean(item.is_active);
    showModal.value = true;
};

const submitForm = () => {
    if (editingItem.value) {
        form.put(`/superadmin/perguruan-tinggi/${editingItem.value.id}`, {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post('/superadmin/perguruan-tinggi', {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
};

const deleteItem = (item) => {
    if (! confirm(`Hapus perguruan tinggi "${item.nama_pt}"?`)) return;
    router.delete(`/superadmin/perguruan-tinggi/${item.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Master Perguruan Tinggi" />
    <!-- Samakan shell layout dengan Master Perusahaan: offset sidebar lg:pl-72, header #0D542B, dan main -mt-10 -->
    <div class="min-h-screen bg-[#F8FAFC] text-slate-800 font-sans flex">
        <Sidebar active-menu="perguruan-tinggi" />

        <div class="flex-1 flex flex-col min-w-0 lg:pl-72">
            <header class="admin-page-header bg-[#0D542B] text-white pt-8 pb-16 px-4 sm:px-6 lg:px-8 border-b border-emerald-900/40">
                <div class="w-full flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Master Perguruan Tinggi</h1>
                        <p class="text-sm text-emerald-100/90 mt-1">
                            Referensi perguruan tinggi beserta pemetaan wilayah untuk pilihan studi lanjut alumni (F18B).
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="openCreateModal"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white text-[#0D542B] text-sm font-bold hover:bg-emerald-50 transition-colors shadow-xs shrink-0"
                    >
                        + Tambah Perguruan Tinggi
                    </button>
                </div>
            </header>

            <main class="admin-page-main w-full -mt-10 px-4 sm:px-6 lg:px-8 space-y-6 pb-12">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-col sm:flex-row gap-3">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama perguruan tinggi, kode PT, atau singkatan..."
                        @keyup.enter="applySearch"
                        class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                    />
                    <select
                        v-model="filterProvinsi"
                        @change="applySearch"
                        class="sm:w-60 rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-[#0D542B] focus:ring-1 focus:ring-[#0D542B] outline-none"
                    >
                        <option value="">Semua Provinsi</option>
                        <option v-for="prov in provinces" :key="prov.kode_provinsi" :value="prov.kode_provinsi">
                            {{ prov.nama_provinsi }}
                        </option>
                    </select>
                    <button
                        type="button"
                        @click="applySearch"
                        class="px-5 py-2 rounded-xl bg-[#0D542B] text-white text-sm font-semibold hover:bg-[#093d1f] transition-colors"
                    >
                        Cari
                    </button>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[720px] text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase">
                                    <th class="py-3 px-4 font-semibold">Kode PT</th>
                                    <th class="py-3 px-4 font-semibold">Nama Perguruan Tinggi</th>
                                    <th class="py-3 px-4 font-semibold">Singkatan</th>
                                    <th class="py-3 px-4 font-semibold">Wilayah</th>
                                    <th class="py-3 px-4 font-semibold">Status</th>
                                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in items.data" :key="item.id" class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4 font-mono text-xs text-slate-600">{{ item.kode_pt || '-' }}</td>
                                    <td class="py-3 px-4 font-medium text-slate-900">{{ item.nama_pt }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ item.singkatan || '-' }}</td>
                                    <td class="py-3 px-4 text-xs text-slate-600">
                                        <span v-if="item.provinsi || item.kabupaten">
                                            {{ [item.kabupaten?.nama_kabupaten, item.provinsi?.nama_provinsi].filter(Boolean).join(', ') }}
                                        </span>
                                        <span v-else class="text-slate-400">{{ item.kode_negara && item.kode_negara !== 'ID' ? item.kode_negara : '-' }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span
                                            class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium"
                                            :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                        >
                                            {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right space-x-2 whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="openEditModal(item)"
                                            class="text-xs font-semibold text-[#0D542B] hover:underline"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteItem(item)"
                                            class="text-xs font-semibold text-rose-600 hover:underline"
                                        >
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="!items.data || items.data.length === 0">
                                    <td colspan="6" class="py-8 text-center text-slate-400">
                                        Tidak ada data perguruan tinggi yang sesuai.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="items.links && items.links.length > 3" class="p-4 border-t border-slate-100 flex flex-wrap gap-1.5 justify-end">
                        <template v-for="(link, idx) in items.links" :key="idx">
                            <button
                                v-if="link.url"
                                type="button"
                                @click="router.get(link.url, {}, { preserveState: true })"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium border"
                                :class="link.active ? 'bg-[#0D542B] text-white border-[#0D542B]' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </main>
        </div>

            <!-- Modal Tambah / Edit -->
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ editingItem ? 'Edit Perguruan Tinggi' : 'Tambah Perguruan Tinggi' }}
                    </h2>
                    <form @submit.prevent="submitForm" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode PT (Opsional)</label>
                            <input v-model="form.kode_pt" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
                            <p v-if="form.errors.kode_pt" class="text-xs text-rose-600 mt-1">{{ form.errors.kode_pt }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perguruan Tinggi *</label>
                            <input v-model="form.nama_pt" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
                            <p v-if="form.errors.nama_pt" class="text-xs text-rose-600 mt-1">{{ form.errors.nama_pt }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Singkatan (Opsional)</label>
                            <input v-model="form.singkatan" type="text" placeholder="Contoh: UGM, ITB, UKDW" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Negara</label>
                            <select
                                v-model="form.kode_negara"
                                @change="if (form.kode_negara !== 'ID') { form.kode_provinsi = ''; form.kode_kabupaten = ''; }"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"
                            >
                                <option v-for="neg in negaras" :key="neg.kode_negara" :value="neg.kode_negara">
                                    {{ neg.nama_negara }}
                                </option>
                            </select>
                        </div>
                        <div v-if="(form.kode_negara || 'ID') === 'ID'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Provinsi</label>
                                <select
                                    v-model="form.kode_provinsi"
                                    @change="form.kode_kabupaten = ''"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"
                                >
                                    <option value="">-- Pilih Provinsi --</option>
                                    <option v-for="prov in provinces" :key="prov.kode_provinsi" :value="prov.kode_provinsi">
                                        {{ prov.nama_provinsi }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kabupaten/Kota</label>
                                <select
                                    v-model="form.kode_kabupaten"
                                    :disabled="!form.kode_provinsi"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white disabled:bg-slate-100"
                                >
                                    <option value="">-- Pilih Kabupaten/Kota --</option>
                                    <option v-for="kab in filteredModalKabupatens" :key="kab.kode_kabupaten" :value="kab.kode_kabupaten">
                                        {{ kab.nama_kabupaten }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <input id="pt_active" v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-[#0D542B]" />
                            <label for="pt_active" class="text-sm text-slate-700">Aktif ditampilkan di pilihan alumni</label>
                        </div>
                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700">
                                Batal
                            </button>
                            <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-[#0D542B] text-white text-sm font-semibold">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
    </div>
</template>
