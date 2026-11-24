<template>
  <h1 class="text-xl">{{ greeting }}</h1>
</template>

<script>
export default {
  props: {
    greeting: String,
  },
}
</script>