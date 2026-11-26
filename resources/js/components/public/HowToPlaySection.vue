<script setup>
defineProps({
    settings: { type: Object, required: true },
});
</script>

<template>
    <section id="cara-bermain" class="section section--tone">
        <div class="container">
            <div class="section__head">
                <span class="section__eyebrow">Panduan</span>
                <h2 class="section__title">{{ settings.how_title }}</h2>
                <p v-if="settings.how_description" class="section__desc">{{ settings.how_description }}</p>
            </div>

            <ol class="steps" role="list">
                <li v-for="(step, index) in settings.how_steps" :key="index" class="step">
                    <span class="step__num" aria-hidden="true">{{ index + 1 }}</span>
                    <h3>{{ step.title }}</h3>
                    <p v-if="step.description">{{ step.description }}</p>
                </li>
            </ol>
        </div>
    </section>
</template>