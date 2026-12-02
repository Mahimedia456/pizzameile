import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import * as SplashScreen from 'expo-splash-screen';
import { AuthProvider } from '../src/features/auth/AuthProvider';
void SplashScreen.preventAutoHideAsync().catch(()=>{});
export default function Layout(){return <AuthProvider><StatusBar style="dark"/><Stack screenOptions={{headerShown:false,contentStyle:{backgroundColor:'#FFFFFF'},animation:'fade'}}/></AuthProvider>}
