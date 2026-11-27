<script setup>
import { computed } from 'vue';
import UserAvatar from '@/components/common/UserAvatar.vue';

const props = defineProps({
    state: { type: Object, required: true },
});

const me = computed(() => props.state.players.find((p) => p.is_me) ?? null);
const noWinner = computed(() => !props.state.winner);
const won = computed(() => props.state.winner?.user_id === me.value?.user_id);

const title = computed(() => {
    if (noWinner.value) {
        return 'Pertandingan dibatalkan';
    }

    return won.value ? 'Kamu menang! 🏆' : 'Kamu kalah';
});

const subtitle = computed(() => {
    switch (props.state.finish_reason) {
        case 'rope':
            return won.value ? 'Tali berhasil ditarik ke garis kemenanganmu.' : 'Lawan lebih dulu mencapai garis kemenangan.';
        case 'forfeit':
            return won.value ? 'Lawan keluar dari pertandingan.' : 'Kamu keluar dari pertandingan.';
        default:
            return 'Pertandingan dihentikan sebelum dimulai.';
    }
});

const duration = computed(() => {
    const total = props.state.duration_seconds;

    return total === null || total === undefined
        ? '-'
        : `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
});
</script>

<template>
    <section class="card result" :class="noWinner ? '' : won ? 'result--win' : 'result--lose'" role="status">
        <h2 class="result__title">{{ title }}</h2>
        <p class="result__sub">{{ subtitle }}</p>

        <div class="result__grid">
            <article v-for="player in state.players" :key="player.user_id" class="result__player" :class="{ 'result__player--winner': player.is_winner }">
                <UserAvatar :user="player" :size="64" />
                <strong>{{ player.name }}<span v-if="player.is_me"> (kamu)</span></strong>
                <span v-if="player.is_winner" class="badge badge--success">Pemenang</span>
                <span class="result__stats">
                    {{ player.correct_answers }} benar · {{ player.wrong_answers }} salah · skor {{ player.score }}
                </span>
            </article>
        </div>

        <p class="result__sub">Durasi pertandingan: {{ duration }}</p>

        <RouterLink :to="{ name: 'dashboard' }" class="btn btn--primary" style="margin-top: 1.5rem;">
            Kembali ke Dashboard
        </RouterLink>
    </section>
</template>