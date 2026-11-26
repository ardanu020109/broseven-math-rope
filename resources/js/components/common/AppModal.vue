<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    size: { type: String, default: 'md' },
});

const emit = defineEmits(['update:modelValue']);
const panel = ref(null);

function close() {
    emit('update:modelValue', false);
}

function onKeydown(event) {
    if (event.key === 'Escape' && props.modelValue) {
        close();
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});

watch(
    () => props.modelValue,
    async (open) => {
        document.body.style.overflow = open ? 'hidden' : '';

        if (open) {
            await nextTick();
            panel.value?.focus();
        }
    },
);
</script>

<template>
    <Teleport to="body">
        <Transition name="modal">
            <div v-if="modelValue" class="modal" @mousedown.self="close">
                <div
                    ref="panel"
                    class="modal__panel scroll-thin"
                    :class="`modal__panel--${size}`"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="title"
                    tabindex="-1"
                >
                    <header class="modal__head">
                        <h2>{{ title }}</h2>
                        <button type="button" class="modal__close" aria-label="Tutup" @click="close">&times;</button>
                    </header>

                    <div class="modal__body">
                        <slot />
                    </div>

                    <footer v-if="$slots.footer" class="modal__foot">
                        <slot name="footer" />
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>