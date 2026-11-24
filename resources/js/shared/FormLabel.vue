<template>
    <label class="block text-sm/6 font-medium text-gray-800">
        <slot /> <sup v-if="required" class="text-red-600">*</sup>
    </label>
</template>

<script>
export default {
    props: {
        required: {
            type: Boolean,
            required: false,
            default: false,
        },
    },
}
</script>

<style scoped>

</style>
