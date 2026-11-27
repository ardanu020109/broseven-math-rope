<script setup>
import { computed } from 'vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import { OPERATIONS } from '@/constants/game';
import { formatDuration } from '@/composables/useDuration';
import { formatDateTime } from '@/composables/useFormat';

const props = defineProps({
    match: { type: Object, required: true },
    compact: { type: Boolean, default: false },
});

const won = computed(() => props.match.result === 'win');
const operations = computed(() =>
    props.match.operations.map((value) => OPERATIONS.find((op) => op.value === value)).filter(Boolean),
);
const note = computed(() => {
    if (props.match.finish_reason !== 'forfeit') {
        return '';
    }

    return props.match.me.left_early ? 'Kamu menyerah' : 'Lawan menyerah';
});
</script>

<template>
    <article class="match-row" :class="[won ? 'match-row--win' : 'match-row--loss', { 'match-row--compact': compact }]">
        <div class="match-row__result">
            <span class="badge" :class="won ? 'badge--success' : 'badge--danger'">{{ won ? 'Menang' : 'Kalah' }}</span>
        </div>

        <div class="match-row__opp">
            <UserAvatar :user="match.opponent" :size="compact ? 36 : 44" />
            <div style="min-width: 0;">
                <div class="match-row__name">{{ match.opponent?.name ?? 'Lawan' }}</div>
                <div class="match-row__sub">
                    @{{ match.opponent?.username ?? '-' }}
                    <span v-if="note"> · {{ note }}</span>
                </div>
            </div>
        </div>

        <div class="match-row__chips">
            <span class="chip">Level {{ match.level }}</span>
            <span v-for="op in operations" :key="op.value" class="chip" :class="`chip--${op.tone}`">
                <b aria-hidden="true">{{ op.symbol }}</b>{{ op.label }}
            </span>
            <span class="chip chip--navy">{{ match.question_mode === 'different' ? 'Soal berbeda' : 'Soal sama' }}</span>
        </div>

        <div class="match-row__meta">
            <div><strong>{{ match.me.correct_answers }}</strong> vs {{ match.opponent_stats.correct_answers }} benar</div>
            <div>⏱ {{ formatDuration(match.duration_seconds) }}</div>
            <div>{{ formatDateTime(match.finished_at) }}</div>
        </div>
    </article>
</template>