<script setup>
import { computed } from 'vue';
import { useSiteStore } from '@/stores/site';

const site = useSiteStore();

const parts = computed(() => {
    const name = site.name;
    const index = name.indexOf('!');

    return index === -1
        ? { before: name, bang: false, after: '' }
        : { before: name.slice(0, index), bang: true, after: name.slice(index + 1) };
});
</script>

<template>
    <span class="brand__inner">
        <img v-if="site.logoUrl" class="brand__logo" :src="site.logoUrl" alt="">
        <span v-else class="brand__mark" aria-hidden="true">7</span>
        <span class="brand__text">{{ parts.before }}<span v-if="parts.bang">!</span>{{ parts.after }}</span>
    </span>
</template>