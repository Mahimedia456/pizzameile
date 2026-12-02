import { menuData } from './menu.generated';
export type Kind='pizza'|'pasta'|'side'|'salad'|'plain';
export type Product={id:string;name:string;category:string;description:string;prices:number[];kind:Kind;photo?:'meile'|'margherita'|'salami'};
export const restaurantRules=menuData.rules;
export const menuValidFrom=menuData.valid_from;
export const products:Product[]=menuData.products.map(p=>({...p,kind:p.kind as Kind,photo:p.photo as Product['photo']}));
export const categories=['Alle',...menuData.categories.map(x=>x.name)];
export const categoryNotes:Record<string,string>=Object.fromEntries(menuData.categories.map(x=>[x.name,x.notes]));
export const sizes=restaurantRules.pizza_sizes.map(x=>x.label);
export const extraPrices=restaurantRules.pizza_sizes.map(x=>x.extra_cents);
export const toppingOptions=restaurantRules.toppings.options; // demo only
export const pastaOptions=restaurantRules.pasta_types;
export const sideOptions=restaurantRules.schnitzel_sides;
export const dressingOptions=restaurantRules.salad_dressings;
export const recommendedProducts=['25','8','9','13'].map(id=>products.find(p=>p.id===id)!);
export function searchProducts(query:string,category='Alle'):Product[]{
 const q=query.trim().toLocaleLowerCase('de-DE');
 return products.filter(p=>(category==='Alle'||p.category===category)&&(!q||[p.name,p.description,p.id,p.category].some(s=>s.toLocaleLowerCase('de-DE').includes(q))));
}
// Informational restaurant hours; device clock is not authoritative for live checkout.
export function openingStatus(at:Date=new Date()):{open:boolean;label:string}{
 const parts=Object.fromEntries(new Intl.DateTimeFormat('en-GB',{timeZone:restaurantRules.timezone,weekday:'short',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).formatToParts(at).map(p=>[p.type,p.value]));
 const key=parts.month+'-'+parts.day;
 if(restaurantRules.annual_closed_dates.includes(key))return {open:false,label:'Heute geschlossen · Heiligabend'};
 const day=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].indexOf(parts.weekday);
 const hours=restaurantRules.weekly_hours[String(day) as keyof typeof restaurantRules.weekly_hours];
 if(!hours)return {open:false,label:'Öffnungszeiten nicht verfügbar'};
 const time=parts.hour+':'+parts.minute;
 const open=time>=hours[0]&&time<hours[1];
 return {open,label:(open?'Geöffnet bis '+hours[1]:'Heute '+hours[0]+'–'+hours[1])+' Uhr'};
}
export const euro=(cents:number)=>`${(cents/100).toFixed(2).replace('.',',')} €`;
export type Line={key:string;id:string;name:string;unit:number;qty:number;options:string[]};
export function makeLine(p:Product,size:number,extras:string[],choice:string,xxl:boolean,qty:number):Line {
 const index=p.kind==='pizza'?Math.max(0,Math.min(3,(Number.isFinite(size)?Math.trunc(size):0))):0;
 const selected=p.kind==='pizza'?toppingOptions.filter(x=>extras.includes(x)):[];
 const allowed=p.kind==='pasta'?pastaOptions:p.kind==='side'?sideOptions:p.kind==='salad'?dressingOptions:[];
 const options=p.kind==='pizza'?[sizes[index],...selected]:allowed.length?[allowed.includes(choice)?choice:allowed[0]]:[];
 if(p.kind==='pasta'&&xxl)options.push('XXL');
 const unit=p.prices[index]+selected.length*(extraPrices[index]??0)+(p.kind==='pasta'&&xxl?restaurantRules.pasta_xxl_cents:0);
 return {key:JSON.stringify([p.id,...options]),id:p.id,name:p.name,unit,qty:Math.max(1,Math.min(99,(Number.isFinite(qty)?Math.trunc(qty):1))),options};
}
export function addLine(lines:Line[],line:Line):Line[]{return lines.some(x=>x.key===line.key)?lines.map(x=>x.key===line.key?{...x,qty:Math.min(99,x.qty+line.qty)}:x):[...lines,line];}
export function changeQty(lines:Line[],key:string,delta:number):Line[]{return lines.map(x=>x.key===key?{...x,qty:Math.min(99,x.qty+delta)}:x).filter(x=>x.qty>0);}
export type Mode='pickup'|'delivery';
export type Zone='ahlbach'|'near'|'other';
export function totals(lines:Line[],mode:Mode){const subtotal=lines.reduce((n,l)=>n+l.unit*l.qty,0);const discount=mode==='pickup'&&subtotal>=restaurantRules.pickup.min_subtotal_cents?Math.round(subtotal*restaurantRules.pickup.percent/100):0;return {subtotal,discount,total:subtotal-discount};}
export function deliveryProblem(subtotal:number,zone:Zone):string{if(zone==='other')return 'Weitere Orte nur auf Anfrage. Bitte kontaktiere Pizza Meile.';if(zone==='near'&&subtotal<restaurantRules.delivery.outside_ahlbach.free_from_cents)return 'Unter 18,00 € außerhalb Ahlbachs: Lieferbedingungen bitte telefonisch klären (bis 5 km).';return '';}
