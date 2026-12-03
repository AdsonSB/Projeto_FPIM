/* =====================================================================
   FPIM — Cena animada do hero (WebGL 1)
   ---------------------------------------------------------------------
   O QUE ESTA CENA FAZ (descrição técnica honesta):
   • Fundo: placa limpa extraída da arte aprovada (UI removida). Interface = HTML.
   • Terra: esfera calculada por pixel dentro do MESMO contorno da arte
     (centro 10.5,228 / raio 141 px da arte). A superfície (textura NASA
     Blue Marble, ajustada às cores da arte) gira sobre o eixo; o disco não
     se desloca. O lado noturno e o halo atmosférico continuam sendo os da arte.
   • Megaestação: não existe modelo 3D da cidade aprovada. Aplicamos um giro
     de perspectiva 2.5D (mapa de profundidade construído à mão a partir da
     geometria do anel) em torno do eixo vertical central: frente e fundo do
     anel deslizam em sentidos opostos, torre central fixa. É uma oscilação
     suave e fechada (sem salto no loop), somada a pulsos de luz que percorrem
     o anel continuamente — não é uma rotação 3D de 360°.
   • Naves: recortadas da arte e animadas em camadas próprias.
   Sem WebGL, com "reduzir movimento" ou com a pausa: fica a arte estática.
   ===================================================================== */
(function () {
  'use strict';
  const CFG = window.FPIM_CENA_CONFIG || {};
  const TEX = window.FPIM_TEX;
  const SHIPS = window.FPIM_SHIPS;
  const PLW = 1672, PLH = 470;

  // Janelas da arte (px da arte): x, y, largura, altura, foco x, foco y, ancorar à esquerda
  const JANELAS = {
    full:   { x: 0,   y: 0,  w: 1672, h: 470, fx: 836,  fy: 235, esquerda: false, marca: true,  terra: true },
    terra:  { x: 0,   y: 62, w: 520,  h: 310, fx: 120,  fy: 215, esquerda: true,  marca: false, terra: true },
    cidade: { x: 565, y: 24, w: 805,  h: 348, fx: 1004, fy: 205, esquerda: false, marca: false, terra: false }
  };

  const VERT = 'attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';
  const FRAG = `
#ifdef GL_FRAGMENT_PRECISION_HIGH
precision highp float;
#else
precision mediump float;
#endif
uniform sampler2D uPlate,uGeo,uAux,uDay,uOcean,uClouds,uShips;
uniform vec2 uRes; uniform vec4 uWin; uniform vec2 uAtlas;
uniform float uYaw,uEarthAng,uCloudAng,uFlow,uPulse,uLight,uEarthOn,uBlink;
uniform mat3 uEarthM;
uniform vec4 uShipPos[5]; uniform vec4 uShipUV[5]; uniform vec2 uShipOff[5];
const vec2 PL=vec2(1672.,470.);
const float CX=1002.,CY=212.,S=0.2;
vec2 dispAt(vec2 p,float Z,float env){return uYaw*vec2(Z,-S*(p.x-CX))*env;}
float glow(vec2 p,vec2 c,float r){vec2 d=p-c;return exp(-dot(d,d)/(2.*r*r));}
void main(){
  vec2 f=gl_FragCoord.xy/uRes; f.y=1.-f.y;
  vec2 p=uWin.xy+f*uWin.zw;
  // ---- megaestação: giro de perspectiva (mapeamento inverso) ----
  vec4 g=texture2D(uGeo,p/PL);
  float Z=(g.r*2.-1.)*420.;
  vec2 ps=p-dispAt(p,Z,g.g);
  vec3 col=texture2D(uPlate,ps/PL).rgb;
  vec4 a=texture2D(uAux,ps/PL);
  float em=a.r,band=a.g,ph=a.b;
  // luzes: respiração lenta com fases diferentes por região
  float pul=sin(uPulse+ph*18.85);
  col*=1.+uLight*0.20*em*pul;
  // fluxo de luz pelo anel (contínuo, sempre no mesmo sentido)
  vec2 q=vec2((ps.x-CX)/312.,(ps.y-210.)/60.);
  float th=atan(q.y,q.x);
  float fl=pow(max(0.,cos(3.*th-uFlow)),28.);
  col+=uLight*band*fl*(0.65*em*col+0.035*vec3(.55,.8,1.));
  // faróis: topo da torre central e extremidades do anel
  vec2 b0=vec2(1033.,47.); b0+=uYaw*vec2(60.,-S*(b0.x-CX));
  vec2 b1=vec2(679.,207.); b1+=uYaw*vec2(-25.,-S*(b1.x-CX));
  vec2 b2=vec2(1332.,203.); b2+=uYaw*vec2(-25.,-S*(b2.x-CX));
  float k0=.5+.5*sin(uBlink*.72), k1=pow(.5+.5*sin(uBlink),6.), k2=pow(.5+.5*sin(uBlink+2.1),6.);
  col+=uLight*(vec3(.55,.8,1.)*glow(p,b0,3.2)*(.25+.55*k0)+vec3(1.,.35,.3)*glow(p,b1,1.6)*k1*.9+vec3(.4,1.,.55)*glow(p,b2,1.6)*k2*.9);
  // ---- Terra: esfera girando dentro do contorno aprovado ----
  if(uEarthOn>.5){
    vec2 d=(p-vec2(10.5,228.))/141.;
    float rr=dot(d,d);
    if(rr<1.){
      float nz=sqrt(1.-rr);
      vec3 n=vec3(d.x,-d.y,nz);
      vec3 b=uEarthM*n;
      float lat=asin(clamp(b.y,-1.,1.));
      float lon=atan(b.x,b.z)+uEarthAng;
      vec2 tuv=vec2(lon/6.2831853+.5,.5-lat/3.14159265);
      vec3 c=texture2D(uDay,tuv).rgb;
      float oc=texture2D(uOcean,tuv).r;
      float cl=texture2D(uClouds,vec2(tuv.x+uCloudAng,tuv.y)).r;
      vec3 land=pow(c,vec3(.9))*vec3(.96,1.03,.80)*1.08;
      vec3 ocean=vec3(.13,.40,.92)*(.62+2.4*dot(c,vec3(.3333)));
      vec3 ce=mix(land,ocean,smoothstep(.25,.75,oc));
      ce=mix(ce,vec3(.93,.97,1.),smoothstep(.08,.9,cl)*.92);
      vec3 L=normalize(vec3(-.30,.92,.26));
      float ndl=dot(n,L);
      float sh=clamp(ndl*1.25+.12,0.,1.);
      float fres=pow(1.-nz,2.5);
      ce=ce*sh+fres*vec3(.35,.6,1.)*clamp(ndl+.4,0.,1.)*.9;
      float w=clamp((1.-sqrt(rr))/.02,0.,1.)*smoothstep(-.12,.22,ndl);
      vec2 bq=(p-vec2(228.,158.))/vec2(100.,88.);
      w*=smoothstep(1.,1.12,length(bq));
      col=mix(col,ce,w);
    }
  }
  // ---- naves ----
  for(int i=0;i<5;i++){
    vec2 lp=(p-uShipPos[i].xy-uShipOff[i])/uShipPos[i].zw;
    if(lp.x>0.&&lp.x<1.&&lp.y>0.&&lp.y<1.){
      vec4 s=texture2D(uShips,(uShipUV[i].xy+lp*uShipUV[i].zw)/uAtlas);
      col=mix(col,s.rgb,s.a);
    }
  }
  gl_FragColor=vec4(col,1.);
}`;

  const reduzMov = window.matchMedia('(prefers-reduced-motion: reduce)');
  const instancias = [];
  let pausado = false;
  let imgs = null;

  function carregar(src) {
    return new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = src; });
  }
  function carregarTudo(precisa) {
    if (!imgs) imgs = {};
    const ps = precisa.filter(k => !imgs[k]).map(k => carregar(TEX[k]).then(i => { imgs[k] = i; }));
    return Promise.all(ps);
  }
  function rotX(a) { const c = Math.cos(a), s = Math.sin(a); return [1, 0, 0, 0, c, -s, 0, s, c]; }
  function rotZ(a) { const c = Math.cos(a), s = Math.sin(a); return [c, -s, 0, s, c, 0, 0, 0, 1]; }
  function mul(A, B) { const R = []; for (let r = 0; r < 3; r++) for (let c = 0; c < 3; c++) { let v = 0; for (let k = 0; k < 3; k++) v += A[r * 3 + k] * B[k * 3 + c]; R.push(v); } return R; }
  function transp(M) { return [M[0], M[3], M[6], M[1], M[4], M[7], M[2], M[5], M[8]]; }

  class Cena {
    constructor(canvas) {
      this.canvas = canvas;
      this.box = canvas.parentElement;
      this.jan = JANELAS[canvas.dataset.janela] || JANELAS.full;
      this.visivel = true;
      this.t0 = performance.now();
      this.tPausa = 0;
      this.ultimo = 0;
    }
    init() {
      const gl = this.canvas.getContext('webgl', { antialias: false, alpha: false, premultipliedAlpha: false, powerPreference: 'low-power' });
      if (!gl) return Promise.reject(new Error('sem WebGL'));
      this.gl = gl;
      const sh = (t, s) => { const o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); if (!gl.getShaderParameter(o, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(o)); return o; };
      const pr = gl.createProgram();
      gl.attachShader(pr, sh(gl.VERTEX_SHADER, VERT)); gl.attachShader(pr, sh(gl.FRAGMENT_SHADER, FRAG));
      gl.linkProgram(pr);
      if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(pr));
      gl.useProgram(pr); this.pr = pr;
      const buf = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, buf);
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
      const loc = gl.getAttribLocation(pr, 'a'); gl.enableVertexAttribArray(loc); gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
      this.U = {};
      ['uPlate','uGeo','uAux','uDay','uOcean','uClouds','uShips','uRes','uWin','uAtlas','uYaw','uEarthAng','uCloudAng','uFlow','uPulse','uLight','uEarthOn','uBlink','uEarthM']
        .forEach(n => { this.U[n] = gl.getUniformLocation(pr, n); });
      this.UA = { pos: [], uv: [], off: [] };
      for (let i = 0; i < 5; i++) {
        this.UA.pos.push(gl.getUniformLocation(pr, `uShipPos[${i}]`));
        this.UA.uv.push(gl.getUniformLocation(pr, `uShipUV[${i}]`));
        this.UA.off.push(gl.getUniformLocation(pr, `uShipOff[${i}]`));
      }
      const precisa = [this.jan.marca ? 'plate' : 'plateNoBrand', 'geo', 'aux', 'ships'];
      if (this.jan.terra) precisa.push('day', 'ocean', 'clouds');
      return carregarTudo(precisa).then(() => {
        const tex = (unit, img, nome, repetir, mip) => {
          const t = gl.createTexture(); gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, t);
          gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
          gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, img);
          const w = repetir ? gl.REPEAT : gl.CLAMP_TO_EDGE;
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, w);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
          if (mip) { gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); }
          else gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
          gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
          gl.uniform1i(this.U[nome], unit);
        };
        tex(0, imgs[this.jan.marca ? 'plate' : 'plateNoBrand'], 'uPlate');
        tex(1, imgs.geo, 'uGeo');
        tex(2, imgs.aux, 'uAux');
        tex(6, imgs.ships, 'uShips');
        if (this.jan.terra) { tex(3, imgs.day, 'uDay', true, true); tex(4, imgs.ocean, 'uOcean', true, true); tex(5, imgs.clouds, 'uClouds', true, true); }
        else { ['uDay', 'uOcean', 'uClouds'].forEach((n, i) => gl.uniform1i(this.U[n], 3 + i)); }
        gl.uniform1f(this.U.uEarthOn, this.jan.terra ? 1 : 0);
        gl.uniform2f(this.U.uAtlas, SHIPS.atlasSize[0], SHIPS.atlasSize[1]);
        for (let i = 0; i < 5; i++) {
          const p = SHIPS.pos[i], r = SHIPS.rects[i];
          gl.uniform4f(this.UA.pos[i], p[0], p[1], p[2], p[3]);
          gl.uniform4f(this.UA.uv[i], r[0], r[1], r[2], r[3]);
        }
        const T = CFG.terra || {};
        const M = mul(rotX((T.inclinacaoX ?? -20) * Math.PI / 180), rotZ((T.inclinacaoZ ?? 16) * Math.PI / 180));
        gl.uniformMatrix3fv(this.U.uEarthM, false, transp(M)); // GLSL é column-major
        this.redimensionar();
        this.canvas.addEventListener('webglcontextlost', e => { e.preventDefault(); this.perdido = true; this.box.classList.remove('pronta'); });
      });
    }
    redimensionar() {
      const r = this.box.getBoundingClientRect();
      if (r.width < 2 || r.height < 2) { this.vazio = true; return; }
      this.vazio = false;
      const dpr = Math.min(window.devicePixelRatio || 1, CFG.dprMaximo || 1.5);
      let W = Math.round(r.width * dpr), H = Math.round(r.height * dpr);
      const lim = 2600 / Math.max(W, 1); if (lim < 1) { W = Math.round(W * lim); H = Math.round(H * lim); }
      if (this.canvas.width !== W || this.canvas.height !== H) { this.canvas.width = W; this.canvas.height = H; }
      // janela da arte que cobre a caixa (mesma lógica dos fundos CSS de reserva)
      const A = r.width / r.height, j = this.jan;
      let w = j.w, h = w / A;
      if (h > PLH) { h = PLH; w = h * A; }
      if (h < j.h) { h = j.h; w = h * A; }
      if (w > PLW) { w = PLW; h = w / A; }
      let x0 = j.esquerda ? j.x : Math.min(Math.max(j.fx - w / 2, 0), PLW - w);
      let y0 = Math.min(Math.max(j.fy - h / 2, 0), PLH - h);
      this.win = [x0, y0, w, h];
      this.gl.viewport(0, 0, W, H);
      this.desenhar(this.tempo());
    }
    tempo() { return pausado ? this.tPausa : (performance.now() - this.t0) / 1000; }
    desenhar(t) {
      const gl = this.gl; if (!gl || this.vazio || this.perdido) return;
      const T = CFG.terra || {}, E = CFG.estacao || {}, N = CFG.naves || {};
      const TAU = Math.PI * 2;
      gl.uniform2f(this.U.uRes, this.canvas.width, this.canvas.height);
      gl.uniform4f(this.U.uWin, this.win[0], this.win[1], this.win[2], this.win[3]);
      const lon0 = (T.longitudeInicial ?? -106) * Math.PI / 180;
      gl.uniform1f(this.U.uEarthAng, (lon0 + TAU * ((t / (T.periodoRotacao || 720)) % 1)) % TAU);
      gl.uniform1f(this.U.uCloudAng, ((t / (T.periodoNuvens || 560)) - (t / (T.periodoRotacao || 720))) % 1);
      const amp = (E.amplitudeGraus ?? 2) * Math.PI / 180;
      gl.uniform1f(this.U.uYaw, amp * Math.sin(TAU * t / (E.periodoGiro || 48)));
      gl.uniform1f(this.U.uFlow, (TAU * t / (E.periodoFluxoAnel || 30)) % TAU);
      gl.uniform1f(this.U.uPulse, (TAU * t / (E.periodoPulso || 7)) % TAU);
      gl.uniform1f(this.U.uBlink, (TAU * t / 3.4) % (TAU * 100));
      gl.uniform1f(this.U.uLight, E.intensidadeLuzes ?? 1);
      const ampN = N.amplitudePx ?? 6, per = N.periodos || [26, 31, 23, 29, 35];
      const dir = [[1, 0], [1, 0], [1, -0.05], [-1, 0], [-1, 0]];
      for (let i = 0; i < 5; i++) {
        const s = Math.sin(TAU * t / per[i] + i * 1.7);
        gl.uniform2f(this.UA.off[i], dir[i][0] * ampN * s, dir[i][1] * ampN * s + 0.6 * Math.sin(TAU * t / (per[i] * 1.3) + i));
      }
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
    quadro(agora) {
      if (pausado || !this.visivel || document.hidden || this.vazio) return;
      const minDt = 1000 / (CFG.fpsMaximo || 30);
      if (agora - this.ultimo < minDt - 2) return;
      this.ultimo = agora;
      this.desenhar((agora - this.t0) / 1000);
    }
  }

  function loop(agora) {
    instancias.forEach(c => c.quadro(agora));
    if (!pausado) requestAnimationFrame(loop);
  }

  function iniciar() {
    if (!TEX || !SHIPS || reduzMov.matches) { document.documentElement.classList.add('cena-estatica-ativa'); return; }
    const canvases = Array.from(document.querySelectorAll('.cena-canvas'));
    const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(e => { const c = instancias.find(x => x.canvas === e.target); if (c) c.visivel = e.isIntersecting; }), { rootMargin: '80px' }) : null;
    canvases.forEach(cv => {
      const c = new Cena(cv);
      // só inicializa canvases visíveis no layout atual (desktop: 1; tablet/celular: 2)
      const tentar = () => {
        if (c.gl || c.iniciando) return;
        const r = cv.parentElement.getBoundingClientRect();
        if (r.width < 2) return;
        c.iniciando = true;
        c.init().then(() => {
          instancias.push(c); if (io) io.observe(cv);
          cv.parentElement.classList.add('pronta');
        }).catch(err => { console.warn('[FPIM] cena estática:', err.message); });
      };
      tentar();
      c.tentar = tentar;
      window.addEventListener('resize', () => { tentar(); if (c.gl) c.redimensionar(); }, { passive: true });
    });
    if ('ResizeObserver' in window) {
      const ro = new ResizeObserver(() => instancias.forEach(c => c.redimensionar()));
      canvases.forEach(cv => ro.observe(cv.parentElement));
    }
    requestAnimationFrame(loop);
    reduzMov.addEventListener && reduzMov.addEventListener('change', e => { if (e.matches) api.pausar(); });
  }

  const api = {
    pausar() {
      if (pausado) return; const agora = performance.now();
      instancias.forEach(c => { c.tPausa = (agora - c.t0) / 1000; });
      pausado = true;
    },
    retomar() {
      if (!pausado) return; const agora = performance.now();
      instancias.forEach(c => { c.t0 = agora - c.tPausa * 1000; });
      pausado = false; requestAnimationFrame(loop);
    },
    get pausado() { return pausado; },
    // usado pelos testes: desenha um instante específico (s) em todas as cenas
    instante(t) { instancias.forEach(c => { c.tPausa = t; c.desenhar(t); }); },
    get ativas() { return instancias.length; }
  };
  window.FPIM_CENA = api;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar); else iniciar();
})();
