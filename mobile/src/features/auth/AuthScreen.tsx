import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';
import { useRouter } from 'expo-router';
import { Action, AuthShell, Check, Field, LinkText, Notice } from '../../components/AuthUI';
import { useAuth } from './AuthProvider';
import { validate, type AuthFields, type AuthMode } from './validation';
import { ApiError, errorText } from '../../services/api';
const copy:Record<AuthMode,{title:string;subtitle:string;button:string}>={login:{title:'Willkommen zurück!',subtitle:'Melde dich an und entdecke deine Lieblingsgerichte.',button:'Anmelden'},register:{title:'Konto erstellen',subtitle:'Deine nächste Lieblingspizza wartet auf dich.',button:'Registrieren'},verify:{title:'E-Mail bestätigen',subtitle:'Gib den sechsstelligen Bestätigungscode ein.',button:'Bestätigen'},forgot:{title:'Passwort vergessen?',subtitle:'Gib deine E-Mail-Adresse ein, um dein Passwort zurückzusetzen.',button:'Code anfordern'},reset:{title:'Neues Passwort',subtitle:'Wähle ein neues, sicheres Passwort für dein Konto.',button:'Passwort zurücksetzen'}};
const initial:AuthFields={name:'',email:'',password:'',confirm:'',accepted:false,code:''};
export function AuthScreen({mode}:{mode:AuthMode}){
 const auth=useAuth(), router=useRouter();const [fields,setFields]=useState(initial);const [error,setError]=useState('');const [message,setMessage]=useState('');const [now,setNow]=useState(Date.now());const [busy,setBusy]=useState(false);
 const challenge=auth.challenge;const isCode=mode==='verify'||mode==='reset';const expected=mode==='verify'?'verify':'reset';const remaining=challenge?Math.max(0,Math.ceil((challenge.resendAt-now)/1000)):0;
 useEffect(()=>{if(!isCode)return;const t=setInterval(()=>setNow(Date.now()),1000);return()=>clearInterval(t);},[isCode]);
 function change<K extends keyof AuthFields>(key:K,value:AuthFields[K]){setFields(v=>({...v,[key]:value}));setError('');}
 async function submit(){if(busy)return;const problem=validate(mode,fields);if(problem){setError(problem);return;}setBusy(true);setError('');try{
  if(mode==='login'){await auth.login(fields.email,fields.password);router.replace('/shop');}
  else if(mode==='register'){await auth.register(fields.name,fields.email,fields.password);router.replace('/verify-email');}
  else if(mode==='forgot'){await auth.begin('reset',fields.email);router.replace('/reset-password');}
  else {await auth.finish(fields.code,fields.password);router.replace('/login');}setFields(initial);
 }catch(e){if(mode==='login'&&e instanceof ApiError&&e.code==='EMAIL_NOT_VERIFIED'){try{await auth.begin('verify',fields.email);router.replace('/verify-email');}catch(err){setError(errorText(err));}}else setError(errorText(e));}finally{setBusy(false);}}
 async function resend(){if(busy)return;setBusy(true);try{await auth.resend();setNow(Date.now());setMessage('Wenn das Konto existiert, wurde ein neuer Code angefordert.');setError('');}catch(e){setError(errorText(e));}finally{setBusy(false);}}
 const c=copy[mode];
 if(isCode&&(!challenge||challenge.purpose!==expected))return <AuthShell title={c.title} subtitle="Es gibt keine aktive Bestätigungsanfrage."><Action label="Neu beginnen" onPress={()=>router.replace(mode==='verify'?'/register':'/forgot-password')}/></AuthShell>;
 return <AuthShell title={c.title} subtitle={c.subtitle} footer={<>{mode==='login'&&<><LinkText label="Noch kein Konto? Registrieren" onPress={()=>router.push('/register')}/><Action secondary label="Als Gast fortfahren" onPress={()=>{auth.guest();router.replace('/shop')}}/></>}{mode!=='login'&&<LinkText label="Zur Anmeldung" onPress={()=>router.replace('/login')}/>}</>}>
 {mode==='register'&&<Field label="Name" placeholder="Dein Name" value={fields.name} onChangeText={v=>change('name',v)} autoCapitalize="words"/>}
 {['login','register','forgot'].includes(mode)&&<Field label="E-Mail-Adresse" placeholder="name@beispiel.de" value={fields.email} onChangeText={v=>change('email',v)} autoCapitalize="none" keyboardType="email-address" autoCorrect={false}/>}
 {isCode&&<><Notice>Code für {challenge?.email}. Im lokalen Testbetrieb steht der Code im Laravel-Mailprotokoll.</Notice><Field label="Bestätigungscode" placeholder="000000" value={fields.code} onChangeText={v=>change('code',v.replace(/[^0-9]/g,''))} keyboardType="number-pad" maxLength={6}/><Action secondary disabled={busy||remaining>0} label={remaining>0?`Code erneut anfordern (${remaining}s)`:'Code erneut anfordern'} onPress={()=>void resend()}/></>}
 {['login','register','reset'].includes(mode)&&<Field label={mode==='reset'?'Neues Passwort':'Passwort'} placeholder="Mindestens 8 Zeichen" value={fields.password} onChangeText={v=>change('password',v)} secret autoCapitalize="none" autoCorrect={false}/>}
 {['register','reset'].includes(mode)&&<Field label="Passwort bestätigen" placeholder="Passwort wiederholen" value={fields.confirm} onChangeText={v=>change('confirm',v)} secret autoCapitalize="none" autoCorrect={false}/>}
 {mode==='login'&&<View style={{alignItems:'flex-end'}}><LinkText label="Passwort vergessen?" onPress={()=>router.push('/forgot-password')}/></View>}
 {mode==='register'&&<Check label="Ich verwende nur Testdaten für dieses lokale Kundenkonto." checked={fields.accepted} onPress={()=>change('accepted',!fields.accepted)}/>}
 {error!==''&&<Notice error>{error}</Notice>}{message!==''&&<Notice>{message}</Notice>}
 <Action disabled={busy} label={busy?'Bitte warten…':c.button} onPress={()=>void submit()}/>
 {mode==='login'&&<Text style={{textAlign:'center',color:'#68645F',fontSize:12,lineHeight:18}}>Lokaler Testbetrieb · Anmeldung über den Pizza Meile Server.</Text>}
 </AuthShell>;
}
