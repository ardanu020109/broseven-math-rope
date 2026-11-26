<script setup>
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();
</script>

<template>
    <div class="toast-stack" aria-live="polite" aria-atomic="false">
        <TransitionGroup name="toast">
            <div
                v-for="item in toast.items"
                :key="item.id"
                class="toast"
                :class="`toast--${item.type}`"
                role="status"
            >
                <span class="toast__text">{{ item.message }}</span>
                <button type="button" class="toast__close" aria-label="Tutup notifikasi" @click="toast.remove(item.id)">
                    &times;
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>