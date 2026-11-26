<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    icon: { type: String, default: '🔍' },
});
</script>

<template>
    <div class="empty-state">
        <span class="empty-state__icon" aria-hidden="true">{{ icon }}</span>
        <h3>{{ title }}</h3>
        <p v-if="description">{{ description }}</p>
        <slot />
    </div>
</template>