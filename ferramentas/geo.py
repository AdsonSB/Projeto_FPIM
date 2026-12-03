import os as _os
_D=_os.path.dirname(_os.path.abspath(__file__))
_P=lambda *a:_os.path.join(_D,*a)
import cv2, numpy as np
B=_P('build')+'/'; O=_P('..','site','assets','img')+'/'
plate = cv2.imread(B+'plate_anim.png')
H,W = plate.shape[:2]
yy,xx = np.mgrid[0:H,0:W].astype(np.float32)
CX,CY,S = 1002.0,212.0,0.20
# ---- envelope ----
env = np.zeros((H,W),np.uint8)
cv2.ellipse(env,(1002,215),(348,98),0,0,360,255,-1)
cv2.ellipse(env,(650,248),(80,44),0,0,360,255,-1)
cv2.rectangle(env,(945,18),(1115,372),255,-1)
cv2.fillPoly(env,[np.array([[740,372],[1215,372],[1215,240],[900,250],[760,300]],np.int32)],255)
for (x0,x1,y0,y1,b) in [(790,850,70,215,205),(1112,1155,90,200,192),(1195,1240,110,170,165),(636,680,180,240,238),(690,712,150,215,210)]:
    cv2.rectangle(env,(x0,y0),(x1,y1),255,-1)
envf = cv2.GaussianBlur(env.astype(np.float32)/255,(0,0),10)
# ---- Z (depth along view axis in ring-plane units, +toward viewer) ----
Z = np.clip((yy-CY)/S,-330,420)
def override(m, val, feather=6):
    mf = cv2.GaussianBlur(m.astype(np.float32),(0,0),feather)
    return mf
X = xx-CX
col = np.zeros((H,W),np.float32); col[18:372,945:1115]=1
colf = cv2.GaussianBlur(col,(0,0),8)
Zc = 0.55*np.sqrt(np.clip(115**2-X**2,0,None))
Z = Z*(1-colf)+Zc*colf
for (x0,x1,y0,y1,b) in [(790,850,70,205,205),(1112,1155,90,192,192),(1195,1240,110,165,165),(636,680,180,238,238),(690,712,150,210,210)]:
    m=np.zeros((H,W),np.float32); m[y0:y1,x0:x1]=1; mf=cv2.GaussianBlur(m,(0,0),4)
    Z = Z*(1-mf)+((b-CY)/S)*mf
Z = cv2.GaussianBlur(Z,(0,0),3)
R = np.clip(Z/420*0.5+0.5,0,1)
geo = np.dstack([np.zeros_like(R), envf, R])  # BGR -> R=Z, G=env
# ---- emissive lights ----
hsv = cv2.cvtColor(plate,cv2.COLOR_BGR2HSV).astype(np.float32)
V=hsv[...,2]/255; Sat=hsv[...,1]/255
em = np.clip((V-0.70)/0.2,0,1)*np.clip((Sat-0.45)/0.25,0,1)
em = cv2.GaussianBlur(em,(0,0),0.8)*envf
# ---- ring band (outer ring centreline) ----
RA,RB,RCY = 312.0,60.0,210.0
q = np.sqrt(((xx-CX)/RA)**2+((yy-RCY)/RB)**2)
band = np.exp(-((q-1.0)/0.12)**2)
band[(xx>950)&(xx<1075)&(yy<205)] *= 0.0   # spire occludes back ring
band[(xx>880)&(xx<1160)&(yy>228)] *= 0.0   # hub occludes front ring
band = cv2.GaussianBlur(band,(0,0),2)
# ---- slow phase noise ----
rng=np.random.default_rng(11)
nz = cv2.resize(rng.random((8,30)).astype(np.float32),(W,H),interpolation=cv2.INTER_CUBIC)
nz = np.clip(nz,0,1)
aux = np.dstack([nz, band, em])  # BGR -> R=em, G=band, B=phase
cv2.imwrite(B+'estacao-geo.png', (geo*255).astype(np.uint8))
cv2.imwrite(B+'estacao-aux.png', (aux*255).astype(np.uint8))
dbg = np.concatenate([(R*255).astype(np.uint8),(em*255).astype(np.uint8),(band*255).astype(np.uint8)],0)
print('ok')
