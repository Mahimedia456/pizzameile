export const DEMO_CODE = '123456';
export const normalizeEmail = (email: string) => email.trim().toLowerCase();
export const validEmail = (email: string) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(normalizeEmail(email));
export const validPassword = (password: string) => password.length >= 8;
export const validName = (name: string) => name.trim().length >= 2;
export const validCode = (code: string) => /^\d{6}$/.test(code) && code === DEMO_CODE;
export type AuthFields = { name: string; email: string; password: string; confirm: string; accepted: boolean; code: string };
export type AuthMode = 'login' | 'register' | 'verify' | 'forgot' | 'reset';
export function validate(mode: AuthMode, v: AuthFields): string | null {
 if (mode === 'register' && !validName(v.name)) return 'Bitte gib deinen Namen ein.';
 if (['login','register','forgot'].includes(mode) && !validEmail(v.email)) return 'Bitte gib eine gültige E-Mail-Adresse ein.';
 if (['login','register','reset'].includes(mode) && !validPassword(v.password)) return 'Das Passwort muss mindestens 8 Zeichen enthalten.';
 if (['register','reset'].includes(mode) && v.password !== v.confirm) return 'Die Passwörter stimmen nicht überein.';
 if (mode === 'register' && !v.accepted) return 'Bitte bestätige den Demo-Hinweis.';
 if (['verify','reset'].includes(mode) && !validCode(v.code)) return 'Der Bestätigungscode ist ungültig.';
 return null;
}
