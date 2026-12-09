import { Config } from 'ziggy-js'

export interface User {
  id: string
  name?: string
  email?: string
  email_verified_at?: string
  role?: string
  phone?: string
  age?: number | null
  password?: string
  currency?: string
  language?: string
  avatar_url?: string | null
  deleted_at?: string | null
}

export type PageProps<
  T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
  /** The name of the app, `APP_NAME` of the .env file */
  appName: string
  /** The language of the request: the server renders the page in it, as it has no <html lang> to read */
  locale: string
  auth: {
    user: User
  }
  ziggy: Config & { location: string }
}
