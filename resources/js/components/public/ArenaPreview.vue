<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const questions = ['12 × 8', '36 ÷ 4', '15 + 8', '20 − 7', '9 × 7'];
const index = ref(0);
let timer = null;

const current = computed(() => questions[index.value]);

onMounted(() => {
    timer = setInterval(() => {
        index.value = (index.value + 1) % questions.length;
    }, 2600);
});

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="arena-preview" aria-hidden="true">
        <div class="arena-preview__bar">
            <span class="arena-preview__live"><i></i> LIVE</span>
            <span>Level 20</span>
        </div>

        <div class="arena-preview__question">
            <span :key="current">{{ current }} = ?</span>
        </div>

        <div class="arena-preview__field">
            <span class="arena-preview__line arena-preview__line--left"></span>
            <span class="arena-preview__line arena-preview__line--center"></span>
            <span class="arena-preview__line arena-preview__line--right"></span>
            <div class="arena-preview__rope"></div>
            <div class="arena-preview__knot"></div>
            <div class="arena-preview__player arena-preview__player--left">A</div>
            <div class="arena-preview__player arena-preview__player--right">B</div>
        </div>

        <div class="arena-preview__scores">
            <span class="score-pill score-pill--blue">Alpha · 7 benar</span>
            <span class="score-pill score-pill--red">Bravo · 6 benar</span>
        </div>
    </div>
</template>