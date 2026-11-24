<template>
    <h1 class="text-3xl mb-6">Generate Image</h1>

    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <FormLabel required>
                Prompt
            </FormLabel>

            <FormTextarea
                v-model="form.prompt"
                @focus="form.clearErrors('prompt')"
            />

            <FormError v-if="form.errors.prompt">
                {{ form.errors.prompt }}
            </FormError>
        </div>

        <div>
            <FormLabel>
                Size
            </FormLabel>

            <FormSelect
                v-model="form.size"
                @focus="form.clearErrors()"
            >
                <option value="">Choose...</option>
                <option
                    v-for="size in sizes"
                    :value="size">
                    {{ size }}
                </option>
            </FormSelect>

            <FormError v-if="form.errors.size">
                {{ form.errors.size }}
            </FormError>
        </div>

        <div>
            <FormLabel>
                Quality
            </FormLabel>

            <FormSelect
                v-model="form.quality"
                @focus="form.clearErrors()"
            >
                <option value="">Choose...</option>
                <option
                    v-for="quality in qualities"
                    :value="quality">
                    {{ quality }}
                </option>
            </FormSelect>

            <FormError v-if="form.errors.quality">
                {{ form.errors.quality }}
            </FormError>
        </div>

        <div class="flex justify-end">
            <FormButton
                color="green"
                class="text-center"
                type="submit"
                :disabled="form.processing">
                Generate
            </FormButton>
        </div>

    </form>
</template>

<script>
import Layout from "@/layouts/Layout.vue"
import FormLabel from "@/shared/FormLabel.vue";
import FormTextarea from "@/shared/FormTextarea.vue";
import FormError from "@/shared/FormError.vue";
import FormSelect from "@/shared/FormSelect.vue";
import FormButton from "@/shared/FormButton.vue";

import {useForm} from "@inertiajs/vue3";
export default {
    props: {
        sizes: Array,
        qualities: Array,
    },
    components: {FormError, FormTextarea, FormLabel, FormSelect, FormButton},
    layout: Layout,
    data() {
        return {
            form: useForm({
                prompt: '',
                size: '',
                quality: '',
                reference_images: '',
            })
        }
    },
    methods: {
        submit() {
            this.form.post(this.route('images.store'), {
                preserveScroll: true,
            });
        }
    },
}
</script>
