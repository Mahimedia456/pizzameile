import { Pressable, Text, StyleSheet } from 'react-native';
import { colors } from '../theme/tokens';
export function Button({label,onPress,secondary=false}:{label:string;onPress:()=>void;secondary?:boolean}) {
 return <Pressable accessibilityRole="button" onPress={onPress} style={({pressed})=>[s.base,secondary&&s.secondary,pressed&&{opacity:.8}]}><Text style={[s.text,secondary&&{color:colors.ink}]}>{label}</Text></Pressable>;
}
const s=StyleSheet.create({base:{minHeight:54,borderRadius:999,backgroundColor:colors.action,alignItems:'center',justifyContent:'center',paddingHorizontal:24,paddingVertical:14},secondary:{backgroundColor:colors.white,borderColor:colors.border,borderWidth:1},text:{fontSize:16,fontWeight:'600',color:colors.white,textAlign:'center'}});
