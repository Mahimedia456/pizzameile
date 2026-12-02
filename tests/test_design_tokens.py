import json, pathlib, unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]
def lum(h):
    v=[int(h[i:i+2],16)/255 for i in (1,3,5)]
    return sum(w*(x/12.92 if x<=.04045 else ((x+.055)/1.055)**2.4) for x,w in zip(v,[.2126,.7152,.0722]))
def ratio(a,b):
    lo,hi=sorted((lum(a),lum(b)));return (hi+.05)/(lo+.05)
class DesignTokens(unittest.TestCase):
    def test_contrast(self):
        c=json.loads((ROOT/'branding/design-system/tokens.json').read_text())['color']
        for a,b in [('ink','brand'),('surface','brandAction'),('brandAction','background'),('muted','background'),('surface','success')]:
            self.assertGreaterEqual(ratio(c[a],c[b]),4.5,(a,b))
    def test_sources(self):
        self.assertEqual(len(list((ROOT/'branding/references').glob('*'))),4)
        self.assertTrue((ROOT/'data/source-menu/menu-2026-11-01.pdf').is_file())
        self.assertTrue((ROOT/'documentation/master-v1.0.pdf').is_file())
if __name__=='__main__':unittest.main()
