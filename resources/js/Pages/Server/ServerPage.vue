<script setup lang="ts">
import { Head, usePoll } from '@inertiajs/vue3'
import { computed } from 'vue'
import ServerBackupsCard from '@/Components/Server/ServerBackupsCard.vue'
import ServerMessageCard from '@/Components/Server/ServerMessageCard.vue'
import ServerOperationCard from '@/Components/Server/ServerOperationCard.vue'
import ServerStatusCard from '@/Components/Server/ServerStatusCard.vue'
import ServerUpgradeCard from '@/Components/Server/ServerUpgradeCard.vue'
import { Translator } from '@/objects/Translator'
import type {
  Backup,
  ServerOperation,
  ServerStatus,
  ServerUpgrade,
} from '@/types/server'

/**
 * The server, for the admins: how it is right now, its backups and the last operation, polled, a way to write
 * to the players, and its upgrade to the latest release.
 */
type Props = {
  /** Deferred, as the rest: skeletons take their place while they are undefined */
  status?: ServerStatus
  backups?: Backup[]
  upgrade?: ServerUpgrade
  /** Null when there has never been one */
  operation?: ServerOperation | null
}

const props = defineProps<Props>()

// Another operation is on the way: the buttons wait
const busy = computed(
  () =>
    props.operation?.status === 'pending' ||
    props.operation?.status === 'running'
)

const POLL_INTERVAL = 10_000

// A poll that fails (the panel is being deployed) leaves the page as it is: the next one will tell
usePoll(POLL_INTERVAL, {
  only: ['status', 'backups', 'operation', 'upgrade'],
  onHttpException: () => false,
})
</script>
<template>
  <div class="grid grid-cols-1 gap-6 pb-6 lg:grid-cols-2">
    <Head :title="Translator.tl('server')" />
    <ServerStatusCard :status="status" />
    <ServerMessageCard />
    <ServerBackupsCard :backups="backups" :busy="busy" />
    <ServerUpgradeCard
      :upgrade="upgrade"
      :installed="status?.version"
      :busy="busy"
    />
    <ServerOperationCard v-if="operation" :operation="operation" />
  </div>
</template>
