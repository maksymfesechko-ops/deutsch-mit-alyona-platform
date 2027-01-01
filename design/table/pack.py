import os,sys
from PIL import Image
D='../../public/theme/nika/site/scene/'
for n in 'hero heroM brot brotM kaffee kaffeeM wohnung wohnungM bahn bahnM'.split():
    f=f'out/{n}.png' if os.path.exists(f'out/{n}.png') else f'o_{n}.png'
    Image.open(f).convert('RGB').save(D+n+'.webp',quality=88,method=6); print(n,f,os.path.getsize(D+n+'.webp')//1024)
