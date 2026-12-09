/** How the server is right now, as its log and systemd say */
export type ServerStatus = {
  online: boolean
  /** As the server said the last time it started */
  version: string | null
  /** The gamertags of who is playing */
  players: string[]
  startedAt: string | null
}

/** A backup of the world, a .tar.gz */
export type Backup = {
  name: string
  /** In bytes */
  size: number
  createdAt: string
}

export type OperationStatus = 'pending' | 'running' | 'succeeded' | 'failed'

/** The last operation of the server, with each of its steps */
export type ServerOperation = {
  type: string
  status: OperationStatus
  startedAt: string | null
  finishedAt: string | null
  log: { at: string; message: string }[]
}

/** The latest release of the server, and whether it is newer than the installed one */
export type ServerUpgrade = {
  latest: string | null
  available: boolean
}
