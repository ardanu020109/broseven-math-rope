<script setup>
import { computed, ref, watch } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import RoomSettingsSummary from './RoomSettingsSummary.vue';
import { joinRoom, lookupRoom } from '@/services/gameService';
import { useApiErrors } from '@/composables/useApiErrors';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    current: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'joined']);

const { errors, message, reset, capture } = useApiErrors();
const code = ref('');
const room = ref(null);
const loading = ref(false);

watch(() => props.modelValue, (open) => {
    if (open) {
        code.value = '';
        room.value = null;
        reset();
    }
});

const differences = computed(() => {
    if (!room.value || !props.current) {
        return [];
    }

    const target = room.value.settings;
    const mine = props.current;
    const list = [];

    if (target.level !== mine.level) {
        list.push(`Level ${target.level} (pengaturanmu: ${mine.level})`);
    }

    const sameOperations = target.operations.length === mine.operations.length
        && target.operations.every((op) => mine.operations.includes(op));

    if (!sameOperations) {
        list.push('Jenis operasi berbeda dari pengaturanmu');
    }

    if (target.question_time_limit !== mine.question_time_limit) {
        list.push(`Waktu ${target.question_time_limit} detik per soal (pengaturanmu: ${mine.question_time_limit})`);
    }

    if (target.question_mode !== mine.question_mode) {
        list.push(`${target.question_mode === 'different' ? 'Soal berbeda' : 'Soal sama'} untuk kedua pemain`);
    }

    if (target.wrong_answer_penalty !== Boolean(mine.wrong_answer_penalty)) {
        list.push('Aturan penalti jawaban salah berbeda');
    }

    return list;
});

function onCodeInput(event) {
    code.value = event.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
    event.target.value = code.value;
}

async function check() {
    if (code.value.length !== 6) {
        return;
    }

    reset();
    loading.value = true;

    try {
        const preview = (await lookupRoom(code.value)).data;

        if (preview.joinable) {
            room.value = preview;
        } else {
            message.value = 'Room ini sudah penuh atau tidak lagi menerima pemain.';
        }
    } catch (error) {
        capture(error);
    } finally {
        loading.value = false;
    }
}

async function join() {
    reset();
    loading.value = true;

    try {
        const response = await joinRoom(code.value);
        emit('update:modelValue', false);
        emit('joined', response.data.code);
    } catch (error) {
        const data = error.response?.data;

        if (data?.code === 'already_in_room' && data.room_code) {
            emit('update:modelValue', false);
            emit('joined', data.room_code);

            return;
        }

        capture(error);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AppModal :model-value="modelValue" title="Gabung ke room" size="sm" @update:model-value="emit('update:modelValue', $event)">
        <div v-if="message" class="alert alert--error" role="alert" style="margin-bottom: 1rem;">{{ message }}</div>

        <form v-if="!room" id="join-form" class="join-room" novalidate @submit.prevent="check">
            <label class="field__label" for="join-code">Masukkan kode room (6 karakter)</label>
            <input
                id="join-code"
                class="code-input"
                type="text"
                inputmode="text"
                autocomplete="off"
                autocapitalize="characters"
                maxlength="6"
                placeholder="ABC123"
                :value="code"
                @input="onCodeInput"
            >
            <p v-if="errors.code" class="field__error" role="alert">{{ errors.code }}</p>
        </form>

        <div v-else class="join-room">
            <p>
                Room milik <strong>{{ room.host_name }}</strong>
                (kode <strong>{{ room.code }}</strong>) memakai setup berikut:
            </p>
            <RoomSettingsSummary :settings="room.settings" />

            <div v-if="differences.length" class="alert alert--warning" role="status">
                Setup room berbeda dari pengaturanmu. Jika bergabung, kamu memakai setup room ini:
                <ul>
                    <li v-for="item in differences" :key="item">{{ item }}</li>
                </ul>
            </div>
            <div v-else class="alert alert--info" role="status">Setup room sama dengan pengaturanmu.</div>
        </div>

        <template #footer>
            <template v-if="!room">
                <button type="button" class="btn btn--outline btn--sm" @click="emit('update:modelValue', false)">Batal</button>
                <button
                    type="submit"
                    form="join-form"
                    class="btn btn--primary btn--sm"
                    :class="{ 'btn--loading': loading }"
                    :disabled="loading || code.length !== 6"
                >
                    Cek room
                </button>
            </template>
            <template v-else>
                <button type="button" class="btn btn--outline btn--sm" :disabled="loading" @click="room = null">Kembali</button>
                <button
                    type="button"
                    class="btn btn--danger btn--sm"
                    :class="{ 'btn--loading': loading }"
                    :disabled="loading"
                    @click="join"
                >
                    Gabung ke Room
                </button>
            </template>
        </template>
    </AppModal>
</template>