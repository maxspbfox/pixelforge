<template>
    <Link :href="route('images.index')" class="text-blue-500 hover:underline">
        Images
    </Link>

    <h1 class="text-3xl my-6">Create Image</h1>

    {{ estimatePrices }}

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
                @focus="form.clearErrors('size')"
            >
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
                @focus="form.clearErrors('quality')"
            >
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

        <div class="flex items-center gap-2">
            <input type="url"
                   class="block w-full border bg-white border-gray-200 px-3 py-2 text-sm/6 focus-visible:outline-2  focus-visible:outline-sky-500"
                   v-model="newImage"
            >
            <button type="button" @click="addImage">Add</button>
        </div>

        <ul v-if="form.reference_images.length > 0">
            <li v-for="(image, index) in form.reference_images">
                <span>{{ image }}</span>
                <button type="button" @click="deleteImage(index)">Delete</button>

                <FormError v-if="form.errors[`reference_images.${index}`]">
                    {{ form.errors[`reference_images.${index}`] }}
                </FormError>
            </li>

        </ul>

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
import {MEDIUM} from "@/constants/qualities.js";
import {SQUARE} from "@/constants/sizes.js";

import {useForm, router} from "@inertiajs/vue3";
import debounce from "lodash/debounce.js";

export default {
    props: {
        sizes: Array,
        qualities: Array,
        estimatePrices: Object,
    },
    components: {FormError, FormTextarea, FormLabel, FormSelect, FormButton},
    layout: Layout,
    data() {
        return {
            newImage: '',
            form: useForm({
                prompt: '',
                size: SQUARE,
                quality: MEDIUM,
                reference_images: [],
            })
        }
    },
    watch: {
        'form.prompt': debounce(function() {
                this.getPrice();
        }, 300),
        'form.size': function() {
            this.getPrice();
        },
        'form.quality': function() {
            this.getPrice();
        },
        'form.reference_images': {
            handler() {
                this.getPrice();
            },
            deep: true,
        },
    },
    methods: {
        getPrice() {
            router.get(this.route('images.create'), {...this.form.data()}, {
                preserveState: true,
                preserveScroll: true,
                only: ['estimatePrices']
            })
        },
        addImage() {
            if (this.newImage) {
                this.form.reference_images.push(this.newImage);
                this.newImage = '';
            }
        },
        deleteImage(index) {
            this.form.clearErrors();
            this.form.reference_images.splice(index, 1);
        },
        submit() {
            this.form.post(this.route('images.store'), {
                preserveScroll: true,
            });
        }
    },
}
</script>
