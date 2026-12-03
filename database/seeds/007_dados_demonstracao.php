<?php
/**
 * Dataset fictício, determinístico e SEM senhas.
 * Versão enxuta: apenas 10 cadetes, presentes nas oito Escolas Superiores.
 * Nomes, e-mails com domínio reservado .invalid e matrículas existem exclusivamente para testes.
 */
declare(strict_types=1);
return json_decode(<<<'FPIM_JSON'
{
  "cadetes": [
    {
      "chave": "cadete-001",
      "nome": "Ariana Solano",
      "usuario": "cadete.demo001",
      "email": "cadete001@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "PIL-101",
      "escola_id": 1
    },
    {
      "chave": "cadete-002",
      "nome": "Lucas Azevedo",
      "usuario": "cadete.demo002",
      "email": "cadete002@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "PIL-102",
      "escola_id": 1
    },
    {
      "chave": "cadete-003",
      "nome": "Isadora Ventura",
      "usuario": "cadete.demo003",
      "email": "cadete003@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "ENG-201",
      "escola_id": 2
    },
    {
      "chave": "cadete-004",
      "nome": "Rafael Vasconcelos",
      "usuario": "cadete.demo004",
      "email": "cadete004@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "ENG-202",
      "escola_id": 2
    },
    {
      "chave": "cadete-005",
      "nome": "Elisa Navarro",
      "usuario": "cadete.demo005",
      "email": "cadete005@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "COM-301",
      "escola_id": 3
    },
    {
      "chave": "cadete-007",
      "nome": "Livia Almeida",
      "usuario": "cadete.demo007",
      "email": "cadete007@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "CIE-401",
      "escola_id": 4
    },
    {
      "chave": "cadete-009",
      "nome": "Helena Nogueira",
      "usuario": "cadete.demo009",
      "email": "cadete009@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "CUL-501",
      "escola_id": 5
    },
    {
      "chave": "cadete-011",
      "nome": "Marina Ferraz",
      "usuario": "cadete.demo011",
      "email": "cadete011@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "ARQ-601",
      "escola_id": 6
    },
    {
      "chave": "cadete-013",
      "nome": "Aurora Vega",
      "usuario": "cadete.demo013",
      "email": "cadete013@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "EXP-701",
      "escola_id": 7
    },
    {
      "chave": "cadete-015",
      "nome": "Bianca Meireles",
      "usuario": "cadete.demo015",
      "email": "cadete015@exemplo.invalid",
      "perfil": "cadete",
      "curso_codigo": "LOG-801",
      "escola_id": 8
    }
  ],
  "docentes": [
    {
      "chave": "docente-01",
      "nome": "Ayla Voss",
      "usuario": "docente.demo01",
      "email": "docente01@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 1",
      "categoria": "docente",
      "escola_id": 1,
      "curso_codigo": "PIL-101"
    },
    {
      "chave": "docente-02",
      "nome": "Renato Silveira",
      "usuario": "docente.demo02",
      "email": "docente02@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 1",
      "categoria": "docente",
      "escola_id": 1,
      "curso_codigo": "PIL-102"
    },
    {
      "chave": "docente-03",
      "nome": "Nara Valis",
      "usuario": "docente.demo03",
      "email": "docente03@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 2",
      "categoria": "docente",
      "escola_id": 2,
      "curso_codigo": "ENG-201"
    },
    {
      "chave": "docente-04",
      "nome": "Dante Caldas",
      "usuario": "docente.demo04",
      "email": "docente04@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 2",
      "categoria": "docente",
      "escola_id": 2,
      "curso_codigo": "ENG-202"
    },
    {
      "chave": "docente-05",
      "nome": "Iara Astris",
      "usuario": "docente.demo05",
      "email": "docente05@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 3",
      "categoria": "docente",
      "escola_id": 3,
      "curso_codigo": "COM-301"
    },
    {
      "chave": "docente-06",
      "nome": "Caetano Orion",
      "usuario": "docente.demo06",
      "email": "docente06@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 3",
      "categoria": "docente",
      "escola_id": 3,
      "curso_codigo": "COM-302"
    },
    {
      "chave": "docente-07",
      "nome": "Livia Morgen",
      "usuario": "docente.demo07",
      "email": "docente07@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 4",
      "categoria": "docente",
      "escola_id": 4,
      "curso_codigo": "CIE-401"
    },
    {
      "chave": "docente-08",
      "nome": "Elias Thorne",
      "usuario": "docente.demo08",
      "email": "docente08@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 4",
      "categoria": "docente",
      "escola_id": 4,
      "curso_codigo": "CIE-402"
    },
    {
      "chave": "docente-09",
      "nome": "Maia Lacerda",
      "usuario": "docente.demo09",
      "email": "docente09@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 5",
      "categoria": "docente",
      "escola_id": 5,
      "curso_codigo": "CUL-501"
    },
    {
      "chave": "docente-10",
      "nome": "Otavio Borealis",
      "usuario": "docente.demo10",
      "email": "docente10@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 5",
      "categoria": "docente",
      "escola_id": 5,
      "curso_codigo": "CUL-502"
    },
    {
      "chave": "docente-11",
      "nome": "Selene Cordeiro",
      "usuario": "docente.demo11",
      "email": "docente11@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 6",
      "categoria": "docente",
      "escola_id": 6,
      "curso_codigo": "ARQ-601"
    },
    {
      "chave": "docente-12",
      "nome": "Heitor Sagan",
      "usuario": "docente.demo12",
      "email": "docente12@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 6",
      "categoria": "docente",
      "escola_id": 6,
      "curso_codigo": "ARQ-602"
    },
    {
      "chave": "docente-13",
      "nome": "Amara Vega",
      "usuario": "docente.demo13",
      "email": "docente13@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 7",
      "categoria": "docente",
      "escola_id": 7,
      "curso_codigo": "EXP-701"
    },
    {
      "chave": "docente-14",
      "nome": "Nicolas Aurion",
      "usuario": "docente.demo14",
      "email": "docente14@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 7",
      "categoria": "docente",
      "escola_id": 7,
      "curso_codigo": "EXP-702"
    },
    {
      "chave": "docente-15",
      "nome": "Flora Siqueira",
      "usuario": "docente.demo15",
      "email": "docente15@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 8",
      "categoria": "docente",
      "escola_id": 8,
      "curso_codigo": "LOG-801"
    },
    {
      "chave": "docente-16",
      "nome": "Tomas Venturis",
      "usuario": "docente.demo16",
      "email": "docente16@exemplo.invalid",
      "perfil": "professor",
      "cargo": "Professor(a) do Curso",
      "setor": "Escola Superior 8",
      "categoria": "docente",
      "escola_id": 8,
      "curso_codigo": "LOG-802"
    }
  ],
  "direcao": [
    {
      "chave": "direcao-geral",
      "nome": "Aurora Venturis",
      "usuario": "direcao.geral",
      "email": "adson.din@gmail.com",
      "perfil": "diretoria",
      "cargo": "Diretora-Geral",
      "setor": "Reitoria Multiversal",
      "categoria": "gestao",
      "escola_id": null
    },
    {
      "chave": "vice-diretoria",
      "nome": "Celeste Arcturus",
      "usuario": "vice.diretoria",
      "email": "vice.diretoria@exemplo.invalid",
      "perfil": "diretoria",
      "cargo": "Vice-Diretora Acadêmica",
      "setor": "Reitoria Multiversal",
      "categoria": "gestao",
      "escola_id": null
    }
  ],
  "funcionarios": [
    {
      "chave": "funcionario-01",
      "nome": "Clara Mendonca",
      "usuario": "func.demo01",
      "email": "funcionario01@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Secretaria Acadêmica",
      "setor": "Secretaria Geral",
      "categoria": "administrativo",
      "escola_id": null
    },
    {
      "chave": "funcionario-02",
      "nome": "Vinicius Alvarenga",
      "usuario": "func.demo02",
      "email": "funcionario02@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Assistente de Matrículas",
      "setor": "Secretaria Acadêmica",
      "categoria": "administrativo",
      "escola_id": null
    },
    {
      "chave": "funcionario-03",
      "nome": "Noemi Castellano",
      "usuario": "func.demo03",
      "email": "funcionario03@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Bibliotecária",
      "setor": "Biblioteca Orbital",
      "categoria": "administrativo",
      "escola_id": null
    },
    {
      "chave": "funcionario-04",
      "nome": "Raul Quintero",
      "usuario": "func.demo04",
      "email": "funcionario04@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Analista de Sistemas",
      "setor": "Tecnologia da Informação",
      "categoria": "tecnico",
      "escola_id": null
    },
    {
      "chave": "funcionario-05",
      "nome": "Talia Portela",
      "usuario": "func.demo05",
      "email": "funcionario05@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Técnica de Redes",
      "setor": "Tecnologia da Informação",
      "categoria": "tecnico",
      "escola_id": null
    },
    {
      "chave": "funcionario-06",
      "nome": "Breno Valença",
      "usuario": "func.demo06",
      "email": "funcionario06@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Técnico de Manutenção",
      "setor": "Engenharia Predial",
      "categoria": "tecnico",
      "escola_id": null
    },
    {
      "chave": "funcionario-07",
      "nome": "Melissa Solari",
      "usuario": "func.demo07",
      "email": "funcionario07@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Gestora do Refeitório",
      "setor": "Alimentação e Nutrição",
      "categoria": "servicos",
      "escola_id": null
    },
    {
      "chave": "funcionario-08",
      "nome": "Fabio Dourado",
      "usuario": "func.demo08",
      "email": "funcionario08@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Cozinheiro",
      "setor": "Alimentação e Nutrição",
      "categoria": "servicos",
      "escola_id": null
    },
    {
      "chave": "funcionario-09",
      "nome": "Yara Pimentel",
      "usuario": "func.demo09",
      "email": "funcionario09@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Supervisora de Segurança",
      "setor": "Segurança Orbital",
      "categoria": "servicos",
      "escola_id": null
    },
    {
      "chave": "funcionario-10",
      "nome": "Gael Arruda",
      "usuario": "func.demo10",
      "email": "funcionario10@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Técnico de Laboratório",
      "setor": "Laboratórios Científicos",
      "categoria": "tecnico",
      "escola_id": null
    },
    {
      "chave": "funcionario-11",
      "nome": "Alice Rubens",
      "usuario": "func.demo11",
      "email": "funcionario11@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Gestora de Patrimônio",
      "setor": "Administração e Finanças",
      "categoria": "administrativo",
      "escola_id": null
    },
    {
      "chave": "funcionario-12",
      "nome": "Daniel Varela",
      "usuario": "func.demo12",
      "email": "funcionario12@exemplo.invalid",
      "perfil": "funcionario",
      "cargo": "Atendimento ao Público",
      "setor": "Secretaria Geral",
      "categoria": "administrativo",
      "escola_id": null
    }
  ],
  "administradores": [
    {
      "chave": "administracao-demo",
      "nome": "Marina Montelo",
      "usuario": "admin.demo",
      "email": "admin.demo@exemplo.invalid",
      "perfil": "admin",
      "cargo": "Administradora de Sistemas",
      "setor": "Administração Digital",
      "categoria": "administrativo",
      "escola_id": null
    }
  ],
  "disciplinas_extra": [
    {
      "curso_codigo": "PIL-101",
      "codigo": "PIL-M03",
      "nome": "Manobras e Protocolos de Voo"
    },
    {
      "curso_codigo": "PIL-102",
      "codigo": "PIL-M04",
      "nome": "Segurança em Portais"
    },
    {
      "curso_codigo": "ENG-201",
      "codigo": "ENG-M03",
      "nome": "Materiais e Estruturas Orbitais"
    },
    {
      "curso_codigo": "ENG-202",
      "codigo": "ENG-M04",
      "nome": "Diagnóstico de Sistemas"
    },
    {
      "curso_codigo": "COM-301",
      "codigo": "COM-M03",
      "nome": "Ética da Inteligência Artificial"
    },
    {
      "curso_codigo": "COM-302",
      "codigo": "COM-M04",
      "nome": "Criptografia Espacial"
    },
    {
      "curso_codigo": "CIE-401",
      "codigo": "CIE-M03",
      "nome": "Laboratório de Realidades Paralelas"
    },
    {
      "curso_codigo": "CIE-402",
      "codigo": "CIE-M04",
      "nome": "Análise de Dados Científicos"
    },
    {
      "curso_codigo": "CUL-501",
      "codigo": "CUL-M03",
      "nome": "Negociação Intercivilizacional"
    },
    {
      "curso_codigo": "CUL-502",
      "codigo": "CUL-M04",
      "nome": "Sistemas de Tradução"
    },
    {
      "curso_codigo": "ARQ-601",
      "codigo": "ARQ-M03",
      "nome": "Estruturas Modulares Orbitais"
    },
    {
      "curso_codigo": "ARQ-602",
      "codigo": "ARQ-M04",
      "nome": "Projeto Ambiental Multiespécies"
    },
    {
      "curso_codigo": "EXP-701",
      "codigo": "EXP-M03",
      "nome": "Reconhecimento de Superfícies"
    },
    {
      "curso_codigo": "EXP-702",
      "codigo": "EXP-M04",
      "nome": "Ecologia Extraterrestre"
    },
    {
      "curso_codigo": "LOG-801",
      "codigo": "LOG-M03",
      "nome": "Planejamento de Suprimentos"
    },
    {
      "curso_codigo": "LOG-802",
      "codigo": "LOG-M04",
      "nome": "Contabilidade de Recursos Intergalácticos"
    }
  ],
  "disciplinas_basicas": [
    "PIL-M01",
    "PIL-M02",
    "ENG-M01",
    "ENG-M02",
    "COM-M01",
    "COM-M02",
    "CIE-M01",
    "CIE-M02",
    "CUL-M01",
    "CUL-M02",
    "ARQ-M01",
    "ARQ-M02",
    "EXP-M01",
    "EXP-M02",
    "LOG-M01",
    "LOG-M02"
  ]
}
FPIM_JSON, true, 512, JSON_THROW_ON_ERROR);
