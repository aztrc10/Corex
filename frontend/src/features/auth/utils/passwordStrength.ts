type PasswordScore = 0 | 1 | 2 | 3 | 4

/** One point per rule met: length, mixed case, a digit, and a symbol (or a long passphrase). */
export function passwordStrength(password: string): PasswordScore {
  if (!password) return 0
  const rules = [
    password.length >= 8,
    /[a-z]/.test(password) && /[A-Z]/.test(password),
    /\d/.test(password),
    /[^A-Za-z0-9]/.test(password) || password.length >= 14,
  ]
  return rules.filter(Boolean).length as PasswordScore
}
