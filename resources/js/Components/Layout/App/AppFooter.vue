<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Podcast } from 'lucide-vue-next';
</script>

<template>
  <footer class="bg-inverse-surface text-on-primary-container border-t-2 border-black mt-auto">
    <div class="mx-auto max-w-360 px-6 lg:px-12 py-12 flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
      <div class="flex flex-1 justify-start">
                <Link href="/experts" class="flex items-center gap-1.5 sm:gap-2 group">
                    <div
                        class="flex-center h-7 w-7 sm:h-8 sm:w-8 rounded-lg bg-primary text-on-primary"
                    >
                        <Podcast class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                    </div>
                    <h1
                        class="text-lg sm:text-xl lg:text-2xl uppercase font-bold tracking-tight text-primary"
                    >
                        Konekto
                    </h1>
                </Link>
            </div>
      
      <div class="flex flex-wrap gap-6 md:gap-12">
        <Link href="/help" class="text-xs font-bold uppercase tracking-widest transition-colors">Help Center</Link>
        <Link href="/support" class="text-xs font-bold uppercase tracking-widest transition-colors">Support</Link>
        <Link :href="route('terms')" class="text-xs font-bold uppercase tracking-widest transition-colors">Terms of Service</Link>
        <Link :href="route('privacy')" class="text-xs font-bold uppercase tracking-widest transition-colors">Privacy Policy</Link>
      </div>
    </div>
    <div class="border-t border-white/20">
      <div class="mx-auto max-w-360 px-6 lg:px-12 py-6 flex justify-between items-center">
        <div class="text-[10px] font-mono text-gray-500 uppercase tracking-widest">
          &copy; 2025 Konekto Inc. All Systems Operational.
        </div>
        <div class="flex gap-4">
          <a href="#" class="text-gray-500 hover:text-white transition-colors"><span class="material-symbols-outlined text-sm">public</span></a>
          <a href="#" class="text-gray-500 hover:text-white transition-colors"><span class="material-symbols-outlined text-sm">mail</span></a>
        </div>
      </div>
    </div>
  </footer>
</template>
