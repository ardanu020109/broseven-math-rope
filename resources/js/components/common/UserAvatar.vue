<script setup>
import { computed } from 'vue';

const props = defineProps({
    user: { type: Object, default: null },
    size: { type: Number, default: 40 },
});

const initials = computed(() => {
    const name = (props.user?.name ?? '?').trim();
    const parts = name.split(/\s+/).filter(Boolean);

    return parts.slice(0, 2).map((part) => part[0].toUpperCase()).join('') || '?';
});
</script>

<template>
    <img
        v-if="user?.avatar_url"
        class="avatar"
        :src="user.avatar_url"
        :alt="`Foto profil ${user.name}`"
        :style="{ '--avatar-size': `${size}px` }"
    >
    <span v-else class="avatar" :style="{ '--avatar-size': `${size}px` }" aria-hidden="true">
        {{ initials }}
    </span>
</template>