<template>
    <Head  title="Sign Up"/>

    <h1 class="text-3xl mb-6">
        Registration
    </h1>

    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <FormLabel required>
                Name
            </FormLabel>

            <FormInput
                type="text"
                name="name"
                autocomplete="name"
                v-model="form.name"
                @focus="form.clearErrors()"
            />

            <FormError v-if="form.errors.name">
                {{ form.errors.name }}
            </FormError>
        </div>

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

        <div>
            <FormLabel required>
                Password Confirmation
            </FormLabel>

            <FormInput
                type="password"
                name="password_confirmation"
                v-model="form.password_confirmation"
                @focus="form.clearErrors()"
            />

            <FormError v-if="form.errors.password_confirmation">
                {{ form.errors.password_confirmation }}
            </FormError>
        </div>

        <FormButton
            color="green"
            class="w-full"
            type="submit"
            :disabled="form.processing">
            Sign Up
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
                name: null,
                email: null,
                password: null,
                password_confirmation: null,
            })
        };
    },
    methods: {
        submit() {
            this.form.post(route('sign-up.store'));
        }
    },
}
</script>
