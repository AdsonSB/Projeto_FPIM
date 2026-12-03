#!/bin/sh
# Regenera TODOS os assets da cena a partir da arte aprovada (referencias/02_HOMEPAGE_COMPLETA_APROVADA.png).
# Requer: python3, opencv-python, numpy, pillow
set -e
cd "$(dirname "$0")"
mkdir -p build
python3 plate.py
python3 extract.py
python3 layers.py
python3 geo.py
python3 crops.py
python3 bundle_tex.py
cp build/lockup.png build/brasao.png ../site/assets/img/
python3 gerar_autossuficiente.py ../site/index.html ../FPIM_homepage_autossuficiente.html
echo "Assets regenerados."
