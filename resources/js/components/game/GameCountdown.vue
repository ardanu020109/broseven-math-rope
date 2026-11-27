<script setup>
defineProps({
    seconds: { type: Number, default: 0 },
});
</script>

<template>
    <div class="countdown" role="alert" aria-live="assertive">
        <div>
            <p class="countdown__label">Pertandingan dimulai dalam</p>
            <div :key="seconds" class="countdown__num">{{ seconds > 0 ? seconds : 'GO!' }}</div>
        </div>
    </div>
</template>