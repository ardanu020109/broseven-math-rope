import { onBeforeUnmount, ref } from 'vue';
import { connectEcho } from '@/services/echo';
import { sendHeartbeat } from '@/services/gameService';

export const ROOM_EVENTS = [
    'PlayerJoinedRoom', 'PlayerReady', 'RoomUpdated', 'GameCountdownStarted', 'GameStarted',
    'QuestionGenerated', 'AnswerSubmitted', 'AnswerResult', 'RopePositionUpdated',
    'PlayerDisconnected', 'PlayerReconnected', 'GameFinished',
];

/**
 * Menghubungkan halaman ke channel room (push), mengirim heartbeat, dan menjadwalkan
 * polling cadangan: cepat saat WebSocket putus, lambat saat WebSocket aktif.
 */
export function useRoomRealtime({
    getCode,
    refresh,
    onEvent = () => {},
    onForbidden = () => {},
    fastMs = 1500,
    slowMs = 10000,
    beatMs = 4000,
}) {
    const connection = ref('connecting'); // connecting | live | offline
    const peers = ref({});
    const limits = ref({ forfeit_after: 30, idle_room_after: 60 });

    let echo = null;
    let channelName = null;
    let stateHandler = null;
    let pollTimer = null;
    let beatTimer = null;
    let refreshTimer = null;
    let stopped = true;
    let socketState = 'connecting';
    let subscribed = false;

    function requestRefresh() {
        if (stopped || refreshTimer) {
            return;
        }

        refreshTimer = setTimeout(() => {
            refreshTimer = null;
            refresh();
        }, 40);
    }

    function restartPolling() {
        clearInterval(pollTimer);
        pollTimer = null;

        if (!stopped) {
            pollTimer = setInterval(refresh, connection.value === 'live' ? slowMs : fastMs);
        }
    }

    async function beat() {
        if (stopped) {
            return;
        }

        try {
            const { data } = await sendHeartbeat(getCode());
            peers.value = Object.fromEntries(data.players.map((p) => [p.user_id, p.is_connected]));
            limits.value = { forfeit_after: data.forfeit_after, idle_room_after: data.idle_room_after };
            onEvent('Heartbeat', data);
        } catch (error) {
            const status = error.response?.status;

            if (status === 403 || status === 404) {
                onForbidden();
            }
        }
    }

    function evaluate() {
        let next = 'offline';

        if (socketState === 'connected' && subscribed) {
            next = 'live';
        } else if (['connecting', 'initialized', 'connected'].includes(socketState)) {
            next = 'connecting';
        }

        if (connection.value === next) {
            return;
        }

        connection.value = next;
        restartPolling();

        if (next === 'live') {
            requestRefresh();
            beat();
        }
    }

    function handle(name, payload) {
        if (name === 'PlayerDisconnected') {
            peers.value = { ...peers.value, [payload.user_id]: false };
        } else if (name === 'PlayerReconnected') {
            peers.value = { ...peers.value, [payload.user_id]: true };
        }

        onEvent(name, payload);
        requestRefresh();
    }

    function stop() {
        stopped = true;
        clearInterval(pollTimer);
        clearInterval(beatTimer);
        clearTimeout(refreshTimer);
        pollTimer = null;
        beatTimer = null;
        refreshTimer = null;

        if (echo && channelName) {
            if (stateHandler) {
                echo.connector?.pusher?.connection?.unbind('state_change', stateHandler);
            }

            try {
                echo.leave(channelName);
            } catch {
                // abaikan
            }
        }

        channelName = null;
        stateHandler = null;
    }

    async function start() {
        stop();
        stopped = false;
        subscribed = false;
        connection.value = 'connecting';

        restartPolling();
        beat();
        beatTimer = setInterval(beat, beatMs);

        try {
            echo = await connectEcho();
        } catch {
            socketState = 'failed';
            evaluate();

            return;
        }

        if (stopped) {
            return;
        }

        const connectionApi = echo.connector?.pusher?.connection;
        socketState = connectionApi?.state ?? 'connecting';

        stateHandler = ({ current }) => {
            socketState = current;

            if (current !== 'connected') {
                subscribed = false;
            }

            evaluate();
        };
        connectionApi?.bind('state_change', stateHandler);

        channelName = `room.${getCode()}`;

        const channel = echo.join(channelName);

        channel
            .here(() => {
                subscribed = true;
                evaluate();
            })
            .joining(() => requestRefresh())
            .leaving(() => {
                requestRefresh();
                beat();
            })
            .error(() => {
                subscribed = false;
                evaluate();
            });

        ROOM_EVENTS.forEach((name) => {
            channel.listen(`.${name}`, (payload) => handle(name, payload));
        });

        evaluate();
    }

    onBeforeUnmount(stop);

    return { connection, peers, limits, start, stop, requestRefresh };
}