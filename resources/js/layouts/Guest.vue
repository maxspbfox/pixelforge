<template>
    <div class="flex flex-col items-center justify-center min-h-screen">
        <header class="h-20 w-full flex items-center justify-between">
            <Link :href="route('home')">
                <img src="" alt="Logo" >
            </Link>

            {{  }}
            <ul class="flex items-center gap-2">
                <Link :href="route('login')"
                      class="hover:underline"
                      :class="$page.component === 'Auth/SignIn' ? 'underline' : ''"
                >
                    Sign In
                </Link>

                <Link :href="route('sign-up.create')"
                      class="hover:underline"
                      :class="$page.component === 'Auth/SignUp' ? 'underline' : ''"
                >
                    Sign Up
                </Link>
            </ul>
        </header>

        <main class="flex-1 bg-gray-100 w-full flex flex-col items-center justify-center">
            <div class="mx-auto w-full sm:max-w-xl border border-gray-300 p-6">
                <slot/>
            </div>
        </main>

        <footer class="bg-black h-20 flex flex-col items-center justify-center text-white w-full">
            Footer
        </footer>
    </div>

</template>

<script>
import {usePage} from "@inertiajs/vue3";
export default {}
</script>
