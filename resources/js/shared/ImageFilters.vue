<template>
    <div class="grid grid-cols-1 items-end gap-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-4">
        <div v-for="field in fields" :key="field.name">
            <FormLabel :for="`filter-${field.name}`">
                {{ field.label }}
            </FormLabel>

            <FormSelect
                :id="`filter-${field.name}`"
                :model-value="filters[field.name] ?? ''"
                @update:model-value="$emit('change', {...filters, [field.name]: $event})"
            >
                <option value="">All</option>
                <option
                    v-for="option in field.options"
                    :key="option"
                    :value="option"
                >
                    {{ field.labels[option] ?? option }}
                </option>
            </FormSelect>
        </div>

        <FormButton color="white" :disabled="!hasFilters" @click="$emit('change', {})">
            Reset
        </FormButton>
    </div>
</template>

<script>
import FormButton from "@/shared/FormButton.vue";
import FormLabel from "@/shared/FormLabel.vue";
import FormSelect from "@/shared/FormSelect.vue";
import {QUALITY_LABELS} from "@/constants/qualities.js";
import {SIZE_LABELS} from "@/constants/sizes.js";
import {STATUS_LABELS} from "@/constants/statuses.js";

export default {
    components: {FormButton, FormLabel, FormSelect},
    props: {
        filters: {type: Object, required: true},
        statuses: {type: Array, required: true},
        qualities: {type: Array, required: true},
        sizes: {type: Array, required: true},
    },
    emits: ['change'],
    computed: {
        fields() {
            return [
                {name: 'status', label: 'Status', options: this.statuses, labels: STATUS_LABELS},
                {name: 'quality', label: 'Quality', options: this.qualities, labels: QUALITY_LABELS},
                {name: 'size', label: 'Size', options: this.sizes, labels: SIZE_LABELS},
            ];
        },
        hasFilters() {
            return Object.values(this.filters).some(Boolean);
        },
    },
}
</script>
