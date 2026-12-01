<template>
    <header class="border-b border-gray-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <AppLogo/>

            <nav v-if="user" class="flex items-center gap-1" aria-label="Main">
                <NavLink :href="route('images.index')" :active="$page.component === 'Images/Index'">
                    Images
                </NavLink>

                <NavLink :href="route('images.create')" :active="$page.component === 'Images/Create'">
                    Create
                </NavLink>

                <span class="ml-3 max-w-40 truncate text-sm text-gray-500 max-md:hidden" :title="user.name">
                    {{ user.name }}
                </span>

                <FormButton
                    link
                    as="button"
                    method="delete"
                    color="white"
                    class="ml-3"
                    :href="route('session.destroy')"
                >
                    Sign Out
                </FormButton>
            </nav>

            <nav v-else class="flex items-center gap-1" aria-label="Main">
                <NavLink :href="route('login')" :active="$page.component === 'Auth/SignIn'">
                    Sign In
                </NavLink>

                <FormButton link class="ml-2" :href="route('sign-up.create')">
                    Sign Up
                </FormButton>
            </nav>
        </div>
    </header>
</template>

<script>
import AppLogo from "@/shared/AppLogo.vue";
import FormButton from "@/shared/FormButton.vue";
import NavLink from "@/shared/NavLink.vue";

export default {
    components: {AppLogo, FormButton, NavLink},
    computed: {
        user() {
            return this.$page.props.auth?.user;
        },
    },
}
</script>
