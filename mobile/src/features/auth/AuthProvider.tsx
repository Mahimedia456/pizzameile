import { createContext, useContext, useState, type ReactNode } from 'react';
import { normalizeEmail } from './validation';
export type Customer = { name: string; email: string; phone: string; addresses: string[]; verified: boolean };
type Challenge = { purpose: 'verify' | 'reset'; email: string; name: string; expires: number; resendAt: number };
type Session = { kind: 'guest' } | { kind: 'customer'; customer: Customer } | null;
type Context = { session: Session; challenge: Challenge | null; startChallenge: (purpose: Challenge['purpose'], email: string, name?: string) => void; resend: () => boolean; finish: () => boolean; login: (email: string) => void; guest: () => void; logout: () => void; update: (data: Pick<Customer,'name'|'phone'|'addresses'>) => void };
const Auth = createContext<Context | null>(null);
const customer = (email: string, name: string): Customer => ({ email: normalizeEmail(email), name, phone: '', addresses: [], verified: true });
// Phase 03 UI-only adapter. No real identity, credentials, email delivery or persistent session.
export function AuthProvider({children}:{children:ReactNode}) {
 const [session,setSession]=useState<Session>(null); const [challenge,setChallenge]=useState<Challenge|null>(null);
 function startChallenge(purpose: Challenge['purpose'], email: string, name='') {const now=Date.now();setChallenge({purpose,email:normalizeEmail(email),name:name.trim(),expires:now+10*60_000,resendAt:now+30_000});}
 function resend(){if(!challenge||Date.now()<challenge.resendAt)return false;startChallenge(challenge.purpose,challenge.email,challenge.name);return true;}
 function finish(){if(!challenge||Date.now()>=challenge.expires)return false;if(challenge.purpose==='verify')setSession({kind:'customer',customer:customer(challenge.email,challenge.name)});setChallenge(null);return true;}
 function login(email:string){setChallenge(null);setSession({kind:'customer',customer:customer(email,normalizeEmail(email).split('@')[0])});}
 function guest(){setChallenge(null);setSession({kind:'guest'});}
 function logout(){setSession(null);setChallenge(null);}
 function update(data:Pick<Customer,'name'|'phone'|'addresses'>){setSession(s=>s?.kind==='customer'?{kind:'customer',customer:{...s.customer,...data}}:s);}
 return <Auth.Provider value={{session,challenge,startChallenge,resend,finish,login,guest,logout,update}}>{children}</Auth.Provider>;
}
export function useAuth(){const ctx=useContext(Auth);if(!ctx)throw new Error('AuthProvider missing');return ctx;}
