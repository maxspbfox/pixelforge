<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="current.className"
    >
        <span
            v-if="!isFinal"
            class="size-1.5 rounded-full bg-current animate-pulse"
        ></span>
        {{ current.label }}
    </span>
</template>

<script>
export default {
    props: {
        status: {type: String, required: true},
        isFinal: {type: Boolean, default: false},
    },
    data() {
        return {
            statuses: {
                pending: {label: 'Submitting', className: 'bg-gray-100 text-gray-700'},
                queued: {label: 'Queued', className: 'bg-yellow-100 text-yellow-800'},
                processing: {label: 'Processing', className: 'bg-sky-100 text-sky-800'},
                succeeded: {label: 'Succeeded', className: 'bg-green-100 text-green-800'},
                failed: {label: 'Failed', className: 'bg-red-100 text-red-800'},
            },
        };
    },
    computed: {
        current() {
            return this.statuses[this.status] ?? {label: this.status, className: 'bg-gray-100 text-gray-700'};
        },
    },
}
</script>
