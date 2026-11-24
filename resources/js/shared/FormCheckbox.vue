<template>
    <div class="flex flex-row items-center gap-1">
        <input
            type="checkbox"
            class="h-4 w-4 rounded-sm border-zinc-300"
            :checked="modelValue"
            @change="$emit('update:modelValue', $event.target.checked)"
            @focus="$emit('focus', $event)"
        />

        <FormLabel v-if="label">
            {{ label }}
        </FormLabel>
    </div>

</template>

<script>
import FormLabel from '@/shared/FormLabel.vue';
export default {
    props: {
        label: {
            type: String,
            default: '',
        },
        modelValue: {
            type: Boolean,
            default: false,
        },
    },
    emits: ["update:modelValue", "focus"],
    components: {FormLabel},
}
</script>



<style scoped>

</style>
