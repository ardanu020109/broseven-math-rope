<script setup>
defineProps({
    settings: { type: Object, required: true },
});

const pillars = [
    { icon: '⚡', title: 'Kecepatan berpikir', text: 'Semakin cepat menjawab, semakin besar tarikanmu.' },
    { icon: '🎯', title: 'Ketepatan menjawab', text: 'Hanya jawaban benar yang menarik tali ke arahmu.' },
    { icon: '🏆', title: 'Kompetisi dua pemain', text: 'Satu arena, dua pemain, satu pemenang.' },
];
</script>

<template>
    <section id="tentang" class="section section--tone">
        <div class="container about">
            <div class="about__text">
                <span class="section__eyebrow">Tentang Game</span>
                <h2 class="section__title">{{ settings.about_title }}</h2>
                <p v-if="settings.about_description">{{ settings.about_description }}</p>
                <p v-if="settings.about_extra">{{ settings.about_extra }}</p>
            </div>

            <div class="about__pillars">
                <article v-for="pillar in pillars" :key="pillar.title" class="pillar">
                    <span class="pillar__icon" aria-hidden="true">{{ pillar.icon }}</span>
                    <div>
                        <h3>{{ pillar.title }}</h3>
                        <p>{{ pillar.text }}</p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>