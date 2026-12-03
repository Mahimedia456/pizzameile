import { createContext, useContext, useEffect, useRef, useState, type ReactNode } from 'react';
import * as SecureStore from 'expo-secure-store';
import { api, ApiError, baseURL } from '../../services/api';
import { normalizeEmail } from './validation';
export type Customer={name:string;email:string;phone:string|null;email_verified_at:string|null};
type Challenge={purpose:'verify'|'reset';email:string;resendAt:number};
type Session={kind:'guest'}|{kind:'customer';customer:Customer;token:string}|null;
type Context={ready:boolean;session:Session;challenge:Challenge|null;login:(email:string,password:string)=>Promise<void>;register:(name:string,email:string,password:string)=>Promise<void>;begin:(purpose:Challenge['purpose'],email:string)=>Promise<void>;resend:()=>Promise<void>;finish:(code:string,password:string)=>Promise<void>;guest:()=>void;logout:()=>Promise<void>;request:<T>(path:string,method?:string,body?:unknown)=>Promise<T>;update:(data:{name:string;phone:string})=>Promise<void>};
const Auth=createContext<Context|null>(null);const key='pm.session.v1';
export function AuthProvider({children}:{children:ReactNode}){const [session,setSession]=useState<Session>(null),[challenge,setChallenge]=useState<Challenge|null>(null),[ready,setReady]=useState(false);const active=useRef<string|undefined>(undefined);
 useEffect(()=>{let mounted=true;void (async()=>{try{const raw=await SecureStore.getItemAsync(key);const saved=raw?JSON.parse(raw) as {url:string;token:string}:null;const token=saved&&saved.url===baseURL()?saved.token:undefined;if(token){const customer=await api<Customer>('/me','GET',undefined,token);if(mounted){active.current=token;setSession({kind:'customer',customer,token});}}}catch(e){if(e instanceof ApiError&&e.status===401)await SecureStore.deleteItemAsync(key).catch(()=>{});}finally{if(mounted)setReady(true);}})();return()=>{mounted=false};},[]);
 async function clear(){active.current=undefined;setSession(null);setChallenge(null);await SecureStore.deleteItemAsync(key);}
 async function request<T>(path:string,method='GET',body?:unknown){const token=active.current;if(!token)throw new ApiError('Bitte melde dich an.',401);try{return await api<T>(path,method,body,token);}catch(e){if(e instanceof ApiError&&e.status===401&&active.current===token)await clear().catch(()=>{});throw e;}}
 function challengeFor(purpose:Challenge['purpose'],email:string){setChallenge({purpose,email:normalizeEmail(email),resendAt:Date.now()+30000});}
 async function login(email:string,password:string){const result=await api<{token:string;user:Customer}>('/auth/login','POST',{email:normalizeEmail(email),password});await SecureStore.setItemAsync(key,JSON.stringify({url:baseURL(),token:result.token}));active.current=result.token;setSession({kind:'customer',customer:result.user,token:result.token});setChallenge(null);}
 async function register(name:string,email:string,password:string){await api('/auth/register','POST',{name:name.trim(),email:normalizeEmail(email),password,password_confirmation:password});challengeFor('verify',email);}
 async function begin(purpose:Challenge['purpose'],email:string){await api(purpose==='verify'?'/auth/resend':'/auth/forgot','POST',{email:normalizeEmail(email)});challengeFor(purpose,email);}
 async function resend(){if(!challenge||Date.now()<challenge.resendAt)return;await begin(challenge.purpose,challenge.email);}
 async function finish(code:string,password:string){if(!challenge)throw new ApiError('Keine aktive Anfrage.',422);await api(challenge.purpose==='verify'?'/auth/verify':'/auth/reset','POST',{email:challenge.email,code,...(challenge.purpose==='reset'?{password,password_confirmation:password}:{})});setChallenge(null);}
 function guest(){if(active.current)return;setChallenge(null);setSession({kind:'guest'});}
 async function logout(){try{if(active.current)await request('/auth/logout','POST');}finally{await clear();}}
 async function update(data:{name:string;phone:string}){const customer=await request<Customer>('/me','PATCH',data);setSession(s=>s?.kind==='customer'?{...s,customer}:s);}
 return <Auth.Provider value={{ready,session,challenge,login,register,begin,resend,finish,guest,logout,request,update}}>{children}</Auth.Provider>;
}
export function useAuth(){const ctx=useContext(Auth);if(!ctx)throw new Error('AuthProvider missing');return ctx;}
