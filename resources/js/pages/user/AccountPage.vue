<script setup>
import { computed, reactive, ref } from 'vue';
import UserLayout from '@/layouts/UserLayout.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import FormInput from '@/components/common/FormInput.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import { useApiErrors } from '@/composables/useApiErrors';
import * as api from '@/services/authService';

const props = defineProps({
    area: { type: String, default: 'user' },
});

const auth = useAuthStore();
const toast = useToastStore();
const layout = computed(() => (props.area === 'admin' ? AdminLayout : UserLayout));

const MAX_AVATAR_BYTES = 2 * 1024 * 1024;
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/* ----- Profil ----- */
const profile = reactive({
    name: auth.user?.name ?? '',
    username: auth.user?.username ?? '',
    email: auth.user?.email ?? '',
});
const profileState = useApiErrors();
const profileLoading = ref(false);

async function saveProfile() {
    profileState.reset();
    profileLoading.value = true;

    try {
        const response = await api.updateProfile({ ...profile });
        auth.setUser(response.data);
        toast.success(response.message);
    } catch (error) {
        profileState.capture(error);
    } finally {
        profileLoading.value = false;
    }
}

/* ----- Password ----- */
const passwordForm = reactive({ current_password: '', password: '', password_confirmation: '' });
const passwordState = useApiErrors();
const passwordLoading = ref(false);

async function savePassword() {
    passwordState.reset();
    passwordLoading.value = true;

    try {
        const response = await api.updatePassword({ ...passwordForm });
        toast.success(response.message);
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';
    } catch (error) {
        passwordState.capture(error);
    } finally {
        passwordLoading.value = false;
    }
}

/* ----- Avatar ----- */
const fileInput = ref(null);
const avatarLoading = ref(false);
const avatarState = useApiErrors();

async function onFileChange(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    avatarState.reset();

    if (!ALLOWED_TYPES.includes(file.type)) {
        avatarState.message.value = 'Format harus JPG, PNG, atau WEBP.';
        return;
    }

    if (file.size > MAX_AVATAR_BYTES) {
        avatarState.message.value = 'Ukuran foto maksimal 2 MB.';
        return;
    }

    avatarLoading.value = true;

    try {
        const response = await api.uploadAvatar(file);
        auth.setUser(response.data);
        toast.success(response.message);
    } catch (error) {
        avatarState.capture(error);

        if (avatarState.errors.value.avatar) {
            avatarState.message.value = avatarState.errors.value.avatar;
        }
    } finally {
        avatarLoading.value = false;
    }
}

async function removeAvatar() {
    avatarState.reset();
    avatarLoading.value = true;

    try {
        const response = await api.deleteAvatar();
        auth.setUser(response.data);
        toast.success(response.message);
    } catch (error) {
        avatarState.capture(error);
    } finally {
        avatarLoading.value = false;
    }
}
</script>

<template>
    <component :is="layout">
        <div class="page-head">
            <h1>Pengaturan Akun</h1>
            <p>Kelola profil, foto, dan keamanan akunmu.</p>
        </div>

        <div class="account-grid">
            <section class="card card--wide">
                <h2 class="card__title">Foto profil</h2>
                <p class="card__desc">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>

                <div class="avatar-uploader">
                    <UserAvatar :user="auth.user" :size="96" />

                    <div>
                        <div class="avatar-uploader__actions">
                            <button
                                type="button"
                                class="btn btn--outline btn--sm"
                                :class="{ 'btn--loading': avatarLoading }"
                                :disabled="avatarLoading"
                                @click="fileInput.click()"
                            >
                                Pilih foto
                            </button>
                            <button
                                v-if="auth.user?.avatar_url"
                                type="button"
                                class="btn btn--outline-danger btn--sm"
                                :disabled="avatarLoading"
                                @click="removeAvatar"
                            >
                                Hapus foto
                            </button>
                        </div>
                        <p v-if="avatarState.message.value" class="field__error" style="margin-top: .75rem;" role="alert">
                            {{ avatarState.message.value }}
                        </p>
                    </div>

                    <input
                        ref="fileInput"
                        class="avatar-uploader__input"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        @change="onFileChange"
                    >
                </div>
            </section>

            <section class="card">
                <h2 class="card__title">Data akun</h2>
                <p class="card__desc">Nama, username, dan email.</p>

                <form class="form" novalidate @submit.prevent="saveProfile">
                    <div v-if="profileState.message.value" class="alert alert--error" role="alert">
                        {{ profileState.message.value }}
                    </div>

                    <FormInput v-model="profile.name" label="Nama" name="name" autocomplete="name" :error="profileState.errors.value.name" required />
                    <FormInput v-model="profile.username" label="Username" name="username" autocomplete="username" :error="profileState.errors.value.username" required />
                    <FormInput v-model="profile.email" label="Email" type="email" name="email" autocomplete="email" :error="profileState.errors.value.email" required />

                    <button type="submit" class="btn btn--primary" :class="{ 'btn--loading': profileLoading }" :disabled="profileLoading">
                        Simpan perubahan
                    </button>
                </form>
            </section>

            <section class="card">
                <h2 class="card__title">Ganti password</h2>
                <p class="card__desc">Gunakan password yang kuat dan unik.</p>

                <form class="form" novalidate @submit.prevent="savePassword">
                    <div v-if="passwordState.message.value" class="alert alert--error" role="alert">
                        {{ passwordState.message.value }}
                    </div>

                    <FormInput v-model="passwordForm.current_password" label="Password saat ini" type="password" name="current_password" autocomplete="current-password" :error="passwordState.errors.value.current_password" required />
                    <FormInput v-model="passwordForm.password" label="Password baru" type="password" name="password" autocomplete="new-password" hint="Minimal 8 karakter, mengandung huruf dan angka." :error="passwordState.errors.value.password" required />
                    <FormInput v-model="passwordForm.password_confirmation" label="Konfirmasi password baru" type="password" name="password_confirmation" autocomplete="new-password" :error="passwordState.errors.value.password_confirmation" required />

                    <button type="submit" class="btn btn--danger" :class="{ 'btn--loading': passwordLoading }" :disabled="passwordLoading">
                        Ubah password
                    </button>
                </form>
            </section>
        </div>
    </component>
</template>