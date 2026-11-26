<script setup>
defineProps({
    settings: { type: Object, required: true },
});

const operations = [
    { key: 'multiplication', symbol: '×', title: 'Multiplication', text: 'Perkalian dua angka dalam rentang level yang dipilih.' },
    { key: 'addition', symbol: '+', title: 'Addition', text: 'Penjumlahan cepat untuk pemanasan atau adu kecepatan.' },
    { key: 'subtraction', symbol: '−', title: 'Subtraction', text: 'Pengurangan tanpa hasil negatif, angka pertama selalu lebih besar.' },
    { key: 'division', symbol: '÷', title: 'Division', text: 'Pembagian dengan hasil bilangan bulat yang tepat.' },
];
</script>

<template>
    <section id="operasi" class="section section--white">
        <div class="container">
            <div class="section__head">
                <span class="section__eyebrow">Operasi</span>
                <h2 class="section__title">{{ settings.operations_title }}</h2>
                <p v-if="settings.operations_description" class="section__desc">{{ settings.operations_description }}</p>
            </div>

            <div class="ops-grid">
                <article v-for="op in operations" :key="op.key" class="op-card" :class="`op-card--${op.key}`">
                    <div class="op-card__symbol" aria-hidden="true">{{ op.symbol }}</div>
                    <h3>{{ op.title }}</h3>
                    <p>{{ op.text }}</p>
                </article>
            </div>
        </div>
    </section>
</template>