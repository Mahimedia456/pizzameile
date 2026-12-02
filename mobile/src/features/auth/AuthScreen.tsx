import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';
import { useRouter } from 'expo-router';
import { Action, AuthShell, Check, Field, LinkText, Notice } from '../../components/AuthUI';
import { useAuth } from './AuthProvider';
import { DEMO_CODE, validate, type AuthFields, type AuthMode } from './validation';
const copy:Record<AuthMode,{title:string;subtitle:string;button:string}>={login:{title:'Willkommen zurück!',subtitle:'Melde dich an und entdecke deine Lieblingsgerichte.',button:'Anmelden'},register:{title:'Konto erstellen',subtitle:'Deine nächste Lieblingspizza wartet auf dich.',button:'Registrieren'},verify:{title:'E-Mail bestätigen',subtitle:'Gib den sechsstelligen Bestätigungscode ein.',button:'Bestätigen'},forgot:{title:'Passwort vergessen?',subtitle:'Gib deine E-Mail-Adresse ein, um dein Passwort zurückzusetzen.',button:'Code anfordern'},reset:{title:'Neues Passwort',subtitle:'Wähle ein neues, sicheres Passwort für dein Konto.',button:'Passwort zurücksetzen'}};
const initial:AuthFields={name:'',email:'',password:'',confirm:'',accepted:false,code:''};
export function AuthScreen({mode}:{mode:AuthMode}){
 const auth=useAuth(), router=useRouter();const [fields,setFields]=useState(initial);const [error,setError]=useState('');const [message,setMessage]=useState('');const [now,setNow]=useState(Date.now());
 const challenge=auth.challenge;const isCode=mode==='verify'||mode==='reset';const expected=mode==='verify'?'verify':'reset';const remaining=challenge?Math.max(0,Math.ceil((challenge.resendAt-now)/1000)):0;
 useEffect(()=>{if(!isCode)return;const t=setInterval(()=>setNow(Date.now()),1000);return()=>clearInterval(t);},[isCode]);
 function change<K extends keyof AuthFields>(key:K,value:AuthFields[K]){setFields(v=>({...v,[key]:value}));setError('');}
 function submit(){const problem=validate(mode,fields);if(problem){setError(problem);return;}
  if(mode==='login'){auth.login(fields.email);setFields(initial);router.replace('/shop');}
  else if(mode==='register'){auth.startChallenge('verify',fields.email,fields.name);setFields(initial);router.replace('/verify-email');}
  else if(mode==='forgot'){auth.startChallenge('reset',fields.email);setFields(initial);router.replace('/reset-password');}
  else {if(!challenge||challenge.purpose!==expected||!auth.finish()){setError('Der Code ist abgelaufen. Fordere einen neuen Code an.');return;}setFields(initial);router.replace(mode==='verify'?'/shop':'/login');}
 }
 const c=copy[mode];
 if(isCode&&(!challenge||challenge.purpose!==expected))return <AuthShell title={c.title} subtitle="Es gibt keine aktive Bestätigungsanfrage."><Action label="Neu beginnen" onPress={()=>router.replace(mode==='verify'?'/register':'/forgot-password')}/></AuthShell>;
 return <AuthShell title={c.title} subtitle={c.subtitle} footer={<>{mode==='login'&&<><LinkText label="Noch kein Konto? Registrieren" onPress={()=>router.push('/register')}/><Action secondary label="Als Gast fortfahren" onPress={()=>{auth.guest();router.replace('/shop')}}/></>}{mode!=='login'&&<LinkText label="Zur Anmeldung" onPress={()=>router.replace('/login')}/>}</>}>
 {mode==='register'&&<Field label="Name" placeholder="Dein Name" value={fields.name} onChangeText={v=>change('name',v)} autoCapitalize="words"/>}
 {['login','register','forgot'].includes(mode)&&<Field label="E-Mail-Adresse" placeholder="name@beispiel.de" value={fields.email} onChangeText={v=>change('email',v)} autoCapitalize="none" keyboardType="email-address" autoCorrect={false}/>}
 {isCode&&<><Notice>Demo für {challenge?.email}. Testcode: {DEMO_CODE}. Es wird keine E-Mail versendet.</Notice><Field label="Bestätigungscode" placeholder="000000" value={fields.code} onChangeText={v=>change('code',v.replace(/[^0-9]/g,''))} keyboardType="number-pad" maxLength={6}/><Action secondary disabled={remaining>0} label={remaining>0?`Code erneut anfordern (${remaining}s)`:'Code erneut anfordern'} onPress={()=>{if(auth.resend()){setNow(Date.now());setMessage('Ein neuer Demo-Code ist verfügbar.');setError('');}}}/></>}
 {['login','register','reset'].includes(mode)&&<Field label={mode==='reset'?'Neues Passwort':'Passwort'} placeholder="Mindestens 8 Zeichen" value={fields.password} onChangeText={v=>change('password',v)} secret autoCapitalize="none" autoCorrect={false}/>}
 {['register','reset'].includes(mode)&&<Field label="Passwort bestätigen" placeholder="Passwort wiederholen" value={fields.confirm} onChangeText={v=>change('confirm',v)} secret autoCapitalize="none" autoCorrect={false}/>}
 {mode==='login'&&<View style={{alignItems:'flex-end'}}><LinkText label="Passwort vergessen?" onPress={()=>router.push('/forgot-password')}/></View>}
 {mode==='register'&&<Check label="Ich verstehe, dass dies eine lokale Designvorschau ohne echtes Kundenkonto ist." checked={fields.accepted} onPress={()=>change('accepted',!fields.accepted)}/>}
 {error!==''&&<Notice error>{error}</Notice>}{message!==''&&<Notice>{message}</Notice>}
 <Action label={c.button} onPress={submit}/>
 {mode==='login'&&<Text style={{textAlign:'center',color:'#68645F',fontSize:12,lineHeight:18}}>Bitte nur Testdaten verwenden. Jede gültig formatierte Demo-Anmeldung wird lokal akzeptiert.</Text>}
 </AuthShell>;
}
