<script setup>
import { onMounted, reactive, ref } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import FormInput from '@/components/common/FormInput.vue';
import FormSelect from '@/components/common/FormSelect.vue';
import FormTextarea from '@/components/common/FormTextarea.vue';
import ImageUploadField from '@/components/common/ImageUploadField.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import ToggleSwitch from '@/components/common/ToggleSwitch.vue';
import { useApiErrors } from '@/composables/useApiErrors';
import { deleteSettingImage, getSettings, saveSettings, uploadSettingImage } from '@/services/adminService';
import { useSiteStore } from '@/stores/site';
import { useToastStore } from '@/stores/toast';

const FIELDS = [
    'site_name', 'site_tagline', 'site_description', 'contact_email',
    'hero_title', 'hero_subtitle', 'hero_button_text', 'hero_button_url',
    'about_title', 'about_description', 'about_extra',
    'operations_title', 'operations_description',
    'how_title', 'how_description', 'how_steps',
    'appearance_show_floating_symbols', 'appearance_show_hero_preview',
    'appearance_hero_style', 'appearance_section_tone',
];

const IMAGE_FIELDS = {
    logo_url: 'logo_path',
    favicon_url: 'favicon_path',
    hero_image_url: 'hero_image_path',
};

const TAB_PREFIXES = [
    ['site_', 'general'], ['contact_', 'general'], ['hero_', 'hero'],
    ['about_', 'about'], ['operations_', 'about'], ['how_', 'how'], ['appearance_', 'appearance'],
];

const tabs = [
    { id: 'general', label: 'Umum' },
    { id: 'hero', label: 'Hero' },
    { id: 'about', label: 'Tentang & Operasi' },
    { id: 'how', label: 'Cara Bermain' },
    { id: 'appearance', label: 'Tampilan' },
];

const heroStyles = [
    { value: 'gradient', label: 'Gradient navy-biru (klasik)' },
    { value: 'aurora', label: 'Aurora (lebih dinamis)' },
];

const sectionTones = [
    { value: 'light', label: 'Abu kebiruan lembut' },
    { value: 'cyan', label: 'Cyan lembut' },
    { value: 'white', label: 'Putih polos' },
];

const site = useSiteStore();
const toast = useToastStore();
const { errors, message, reset, capture } = useApiErrors();

const activeTab = ref('general');
const form = reactive({});
const images = reactive({ logo_url: null, favicon_url: null, hero_image_url: null });
const imageErrors = reactive({ logo_url: '', favicon_url: '', hero_image_url: '' });
const imageBusy = reactive({ logo_url: false, favicon_url: false, hero_image_url: false });

const loading = ref(true);
const loadError = ref('');
const saving = ref(false);

function fill(data) {
    FIELDS.forEach((key) => {
        form[key] = key === 'how_steps'
            ? data[key].map((step) => ({ title: step.title ?? '', description: step.description ?? '' }))
            : data[key];
    });

    Object.keys(images).forEach((key) => {
        images[key] = data[key] ?? null;
    });
}

async function load() {
    loading.value = true;
    loadError.value = '';

    try {
        fill((await getSettings()).data);
    } catch (e) {
        loadError.value = e.response?.data?.message ?? 'Gagal memuat pengaturan.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);

function focusFirstErrorTab() {
    const firstKey = Object.keys(errors.value)[0];
    const match = TAB_PREFIXES.find(([prefix]) => firstKey?.startsWith(prefix));

    if (match) {
        activeTab.value = match[1];
    }
}

async function save() {
    reset();
    saving.value = true;

    try {
        const payload = {};
        FIELDS.forEach((key) => {
            payload[key] = form[key];
        });

        const response = await saveSettings(payload);
        fill(response.data);
        site.applySettings(response.data);
        toast.success(response.message);
    } catch (e) {
        capture(e);

        if (e.response?.status === 422) {
            focusFirstErrorTab();
            toast.error('Periksa kembali isian yang belum benar.');
        } else {
            toast.error(message.value);
        }
    } finally {
        saving.value = false;
    }
}

async function uploadImage(urlKey, file) {
    imageErrors[urlKey] = '';
    imageBusy[urlKey] = true;

    try {
        const response = await uploadSettingImage(IMAGE_FIELDS[urlKey], file);
        images[urlKey] = response.data[urlKey];
        site.applySettings({ ...(site.settings ?? {}), [urlKey]: response.data[urlKey] });
        toast.success(response.message);
    } catch (e) {
        imageErrors[urlKey] = e.response?.data?.errors?.image?.[0] ?? e.response?.data?.message ?? 'Gagal mengunggah gambar.';
    } finally {
        imageBusy[urlKey] = false;
    }
}

async function removeImage(urlKey) {
    imageErrors[urlKey] = '';
    imageBusy[urlKey] = true;

    try {
        const response = await deleteSettingImage(IMAGE_FIELDS[urlKey]);
        images[urlKey] = response.data[urlKey];
        site.applySettings({ ...(site.settings ?? {}), [urlKey]: response.data[urlKey] });
        toast.success(response.message);
    } catch (e) {
        imageErrors[urlKey] = e.response?.data?.message ?? 'Gagal menghapus gambar.';
    } finally {
        imageBusy[urlKey] = false;
    }
}

/* ----- Editor langkah ----- */
function addStep() {
    if (form.how_steps.length < 10) {
        form.how_steps.push({ title: '', description: '' });
    }
}

function removeStep(index) {
    if (form.how_steps.length > 1) {
        form.how_steps.splice(index, 1);
    }
}

function moveStep(index, direction) {
    const target = index + direction;

    if (target < 0 || target >= form.how_steps.length) {
        return;
    }

    const list = [...form.how_steps];
    [list[index], list[target]] = [list[target], list[index]];
    form.how_steps = list;
}
</script>

<template>
    <AdminLayout>
        <div class="page-head">
            <h1>Pengaturan Website</h1>
            <p>Kelola konten landing page. Palet warna utama BroSeven! bersifat tetap.</p>
        </div>

        <LoadingSpinner v-if="loading" />

        <div v-else-if="loadError" class="alert alert--error" role="alert">
            {{ loadError }}
            <button type="button" class="link" @click="load">Coba lagi</button>
        </div>

        <form v-else novalidate @submit.prevent="save">
            <div class="tabs scroll-thin" role="tablist">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    class="tab"
                    :class="{ 'tab--active': activeTab === tab.id }"
                    :aria-selected="activeTab === tab.id"
                    @click="activeTab = tab.id"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div v-if="message" class="alert alert--error" role="alert" style="margin-bottom: 1rem;">{{ message }}</div>

            <!-- Umum -->
            <section v-show="activeTab === 'general'" class="card settings-panel">
                <h2 class="card__title">Pengaturan umum</h2>
                <FormInput v-model="form.site_name" label="Nama website" :error="errors.site_name" required />
                <FormInput v-model="form.site_tagline" label="Tagline" :error="errors.site_tagline" />
                <FormTextarea v-model="form.site_description" label="Deskripsi website" :rows="3" :maxlength="300" :error="errors.site_description" hint="Dipakai sebagai deskripsi untuk mesin pencari." />
                <FormInput v-model="form.contact_email" label="Email kontak" type="email" :error="errors.contact_email" />

                <ImageUploadField
                    label="Logo"
                    hint="JPG, PNG, atau WEBP. Maksimal 2 MB. Jika kosong, ikon bawaan dipakai."
                    :url="images.logo_url"
                    :loading="imageBusy.logo_url"
                    :error="imageErrors.logo_url"
                    @select="uploadImage('logo_url', $event)"
                    @remove="removeImage('logo_url')"
                />
                <ImageUploadField
                    label="Favicon"
                    hint="Persegi, maksimal 512x512 piksel, 512 KB. Muncul setelah halaman dimuat ulang."
                    :max-mb="0.5"
                    :url="images.favicon_url"
                    :loading="imageBusy.favicon_url"
                    :error="imageErrors.favicon_url"
                    @select="uploadImage('favicon_url', $event)"
                    @remove="removeImage('favicon_url')"
                />
            </section>

            <!-- Hero -->
            <section v-show="activeTab === 'hero'" class="card settings-panel">
                <h2 class="card__title">Hero</h2>
                <FormInput v-model="form.hero_title" label="Judul hero" :error="errors.hero_title" required />
                <FormTextarea v-model="form.hero_subtitle" label="Subjudul hero" :rows="3" :maxlength="400" :error="errors.hero_subtitle" />
                <div class="field-row">
                    <FormInput v-model="form.hero_button_text" label="Teks tombol" :error="errors.hero_button_text" />
                    <FormInput
                        v-model="form.hero_button_url"
                        label="URL tombol"
                        placeholder="/register"
                        :error="errors.hero_button_url"
                        hint="Awali dengan / untuk halaman internal, atau https:// untuk tautan luar."
                    />
                </div>
                <ImageUploadField
                    label="Gambar atau ilustrasi hero"
                    hint="Opsional. Jika diisi, menggantikan pratinjau arena animasi. Maksimal 3 MB."
                    :max-mb="3"
                    :url="images.hero_image_url"
                    :loading="imageBusy.hero_image_url"
                    :error="imageErrors.hero_image_url"
                    @select="uploadImage('hero_image_url', $event)"
                    @remove="removeImage('hero_image_url')"
                />
            </section>

            <!-- Tentang & operasi -->
            <section v-show="activeTab === 'about'" class="card settings-panel">
                <h2 class="card__title">Tentang aplikasi</h2>
                <FormInput v-model="form.about_title" label="Judul" :error="errors.about_title" />
                <FormTextarea v-model="form.about_description" label="Deskripsi aplikasi" :rows="4" :maxlength="600" :error="errors.about_description" />
                <FormTextarea v-model="form.about_extra" label="Informasi tambahan" :rows="3" :maxlength="600" :error="errors.about_extra" />

                <h2 class="card__title" style="margin-top: 0.5rem;">Section operasi matematika</h2>
                <FormInput v-model="form.operations_title" label="Judul section" :error="errors.operations_title" />
                <FormTextarea v-model="form.operations_description" label="Deskripsi section" :rows="2" :maxlength="300" :error="errors.operations_description" />
            </section>

            <!-- Cara bermain -->
            <section v-show="activeTab === 'how'" class="card settings-panel">
                <h2 class="card__title">Cara bermain</h2>
                <FormInput v-model="form.how_title" label="Judul section" :error="errors.how_title" />
                <FormTextarea v-model="form.how_description" label="Deskripsi section" :rows="2" :maxlength="300" :error="errors.how_description" />

                <div class="field">
                    <span class="field__label">Langkah-langkah ({{ form.how_steps.length }}/10)</span>
                    <p v-if="errors.how_steps" class="field__error">{{ errors.how_steps }}</p>

                    <div class="step-editor">
                        <div v-for="(step, index) in form.how_steps" :key="index" class="step-editor__item">
                            <span class="step-editor__num">{{ index + 1 }}</span>

                            <div class="step-editor__fields">
                                <FormInput v-model="step.title" label="Judul langkah" :error="errors[`how_steps.${index}.title`]" />
                                <FormTextarea v-model="step.description" label="Deskripsi" :rows="2" :maxlength="300" :error="errors[`how_steps.${index}.description`]" />
                            </div>

                            <div class="step-editor__actions">
                                <button type="button" class="icon-btn" :disabled="index === 0" aria-label="Naikkan langkah" @click="moveStep(index, -1)">↑</button>
                                <button type="button" class="icon-btn" :disabled="index === form.how_steps.length - 1" aria-label="Turunkan langkah" @click="moveStep(index, 1)">↓</button>
                                <button type="button" class="icon-btn icon-btn--danger" :disabled="form.how_steps.length <= 1" aria-label="Hapus langkah" @click="removeStep(index)">✕</button>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn--outline btn--sm" style="justify-self: start; margin-top: 0.5rem;" :disabled="form.how_steps.length >= 10" @click="addStep">
                        + Tambah langkah
                    </button>
                </div>
            </section>

            <!-- Tampilan -->
            <section v-show="activeTab === 'appearance'" class="card settings-panel">
                <h2 class="card__title">Tampilan landing page</h2>
                <p class="card__desc">Palet utama (navy, biru, cyan, merah) tidak dapat diubah. Pengaturan ini hanya mengatur elemen pendukung.</p>

                <FormSelect v-model="form.appearance_hero_style" label="Gaya latar hero" :options="heroStyles" :error="errors.appearance_hero_style" />
                <FormSelect v-model="form.appearance_section_tone" label="Tone latar section" :options="sectionTones" :error="errors.appearance_section_tone" />
                <ToggleSwitch v-model="form.appearance_show_floating_symbols" label="Tampilkan simbol matematika melayang di hero" />
                <ToggleSwitch v-model="form.appearance_show_hero_preview" label="Tampilkan pratinjau arena animasi di hero" />
            </section>

            <div class="save-bar">
                <span class="field__hint">Perubahan teks tersimpan setelah menekan Simpan. Gambar langsung tersimpan saat diunggah.</span>
                <div class="save-bar__actions">
                    <a href="/" target="_blank" rel="noopener" class="btn btn--outline btn--sm">Lihat landing page</a>
                    <button type="submit" class="btn btn--primary btn--sm" :class="{ 'btn--loading': saving }" :disabled="saving">
                        Simpan pengaturan
                    </button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>