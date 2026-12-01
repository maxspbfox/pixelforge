<template>
    <select
        class="block w-full rounded-md border bg-white border-gray-300 px-3 py-2 text-sm/6 focus-visible:outline-2 focus-visible:outline-sky-500"
        v-bind="$attrs"
        :value="modelValue"
        @change="$emit('update:modelValue', $event.target.value)"
        @focus="$emit('focus', $event)"
    >
        <slot />
    </select>
</template>

<script>
export default {
    props: {
        modelValue: {
            type: [String, Number],
            default: '',
        },
    },
    emits: ["update:modelValue", "focus"],
}
</script>



<style scoped>

</style>
