const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs'), os=require('node:os'), path=require('node:path');
const root=path.resolve(__dirname,'../..');
const tmp=fs.mkdtempSync(path.join(os.tmpdir(),'pm04-'));
try {
  const tsc=process.env.PM_TSC || path.join(root,'mobile','node_modules','typescript','bin','tsc');
  const compilerVersion=execFileSync(process.execPath,[tsc,'--version'],{encoding:'utf8'}).trim();
  const major=Number(compilerVersion.match(/Version (\d+)/)?.[1]);
  if(!Number.isInteger(major)) throw new Error('Cannot determine TypeScript version: '+compilerVersion);
  const configArgs=major>=6?['--ignoreConfig']:[];
  execFileSync(process.execPath,[tsc,...configArgs,path.join(root,'mobile','src','features','shop','catalog.ts'),'--strict','--target','es2022','--module','node16','--moduleResolution','node16','--skipLibCheck','--outDir',tmp],{stdio:'inherit',cwd:tmp});
  const c=require(path.join(tmp,'catalog.js'));
  let n=0; const eq=(a,b)=>{assert.deepEqual(a,b);n++};
  const p=c.products.find(p=>p.id==='25');
  eq(c.products.length,228);eq(c.categories.length,18);eq(new Set(c.products.map(p=>p.id)).size,228);
  eq(p.prices,[1100,1300,2150,3650]);
  for(let i=0;i<4;i++){eq(c.makeLine(p,i,['Extra Käse','Extra Käse','invalid'],'',false,1).unit,p.prices[i]+c.extraPrices[i]);}
  const l=c.makeLine(p,1,['Extra Käse'],'',false,2);eq(l.unit,1450);eq(l.qty,2);eq(c.makeLine(p,1,['Extra Käse'],'',false,0).qty,1);
  eq(c.addLine([l],l)[0].qty,4);eq(c.changeQty([l],l.key,-2),[]);
  eq(c.totals([l],'pickup'),{subtotal:2900,discount:290,total:2610});eq(c.totals([l],'delivery').total,2900);
  eq(c.totals([{...l,unit:999,qty:1}],'pickup').discount,0);eq(c.totals([{...l,unit:1000,qty:1}],'pickup').total,900);
  eq(c.makeLine(c.products.find(p=>p.id==='125'),0,[],'Gnocchi',true,1).unit,1500);
  eq(c.makeLine(c.products.find(p=>p.id==='210'),0,[],'Reis',false,1).options,['Reis']);
  eq(c.makeLine(c.products.find(p=>p.id==='236'),0,[],'Essig/Öl',false,1).options,['Essig/Öl']);
  eq(c.deliveryProblem(1799,'near').length>0,true);eq(c.deliveryProblem(1800,'near'),'');eq(c.deliveryProblem(500,'ahlbach'),'');eq(c.deliveryProblem(5000,'other').length>0,true);eq(c.euro(2150),'21,50 €');
  console.log(`PM04: ${n} assertions passed`);
}finally{fs.rmSync(tmp,{recursive:true,force:true});}
