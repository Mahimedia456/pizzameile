import {useEffect,useState} from 'react';
import {Text,View} from 'react-native';
import {Redirect} from 'expo-router';
import {Action,AuthShell,Notice} from '../src/components/AuthUI';
import {useAuth} from '../src/features/auth/AuthProvider';
import {errorText} from '../src/services/api';
type Entry={id:number;title:string;order_id:string;read_at:string|null;created_at:string};
type Page={data:Entry[];current_page:number;last_page:number};
function Inbox(){const auth=useAuth();const [items,setItems]=useState<Entry[]>([]),[page,setPage]=useState(1),[last,setLast]=useState(1),[busy,setBusy]=useState(false),[error,setError]=useState('');
 async function load(n=1){setBusy(true);setError('');try{const result=await auth.request<Page>(`/notifications?page=${n}`);setItems(old=>n===1?result.data:[...old,...result.data.filter(x=>!old.some(y=>y.id===x.id))]);setPage(result.current_page);setLast(result.last_page);}catch(e){setError(errorText(e));}finally{setBusy(false);}}
 useEffect(()=>{void load();},[]);
 async function read(id:number){setBusy(true);setError('');try{await auth.request(`/notifications/${id}/read`,'POST');setItems(old=>old.map(x=>x.id===id?{...x,read_at:new Date().toISOString()}:x));}catch(e){setError(errorText(e));}finally{setBusy(false);}}
 return <AuthShell title="Mitteilungen" subtitle="Aktuelle Informationen zu deinen Bestellungen."><Action secondary disabled={busy} label="Aktualisieren" onPress={()=>void load()}/>{!!error&&<Notice error>{error}</Notice>}{!items.length&&!busy&&!error&&<Notice>Keine Mitteilungen vorhanden.</Notice>}{items.map(x=><View key={x.id} style={{backgroundColor:'#FFF',borderColor:'#E7E3DF',borderWidth:1,borderRadius:18,padding:16,gap:8}}><Text style={{fontWeight:'700',fontSize:16,color:'#151515'}}>{x.title}{!x.read_at?' · Neu':''}</Text><Text style={{color:'#68645F'}}>Bestellung {x.order_id.slice(0,8)} · {x.created_at}</Text>{!x.read_at&&<Action secondary disabled={busy} label="Als gelesen markieren" onPress={()=>void read(x.id)}/>}</View>)}{page<last&&<Action secondary disabled={busy} label="Weitere Mitteilungen" onPress={()=>void load(page+1)}/>}<Notice>Mitteilungen in der App. Push-Nachrichten sind noch nicht aktiviert.</Notice></AuthShell>;
}
export default function Notifications(){const auth=useAuth();if(!auth.ready)return null;if(auth.session?.kind!=='customer')return <Redirect href="/welcome"/>;return <Inbox key={auth.session.customer.email}/>;}
