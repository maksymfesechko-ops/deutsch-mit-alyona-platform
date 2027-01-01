from PIL import Image
import os
i=Image.open('out/hero.png' if os.path.exists('out/hero.png') else 'o_hero.png').convert('RGB'); w,h=i.size
i.crop((0,int(h*.24),w,int(h*.24)+w//3)).resize((1800,600)).save('../../public/theme/nika/pix/table.jpg',quality=84)
