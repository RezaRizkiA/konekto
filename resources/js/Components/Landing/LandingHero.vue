<script setup lang="ts">
import KButton from "@/Components/UI/KButton.vue";

// Sample avatar images
const avatars = ["/images/boy.png", "/images/girl.png", "/images/boy2.png"];
</script>

<template>
    <section
        class="relative flex w-full flex-col items-center justify-center overflow-hidden py-24 md:py-32 bg-bg-primary"
    >
        <!-- Background with subtle pattern -->
        <div class="absolute inset-0 z-0">
            <div class="absolute inset-0 bg-bg-primary/90 z-10"></div>
            <div
                class="absolute inset-0 bg-linear-to-b from-bg-primary via-transparent to-bg-primary z-10"
            ></div>
        </div>

        <div
            class="relative z-20 mx-auto flex max-w-4xl flex-col items-center gap-8 px-6 text-center"
        >
            <!-- Badge -->
            <div
                class="inline-flex items-center rounded-full border border-border-primary bg-bg-primary px-3 py-1.5 shadow-sm"
            >
                <span class="mr-2 flex h-2 w-2 rounded-full bg-green-500">
                    <span
                        class="absolute inline-flex h-2 w-2 animate-ping rounded-full bg-green-400 opacity-75"
                    ></span>
                </span>
                <span class="text-xs font-medium text-text-secondary"
                    >New experts added daily</span
                >
            </div>

            <!-- Headline -->
            <h1
                class="text-4xl font-black leading-tight tracking-tight text-text-primary md:text-6xl"
            >
                Expertise on Demand<br />
                <span class="text-gradient">for Everyone.</span>
            </h1>

            <!-- Subheadline -->
            <p
                class="max-w-2xl text-lg font-normal leading-relaxed text-text-secondary md:text-xl"
            >
                Connect with world-class industry consultants via 1-on-1 video
                sessions to accelerate your personal growth or scale your
                business operations.
            </p>

            <!-- CTA Buttons -->
            <div
                class="flex flex-col gap-3 sm:flex-row sm:gap-4 w-full sm:w-auto"
            >
                <KButton
                    variant="primary"
                    size="lg"
                    :href="route('register.client')"
                    class="min-w-[160px] shadow-lg shadow-brand/20"
                >
                    Find an Expert
                </KButton>
                <KButton
                    variant="secondary"
                    size="lg"
                    :href="route('register.expert')"
                    class="min-w-[160px]"
                >
                    Get Started
                </KButton>
            </div>

            <!-- Avatar Group -->
            <div
                class="mt-8 flex flex-col sm:flex-row items-center gap-3 text-sm text-text-secondary"
            >
                <div class="flex -space-x-2">
                    <img
                        v-for="(avatar, index) in avatars"
                        :key="index"
                        :src="avatar"
                        :alt="`User ${index + 1}`"
                        class="inline-block h-8 w-8 rounded-full ring-2 ring-bg-primary object-cover"
                    />
                </div>
                <span
                    >Join
                    <span class="font-semibold text-text-primary">10,000+</span>
                    professionals growing today.</span
                >
            </div>
        </div>
    </section>
</template>

<style scoped>
.text-gradient {
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-image: linear-gradient(to right, #1976d2, #42a5f5);
}
</style>
