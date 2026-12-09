/** How the server is right now, as its log and systemd say */
export type ServerStatus = {
  online: boolean
  /** As the server said the last time it started */
  version: string | null
  /** The gamertags of who is playing */
  players: string[]
  startedAt: string | null
}
