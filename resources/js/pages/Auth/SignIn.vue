<template>
    <Head  title="Sign Up"/>

    <h1 class="text-3xl mb-6">
        Sign In
    </h1>

    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <FormLabel required>
                Email
            </FormLabel>

            <FormInput
                type="email"
                name="email"
                autocomplete="email"
                v-model="form.email"
                @focus="form.clearErrors()"
            />

            <FormError v-if="form.errors.email">
                {{ form.errors.email }}
            </FormError>
        </div>

        <div>
            <FormLabel required>
                Password
            </FormLabel>

            <FormInput
                type="password"
                name="password"
                autocomplete="current-password"
                v-model="form.password"
                @focus="form.clearErrors()"
            />

            <FormError v-if="form.errors.password">
                {{ form.errors.password }}
            </FormError>
        </div>

        <FormButton
            color="green"
            class="w-full"
            type="submit"
            :disabled="form.processing">
            Sign In
        </FormButton>
    </form>
</template>

<script>
import Guest from "@/layouts/Guest.vue";
import FormLabel from "@/shared/FormLabel.vue";
import FormError from "@/shared/FormError.vue";
import FormInput from "@/shared/FormInput.vue";
import FormButton from "@/shared/FormButton.vue";
import FormSelect from "@/shared/FormSelect.vue";

import {useForm} from "@inertiajs/vue3";

export default {
    components: {FormSelect, FormInput, FormLabel, FormError, FormButton},
    layout: Guest,
    data() {
        return {
            form: useForm({
                email: null,
                password: null,
            })
        };
    },
    methods: {
        submit() {
            this.form.post(route('session.store'));
        }
    },
}
</script>
