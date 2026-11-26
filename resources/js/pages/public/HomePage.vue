<script setup>
import { nextTick, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import PublicLayout from '@/layouts/PublicLayout.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import HeroSection from '@/components/public/HeroSection.vue';
import AboutSection from '@/components/public/AboutSection.vue';
import OperationsSection from '@/components/public/OperationsSection.vue';
import HowToPlaySection from '@/components/public/HowToPlaySection.vue';
import FaqSection from '@/components/public/FaqSection.vue';
import { useSiteStore } from '@/stores/site';

const route = useRoute();
const site = useSiteStore();

onMounted(async () => {
    // Jika sudah pernah dimuat, segarkan di latar belakang agar perubahan admin terlihat.
    await site.load(site.loaded);
    await nextTick();

    if (route.hash) {
        document.querySelector(route.hash)?.scrollIntoView({ behavior: 'smooth' });
    }
});
</script>

<template>
    <PublicLayout>
        <div
            v-if="site.settings"
            class="landing"
            :class="`landing--tone-${site.settings.appearance_section_tone}`"
        >
            <HeroSection :settings="site.settings" />
            <AboutSection :settings="site.settings" />
            <OperationsSection :settings="site.settings" />
            <HowToPlaySection :settings="site.settings" />
            <FaqSection :faqs="site.faqs" />
        </div>

        <section v-else-if="site.failed" class="placeholder-section">
            <div class="container">
                <h2>Konten gagal dimuat</h2>
                <p>Periksa koneksi Anda lalu coba lagi.</p>
                <button type="button" class="btn btn--primary" style="margin-top: 1.5rem;" @click="site.load(true)">
                    Muat ulang
                </button>
            </div>
        </section>

        <div v-else class="landing-loading">
            <LoadingSpinner />
        </div>
    </PublicLayout>
</template>