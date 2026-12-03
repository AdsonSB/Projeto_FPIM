import os as _os
_D=_os.path.dirname(_os.path.abspath(__file__))
_P=lambda *a:_os.path.join(_D,*a)
import cv2, numpy as np, json
from PIL import Image
B=_P('build')+'/'; O=_P('..','site','assets','img')+'/'
plate = cv2.imread(B+'plate.png').astype(np.float32)
H,W = plate.shape[:2]
def fill(img, m):
    valid=((m==0)&(img.mean(2)<70)).astype(np.float32)
    out=img.copy(); filled=(m==0).astype(np.float32)
    for sg in [2,4,8,16,32]:
        num=cv2.GaussianBlur(img*valid[...,None],(0,0),sg); den=cv2.GaussianBlur(valid,(0,0),sg)[...,None]
        est=num/np.maximum(den,1e-6); take=((filled==0)&(den[...,0]>0.05)).astype(np.float32)
        out=out*(1-take[...,None])+est*take[...,None]; filled=np.maximum(filled,take)
    return out
ships = {'s1':(590,94,726,138),'s2':(564,180,630,203),'s3':(578,288,750,336),'s4':(1198,70,1292,97),'s5':(1212,316,1292,342)}
anim = plate.copy(); meta={}
rng=np.random.default_rng(3)
for k,(x0,y0,x1,y1) in ships.items():
    sub = plate[y0:y1,x0:x1]
    m = np.zeros(sub.shape[:2],np.uint8); m[2:-2,2:-2]=255
    L = sub.mean(2); m = ((L>38)|(cv2.GaussianBlur(L,(0,0),3)>34)).astype(np.uint8)*255
    m = cv2.dilate(m,np.ones((5,5),np.uint8)); m[:1,:]=0; m[-1:,:]=0; m[:,:1]=0; m[:,-1:]=0
    bg = fill(sub, m)
    # sprinkle faint stars into filled bg so the hole isn't smooth
    st = np.zeros(L.shape,np.float32)
    for _ in range(int(m.sum()/255/1100)):
        st[rng.integers(0,L.shape[0]),rng.integers(0,L.shape[1])]=rng.uniform(60,180)
    bg = bg + cv2.GaussianBlur(st,(0,0),0.6)[...,None]*1.8*(m[...,None]>0)
    diff = sub-bg
    a = np.clip(np.abs(diff).max(2)/60.0,0,1)*(cv2.GaussianBlur((m>0).astype(np.float32),(0,0),1.5))
    F = np.clip(bg + diff/np.maximum(a[...,None],1e-3),0,255)
    Image.fromarray(np.dstack([F[...,::-1],a*255]).astype(np.uint8),'RGBA').save(B+f'nave-{k}.png')
    anim[y0:y1,x0:x1] = bg
    meta[k]=dict(x=x0,y=y0,w=x1-x0,h=y1-y0)
cv2.imwrite(B+'plate_anim.png', np.clip(anim,0,255).astype(np.uint8))
json.dump(meta,open(B+'ships.json','w'))
print(meta)
