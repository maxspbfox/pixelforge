<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="className"
    >
        <span
            v-if="!isFinal"
            class="size-1.5 rounded-full bg-current animate-pulse"
        ></span>
        {{ label }}
    </span>
</template>

<script>
import {STATUS_LABELS} from "@/constants/statuses.js";

export default {
    props: {
        status: {type: String, required: true},
        isFinal: {type: Boolean, default: false},
    },
    data() {
        return {
            classNames: {
                pending: 'bg-gray-100 text-gray-700',
                queued: 'bg-yellow-100 text-yellow-800',
                processing: 'bg-sky-100 text-sky-800',
                succeeded: 'bg-green-100 text-green-800',
                failed: 'bg-red-100 text-red-800',
            },
        };
    },
    computed: {
        label() {
            return STATUS_LABELS[this.status] ?? this.status;
        },
        className() {
            return this.classNames[this.status] ?? 'bg-gray-100 text-gray-700';
        },
    },
}
</script>
