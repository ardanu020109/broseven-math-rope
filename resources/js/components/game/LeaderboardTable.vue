<script setup>
import UserAvatar from '@/components/common/UserAvatar.vue';

defineProps({
    entries: { type: Array, default: () => [] },
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <div class="table-wrap scroll-thin">
        <table class="lb">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Pemain</th>
                    <th class="lb__num">Menang</th>
                    <th v-if="!compact" class="lb__num">Kalah</th>
                    <th class="lb__num">Main</th>
                    <th class="lb__num">Win rate</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="entry in entries" :key="entry.user.id" :class="{ 'is-me': entry.is_me }">
                    <td><span class="rank" :class="`rank--${entry.rank}`">{{ entry.rank }}</span></td>
                    <td>
                        <div class="user-cell">
                            <UserAvatar :user="entry.user" :size="36" />
                            <div>
                                <div class="user-cell__name">{{ entry.user.name }}<span v-if="entry.is_me"> (kamu)</span></div>
                                <div class="user-cell__sub">@{{ entry.user.username ?? '-' }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="lb__num"><strong>{{ entry.wins }}</strong></td>
                    <td v-if="!compact" class="lb__num">{{ entry.losses }}</td>
                    <td class="lb__num">{{ entry.total_matches }}</td>
                    <td class="lb__num">{{ entry.win_rate }}%</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>