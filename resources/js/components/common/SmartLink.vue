<script setup>
import { computed } from 'vue';

const props = defineProps({
    to: { type: [String, Object], required: true },
});

const isInternal = computed(() => typeof props.to !== 'string' || props.to.startsWith('/'));
const externalHref = computed(() => (/^https?:\/\//i.test(props.to) ? props.to : '#'));
</script>

<template>
    <RouterLink v-if="isInternal" :to="to"><slot /></RouterLink>
    <a v-else :href="externalHref" target="_blank" rel="noopener noreferrer"><slot /></a>
</template>