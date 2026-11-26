import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { fetchSite } from '@/services/siteService';

export const useSiteStore = defineStore('site', () => {
    const settings = ref(null);
    const faqs = ref([]);
    const loaded = ref(false);
    const failed = ref(false);
    let pending = null;

    const name = computed(() => settings.value?.site_name || 'BroSeven! Math Rope');
    const tagline = computed(() => settings.value?.site_tagline || 'Think Fast. Pull Hard. Win Together!');
    const logoUrl = computed(() => settings.value?.logo_url || null);
    const contactEmail = computed(() => settings.value?.contact_email || '');

    function load(force = false) {
        if (pending && !force) {
            return pending;
        }

        failed.value = false;

        pending = fetchSite()
            .then((response) => {
                settings.value = response.data.settings;
                faqs.value = response.data.faqs;
                loaded.value = true;
            })
            .catch(() => {
                failed.value = true;
                pending = null;
            });

        return pending;
    }

    function applySettings(value) {
        settings.value = value;
    }

    return { settings, faqs, loaded, failed, name, tagline, logoUrl, contactEmail, load, applySettings };
});