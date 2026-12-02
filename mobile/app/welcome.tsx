import { useRouter } from 'expo-router';
import { AuthShell, Action, LinkText } from '../src/components/AuthUI';
import { useAuth } from '../src/features/auth/AuthProvider';
export default function Welcome(){const router=useRouter();const auth=useAuth();return <AuthShell back={false} title="Herzlich willkommen." subtitle="Frisch. Heiß. Lecker. Deine Lieblingsgerichte aus Ahlbach."><Action label="Anmelden" onPress={()=>router.push('/login')}/><Action secondary label="Konto erstellen" onPress={()=>router.push('/register')}/><LinkText label="Als Gast fortfahren" onPress={()=>{auth.guest();router.replace('/shop')}}/><LinkText label="Einführung ansehen" onPress={()=>router.push('/onboarding')}/></AuthShell>}
