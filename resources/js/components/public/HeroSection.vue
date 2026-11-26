<script setup>
import { computed } from 'vue';
import ArenaPreview from './ArenaPreview.vue';
import SmartLink from '@/components/common/SmartLink.vue';
import { useAuthStore } from '@/stores/auth';

const props = defineProps({
    settings: { type: Object, required: true },
});

const auth = useAuthStore();

const primaryTo = computed(() =>
    auth.isAuthenticated ? auth.homeRoute : props.settings.hero_button_url || '/register',
);
const primaryText = computed(() =>
    auth.isAuthenticated ? 'Buka Dashboard' : props.settings.hero_button_text || 'Mulai Bermain',
);
const hasVisual = computed(
    () => Boolean(props.settings.hero_image_url) || props.settings.appearance_show_hero_preview,
);

const floaters = [
    { char: '×', left: '5%', top: '14%', size: '3.6rem', delay: '0s' },
    { char: '+', left: '44%', top: '6%', size: '2.8rem', delay: '1.2s' },
    { char: '−', left: '90%', top: '16%', size: '3.4rem', delay: '2.1s' },
    { char: '÷', left: '8%', top: '72%', size: '3rem', delay: '0.6s' },
    { char: '12', left: '36%', top: '80%', size: '2.4rem', delay: '1.8s' },
    { char: '=', left: '62%', top: '74%', size: '3.2rem', delay: '2.6s' },
    { char: '?', left: '92%', top: '70%', size: '3.6rem', delay: '1s' },
];
</script>

<template>
    <section id="beranda" class="hero" :class="{ 'hero--aurora': settings.appearance_hero_style === 'aurora' }">
        <div v-if="settings.appearance_show_floating_symbols" class="hero__floaters" aria-hidden="true">
            <span
                v-for="(item, i) in floaters"
                :key="i"
                class="floater"
                :style="{ left: item.left, top: item.top, fontSize: item.size, animationDelay: item.delay }"
            >{{ item.char }}</span>
        </div>

        <div class="container hero__grid" :class="{ 'hero__grid--single': !hasVisual }">
            <div class="hero__copy">
                <span class="hero__badge">⚡ Game matematika 2 pemain realtime</span>
                <h1 class="hero__title">{{ settings.hero_title }}</h1>
                <p v-if="settings.hero_subtitle" class="hero__subtitle">{{ settings.hero_subtitle }}</p>

                <div class="hero__actions">
                    <SmartLink :to="primaryTo" class="btn btn--danger">{{ primaryText }}</SmartLink>
                    <RouterLink :to="{ name: 'home', hash: '#cara-bermain' }" class="btn btn--ghost">
                        Pelajari Cara Bermain
                    </RouterLink>
                </div>
            </div>

            <div v-if="hasVisual" class="hero__visual">
                <img
                    v-if="settings.hero_image_url"
                    class="hero__image"
                    :src="settings.hero_image_url"
                    alt="Ilustrasi arena tarik tambang matematika"
                >
                <ArenaPreview v-else />
            </div>
        </div>
    </section>
</template>