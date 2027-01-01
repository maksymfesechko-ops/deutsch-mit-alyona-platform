# Стол Алёны: тетрадь с её именем и вещи, вокруг которых идут разговоры на уроках. Всё собрано кодом, чужих моделей и картинок нет.
# v/bin/python scene.py ВИД ШИРИНА ВЫСОТА ПРОБЫ ФАЙЛ
import bpy, math, os, random, sys
from mathutils import Vector, noise
from PIL import Image, ImageDraw, ImageFont, ImageFilter
D=bpy.data; bpy.ops.wm.read_factory_settings(use_empty=True); S=bpy.context.scene
T='/tmp/filmtex'; os.makedirs(T,exist_ok=True); random.seed(4)
def font(n,size,w):
    f=ImageFont.truetype(f'f/{n}.ttf',size); f.set_variation_by_axes([w]); return f
def lin(h):
    h=h.lstrip('#'); h=h if len(h)==6 else ''.join(x*2 for x in h); return tuple(((int(h[i:i+2],16)/255+.055)/1.055)**2.4 for i in (0,2,4))+(1,)
def add(name,mesh,mat,loc=(0,0,0),rot=(0,0,0),par=None,smooth=True,bevel=0,sub=0):
    o=D.objects.new(name,mesh); S.collection.objects.link(o); o.location=loc; o.rotation_euler=rot; o.parent=par
    if mat: mesh.materials.append(mat)
    for p in mesh.polygons: p.use_smooth=smooth
    if bevel: b=o.modifiers.new('b','BEVEL'); b.width=bevel; b.segments=4; b.limit_method='ANGLE'; b.harden_normals=False
    if sub: m=o.modifiers.new('s','SUBSURF'); m.levels=m.render_levels=sub
    return o
def mat(name,color,rough=.5,metal=0,coat=0,bump=0,scale=300,img=None,mask=None,mcol=None,sss=0,vary=0,sheen=0,weave=False):
    m=D.materials.new(name); m.use_nodes=True; n,l=m.node_tree.nodes,m.node_tree.links; b=next(x for x in n if x.type=='BSDF_PRINCIPLED')
    b.inputs['Base Color'].default_value=lin(color); b.inputs['Roughness'].default_value=rough; b.inputs['Metallic'].default_value=metal; b.inputs['Coat Weight'].default_value=coat
    if sss: b.inputs['Subsurface Weight'].default_value=sss; b.inputs['Subsurface Radius'].default_value=(.1,.05,.03)
    if sheen: b.inputs['Sheen Weight'].default_value=sheen
    tc=n.new('ShaderNodeTexCoord')
    if img:
        i=n.new('ShaderNodeTexImage'); i.image=D.images.load(img); l.new(i.outputs[0],b.inputs['Base Color'])
    if mask:  # тиснение фольгой
        i=n.new('ShaderNodeTexImage'); i.image=D.images.load(mask); i.image.colorspace_settings.name='Non-Color'
        x=n.new('ShaderNodeMix'); x.data_type='RGBA'; x.inputs[6].default_value=lin(color); x.inputs[7].default_value=lin(mcol); l.new(i.outputs[0],x.inputs[0]); l.new(x.outputs[2],b.inputs['Base Color'])
        l.new(i.outputs[0],b.inputs['Metallic']); r=n.new('ShaderNodeMapRange'); r.inputs[3].default_value=rough; r.inputs[4].default_value=.36; l.new(i.outputs[0],r.inputs[0]); l.new(r.outputs[0],b.inputs['Roughness'])
    if vary:
        v=n.new('ShaderNodeTexNoise'); v.inputs['Scale'].default_value=2.5; v.inputs['Detail'].default_value=8; l.new(tc.outputs['Object'],v.inputs['Vector']); r=n.new('ShaderNodeMapRange'); r.inputs[3].default_value=max(0,rough-vary); r.inputs[4].default_value=rough+vary; l.new(v.outputs[0],r.inputs[0]); l.new(r.outputs[0],b.inputs['Roughness'])
    if bump:
        if weave:
            a=n.new('ShaderNodeTexWave'); c=n.new('ShaderNodeTexWave'); a.bands_direction='X'; c.bands_direction='Y'
            for w in (a,c): w.inputs['Scale'].default_value=scale; w.inputs['Distortion'].default_value=1.2; w.inputs['Detail'].default_value=2; l.new(tc.outputs['Object'],w.inputs['Vector'])
            h=n.new('ShaderNodeMath'); h.operation='MAXIMUM'; l.new(a.outputs[1],h.inputs[0]); l.new(c.outputs[1],h.inputs[1]); out=h.outputs[0]
        else:
            v=n.new('ShaderNodeTexNoise'); v.inputs['Scale'].default_value=scale; v.inputs['Detail'].default_value=5; l.new(tc.outputs['Object'],v.inputs['Vector']); out=v.outputs[0]
        u=n.new('ShaderNodeBump'); u.inputs['Strength'].default_value=bump; u.inputs['Distance'].default_value=.006; l.new(out,u.inputs['Height']); l.new(u.outputs[0],b.inputs['Normal'])
    return m
def outline(w,d,r,n=8):
    p=[]
    for sx,sy,a in((1,1,0),(-1,1,90),(-1,-1,180),(1,-1,270)):
        for i in range(n+1):
            t=math.radians(a+90*i/n); p.append((sx*(w/2-r)+r*math.cos(t),sy*(d/2-r)+r*math.sin(t)))
    return p
def prism(name,pts,h,uvbox=None):
    k=len(pts); v=[(x,y,0) for x,y in pts]+[(x,y,h) for x,y in pts]; f=[list(range(k))[::-1],list(range(k,2*k))]+[[i,(i+1)%k,k+(i+1)%k,k+i] for i in range(k)]
    m=D.meshes.new(name); m.from_pydata(v,[],f); m.update()
    u=m.uv_layers.new(); xs=[p[0] for p in pts]; ys=[p[1] for p in pts]
    for q in m.polygons:
        for li in q.loop_indices:
            c=m.vertices[m.loops[li].vertex_index].co; u.data[li].uv=((c.x-min(xs))/(max(xs)-min(xs)),(c.y-min(ys))/(max(ys)-min(ys))) if q.index==1 else (.001,.001)
    return m
def lathe(name,prof,n=96):
    v=[];f=[]
    for r,z in prof:
        for i in range(n): a=2*math.pi*i/n; v.append((r*math.cos(a),r*math.sin(a),z))
    for j in range(len(prof)-1):
        for i in range(n): f.append([j*n+i,j*n+(i+1)%n,(j+1)*n+(i+1)%n,(j+1)*n+i])
    m=D.meshes.new(name); m.from_pydata(v,[],f); m.update(); return m
def empty(name,loc,rot=0):
    o=D.objects.new(name,None); S.collection.objects.link(o); o.location=loc; o.rotation_euler=(0,0,math.radians(rot)); return o
def tube(name,pts,r,m,par=None,cyc=False):
    c=D.curves.new(name,'CURVE'); c.dimensions='3D'; c.bevel_depth=r; c.bevel_resolution=8; c.use_fill_caps=True; s=c.splines.new('NURBS'); s.points.add(len(pts)-1); s.use_endpoint_u=True; s.use_cyclic_u=cyc; s.order_u=4; s.resolution_u=12
    for p,q in zip(s.points,pts): p.co=(*q,1)
    o=D.objects.new(name,c); S.collection.objects.link(o); c.materials.append(m); o.parent=par; return o

# ── стол: тёмный орех с волокном
def wood():
    m=D.materials.new('wood'); m.use_nodes=True; n,l=m.node_tree.nodes,m.node_tree.links; b=next(x for x in n if x.type=='BSDF_PRINCIPLED')
    tc=n.new('ShaderNodeTexCoord'); mp=n.new('ShaderNodeMapping'); mp.inputs['Scale'].default_value=(.35,3.2,1); mp.inputs['Rotation'].default_value=(0,0,.06); l.new(tc.outputs['Object'],mp.inputs[0])
    a=n.new('ShaderNodeTexNoise'); a.inputs['Scale'].default_value=2.2; a.inputs['Detail'].default_value=9; a.inputs['Distortion'].default_value=.9; l.new(mp.outputs[0],a.inputs[0])
    mp2=n.new('ShaderNodeMapping'); mp2.inputs['Scale'].default_value=(1.2,60,1); l.new(tc.outputs['Object'],mp2.inputs[0]); g=n.new('ShaderNodeTexNoise'); g.inputs['Scale'].default_value=3; g.inputs['Detail'].default_value=4; l.new(mp2.outputs[0],g.inputs[0])
    c=n.new('ShaderNodeValToRGB'); c.color_ramp.elements[0].position=.3; c.color_ramp.elements[0].color=lin('#2a160d'); c.color_ramp.elements[1].position=.72; c.color_ramp.elements[1].color=lin('#7a4a2a'); l.new(a.outputs[0],c.inputs[0])
    x=n.new('ShaderNodeMix'); x.data_type='RGBA'; x.blend_type='MULTIPLY'; x.inputs[0].default_value=.55; l.new(c.outputs[0],x.inputs[6]); l.new(g.outputs[0],x.inputs[7]); l.new(x.outputs[2],b.inputs['Base Color'])
    r=n.new('ShaderNodeMapRange'); r.inputs[3].default_value=.28; r.inputs[4].default_value=.5; l.new(g.outputs[0],r.inputs[0]); l.new(r.outputs[0],b.inputs['Roughness'])
    u=n.new('ShaderNodeBump'); u.inputs['Strength'].default_value=.25; u.inputs['Distance'].default_value=.008; l.new(g.outputs[0],u.inputs['Height']); l.new(u.outputs[0],b.inputs['Normal']); return m
add('table',prism('table',outline(40,26,.1),-.3),wood(),(0,4,0),smooth=False)

# ── тетрадь с именем
W,H=1.62,2.24
i=Image.new('L',(1620,2240),0); d=ImageDraw.Draw(i)
d.text((170,300),'Deutsch mit',font=font('geologica',104,500),fill=255)
fa=font('caveat',500,700); bb=d.textbbox((0,0),'Alyona',font=fa); d.text((150-bb[0],500-bb[1]),'Alyona',font=fa,fill=255)
y=1010; p=[(180+t*10.4,y+34*math.sin(t/100*math.pi*1.05+.25)-t*.55) for t in range(101)]
for (x1,y1),(x2,y2) in zip(p,p[1:]): d.line((x1,y1,x2,y2),fill=255,width=17); d.ellipse((x2-8,y2-8,x2+8,y2+8),fill=255)
i.save(T+'/cover.png')
book=empty('book',(0,0,0),-11)
linen=mat('linen','#232a8f',.72,bump=.5,scale=46,weave=True,mask=T+'/cover.png',mcol='#ffb46b',sheen=.25)
paper=mat('paper','#f4ead6',.85,bump=.15,scale=90)
def edges():
    im=Image.new('RGB',(64,512)); q=im.load()
    for y in range(512):
        k=random.randint(-14,10)
        for x in range(64): q[x,y]=(238+k,226+k,202+k)
    return im
add('back',prism('back',outline(W,H,.09),.03),linen.copy(),(0,0,0),par=book,bevel=.01)
blk=add('pages',prism('pages',outline(W-.07,H-.08,.06),.2),paper,(-.01,0,.03),par=book)
for k in range(26): add('leaf',prism('leaf',outline(W-.066+random.uniform(-.006,.004),H-.076+random.uniform(-.006,.004),.06),.0022),paper,(-.01,0,.034+k*.0074),par=book,smooth=False)
add('cover',prism('cover',outline(W,H,.09),.034),linen,(0,0,.232),par=book,bevel=.011)
spine=tube('spine',[(-W/2+.012,-H/2+.07,.13),(-W/2+.012,0,.13),(-W/2+.012,H/2-.07,.13)],.1,linen.copy(),book)
orange=mat('orange','#ff7a1a',.55,sheen=.5,bump=.2,scale=180)
rb=prism('ribbon',[(-.035,0),(.035,0),(.035,.62),(0,.57),(-.035,.62)],.006); add('ribbon',rb,orange,(.38,-H/2+.05,.12),(math.radians(-10),0,math.radians(176)),book,smooth=False)
band=add('band',prism('band',outline(.085,H+.03,.01),.29),orange,(W/2-.16,0,-.004),par=book,bevel=.012)

# ── кофе: две чашки, её и ваша
glaze=mat('glaze','#f6f1e8',.16,coat=.6,sss=.05); glaze2=mat('glaze2','#ff8a2b',.2,coat=.7); coffee=mat('coffee','#2b1206',.06,coat=.5); crema=mat('crema','#a8632c',.35,bump=.1,scale=40)
def cup(loc,rot,g,milk):
    e=empty('cup',loc,rot)
    add('saucer',lathe('saucer',[(0,.035),(.3,.035),(.36,.045),(.62,.095),(.8,.135),(.815,.15),(.8,.155),(.6,.118),(.38,.068),(.3,.06),(0,.06)]),g,par=e,sub=1)
    add('cup',lathe('cupm',[(0,.075),(.27,.07),(.29,.085),(.31,.13),(.4,.27),(.455,.45),(.475,.66),(.482,.69),(.47,.705),(.455,.69),(.437,.46),(.38,.29),(.29,.17),(0,.15)]),g,par=e,sub=1)
    tube('handle',[(.44,0,.58),(.56,0,.63),(.73,0,.6),(.76,0,.45),(.66,0,.31),(.5,0,.26),(.38,0,.25)],.042,g,e)
    add('coffee',lathe('cf',[(0,.6),(.3,.6),(.44,.602),(.458,.612)]),crema if milk else coffee,par=e)
    if not milk: add('ring',lathe('rg',[(.395,.6025),(.43,.606),(.457,.614)]),crema,par=e)
    sp=mat('steel','#d8d8dc',.18,1,vary=.06)
    add('bowl',lathe('bw',[(0,0),(.05,.004),(.09,.018),(.11,.035),(.114,.037),(.09,.024),(.05,.01),(0,.006)],40),sp,(.0,-.66,.115),(0,0,0),e).scale=(.8,1.25,1)
    tube('stem',[(.05,-.57,.14),(.25,-.5,.16),(.5,-.38,.19),(.72,-.24,.2)],.018,sp,e)
cup((1.78,.95,0),-38,glaze,False); cup((.98,2.62,0),215,glaze2,True)

# ── ключ от квартиры с биркой
brass=mat('brass','#d9a441',.22,1,vary=.08,bump=.04,scale=60); steel=mat('ksteel','#cfd2d6',.24,1,vary=.1)
key=empty('key',(1.62,-.78,.012),30)
def ring_mesh(ro,ri,h,n=64):
    v=[];f=[]
    for r in(ro,ri):
        for z in(0,h):
            for a in range(n): t=2*math.pi*a/n; v.append((r*math.cos(t),r*math.sin(t),z))
    for a in range(n):
        b=(a+1)%n; f+=[[a,b,n+b,n+a],[2*n+b,2*n+a,3*n+a,3*n+b],[n+a,n+b,3*n+b,3*n+a],[b,a,2*n+a,2*n+b]]
    m=D.meshes.new('rm'); m.from_pydata(v,[],f); m.update(); return m
h=add('head',ring_mesh(.2,.07,.045),steel,par=key,bevel=.012,smooth=False); h.scale=(1,1.12,1)
teeth=[(.17,.055),(.3,.055)]; x=.3
for dy in(.0,.03,.012,.04,.006,.034,.016): teeth+=[(x+.02,.055-dy),(x+.045,.055-dy)]; x+=.065
add('shaft',prism('shaft',[(.17,-.055)]+[(x+.03,-.055),(x+.075,-.01)]+teeth[::-1],.04),steel,(0,0,.002),par=key,bevel=.004,smooth=False)
add('groove',prism('groove',outline(.55,.018,.008),.003),mat('dark','#33363a',.5,1),(.45,-.02,.0415),par=key,smooth=False)
tube('kring',[(.02+.15*math.cos(a)-.15,.15*math.sin(a),.05+.03*math.cos(a)) for a in [2*math.pi*k/10 for k in range(10)]],.012,steel,key,True)
i=Image.new('RGB',(700,420),'#ff7a1a'); d=ImageDraw.Draw(i); d.text((60,125),'Wohnung',font=font('caveat',165,700),fill='#1b1f66'); i.save(T+'/tag.png')
add('tag',prism('tag',outline(.7,.42,.08),.022),mat('tag','#ff7a1a',.5,img=T+'/tag.png',bump=.08),(-.58,-.12,0),(0,0,math.radians(14)),key,bevel=.006)

# ── билет
i=Image.new('RGB',(1300,800),'#f3efe4'); d=ImageDraw.Draw(i); d.rectangle((0,0,1300,190),fill='#1f7a4d'); d.text((60,38),'Fahrkarte',font=font('geologica',100,700),fill='#fff')
d.text((60,250),'S3',font=font('geologica',190,800),fill='#1b1f2a'); d.text((340,262),'Richtung Altona',font=font('geologica',84,600),fill='#1b1f2a'); d.text((340,372),'Gleis 2   ·   09:30',font=font('geologica',74,400),fill='#444')
for x in range(60,1000,9): d.rectangle((x,560,x+random.choice((2,3,5)),730),fill='#1b1f2a')
d.text((1040,600),'1',font=font('geologica',130,700),fill='#1b1f2a'); i.save(T+'/ticket.png')
m=D.meshes.new('ticket'); n=24; v=[];f=[];
for a in range(n+1):
    for b in range(2): x=a/n; v.append((x*1.3-.65,b*.8-.4,.008+.11*max(0,x-.55)**2*4+.02*math.sin(x*3)*x))
for a in range(n): f.append([2*a,2*a+2,2*a+3,2*a+1])
m.from_pydata(v,[],f); u=m.uv_layers.new()
for q in m.polygons:
    for li in q.loop_indices: k=m.loops[li].vertex_index; u.data[li].uv=((k//2)/n,k%2)
t=add('ticket',m,mat('ticket','#fff',.6,img=T+'/ticket.png',bump=.04),(-1.38,-.86,0),(0,0,math.radians(20)))
s=t.modifiers.new('so','SOLIDIFY'); s.thickness=.008

# ── булочки на доске
def bread(loc,rot,seed,sc):
    bpy.ops.mesh.primitive_ico_sphere_add(subdivisions=7,radius=1); o=bpy.context.object; o.name='bread'; me=o.data
    col=me.color_attributes.new('crust','FLOAT_COLOR','POINT')
    for k,p in enumerate(me.vertices):
        c=p.co.copy(); q=Vector((c.x*1.15,c.y*.78,c.z*(.66 if c.z>0 else .36))); cut=math.exp(-((c.y+.1*math.sin(c.x*3+seed))/.15)**2)*max(0,1-abs(c.x)**3*1.1)*max(0,c.z)
        ear=math.exp(-((c.y-.23+.1*math.sin(c.x*3+seed))/.07)**2)*max(0,1-abs(c.x)**3*1.2)*max(0,c.z)
        nn=noise.noise(c*2.2+Vector((seed,0,0)))*.06+noise.noise(c*9+Vector((seed,3,0)))*.016+noise.noise(c*34)*.006; rough=noise.noise(c*16)*.05*cut
        p.co=q*(1+nn)+Vector((0,0,-.2*cut+.075*ear+rough)); g=min(1,max(0,.35+c.z*.5+noise.noise(c*4+Vector((seed,0,5)))*.45+ear*.5)); flour=max(0,noise.noise(c*6+Vector((9,seed,0))))*max(0,c.z)*.8
        a,bb,pale=Vector((.58,.27,.075)),Vector((.25,.075,.016)),Vector((.86,.66,.4)); z=a.lerp(bb,g); z=z.lerp(pale,min(1,cut*1.15)); z=z.lerp(Vector((.9,.84,.72)),flour*.35); col.data[k].color=(*z,1)
    o.scale=(sc,)*3; o.location=loc; o.rotation_euler=(0,0,math.radians(rot))
    for q in me.polygons: q.use_smooth=True
    b=mat('crust%d'%seed,'#c07a35',.52,sss=.08,bump=.5,scale=26); nn=b.node_tree; at=nn.nodes.new('ShaderNodeVertexColor'); at.layer_name='crust'; nn.links.new(at.outputs[0],next(x for x in nn.nodes if x.type=='BSDF_PRINCIPLED').inputs['Base Color']); me.materials.append(b)
board=mat('board','#b98552',.55,bump=.2,scale=30,vary=.1)
add('board',prism('board',outline(2.1,1.25,.2),.09),board,(-.9,2.2,0),(0,0,math.radians(9)),bevel=.03)
bread((-1.28,2.15,.27),28,1,.46); bread((-.48,2.25,.27),-32,2,.44)

# ── карандаш и орехи Ники
pen=empty('pen',(-.35,-1.62,.055),7); hexa=[(.055*math.cos(math.pi/3*k+math.pi/6),.055*math.sin(math.pi/3*k+math.pi/6)) for k in range(6)]
def bar(pts,l): m=prism('bar',pts,l); return m
pn=mat('pencil','#1f2a9a',.3,coat=.5); add('pb',bar(hexa,1.5),pn,(-.75,0,0),(0,math.pi/2,0),pen,smooth=False,bevel=.006)
add('pc',lathe('pc',[(.052,0),(.018,.16)],24),mat('cedar','#e0b384',.7),(.75,0,0),(0,math.pi/2,0),pen); add('pl',lathe('pl',[(.018,.16),(.0,.21)],24),mat('lead','#222',.4),(.75,0,0),(0,math.pi/2,0),pen)
add('pf',lathe('pf',[(.058,-.09),(.06,0)],32),brass,(-.75,0,0),(0,math.pi/2,0),pen); add('pe',lathe('pe',[(0,-.2),(.045,-.19),(.055,-.16),(.055,-.09)],32),orange,(-.75,0,0),(0,math.pi/2,0),pen)
def nut(loc,rot,sc=.15):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=64,ring_count=48); o=bpy.context.object; me=o.data; col=me.color_attributes.new('c','FLOAT_COLOR','POINT')
    for k,p in enumerate(me.vertices):
        c=p.co.copy(); z=c.z; w=1-.1*max(0,z)**2; p.co=Vector((c.x*w*.93,c.y*w*.88,z*1.04+(.16*max(0,z-.72)/.28 if z>.72 else 0)))
        st=.5+.5*math.sin(math.atan2(c.y,c.x)*22+noise.noise(c*3)*5); base=Vector((.36,.135,.035)).lerp(Vector((.19,.06,.014)),st*.55+noise.noise(c*5)*.3); base=base.lerp(Vector((.62,.45,.27)),1 if z<-.62+.06*noise.noise(c*8) else 0); col.data[k].color=(*base,1)
    for q in me.polygons: q.use_smooth=True
    o.scale=(sc,)*3; o.location=loc; o.rotation_euler=rot; b=mat('nut','#8a4a1f',.34,coat=.15,bump=.15,scale=8); nn=b.node_tree; at=nn.nodes.new('ShaderNodeVertexColor'); at.layer_name='c'; nn.links.new(at.outputs[0],next(x for x in nn.nodes if x.type=='BSDF_PRINCIPLED').inputs['Base Color']); me.materials.append(b)
nut((-1.2,.32,.135),(1.25,.3,.5)); nut((-1.38,.62,.14),(1.1,-.5,2.2),.155);  

# ── свет: тёплая лампа справа сзади, холодное окно слева
def area(loc,to,size,power,color):
    l=D.lights.new('a','AREA'); l.size=size; l.energy=power; l.color=color; o=D.objects.new('a',l); S.collection.objects.link(o); o.location=loc; o.rotation_euler=(Vector(to)-Vector(loc)).to_track_quat('-Z','Y').to_euler()
area((3.6,4.2,3.4),(.2,.2,0),.9,210,(1,.66,.36)); area((-5,1.5,3.6),(-.2,0,0),2.6,95,(.42,.47,1)); area((.6,-4.5,4.5),(.2,0,0),3,46,(1,.86,.74)); 
w=D.worlds.new('w'); S.world=w; w.use_nodes=True; w.node_tree.nodes['Background'].inputs[0].default_value=(.012,.013,.05,1); w.node_tree.nodes['Background'].inputs[1].default_value=.8

# ── камеры: общий план и остановки
VIEWS={ # откуда, куда, фокусное, диафрагма, сдвиг
 'hero':((.5,-6.6,5.3),(.2,.5,.1),39,2.8,(-.2,.0)),'heroM':((.2,-6.4,6.4),(.12,.45,.1),47,4,(0,.14)),
 'brot':((-1.5,-1.0,1.9),(-.9,2.2,.22),50,2.2,(-.2,0)),'brotM':((-1.5,-1.0,1.9),(-.9,2.2,.22),46,2.2,(0,0)),
 'kaffee':((1.0,-2.6,2.1),(1.78,.95,.36),50,2.2,(-.25,0)),'kaffeeM':((.9,-2.3,2.0),(1.72,.95,.38),46,2.2,(0,0)),
 'wohnung':((1.5,-3.4,2.3),(1.62,-.72,.03),54,2.6,(-.24,0)),'wohnungM':((.9,-3.3,2.3),(1.5,-.78,.03),46,2.6,(0,0)),
 'bahn':((-1.9,-3.6,2.3),(-1.5,-.86,.03),56,2.6,(-.2,0)),'bahnM':((-1.9,-3.6,2.3),(-1.45,-.86,.03),46,2.6,(0,0))}
def camera(name):
    a,t,f,ap,sh=VIEWS[name]; c=D.cameras.new('c'); o=D.objects.new('c',c); S.collection.objects.link(o); o.location=a; o.rotation_euler=(Vector(t)-Vector(a)).to_track_quat('-Z','Y').to_euler(); c.lens=f; c.shift_x,c.shift_y=sh; c.dof.use_dof=True; c.dof.aperture_fstop=ap*.1; c.dof.focus_distance=(Vector(t)-Vector(a)).length; S.camera=o
name,w_,h_,spp,out=sys.argv[1],*map(int,sys.argv[2:5]),sys.argv[5]
camera(name); S.render.engine='CYCLES'; c=S.cycles; c.device='CPU'; c.samples=spp; c.use_adaptive_sampling=True; c.adaptive_threshold=.03; c.use_denoising=True; c.denoiser='OPENIMAGEDENOISE'; c.max_bounces=6
S.view_settings.view_transform='AgX'; S.view_settings.look='AgX - Medium High Contrast'; S.view_settings.exposure=.55
S.render.resolution_x=w_; S.render.resolution_y=h_; S.render.image_settings.file_format='PNG'; S.render.filepath=os.path.abspath(out); bpy.ops.render.render(write_still=True)
