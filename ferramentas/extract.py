import os as _os
_D=_os.path.dirname(_os.path.abspath(__file__))
_P=lambda *a:_os.path.join(_D,*a)
import cv2, numpy as np
from PIL import Image
ref = cv2.imread(_P('..','referencias','02_HOMEPAGE_COMPLETA_APROVADA.png')).astype(np.float32)
B = _P('build')+'/'
def bg_fill(img, m):
    valid=(m==0).astype(np.float32); L=img.mean(2)
    valid*= (L<80)
    out=img.copy(); filled=(m==0).astype(np.float32)
    for sg in [3,6,12,24,48]:
        num=cv2.GaussianBlur(img*valid[...,None],(0,0),sg); den=cv2.GaussianBlur(valid,(0,0),sg)[...,None]
        est=num/np.maximum(den,1e-6); take=((filled==0)&(den[...,0]>0.05)).astype(np.float32)
        out=out*(1-take[...,None])+est*take[...,None]; filled=np.maximum(filled,take)
    return out
def matte(x0,y0,x1,y1, shape_mask_fn, T=70.0, name=None, pad=14):
    X0,Y0,X1,Y1 = x0-pad,y0-pad,x1+pad,y1+pad
    img = ref[Y0:Y1, X0:X1]
    m = np.zeros(img.shape[:2],np.uint8); shape_mask_fn(m, X0, Y0)
    bg = bg_fill(img, m)
    diff = img-bg
    a = np.clip(np.abs(diff).max(2)/T,0,1)
    # luminance-preserving: where logo darker than bg (dark rings) keep with alpha too
    a = cv2.GaussianBlur(a,(0,0),0.6)
    a[m==0]=0
    a = a*cv2.GaussianBlur((m>0).astype(np.float32),(0,0),2)
    F = bg + diff/np.maximum(a[...,None],1e-3)
    F = np.clip(F,0,255)
    rgba = np.dstack([F[...,::-1], a*255]).astype(np.uint8)
    Image.fromarray(rgba,'RGBA').save(B+name)
    return rgba
# brasao: ellipse-ish mask + wordmark letters
def lock_mask(m,X0,Y0):
    cv2.ellipse(m,(int(228-X0),int(158-Y0)),(95,82),0,0,360,255,-1)
    m[int(96-Y0):int(166-Y0), int(326-X0):int(552-X0)] = 255
rgba = matte(130,72,552,242, lock_mask, T=80, name='lockup.png')
def br_mask(m,X0,Y0):
    cv2.ellipse(m,(int(228-X0),int(158-Y0)),(95,82),0,0,360,255,-1)
matte(130,72,325,242, br_mask, T=80, name='brasao.png')
