import { useEffect, useState } from 'react';
import { Image, View, Text, StyleSheet } from 'react-native';
import { useRouter } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SplashScreen from 'expo-splash-screen';
import { useAuth } from '../src/features/auth/AuthProvider';
import { colors } from '../src/theme/tokens';
export default function Index(){
 const router=useRouter(); const {ready,session}=useAuth(); const [laidOut,setLaidOut]=useState(false);
 useEffect(()=>{if(!laidOut||!ready)return; let active=true; void SplashScreen.hideAsync().catch(()=>{}); const boot=async()=>{let seen=false;try{seen=(await AsyncStorage.getItem('pm.onboarding.v1'))==='1'}catch{} if(active)router.replace(session?.kind==='customer'?'/shop':seen?'/welcome':'/onboarding')};void boot();return()=>{active=false}},[laidOut,ready,session,router]);
 return <View onLayout={()=>setLaidOut(true)} style={s.root}><Image source={require('../assets/mark.png')} style={s.logo} resizeMode="contain"/><Text style={s.title}>Pizza <Text style={{color:colors.brand}}>Meile</Text></Text><Text style={s.tag}>FRISCH. HEISS. LECKER.</Text></View>
}
const s=StyleSheet.create({root:{flex:1,justifyContent:'center',alignItems:'center',backgroundColor:colors.white},logo:{width:122,height:122},title:{fontSize:36,fontWeight:'800',color:colors.ink,letterSpacing:-1.5},tag:{fontSize:11,letterSpacing:2,color:colors.muted,marginTop:8}});
