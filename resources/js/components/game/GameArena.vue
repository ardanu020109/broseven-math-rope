<script setup>
import { computed } from 'vue';
import UserAvatar from '@/components/common/UserAvatar.vue';

const props = defineProps({
    ropePosition: { type: Number, default: 0 },
    winPosition: { type: Number, default: 10 },
    players: { type: Array, default: () => [] },
});

const left = computed(() => props.players.find((p) => p.side === 'left') ?? null);
const right = computed(() => props.players.find((p) => p.side === 'right') ?? null);

const knotLeft = computed(() => `${50 + (props.ropePosition / props.winPosition) * 42}%`);
const leftMeter = computed(() => `${(Math.max(0, -props.ropePosition) / props.winPosition) * 100}%`);
const rightMeter = computed(() => `${(Math.max(0, props.ropePosition) / props.winPosition) * 100}%`);
</script>

<template>
    <section class="arena" aria-label="Arena tarik tambang">
        <div class="arena__top">
            <div class="arena__side">
                <UserAvatar :user="left" :size="48" />
                <div>
                    <div class="arena__name">{{ left?.name }}<span v-if="left?.is_me"> (kamu)</span></div>
                    <div class="arena__score">{{ left?.correct_answers ?? 0 }} benar · skor {{ left?.score ?? 0 }}</div>
                </div>
            </div>
            <div class="arena__side arena__side--right">
                <UserAvatar :user="right" :size="48" />
                <div>
                    <div class="arena__name">{{ right?.name }}<span v-if="right?.is_me"> (kamu)</span></div>
                    <div class="arena__score">{{ right?.correct_answers ?? 0 }} benar · skor {{ right?.score ?? 0 }}</div>
                </div>
            </div>
        </div>

        <div class="arena__field" role="img" :aria-label="`Posisi tali ${ropePosition} dari batas ${winPosition}`">
            <span class="arena__line arena__line--left"></span>
            <span class="arena__line arena__line--center"></span>
            <span class="arena__line arena__line--right"></span>
            <div class="arena__rope"></div>
            <div class="arena__knot" :style="{ left: knotLeft }"></div>
            <div class="arena__player arena__player--left"><UserAvatar :user="left" :size="56" /></div>
            <div class="arena__player arena__player--right"><UserAvatar :user="right" :size="56" /></div>
        </div>

        <div class="arena__meters" aria-hidden="true">
            <div class="meter"><span :style="{ width: leftMeter }"></span></div>
            <div class="meter meter--right"><span :style="{ width: rightMeter }"></span></div>
        </div>
    </section>
</template>