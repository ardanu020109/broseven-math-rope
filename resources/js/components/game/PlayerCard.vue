<script setup>
import UserAvatar from '@/components/common/UserAvatar.vue';

defineProps({
    player: { type: Object, default: null },
    side: { type: String, required: true },
    isMe: { type: Boolean, default: false },
});
</script>

<template>
    <article
        class="player-card"
        :class="[`player-card--${side}`, { 'player-card--empty': !player, 'player-card--ready': player?.is_ready }]"
    >
        <template v-if="player">
            <UserAvatar :user="player" :size="72" />
            <h3>{{ player.name }}</h3>
            <p>@{{ player.username ?? '-' }}</p>
            <div class="player-card__tags">
                <span v-if="isMe" class="badge badge--info">Kamu</span>
                <span class="badge" :class="player.is_ready ? 'badge--success' : 'badge--muted'">
                    {{ player.is_ready ? 'Siap' : 'Belum siap' }}
                </span>
                <span v-if="player.is_connected === false" class="badge badge--danger">Terputus</span>
            </div>
        </template>

        <template v-else>
            <span class="player-card__wait" aria-hidden="true"></span>
            <h3>Menunggu lawan...</h3>
            <p>Bagikan kode room ke temanmu.</p>
        </template>
    </article>
</template>