<template>
    <article class="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="aspect-square bg-gray-100 flex items-center justify-center text-sm text-gray-500">
            <a
                v-if="hasAvailableImage"
                :href="image.image_url"
                target="_blank"
                rel="noopener"
                class="size-full"
            >
                <img
                    :src="image.image_url"
                    :alt="image.prompt"
                    loading="lazy"
                    class="size-full object-contain"
                >
            </a>

            <div
                v-else
                class="size-full flex items-center justify-center p-4 text-center"
                :class="{'animate-pulse bg-gray-200': !image.is_final}"
            >
                {{ placeholder }}
            </div>
        </div>

        <div class="flex flex-1 flex-col gap-3 p-4">
            <div class="flex items-center justify-between gap-2">
                <StatusBadge :status="image.status" :is-final="image.is_final"/>

                <time :datetime="image.created_at" class="text-xs text-gray-500">
                    {{ createdAt }}
                </time>
            </div>

            <p class="line-clamp-3 text-sm text-gray-900 wrap-anywhere" :title="image.prompt">
                {{ image.prompt }}
            </p>

            <FormError v-if="image.error?.message">
                {{ image.error.message }}
            </FormError>

            <dl class="mt-auto grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 border-t border-gray-100 pt-3 text-xs">
                <dt class="text-gray-500">Size</dt>
                <dd class="text-right">{{ image.size }}</dd>

                <dt class="text-gray-500">Quality</dt>
                <dd class="text-right capitalize">{{ image.quality }}</dd>

                <template v-if="image.estimated_min_price && image.estimated_max_price">
                    <dt class="text-gray-500">Estimate</dt>
                    <dd class="text-right tabular-nums">
                        {{ image.estimated_min_price }} – {{ image.estimated_max_price }}
                    </dd>
                </template>

                <template v-if="image.user_price">
                    <dt class="text-gray-500">Charged</dt>
                    <dd class="text-right font-semibold tabular-nums">{{ image.user_price }}</dd>
                </template>
            </dl>
        </div>
    </article>
</template>

<script>
import FormError from "@/shared/FormError.vue";
import StatusBadge from "@/shared/StatusBadge.vue";

export default {
    components: {FormError, StatusBadge},
    props: {
        image: {type: Object, required: true},
    },
    computed: {
        isExpired() {
            return this.image.image_url_expires_at !== null
                && new Date(this.image.image_url_expires_at) <= new Date();
        },
        hasAvailableImage() {
            return Boolean(this.image.image_url) && !this.isExpired;
        },
        placeholder() {
            if (this.image.image_url && this.isExpired) {
                return 'Image expired';
            }

            return this.image.is_final ? 'No image' : 'Generating…';
        },
        createdAt() {
            return new Date(this.image.created_at).toLocaleString();
        },
    },
}
</script>
