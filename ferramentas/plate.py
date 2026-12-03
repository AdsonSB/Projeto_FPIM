import os as _os
_D=_os.path.dirname(_os.path.abspath(__file__))
_P=lambda *a:_os.path.join(_D,*a)
import cv2, numpy as np
ref = cv2.imread(_P('..','referencias','02_HOMEPAGE_COMPLETA_APROVADA.png'))  # BGR 1672x941
H = 470
img = ref[:H].copy()
L = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY).astype(np.float32)
mask = np.zeros(L.shape, np.uint8)

def rect(x0,y0,x1,y1,pad=0):
    mask[max(0,y0-pad):y1+pad, max(0,x0-pad):x1+pad] = 255

def textlike(x0,y0,x1,y1,thr=22,dil=2):
    sub = L[y0:y1, x0:x1]
    med = cv2.medianBlur(sub.astype(np.uint8), 21).astype(np.float32)
    m = ((sub - med) > thr).astype(np.uint8)*255
    m = cv2.dilate(m, np.ones((2*dil+1,2*dil+1),np.uint8))
    mask[y0:y1, x0:x1] = np.maximum(mask[y0:y1, x0:x1], m)

# --- nav band ---
rect(28,4,236,52)                  # small nav logo
textlike(262,6,1290,50, thr=18, dil=3)  # menu labels + chevrons + active underline
rect(270,42,360,56)                 # active underline glow under "Inicio"
rect(1298,6,1662,50)                # search, bell, portal button
rect(1282,8,1292,48)                # separator line
# --- hero left texts (keep brasao + FPIM wordmark) ---
mask[164:232, 320:562] = 255         # subtitle 3 lines
rect(112,232,522,281,pad=6)         # tagline
rect(92,283,322,338,pad=6)          # Tornar-se Cadete (+glow)
rect(328,283,566,338,pad=5)         # Conheca a FPIM
# --- Sede card ---
rect(1332,84,1640,314,pad=6)
# --- shortcut bar ---
rect(22,356,1652,452,pad=4)
mask[452:,:] = 255

# multi-scale normalized convolution fill (no streaks, uses only valid pixels)
valid = ((mask==0) & (L<45)).astype(np.float32)
imgf = img.astype(np.float32)
out = imgf.copy(); filled = (mask==0).astype(np.float32)
for sg in [2,4,8,16,32,64]:
    num = cv2.GaussianBlur(imgf*valid[...,None],(0,0),sg)
    den = cv2.GaussianBlur(valid,(0,0),sg)[...,None]
    est = num/np.maximum(den,1e-6)
    take = ((filled==0) & (den[...,0]>0.08)).astype(np.float32)
    take = take*(mask>0)
    out = out*(1-take[...,None]) + est*take[...,None]
    filled = np.maximum(filled,take)
out = out.astype(np.uint8)
# soften the inpainted areas (Telea leaves streaks) and add sparse stars
blur = cv2.GaussianBlur(out, (0,0), 6)
mf = cv2.GaussianBlur(mask.astype(np.float32)/255, (0,0), 2)[...,None]
soft = (out*(1-mf) + blur*mf).astype(np.float32)
rng = np.random.default_rng(7)
stars = np.zeros(L.shape, np.float32)
n = int(mask.sum()/255/1100)
ys = rng.integers(0,H,n*3); xs = rng.integers(0,img.shape[1],n*3)
sel = mask[ys,xs]>0
for y,x in zip(ys[sel][:n], xs[sel][:n]):
    stars[y,x] = rng.uniform(40,150)
stars = cv2.GaussianBlur(stars,(0,0),0.6)*1.6
soft += (stars[...,None]*np.array([1.0,0.95,0.9])[None,None,:]) * mf
plate = np.clip(soft,0,255).astype(np.uint8)
cv2.imwrite(_P('build','plate_raw.png'), plate)
cv2.imwrite(_P('build','plate_mask.png'), mask)
print(plate.shape, 'masked %', round(100*(mask[:452]>0).mean(),1))

# ---------- refinement pass ----------
plate = plate.astype(np.float32)
yy, xx = np.mgrid[0:H, 0:img.shape[1]]
# (a) Mars under the Sede card: rebuild disk colour + rim instead of smeared inpaint
mcx, mcy, mr = 1865.8, 757.3, 552.8
d = np.hypot(xx-mcx, yy-mcy) - mr          # <0 inside Mars
card = np.zeros(L.shape, np.float32); card[78:320, 1326:1646] = 1
card = cv2.GaussianBlur(card,(0,0),5)
# reference mars colour sampled from visible region just below card
vis = (d < -6) & (d > -60) & (xx > 1648) & (yy < 340)
mcol = ref[:H][vis].reshape(-1,3).astype(np.float32)
mars_mean = mcol.mean(0)
mars_fill = np.zeros_like(plate) + mars_mean
noise = cv2.GaussianBlur(rng.normal(0,1,L.shape).astype(np.float32),(0,0),3)*14
mars_fill += noise[...,None]*np.array([0.5,0.7,1.0])
inside = np.clip(-d/6,0,1)[...,None]
space = plate.copy()
rim = np.exp(-(d/2.2)**2)[...,None]*np.array([170,215,255],np.float32)
glow = np.exp(-(np.maximum(d,0)/10)**2)[...,None]*np.array([40,90,210],np.float32)*0.5
rebuilt = space*(1-inside) + mars_fill*inside + rim + glow*(1-inside)
rebuilt += (stars[...,None]*np.array([1,0.95,0.9]))*(1-inside)
plate = plate*(1-card[...,None]) + rebuilt*card[...,None]

# (b) band under the shortcut bar: soft vertical fade to page background
band0 = 338
src = plate.copy()
src[band0+10:] = src[band0:band0+10].mean(0)   # extend last clean rows
src = cv2.GaussianBlur(src,(0,0),22)
page_bg = np.array([38,14,8],np.float32)        # BGR of page background (#080e26)
f = np.clip((yy-band0)/(H-1-band0),0,1)[...,None]
fade_in = np.clip((yy-band0)/14,0,1)[...,None]
bottom = src*(1-f) + page_bg*f
bottom += (stars[...,None]*0.6)
plate = plate*(1-fade_in) + bottom*fade_in
plate = np.clip(plate,0,255).astype(np.uint8)
cv2.imwrite(_P('build','plate.png'), plate)
