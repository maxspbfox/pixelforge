<template>
    <Link :href="route('home')" class="flex items-center gap-2 text-lg font-semibold text-gray-900">
        <svg viewBox="0 0 24 24" class="size-7" aria-hidden="true">
            <rect x="2" y="2" width="9" height="9" rx="2" class="fill-sky-700"/>
            <rect x="13" y="2" width="9" height="9" rx="2" class="fill-sky-400"/>
            <rect x="2" y="13" width="9" height="9" rx="2" class="fill-sky-300"/>
            <rect x="13" y="13" width="9" height="9" rx="2" class="fill-amber-400"/>
        </svg>
        <span class="max-sm:sr-only">Pixelforge</span>
    </Link>
</template>

<script>
export default {}
</script>
