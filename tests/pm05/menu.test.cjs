const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const root=path.resolve(__dirname,'../..');
const tmp=fs.mkdtempSync(path.join(os.tmpdir(),'pm05-'));
let n=0;const eq=(a,b)=>{assert.deepEqual(a,b);n++};
try{
 execFileSync(process.execPath,[path.join(root,'scripts/Generate-Menu.cjs'),'--check'],{stdio:'inherit'});
 const tsc=process.env.PM_TSC||path.join(root,'mobile/node_modules/typescript/bin/tsc');
 const compilerVersion=execFileSync(process.execPath,[tsc,'--version'],{encoding:'utf8'}).trim();
 const major=Number(compilerVersion.match(/Version (\d+)/)?.[1]);
 if(!Number.isInteger(major)) throw new Error('Cannot determine TypeScript version: '+compilerVersion);
 const configArgs=major>=6?['--ignoreConfig']:[];
 execFileSync(process.execPath,[tsc,...configArgs,path.join(root,'mobile/src/features/shop/catalog.ts'),'--strict','--target','es2022','--module','node16','--moduleResolution','node16','--skipLibCheck','--outDir',tmp],{stdio:'inherit',cwd:tmp});
 const c=require(path.join(tmp,'catalog.js'));
 const m=JSON.parse(fs.readFileSync(path.join(root,'data/menu-json/catalog.v1.json'),'utf8'));
 const source=fs.readFileSync(path.join(__dirname,'source-prices.tsv'),'utf8').trim().split(/\r?\n/).slice(1).map(l=>{const [id,page,prices]=l.split('\t');return {id,page:Number(page),prices:prices.split(',').map(Number)}});
 eq(m.products.length,228);eq(c.products.length,228);eq(c.categories.length,18);eq(new Set(c.products.map(p=>p.id)).size,228);eq(c.products.reduce((n,p)=>n+p.prices.length,0),492);eq(c.products.filter(p=>p.kind==='pizza').length,88);
 eq(m.valid_from,'2026-11-01');eq(m.currency,'EUR');eq(m.price_unit,'cent');eq(m.rules.timezone,'Europe/Berlin');
 eq(m.categories.map(x=>m.products.filter(p=>p.category===x.name).length),[6,38,10,10,12,18,12,15,20,7,12,7,7,12,11,13,18]);
 for(const row of source){const p=m.products.find(p=>p.id===row.id);eq(p.prices,row.prices);eq(p.source_page,row.page);eq(c.products.find(p=>p.id===row.id).prices,row.prices);eq(p.allergens,null);eq(p.additives,null);}
 for(const p of c.products){eq(p.prices.every(v=>Number.isSafeInteger(v)&&v>0),true);eq(p.prices.length,p.kind==='pizza'?4:1);for(let i=0;i<p.prices.length;i++)eq(c.makeLine(p,i,[],'',false,1).unit,p.prices[i]);}
 const p=id=>c.products.find(p=>p.id===id);
 eq(p('35').name,'Pizza Spaghetti Bolognese');eq(p('191').name,'Gyros Zwiebeln Pilze Überbacken');eq(p('79a').name,'Pizza Sani');eq(p('79b').name,'Pizza Suit');eq(p('173').description.includes('Hähnchenfleisch'),true);eq(p('1').description,'natur');eq(p('2').description,'mit Knoblauch');eq(p('185').description.includes('Pommes'),true);eq(p('186').description.includes('Reis'),true);
 eq(c.searchProducts('79a')[0].id,'79a');eq(c.searchProducts('  MARgHerita  ')[0].id,'8');eq(c.searchProducts('','Pizzabrot').length,6);eq(c.searchProducts('not-a-menu-item').length,0);eq(c.searchProducts('').length,228);
 eq(c.recommendedProducts.map(p=>p.id),['25','8','9','13']);eq(c.extraPrices,[100,150,250,350]);
 for(let i=0;i<4;i++)eq(c.makeLine(p('25'),i,['Extra Käse','Extra Käse','unknown'],'',false,2).unit,p('25').prices[i]+c.extraPrices[i]);
 eq(c.makeLine(p('125'),0,[],'Gnocchi',true,1).unit,1500);eq(c.makeLine(p('210'),0,[],'Reis',false,1).options,['Reis']);eq(c.makeLine(p('236'),0,[],'Essig/Öl',false,1).options,['Essig/Öl']);
 eq(c.makeLine(p('25'),NaN,[],'',false,NaN).qty,1);eq(c.makeLine(p('25'),NaN,[],'',false,1).unit,1100);
 const line=c.makeLine(p('25'),1,['Extra Käse'],'',false,2);eq(c.totals([line],'pickup'),{subtotal:2900,discount:290,total:2610});eq(c.totals([{...line,unit:999,qty:1}],'pickup').discount,0);eq(c.totals([{...line,unit:1000,qty:1}],'pickup').total,900);eq(c.totals([line],'delivery').discount,0);
 eq(c.deliveryProblem(1799,'near').length>0,true);eq(c.deliveryProblem(1800,'near'),'');eq(c.deliveryProblem(500,'ahlbach'),'');eq(c.deliveryProblem(5000,'other').length>0,true);
 // Berlin winter UTC+1; summer UTC+2; boundaries and annual closure.
 const open=(d)=>c.openingStatus(new Date(d)).open;
 eq(open('2026-12-03T15:29:00Z'),false);eq(open('2026-12-03T15:30:00Z'),true);eq(open('2026-12-03T20:59:00Z'),true);eq(open('2026-12-03T21:00:00Z'),false);
 eq(open('2026-12-06T09:59:00Z'),false);eq(open('2026-12-06T10:00:00Z'),true);eq(open('2026-12-24T17:00:00Z'),false);eq(open('2027-12-24T17:00:00Z'),false);eq(open('2027-07-01T14:29:00Z'),false);eq(open('2027-07-01T14:30:00Z'),true);
 console.log(`PM05: ${n} assertions passed (including all 492 source prices).`);
}finally{fs.rmSync(tmp,{recursive:true,force:true});}
