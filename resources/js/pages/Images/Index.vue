<template>
    <div class="flex flex-col gap-6">
        <Head title="Images"/>

        <div class="flex items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold text-gray-900">Images</h1>

            <FormButton link :href="route('images.create')">
                Create Image
            </FormButton>
        </div>

        <ImageFilters
            v-if="hasFilters || images.meta.total > 0"
            :filters="filters"
            :statuses="statuses"
            :qualities="qualities"
            :sizes="sizes"
            @change="applyFilters"
        />

        <template v-if="images.data.length > 0">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ImageCard
                    v-for="image in images.data"
                    :key="image.id"
                    :image="image"
                />
            </div>

            <Pagination :model="images.meta"/>
        </template>

        <p v-else class="rounded-lg border border-dashed border-gray-300 p-12 text-center text-gray-500">
            {{ hasFilters ? 'No images match the filters.' : 'You have no images yet.' }}
        </p>
    </div>
</template>

<script>
import Layout from "@/layouts/Layout.vue"
import FormButton from "@/shared/FormButton.vue";
import ImageCard from "@/shared/ImageCard.vue";
import ImageFilters from "@/shared/ImageFilters.vue";
import Pagination from "@/shared/Pagination.vue";

import {router, usePoll} from "@inertiajs/vue3";

const POLL_INTERVAL = 5000;

export default {
    components: {FormButton, ImageCard, ImageFilters, Pagination},
    props: {
        images: Object,
        filters: Object,
        statuses: Array,
        qualities: Array,
        sizes: Array,
    },
    layout: Layout,
    setup() {
        const {start, stop} = usePoll(POLL_INTERVAL, {only: ['images']}, {autoStart: false});

        return {startPolling: start, stopPolling: stop};
    },
    computed: {
        hasFilters() {
            return Object.values(this.filters).some(Boolean);
        },
        hasUnfinishedImages() {
            return this.images.data.some(image => !image.is_final);
        },
    },
    watch: {
        hasUnfinishedImages() {
            this.togglePolling();
        },
    },
    mounted() {
        this.togglePolling();
    },
    methods: {
        applyFilters(filters) {
            const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value));

            router.cancelAll({sync: false, prefetch: false});
            router.get(this.route('images.index'), query, {
                preserveState: true,
                preserveScroll: true,
                only: ['images', 'filters'],
            });
        },
        togglePolling() {
            if (this.hasUnfinishedImages) {
                this.startPolling();
            } else {
                this.stopPolling();
            }
        },
    },
}
</script>
