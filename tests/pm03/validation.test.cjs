// Run from mobile: node --experimental-strip-types ../tests/pm03/validation.test.cjs (Node 22.13+)
const assert=require('node:assert/strict');
const {validate,normalizeEmail,validCode}=require('../../mobile/src/features/auth/validation.ts');
const valid={name:'Test Kunde',email:'test@example.de',password:'test1234',confirm:'test1234',accepted:true,code:'123456'};
for(const mode of ['login','register','verify','forgot','reset']) assert.equal(validate(mode,valid),null);
for(const [mode,patch] of [['login',{email:'wrong'}],['login',{password:'short'}],['register',{name:''}],['register',{confirm:'wrong'}],['register',{accepted:false}],['verify',{code:'abcdef'}],['reset',{confirm:'wrong'}],['reset',{code:'12345'}],['forgot',{email:''}]]) assert.ok(validate(mode,{...valid,...patch}),mode);
assert.equal(normalizeEmail(' TEST@Example.DE '),'test@example.de');assert.equal(validCode('123456'),true);assert.equal(validCode('000000'),true);assert.equal(validCode('654321'),true);assert.equal(validCode('1234567'),false);
console.log('PASS: 19 authentication validation assertions');
