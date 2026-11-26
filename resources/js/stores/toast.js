import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useToastStore = defineStore('toast', () => {
    const items = ref([]);
    let nextId = 1;

    function remove(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    function push(type, message, timeout = 4500) {
        const id = nextId++;
        items.value.push({ id, type, message });

        if (timeout > 0) {
            setTimeout(() => remove(id), timeout);
        }

        return id;
    }

    return {
        items,
        push,
        remove,
        success: (message, timeout) => push('success', message, timeout),
        error: (message, timeout) => push('error', message, timeout),
        warning: (message, timeout) => push('warning', message, timeout),
        info: (message, timeout) => push('info', message, timeout),
    };
});