<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    name: { type: String, default: '' },
    min: { type: String, default: '' },
    max: { type: String, default: '' },
    align: { type: String, default: 'start' },
});

const emit = defineEmits(['update:modelValue']);

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const inputId = `date-${Math.random().toString(36).slice(2, 9)}`;
const root = ref(null);
const open = ref(false);
const localError = ref('');

const pad = (n) => String(n).padStart(2, '0');

function isoToDisplay(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');

    return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
}

function displayToIso(value) {
    const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value);

    if (!m) {
        return null;
    }

    const day = Number(m[1]);
    const month = Number(m[2]);
    const year = Number(m[3]);
    const date = new Date(year, month - 1, day);
    const valid = year >= 1900
        && date.getFullYear() === year
        && date.getMonth() === month - 1
        && date.getDate() === day;

    return valid ? `${year}-${pad(month)}-${pad(day)}` : null;
}

function mask(raw) {
    const digits = raw.replace(/\D/g, '').slice(0, 8);

    return [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4, 8)].filter(Boolean).join('/');
}

const text = ref(isoToDisplay(props.modelValue));
const inRange = (iso) => (!props.min || iso >= props.min) && (!props.max || iso <= props.max);

function onInput(event) {
    text.value = mask(event.target.value);
    event.target.value = text.value;
    localError.value = '';

    if (text.value.length < 10) {
        emit('update:modelValue', '');
        return;
    }

    const iso = displayToIso(text.value);

    if (!iso) {
        localError.value = 'Tanggal tidak valid.';
        emit('update:modelValue', '');
        return;
    }

    if (!inRange(iso)) {
        localError.value = 'Tanggal di luar rentang yang diizinkan.';
        emit('update:modelValue', '');
        return;
    }

    emit('update:modelValue', iso);
}

function onBlur() {
    if (text.value && text.value.length < 10) {
        localError.value = 'Gunakan format dd/mm/yyyy.';
    }
}

watch(() => props.modelValue, (value) => {
    if (value !== (displayToIso(text.value) ?? '')) {
        text.value = isoToDisplay(value);
        localError.value = '';
    }
});

/* ----- Kalender ----- */
const today = new Date();
const todayIso = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;
const viewYear = ref(today.getFullYear());
const viewMonth = ref(today.getMonth());

function toggle() {
    open.value = !open.value;

    if (open.value) {
        const base = /^(\d{4})-(\d{2})/.exec(props.modelValue || todayIso);
        viewYear.value = Number(base[1]);
        viewMonth.value = Number(base[2]) - 1;
    }
}

function shift(step) {
    const date = new Date(viewYear.value, viewMonth.value + step, 1);
    viewYear.value = date.getFullYear();
    viewMonth.value = date.getMonth();
}

const cells = computed(() => {
    const lead = (new Date(viewYear.value, viewMonth.value, 1).getDay() + 6) % 7;
    const total = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const list = Array.from({ length: lead }, () => null);

    for (let day = 1; day <= total; day += 1) {
        const iso = `${viewYear.value}-${pad(viewMonth.value + 1)}-${pad(day)}`;

        list.push({
            day,
            iso,
            disabled: !inRange(iso),
            selected: iso === props.modelValue,
            today: iso === todayIso,
        });
    }

    return list;
});

function pick(cell) {
    text.value = isoToDisplay(cell.iso);
    localError.value = '';
    emit('update:modelValue', cell.iso);
    open.value = false;
}

function pickToday() {
    if (inRange(todayIso)) {
        pick({ iso: todayIso });
    }
}

function clear() {
    text.value = '';
    localError.value = '';
    emit('update:modelValue', '');
    open.value = false;
}

function onOutside(event) {
    if (open.value && root.value && !root.value.contains(event.target)) {
        open.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        open.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', onOutside);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onOutside);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="field datefield" :class="{ 'field--error': error || localError }">
        <label v-if="label" class="field__label" :for="inputId">{{ label }}</label>

        <div class="field__control">
            <input
                :id="inputId"
                class="field__input field__input--action"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                placeholder="dd/mm/yyyy"
                maxlength="10"
                :name="name"
                :value="text"
                :aria-invalid="error || localError ? 'true' : 'false'"
                @input="onInput"
                @blur="onBlur"
            >
            <button type="button" class="field__action" :aria-expanded="open" aria-label="Buka kalender" @click="toggle">
                Kalender
            </button>
        </div>

        <div v-if="open" class="datefield__pop" :class="{ 'datefield__pop--end': align === 'end' }" role="dialog" aria-label="Pilih tanggal">
            <div class="datefield__head">
                <button type="button" class="icon-btn" aria-label="Bulan sebelumnya" @click="shift(-1)">&lsaquo;</button>
                <strong>{{ MONTHS[viewMonth] }} {{ viewYear }}</strong>
                <button type="button" class="icon-btn" aria-label="Bulan berikutnya" @click="shift(1)">&rsaquo;</button>
            </div>

            <div class="datefield__grid">
                <span v-for="weekday in WEEKDAYS" :key="weekday" class="datefield__wd">{{ weekday }}</span>

                <template v-for="(cell, index) in cells" :key="index">
                    <span v-if="!cell"></span>
                    <button
                        v-else
                        type="button"
                        class="datefield__day"
                        :class="{ 'is-selected': cell.selected, 'is-today': cell.today }"
                        :disabled="cell.disabled"
                        @click="pick(cell)"
                    >
                        {{ cell.day }}
                    </button>
                </template>
            </div>

            <div class="datefield__foot">
                <button type="button" class="link" @click="clear">Hapus</button>
                <button type="button" class="link" @click="pickToday">Hari ini</button>
            </div>
        </div>

        <p v-if="error || localError" class="field__error" role="alert">{{ error || localError }}</p>
        <p v-else-if="hint" class="field__hint">{{ hint }}</p>
    </div>
</template>