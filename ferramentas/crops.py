import os as _os
_D=_os.path.dirname(_os.path.abspath(__file__))
_P=lambda *a:_os.path.join(_D,*a)
from PIL import Image, ImageFilter
ref = Image.open(_P('..','referencias','02_HOMEPAGE_COMPLETA_APROVADA.png')).convert('RGB')
O=_P('..','site','assets','img')+'/'
crops = {
 'escolas-interior': (38,512,340,662),
 'infra-espacoporto': (37,743,295,858),
 'infra-manutencao': (308,743,533,858),
 'infra-ecossistema': (548,743,771,858),
 'infra-simulacao': (784,743,1004,858),
 'arena-podio': (1043,718,1293,845),
 'noticia-simuladores': (1336,746,1443,796),
 'noticia-arena': (1336,808,1443,861),
 'emblema-excelencia': (972,512,1053,575),
 'emblema-comando': (962,590,1060,653),
 'sede-diagrama': (1366,160,1620,220),
}
for n,b in crops.items():
    im = ref.crop(b)
    im2 = im.resize((im.width*2, im.height*2), Image.LANCZOS).filter(ImageFilter.UnsharpMask(1.2,60,2))
    im2.save(O+n+'.webp', quality=90)
    print(n, im2.size)
