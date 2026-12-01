<template>
    <div class="flex flex-col gap-6">
        <Head title="Create Image"/>

        <div class="flex items-center justify-between gap-4">
            <h1 class="text-3xl">Create Image</h1>

            <Link :href="route('images.index')" class="text-sky-600 hover:underline">
                My images
            </Link>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            <div class="flex flex-col gap-5 rounded-lg border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
                <div>
                    <FormLabel required for="prompt">
                        Prompt
                    </FormLabel>

                    <FormTextarea
                        id="prompt"
                        rows="6"
                        placeholder="A lighthouse on a cliff at dawn, oil painting"
                        v-model="form.prompt"
                        @focus="form.clearErrors('prompt')"
                    />

                    <div
                        class="mt-1 text-right text-xs tabular-nums"
                        :class="promptLength > maxPromptLength ? 'text-red-500' : 'text-gray-500'"
                    >
                        {{ promptLength }} / {{ maxPromptLength }}
                    </div>

                    <FormError v-if="form.errors.prompt">
                        {{ form.errors.prompt }}
                    </FormError>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <FormLabel required for="size">
                            Size
                        </FormLabel>

                        <FormSelect
                            id="size"
                            v-model="form.size"
                            @focus="form.clearErrors('size')"
                        >
                            <option
                                v-for="size in sizes"
                                :key="size"
                                :value="size"
                            >
                                {{ sizeLabels[size] ?? size }}
                            </option>
                        </FormSelect>

                        <FormError v-if="form.errors.size">
                            {{ form.errors.size }}
                        </FormError>
                    </div>

                    <div>
                        <FormLabel required for="quality">
                            Quality
                        </FormLabel>

                        <FormSelect
                            id="quality"
                            class="capitalize"
                            v-model="form.quality"
                            @focus="form.clearErrors('quality')"
                        >
                            <option
                                v-for="quality in qualities"
                                :key="quality"
                                :value="quality"
                            >
                                {{ quality }}
                            </option>
                        </FormSelect>

                        <FormError v-if="form.errors.quality">
                            {{ form.errors.quality }}
                        </FormError>
                    </div>
                </div>

                <div>
                    <FormLabel for="reference-image">
                        Reference images ({{ form.reference_images.length }} / {{ maxReferenceImages }})
                    </FormLabel>

                    <div v-if="canAddImage" class="flex gap-2">
                        <FormInput
                            id="reference-image"
                            ref="newImage"
                            type="url"
                            placeholder="https://example.com/image.png"
                            class="min-w-0 flex-1"
                            v-model="newImage"
                            @keydown.enter.prevent="addImage"
                        />

                        <FormButton color="gray" :disabled="!newImage" @click="addImage">
                            Add
                        </FormButton>
                    </div>

                    <FormError v-if="form.errors.reference_images">
                        {{ form.errors.reference_images }}
                    </FormError>

                    <ul
                        v-if="form.reference_images.length > 0"
                        class="mt-3 flex flex-col divide-y divide-gray-200 rounded-lg border border-gray-200"
                    >
                        <li
                            v-for="(image, index) in form.reference_images"
                            :key="`${index}-${image}`"
                            class="px-3 py-2 text-sm"
                        >
                            <div class="flex items-center gap-3">
                                <span class="min-w-0 flex-1 truncate" :title="image">{{ image }}</span>

                                <button
                                    type="button"
                                    class="cursor-pointer text-red-600 hover:underline"
                                    :aria-label="`Remove ${image}`"
                                    @click="deleteImage(index)"
                                >
                                    Remove
                                </button>
                            </div>

                            <FormError v-if="form.errors[`reference_images.${index}`]">
                                {{ form.errors[`reference_images.${index}`] }}
                            </FormError>
                        </li>
                    </ul>
                </div>
            </div>

            <aside class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-white p-6 shadow-sm lg:sticky lg:top-6">
                <div>
                    <h2 class="text-sm text-gray-500">Estimated price</h2>

                    <p
                        class="text-xl font-semibold tabular-nums transition-opacity"
                        :class="{'opacity-40': isEstimating}"
                        aria-live="polite"
                    >
                        {{ formatPrice(estimatePrices.min) }} – {{ formatPrice(estimatePrices.max) }}
                    </p>
                </div>

                <p class="text-xs text-gray-500">
                    The final price depends on how many tokens the generation uses. You pay the actual price,
                    and failed generations are free.
                </p>

                <FormButton color="green" type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Submitting…' : 'Generate' }}
                </FormButton>
            </aside>
        </form>
    </div>
</template>

<script>
import Layout from "@/layouts/Layout.vue"
import FormLabel from "@/shared/FormLabel.vue";
import FormInput from "@/shared/FormInput.vue";
import FormTextarea from "@/shared/FormTextarea.vue";
import FormError from "@/shared/FormError.vue";
import FormSelect from "@/shared/FormSelect.vue";
import FormButton from "@/shared/FormButton.vue";
import {MEDIUM} from "@/constants/qualities.js";
import {LANDSCAPE, PORTRAIT, SQUARE} from "@/constants/sizes.js";

import {useForm, router} from "@inertiajs/vue3";
import debounce from "lodash/debounce.js";

const PRICE_DECIMALS = 9;

export default {
    props: {
        sizes: Array,
        qualities: Array,
        estimatePrices: Object,
    },
    components: {FormError, FormInput, FormTextarea, FormLabel, FormSelect, FormButton},
    layout: Layout,
    data() {
        return {
            newImage: '',
            isEstimating: false,
            maxPromptLength: 4000,
            maxReferenceImages: 4,
            sizeLabels: {
                [SQUARE]: `Square (${SQUARE})`,
                [LANDSCAPE]: `Landscape (${LANDSCAPE})`,
                [PORTRAIT]: `Portrait (${PORTRAIT})`,
            },
            form: useForm({
                prompt: '',
                size: SQUARE,
                quality: MEDIUM,
                reference_images: [],
            })
        }
    },
    computed: {
        promptLength() {
            return [...this.form.prompt].length;
        },
        canAddImage() {
            return this.form.reference_images.length < this.maxReferenceImages;
        },
    },
    watch: {
        'form.prompt': function() {
            this.getPriceDebounced();
        },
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
    created() {
        this.getPriceDebounced = debounce(() => this.getPrice(), 300);
    },
    beforeUnmount() {
        this.getPriceDebounced.cancel();
    },
    methods: {
        getPrice() {
            if (this.form.processing) {
                return;
            }

            router.get(this.route('images.create'), {...this.form.data()}, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                showProgress: false,
                only: ['estimatePrices'],
                onStart: () => this.isEstimating = true,
                onFinish: () => this.isEstimating = false,
            })
        },
        formatPrice(price) {
            return `$${Number(price).toFixed(PRICE_DECIMALS)}`;
        },
        addImage() {
            if (!this.newImage || !this.canAddImage || !this.$refs.newImage.$el.reportValidity()) {
                return;
            }

            this.form.clearErrors('reference_images');
            this.form.reference_images.push(this.newImage);
            this.newImage = '';
        },
        deleteImage(index) {
            this.form.clearErrors();
            this.form.reference_images.splice(index, 1);
        },
        async submit() {
            this.addImage();

            await this.$nextTick();

            this.getPriceDebounced.cancel();
            this.form.post(this.route('images.store'), {
                preserveScroll: true,
            });
        }
    },
}
</script>
