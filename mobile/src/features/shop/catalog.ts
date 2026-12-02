export type Kind='pizza'|'pasta'|'side'|'salad'|'plain';
export type Product={id:string;name:string;category:string;description:string;prices:number[];kind:Kind;photo?:'meile'|'margherita'|'salami'};
// Phase 04 sample catalog from PDF valid 01.11.2026. Complete import belongs to Phase 05.
export const products:Product[]=[
{id:'25',name:'Pizza Meile',category:'Pizza',description:'Salami, Schinken, Rinderhackfleisch, Tomaten und Käse.',prices:[1100,1300,2150,3650],kind:'pizza',photo:'meile'},
{id:'8',name:'Pizza Margherita',category:'Pizza',description:'Tomaten und Käse.',prices:[850,1000,1600,2950],kind:'pizza',photo:'margherita'},
{id:'9',name:'Pizza Salami',category:'Pizza',description:'Salami, Tomaten und Käse.',prices:[950,1150,1850,3250],kind:'pizza',photo:'salami'},
{id:'13',name:'Pizza Tonno',category:'Pizza',description:'Thunfisch, Zwiebeln, Tomaten und Käse.',prices:[1000,1250,2400,3850],kind:'pizza'},
{id:'50',name:'Pizza Funghi',category:'Vegetarisch',description:'Pilze, Tomaten und Käse.',prices:[1000,1200,1850,3350],kind:'pizza'},
{id:'60',name:'Pizza Western BBQ',category:'BBQ',description:'BBQ-Soße, Hähnchenfleisch, Paprika, Zwiebeln, Mozzarella.',prices:[1250,1500,2550,4150],kind:'pizza'},
{id:'70',name:'Pizza Klassisch',category:'Hollandaise',description:'Sauce Hollandaise, Schinken, Broccoli.',prices:[1250,1500,2500,3850],kind:'pizza'},
{id:'80',name:'Pizza New York',category:'American',description:'Salami, Schinken, Extra Käse; Rand mit Mozzarella gefüllt.',prices:[1400,1650,2800,4650],kind:'pizza'},
{id:'100',name:'Calzone',category:'Calzone',description:'Schinken, Salami, Peperoni, Pilze.',prices:[1250],kind:'plain'},
{id:'1',name:'Pizzabrot',category:'Pizzabrot',description:'Natur.',prices:[550],kind:'plain'},
{id:'110',name:'Pizzabrötchen Tomate',category:'Pizzabrötchen',description:'Mit Tomatensoße.',prices:[650],kind:'plain'},
{id:'125',name:'Napoli',category:'Pasta',description:'Mit Tomatensoße.',prices:[1000],kind:'pasta'},
{id:'126',name:'Bolognese',category:'Pasta',description:'Mit Rinderhackfleischsoße.',prices:[1100],kind:'pasta'},
{id:'150',name:'Lasagne',category:'Überbacken',description:'Lasagne.',prices:[1150],kind:'plain'},
{id:'170',name:'Butter Chicken',category:'Indisch',description:'Hähnchenfleisch, Mandeln, Kokosnuss in Curry- und Sahnesoße, dazu Reis, Naan und Salat.',prices:[1500],kind:'plain'},
{id:'185',name:'Gyros',category:'Gyros',description:'Gyrosfleisch mit Pommes, Salat und Zaziki.',prices:[1400],kind:'plain'},
{id:'195',name:'Pommes Frites',category:'Snacks',description:'Pommes Frites.',prices:[500],kind:'plain'},
{id:'210',name:'Schnitzel Wiener Art',category:'Schnitzel',description:'Hähnchenfleisch, Salat und Beilage nach Wahl.',prices:[1300],kind:'side'},
{id:'236',name:'Gemischter Salat',category:'Salate',description:'Grüner Salat, frische Tomaten, Gurken, Karotten, Mais, Zwiebeln, Oliven.',prices:[800],kind:'salad'},
{id:'400',name:'Ketchup',category:'Dips',description:'Ketchup.',prices:[50],kind:'plain'},
{id:'500',name:'Coca Cola 0,33 L',category:'Getränke',description:'0,33 L Dose, inkl. Pfand.',prices:[250],kind:'plain'}];
export const categories=['Alle',...Array.from(new Set(products.map(p=>p.category)))];
export const sizes=['Klein · 28 cm','Groß · 32 cm','Familie · 49×33 cm','Party · 40×60 cm'];
export const extraPrices=[100,150,250,350];
export const toppingOptions=['Extra Käse','Salami','Champignons','Jalapeños']; // proposed demo options, restaurant approval pending
export const pastaOptions=['Spaghetti','Rigatoni','Tortellini','Gnocchi'];
export const sideOptions=['Pommes','Reis','Kroketten'];
export const dressingOptions=['Joghurt Dressing','Essig/Öl','Amerikanisches Dressing'];
export const euro=(cents:number)=>`${(cents/100).toFixed(2).replace('.',',')} €`;
export type Line={key:string;id:string;name:string;unit:number;qty:number;options:string[]};
export function makeLine(p:Product,size:number,extras:string[],choice:string,xxl:boolean,qty:number):Line {
 const index=p.kind==='pizza'?Math.max(0,Math.min(3,Math.trunc(size))):0;
 const selected=p.kind==='pizza'?toppingOptions.filter(x=>extras.includes(x)):[];
 const allowed=p.kind==='pasta'?pastaOptions:p.kind==='side'?sideOptions:p.kind==='salad'?dressingOptions:[];
 const options=p.kind==='pizza'?[sizes[index],...selected]:allowed.length?[allowed.includes(choice)?choice:allowed[0]]:[];
 if(p.kind==='pasta'&&xxl)options.push('XXL');
 const unit=p.prices[index]+selected.length*(extraPrices[index]??0)+(p.kind==='pasta'&&xxl?500:0);
 return {key:JSON.stringify([p.id,...options]),id:p.id,name:p.name,unit,qty:Math.max(1,Math.min(99,Math.trunc(qty))),options};
}
export function addLine(lines:Line[],line:Line):Line[]{return lines.some(x=>x.key===line.key)?lines.map(x=>x.key===line.key?{...x,qty:Math.min(99,x.qty+line.qty)}:x):[...lines,line];}
export function changeQty(lines:Line[],key:string,delta:number):Line[]{return lines.map(x=>x.key===key?{...x,qty:Math.min(99,x.qty+delta)}:x).filter(x=>x.qty>0);}
export type Mode='pickup'|'delivery';
export type Zone='ahlbach'|'near'|'other';
export function totals(lines:Line[],mode:Mode){const subtotal=lines.reduce((n,l)=>n+l.unit*l.qty,0);const discount=mode==='pickup'&&subtotal>=1000?Math.round(subtotal/10):0;return {subtotal,discount,total:subtotal-discount};}
export function deliveryProblem(subtotal:number,zone:Zone):string{if(zone==='other')return 'Weitere Orte nur auf Anfrage. Bitte kontaktiere Pizza Meile.';if(zone==='near'&&subtotal<1800)return 'Außerhalb von Ahlbach: Testbestellung ab 18,00 € (bis 5 km).';return '';}
