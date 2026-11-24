<template>
    <div class="flex gap-2"
         :class="[vertical ? 'flex-col' : 'flex-row']">
        <FormRadio
            v-for="option in options"
            :key="option.value"
            :name="name"
            :label="option.label"
            :value="option.value"
            :modelValue="modelValue"
            @update:modelValue="$emit('update:modelValue', $event)"
            @focus="$emit('focus', $event)"
        />
    </div>
</template>

<script>
import FormRadio from "@/shared/FormRadio.vue";

export default {
    props: {
        options: {
            type: Array,
            required: true,
        },
        name: {
            type: String,
            required: true,
        },
        modelValue: {
            type: [String, Number],
        },
        vertical: {
            type: Boolean,
            default: false,
        },
    },
    components: {FormRadio},
    emits: ["update:modelValue", "focus"],
}
</script>


<style scoped>

</style>
