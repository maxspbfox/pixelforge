<template>
    <div class="flex flex-row items-center gap-1">
        <input
            type="radio"
            v-bind="$attrs"
            :value="value"
            :checked="value===modelValue"
            class="h-4 w-4"
            @change="$emit('update:modelValue', value)"
            @focus="$emit('focus', $event)"
        />
        <label v-if="label">
            {{ label }}
        </label>
    </div>
</template>

<script>
export default {
    props: {
        label: {
            type: String,
            default: '',
        },
        modelValue: {
            type: [String, Number],
            default: '',
        },
        value: {
            type: [String, Number],
            required: true,
        },
    },
    emits: ['update:modelValue', 'focus'],
}
</script>

<style scoped>

</style>
