/** The address as the API stores it: trimmed and lowercased, so the user sees what will be saved. */
export function normalizeEmail(email: string): string {
  return email.trim().toLowerCase()
}
