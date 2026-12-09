<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3'
import ServerMessageCard from '@/Components/Server/ServerMessageCard.vue'
import ServerStatusCard from '@/Components/Server/ServerStatusCard.vue'
import { Translator } from '@/objects/Translator'
import type { ServerStatus } from '@/types/server'

/**
 * The server, for the admins: how it is right now, polled, and a way to write to the players.
 */
type Props = {
  /** Deferred: skeletons take its place while it is undefined */
  status?: ServerStatus
}

defineProps<Props>()

const POLL_INTERVAL = 10_000

// A poll that fails (the panel is being deployed) leaves the page as it is: the next one will tell
usePoll(POLL_INTERVAL, { only: ['status'], onHttpException: () => false })
</script>
<template>
  <div class="grid grid-cols-1 gap-6 pb-6 lg:grid-cols-2">
    <Head :title="Translator.tl('server')" />
    <ServerStatusCard :status="status" />
    <ServerMessageCard />
  </div>
</template>
