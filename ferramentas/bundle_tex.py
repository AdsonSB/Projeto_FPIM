import os as _os
_D=_os.path.dirname(_os.path.abspath(__file__))
_P=lambda *a:_os.path.join(_D,*a)
import cv2, numpy as np, base64, json, io
from PIL import Image
B=_P('build')+'/'; I=_P('..','site','assets','img')+'/'; J=_P('..','site','assets','js')+'/'
import os; os.makedirs(J,exist_ok=True)
ref = cv2.imread(_P('..','referencias','02_HOMEPAGE_COMPLETA_APROVADA.png')).astype(np.float32)
anim = cv2.imread(B+'plate_anim.png').astype(np.float32)
stat = cv2.imread(B+'plate.png').astype(np.float32)
def fill(img, m, darkthr=70):
    valid=((m==0)&(img.mean(2)<darkthr)).astype(np.float32)
    out=img.copy(); filled=(m==0).astype(np.float32)
    for sg in [3,6,12,24,48]:
        num=cv2.GaussianBlur(img*valid[...,None],(0,0),sg); den=cv2.GaussianBlur(valid,(0,0),sg)[...,None]
        est=num/np.maximum(den,1e-6); take=((filled==0)&(den[...,0]>0.05)).astype(np.float32)
        out=out*(1-take[...,None])+est*take[...,None]; filled=np.maximum(filled,take)
    return out
# ---- brand-free plates (brasao + wordmark removed) ----
m = np.zeros(anim.shape[:2],np.uint8)
cv2.ellipse(m,(228,158),(100,88),0,0,360,255,-1)
m[90:170,322:560]=255
rng=np.random.default_rng(5)
st=np.zeros(m.shape,np.float32)
ys,xs=np.nonzero(m)
idx=rng.choice(len(ys),int(len(ys)/1100),replace=False)
st[ys[idx],xs[idx]]=rng.uniform(40,150,len(idx))
st=cv2.GaussianBlur(st,(0,0),0.6)*1.6
for src,name in [(anim,'plate_anim_nobrand.png'),(stat,'plate_nobrand.png')]:
    f=fill(src,m)
    mf=cv2.GaussianBlur((m>0).astype(np.float32),(0,0),2)[...,None]
    o=src*(1-mf)+(f+st[...,None])*mf
    # faixa do menu (y<58) removida nas versões de tablet/celular + ponta da torre prolongada
    top=np.zeros(m.shape,np.uint8); top[:58,:]=255
    ft=fill(o.astype(np.float32),top,darkthr=40)
    stt=np.zeros(m.shape,np.float32); ys2,xs2=np.nonzero(top); idx2=rng.choice(len(ys2),int(len(ys2)/1100),replace=False)
    stt[ys2[idx2],xs2[idx2]]=rng.uniform(40,150,len(idx2)); stt=cv2.GaussianBlur(stt,(0,0),0.6)*1.6
    tf=np.clip((60-np.arange(o.shape[0]))/4,0,1)[:,None,None]
    o=o*(1-tf)+(ft+stt[...,None])*tf
    row=o[60]; L60=row.mean(1)
    for x in np.nonzero(L60>110)[0]:
        if 980<x<1080:
            for k in range(1,22):
                y=60-k; a=max(0,1-k/22)**1.5
                o[y,x]=o[y,x]*(1-a)+row[x]*a
    cv2.imwrite(B+name,np.clip(o,0,255).astype(np.uint8))
# ---- ship atlas ----
meta=json.load(open(B+'ships.json'))
ims=[Image.open(B+f'nave-{k}.png') for k in ['s1','s2','s3','s4','s5']]
W=max(i.width for i in ims)+2; H=sum(i.height+2 for i in ims)
atlas=Image.new('RGBA',(W,H),(0,0,0,0)); y=0; rects=[]
for k,im in zip(['s1','s2','s3','s4','s5'],ims):
    atlas.paste(im,(1,y+1)); rects.append([1,y+1,im.width,im.height]); y+=im.height+2
atlas.save(B+'ships_atlas.png')
json.dump({'atlasSize':[W,H],'rects':rects,'pos':[[meta[k]['x'],meta[k]['y'],meta[k]['w'],meta[k]['h']] for k in ['s1','s2','s3','s4','s5']]},open(B+'ships_meta.json','w'))
# ---- static fallbacks + nav wordmark ----
Image.open(B+'plate_nobrand.png').convert('RGB').save(I+'hero-cena-mobile.jpg',quality=88,optimize=True,progressive=True)
lk=Image.open(I+'lockup.png'); lk.crop((206,30,440,112)).save(I+'fpim-wordmark.png')
# ---- texture bundle (data URIs) ----
Image.open(_P('texturas_terra','earth_clouds_1024.png')).convert('RGBA').split()[3].save(B+'terra-nuvens.png')
Image.open(B+'plate.png').convert('RGB').save(I+'hero-cena.jpg',quality=90,optimize=True,progressive=True)
def enc(path, fmt='JPEG', q=90, mode=None, size=None):
    im=Image.open(path)
    if mode: im=im.convert(mode)
    if size: im=im.resize(size,Image.LANCZOS)
    b=io.BytesIO()
    if fmt=='JPEG': im.convert('RGB' if im.mode!='L' else 'L').save(b,'JPEG',quality=q,optimize=True)
    else: im.save(b,'PNG',optimize=True)
    mime='image/jpeg' if fmt=='JPEG' else 'image/png'
    return f'data:{mime};base64,'+base64.b64encode(b.getvalue()).decode()
tex={
 'plate': enc(B+'plate_anim.png',q=93),
 'plateNoBrand': enc(B+'plate_anim_nobrand.png',q=93),
 'geo': enc(B+'estacao-geo.png','PNG'),
 'aux': enc(B+'estacao-aux.png',q=92),
 'day': enc(_P('texturas_terra','earth_atmos_2048.jpg'),q=88),
 'ocean': enc(_P('texturas_terra','earth_specular_2048.jpg'),q=80,mode='L',size=(1024,512)),
 'clouds': enc(B+'terra-nuvens.png',q=85,mode='L'),
 'ships': enc(B+'ships_atlas.png','PNG'),
}
sm=json.load(open(B+'ships_meta.json'))
js='/* Gerado por tools/bundle_tex.py — texturas da cena do hero embutidas (funciona via file://). */\nwindow.FPIM_TEX='+json.dumps(tex)+';\nwindow.FPIM_SHIPS='+json.dumps(sm)+';\n'
open(J+'cena-texturas.js','w').write(js)
print({k:len(v)//1024 for k,v in tex.items()}, 'total KB', len(js)//1024)
