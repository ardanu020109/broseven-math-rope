<script setup>
import { ref } from 'vue';

defineProps({
    faqs: { type: Array, default: () => [] },
});

const openId = ref(null);

function toggle(id) {
    openId.value = openId.value === id ? null : id;
}
</script>

<template>
    <section v-if="faqs.length" id="faq" class="section section--white">
        <div class="container">
            <div class="section__head">
                <span class="section__eyebrow">FAQ</span>
                <h2 class="section__title">Pertanyaan yang Sering Diajukan</h2>
            </div>

            <div class="faq-list">
                <article v-for="faq in faqs" :key="faq.id" class="faq-item" :class="{ 'faq-item--open': openId === faq.id }">
                    <h3>
                        <button
                            type="button"
                            class="faq-item__q"
                            :aria-expanded="openId === faq.id"
                            :aria-controls="`faq-panel-${faq.id}`"
                            @click="toggle(faq.id)"
                        >
                            <span>{{ faq.question }}</span>
                            <span class="faq-item__icon" aria-hidden="true">+</span>
                        </button>
                    </h3>
                    <div :id="`faq-panel-${faq.id}`" class="faq-item__a" role="region">
                        <div>
                            <p>{{ faq.answer }}</p>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>