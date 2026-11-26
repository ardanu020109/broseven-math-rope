<script setup>
import { onMounted, reactive, ref } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import AppModal from '@/components/common/AppModal.vue';
import ConfirmDialog from '@/components/common/ConfirmDialog.vue';
import EmptyState from '@/components/common/EmptyState.vue';
import FormInput from '@/components/common/FormInput.vue';
import FormTextarea from '@/components/common/FormTextarea.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import ToggleSwitch from '@/components/common/ToggleSwitch.vue';
import { useApiErrors } from '@/composables/useApiErrors';
import { createFaq, deleteFaq, getFaqs, reorderFaqs, updateFaq } from '@/services/adminService';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();
const { errors, message, reset, capture } = useApiErrors();

const faqs = ref([]);
const loading = ref(true);
const loadError = ref('');

async function load() {
    loading.value = true;
    loadError.value = '';

    try {
        faqs.value = (await getFaqs()).data;
    } catch (e) {
        loadError.value = e.response?.data?.message ?? 'Gagal memuat FAQ.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);

/* ----- Tambah / ubah ----- */
const formOpen = ref(false);
const editing = ref(null);
const saving = ref(false);
const form = reactive({ question: '', answer: '', is_active: true });

function openCreate() {
    editing.value = null;
    Object.assign(form, { question: '', answer: '', is_active: true });
    reset();
    formOpen.value = true;
}

function openEdit(faq) {
    editing.value = faq;
    Object.assign(form, { question: faq.question, answer: faq.answer, is_active: faq.is_active });
    reset();
    formOpen.value = true;
}

async function submit() {
    reset();
    saving.value = true;

    try {
        const response = editing.value
            ? await updateFaq(editing.value.id, { ...form })
            : await createFaq({ ...form });

        toast.success(response.message);
        formOpen.value = false;
        await load();
    } catch (e) {
        capture(e);
    } finally {
        saving.value = false;
    }
}

/* ----- Hapus ----- */
const deleteTarget = ref(null);
const confirmOpen = ref(false);
const deleting = ref(false);

function askDelete(faq) {
    deleteTarget.value = faq;
    confirmOpen.value = true;
}

async function confirmDelete() {
    deleting.value = true;

    try {
        const response = await deleteFaq(deleteTarget.value.id);
        toast.success(response.message);
        confirmOpen.value = false;
        await load();
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Gagal menghapus FAQ.');
    } finally {
        deleting.value = false;
    }
}

/* ----- Urutan ----- */
async function move(index, direction) {
    const target = index + direction;

    if (target < 0 || target >= faqs.value.length) {
        return;
    }

    const list = [...faqs.value];
    [list[index], list[target]] = [list[target], list[index]];
    faqs.value = list;

    try {
        await reorderFaqs(list.map((faq) => faq.id));
    } catch {
        toast.error('Gagal menyimpan urutan. Memuat ulang...');
        await load();
    }
}
</script>

<template>
    <AdminLayout>
        <div class="page-head page-head--row">
            <div>
                <h1>Kelola FAQ</h1>
                <p>Atur pertanyaan yang tampil di landing page. Urutan di sini sama dengan urutan tampil.</p>
            </div>
            <button type="button" class="btn btn--danger btn--sm" @click="openCreate">+ Tambah FAQ</button>
        </div>

        <LoadingSpinner v-if="loading" />

        <div v-else-if="loadError" class="alert alert--error" role="alert">
            {{ loadError }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <EmptyState v-else-if="!faqs.length" title="Belum ada FAQ" description="Tambahkan pertanyaan pertama untuk ditampilkan di landing page." icon="❓">
            <button type="button" class="btn btn--primary btn--sm" @click="openCreate">Tambah FAQ</button>
        </EmptyState>

        <div v-else class="faq-admin">
            <article v-for="(faq, index) in faqs" :key="faq.id" class="faq-admin__item" :class="{ 'faq-admin__item--inactive': !faq.is_active }">
                <span class="step-editor__num">{{ index + 1 }}</span>

                <div>
                    <div class="faq-admin__q">{{ faq.question }}</div>
                    <div class="faq-admin__a">{{ faq.answer }}</div>
                    <span class="badge" :class="faq.is_active ? 'badge--success' : 'badge--muted'" style="margin-top: 0.5rem;">
                        {{ faq.is_active ? 'Tampil' : 'Disembunyikan' }}
                    </span>
                </div>

                <div class="faq-admin__actions">
                    <button type="button" class="icon-btn" :disabled="index === 0" aria-label="Naikkan" @click="move(index, -1)">↑</button>
                    <button type="button" class="icon-btn" :disabled="index === faqs.length - 1" aria-label="Turunkan" @click="move(index, 1)">↓</button>
                    <button type="button" class="btn btn--outline btn--sm" @click="openEdit(faq)">Ubah</button>
                    <button type="button" class="btn btn--outline-danger btn--sm" @click="askDelete(faq)">Hapus</button>
                </div>
            </article>
        </div>

        <AppModal v-model="formOpen" :title="editing ? 'Ubah FAQ' : 'Tambah FAQ'" size="lg">
            <form id="faq-form" class="form" novalidate @submit.prevent="submit">
                <div v-if="message" class="alert alert--error" role="alert">{{ message }}</div>
                <FormInput v-model="form.question" label="Pertanyaan" :error="errors.question" required />
                <FormTextarea v-model="form.answer" label="Jawaban" :rows="5" :maxlength="2000" :error="errors.answer" />
                <ToggleSwitch v-model="form.is_active" label="Tampilkan di landing page" />
            </form>

            <template #footer>
                <button type="button" class="btn btn--outline btn--sm" :disabled="saving" @click="formOpen = false">Batal</button>
                <button type="submit" form="faq-form" class="btn btn--primary btn--sm" :class="{ 'btn--loading': saving }" :disabled="saving">
                    Simpan
                </button>
            </template>
        </AppModal>

        <ConfirmDialog
            v-model="confirmOpen"
            title="Hapus FAQ?"
            :message="`FAQ &quot;${deleteTarget?.question ?? ''}&quot; akan dihapus permanen.`"
            confirm-text="Ya, hapus"
            danger
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>