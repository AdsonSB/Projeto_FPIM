/* =====================================================================
   FPIM — Configuração das animações do hero (edite aqui)
   Todos os períodos estão em segundos. Valores menores = movimento mais rápido.
   ===================================================================== */
window.FPIM_CENA_CONFIG = {
  terra: {
    periodoRotacao: 719.98,      // uma volta completa da Terra sobre o eixo (s). 720 s ≈ 0,5°/s
    periodoNuvens: 560,       // nuvens giram um pouco mais rápido que a superfície
    // Orientação inicial calibrada para mostrar a América do Norte como na arte aprovada
    longitudeInicial: -109,
    inclinacaoX: -11,
    inclinacaoZ: 6
  },
  estacao: {
    amplitudeGraus: 2.0,      // giro de perspectiva em torno do eixo vertical central (±graus)
    periodoGiro: 47.98,          // ciclo completo do giro (ida e volta suave, sem salto)
    periodoFluxoAnel: 30,     // pulsos de luz que percorrem o anel continuamente (sempre no mesmo sentido)
    periodoPulso: 7,          // "respiração" lenta das luzes da cidade
    intensidadeLuzes: 1.0     // 0 = sem efeitos de luz; 1 = padrão
  },
  naves: {
    amplitudePx: 6,           // deslocamento máximo das naves ao longo da própria rota (px da arte)
    periodos: [26, 31, 23, 29, 35]
  },
  fpsMaximo: 30,              // movimento lento não precisa de 60 fps (economiza bateria)
  dprMaximo: 1.5              // limite de densidade de pixels do canvas
};
