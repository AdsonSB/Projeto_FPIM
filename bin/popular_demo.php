<?php
/**
 * FPIM — Carga de demonstração (CLI, reexecutável, sem sobrescrever dados reais).
 *
 * Verificar sem banco: php bin/popular_demo.php --verificar
 * Gravar após BACKUP e migrações 003/004 e seeds 004/005:
 *   php bin/popular_demo.php --executar --confirmo-backup   (as duas senhas são pedidas de forma oculta)
 *
 * Nunca forneça as senhas em argumentos da linha de comando nem as inclua no Git.
 * O usuário da direção é: direcao.geral (o login por e-mail também é aceito).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

/** Período letivo canônico (AAAA/S), o mesmo validado pelos formulários. */
const PERIODO_DEMO = '2026/2';

$dados = require dirname(__DIR__) . '/database/seeds/007_dados_demonstracao.php';
$perfis = ['cadete','professor','diretoria','funcionario','admin'];
$itens = array_merge($dados['cadetes'],$dados['docentes'],$dados['direcao'],$dados['funcionarios'],$dados['administradores']);

/** Verificações locais antes de sequer abrir uma conexão ao PostgreSQL/Supabase. */
function verificarDataset(array $dados, array $itens, array $perfis): array
{
    $erros = [];
    $contagens = ['cadetes'=>10,'docentes'=>16,'direcao'=>2,'funcionarios'=>12,'administradores'=>1,'disciplinas_extra'=>16,'disciplinas_basicas'=>16];
    foreach ($contagens as $grupo=>$esperado) if (count($dados[$grupo]??[]) !== $esperado)
        $erros[] = "Quantidade incorreta em {$grupo}: esperado {$esperado}.";
    $vistos=['chave'=>[],'email'=>[],'usuario'=>[]];$porEscola=array_fill(1,8,0);$porCurso=[];
    foreach ($itens as $r) {
        foreach (['chave','nome','usuario','email','perfil'] as $c) if (empty($r[$c])) $erros[] = 'Campo vazio: ' . $c;
        if (!in_array($r['perfil']??'', $perfis, true)) $erros[]='Perfil fora da lista permitida.';
        foreach (['chave','email','usuario'] as $campo) {
            $valor=strtolower((string)($r[$campo]??''));
            if (isset($vistos[$campo][$valor])) $erros[]="Duplicado no dataset: {$campo}={$valor}.";
            $vistos[$campo][$valor]=true;
        }
        if (($r['perfil']??'')==='cadete') {
            $escola=(int)($r['escola_id']??0);
            if ($escola<1||$escola>8) $erros[]='Escola de cadete inválida.';
            else $porEscola[$escola]++;
            $cod=(string)($r['curso_codigo']??'');$porCurso[$cod]=($porCurso[$cod]??0)+1;
        }
    }
    // A amostra de 10 cadetes representa todas as oito escolas: duas por escola 1/2,
    // uma por cada escola 3-8. As outras contas institucionais permanecem inalteradas.
    $esperadoPorEscola = [1=>2,2=>2,3=>1,4=>1,5=>1,6=>1,7=>1,8=>1];
    foreach ($porEscola as $id=>$q) if ($q !== $esperadoPorEscola[$id])
        $erros[]="Escola {$id}: {$q} cadetes (esperado {$esperadoPorEscola[$id]}).";
    if (array_sum($porCurso) !== 10) $erros[]='Total de cursos dos cadetes inconsistente.';
    foreach ($porCurso as $code=>$q) if ($q < 1 || $q > 2)
        $erros[]="Curso {$code}: distribuição fora do demonstrativo (1 a 2 cadetes).";
    if (($dados['direcao'][0]['email']??'') !== 'adson.din@gmail.com') $erros[]='E-mail solicitado da direção geral ausente.';
    return $erros;
}

$erros=verificarDataset($dados,$itens,$perfis);
if ($erros) { fwrite(STDERR,"ERROS NO DATASET:\n - ".implode("\n - ",$erros)."\n");exit(1); }
if (in_array('--verificar',$argv,true)) {
    echo "OK: 10 cadetes nas 8 escolas, 16 docentes, 2 diretoras, 12 funcionários e 1 admin DEMO (41 contas).\n";
    echo "OK: chaves, usuários e e-mails únicos; nenhuma senha foi gravada nos arquivos.\n";
    exit(0);
}
if (!in_array('--executar',$argv,true) || !in_array('--confirmo-backup',$argv,true)) {
    fwrite(STDERR,"Nenhuma gravação. Execute primeiro com --verificar. Para gravar: --executar --confirmo-backup\n");
    exit(2);
}
if (config('app.ambiente') !== 'desenvolvimento') {
    fwrite(STDERR,"BLOQUEADO: a carga DEMO somente roda com ambiente=desenvolvimento.\n");exit(2);
}
/**
 * Lê um segredo pelo mesmo mecanismo do assistente de administrador (App\Core\Terminal):
 * oculto no Linux/macOS (stty) e no Windows (Read-Host -AsSecureString, devolvido em Base64 UTF-8,
 * o que preserva acentos — a versão anterior usava a página de código do console e os corrompia).
 */
function lerSegredo(string $rotulo): string
{
    try {
        return App\Core\Terminal::lerOculto($rotulo);
    } catch (App\Core\CanceladoNoTerminal) {
        fwrite(STDERR, "Cancelado. Nada foi gravado.\n"); exit(130);
    } catch (RuntimeException $e) {
        fwrite(STDERR, 'Não foi possível ler a senha de forma oculta: ' . $e->getMessage() . "\nUse o PowerShell ou o Prompt de Comando do Windows.\n"); exit(2);
    }
}
// Preferência: digitação privada do operador (não fica no histórico do terminal).
// Variáveis de ambiente continuam aceitas para automação local.
$senhaDiretora = getenv('FPIM_DIRETOR_SENHA') ?: lerSegredo('Senha da Direção Geral (não aparece na tela)');
$senhaDemo = getenv('FPIM_DEMO_SENHA') ?: lerSegredo('Senha comum das contas DEMO (não aparece na tela)');
if ($senhaDiretora === '' || $senhaDemo === '') {
    fwrite(STDERR, "As duas senhas são obrigatórias. Nada foi gravado.\n"); exit(2);
}
// Senha da direção segue a política institucional de demonstração (8+ maiúscula e número).
// A senha compartilhada dos demais usuários DEMO continua exigindo 12 caracteres.
if (($probDir = App\Services\PoliticaSenha::problema($senhaDiretora, 'direcao.geral', 'diretoria')) !== null) {
    fwrite(STDERR, "Senha da Direção Geral recusada: $probDir\n"); exit(2);
}
if (($probDemo = App\Services\PoliticaSenha::problema($senhaDemo)) !== null || mb_strlen($senhaDemo) < 12) {
    fwrite(STDERR, 'Senha DEMO recusada: ' . ($probDemo ?? 'para a carga DEMO use pelo menos 12 caracteres.') . "\n"); exit(2);
}

$pdo=Database::pdo();
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
foreach (['escolas'=>8,'cursos'=>16,'disciplinas'=>16] as $tabela=>$min) {
    $qt=(int)$pdo->query('SELECT COUNT(*) FROM '.$tabela)->fetchColumn();
    if ($qt<$min) { fwrite(STDERR,"Faltam dados em {$tabela}: esperado mínimo de {$min}, encontrado {$qt}.\n");exit(3); }
}
// Confere que migration 004 foi aplicada, sem executar DDL silencioso.
foreach (['vinculos_funcionais','registros_demo'] as $tabela) {
    $st=$pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=\'fpim\' AND table_name=? LIMIT 1');$st->execute([$tabela]);
    if (!$st->fetch()) { fwrite(STDERR,"Tabela {$tabela} ausente; aplique migration 004 após backup.\n"); exit(3); }
}
$st=$pdo->query("SELECT pg_get_constraintdef(oid) FROM pg_constraint WHERE conrelid = 'fpim.usuarios'::regclass AND conname = 'usuarios_perfil_check'");
$perfilCheck = (string)($st->fetchColumn() ?: '');
if (!str_contains($perfilCheck, 'funcionario')) { fwrite(STDERR,"A restrição de perfis de usuarios não reconhece funcionário.\n");exit(3); }

$cursos=[];
foreach($pdo->query('SELECT id,codigo,escola_id FROM cursos')->fetchAll() as $r) $cursos[$r['codigo']]=$r;
$basicas=[];
foreach($pdo->query('SELECT id,codigo,curso_id FROM disciplinas')->fetchAll() as $r) $basicas[$r['codigo']]=$r;
$criados=0;$jaExistentes=0;$matriculasCriadas=0;$vinculosCriados=0;$projetosCriados=0;
$mapaDocentes=[];$idsCadetes=[];

try {
    $pdo->beginTransaction();
    // Segunda disciplina de cada curso: dataset de testes, não programa curricular oficial.
    $inserirDisc=$pdo->prepare('INSERT INTO disciplinas(curso_id,codigo,nome,periodo,ativa) VALUES(?,?,?,1,1)');
    foreach($dados['disciplinas_extra'] as $r){
        $curso=$cursos[$r['curso_codigo']]??null;
        if (!$curso) throw new RuntimeException('Curso de disciplina ausente: '.$r['curso_codigo']);
        if (!isset($basicas[$r['codigo']])) {
            $inserirDisc->execute([(int)$curso['id'],$r['codigo'],$r['nome']]);
            $basicas[$r['codigo']]=['id'=>(int)$pdo->query('SELECT LASTVAL()')->fetchColumn(),'codigo'=>$r['codigo'],'curso_id'=>$curso['id']];
        }
    }
    // Garante que registros existentes marcados como DEMO são os mesmos.
    $verChave=$pdo->prepare('SELECT d.usuario_id,u.usuario,u.email,u.perfil FROM registros_demo d JOIN usuarios u ON u.id=d.usuario_id WHERE d.chave=?');
    $verIdentidade=$pdo->prepare('SELECT id,usuario,email FROM usuarios WHERE usuario=? OR email=? LIMIT 1');
    $novo=$pdo->prepare('INSERT INTO usuarios(nome_completo,usuario,email,senha_hash,perfil,situacao,escola_id) VALUES(?,?,?,?,?,\'ativo\',?)');
    $marcar=$pdo->prepare('INSERT INTO registros_demo(chave,usuario_id) VALUES(?,?)');
    $matricula=$pdo->prepare('UPDATE usuarios SET matricula=? WHERE id=?');
    $preferencia=$pdo->prepare("INSERT INTO preferencias_curso(usuario_id,curso_id,origem) VALUES(?,?,'escolha') ON CONFLICT (usuario_id) DO NOTHING");
    $vincular=$pdo->prepare('INSERT INTO vinculos_funcionais(usuario_id,cargo,setor,categoria,admissao) VALUES(?,?,?,?,?) ON CONFLICT (usuario_id) DO UPDATE SET cargo=EXCLUDED.cargo, setor=EXCLUDED.setor, categoria=EXCLUDED.categoria');
    // Docentes primeiro: suas IDs serão usadas nas matrículas de disciplinas.
    $ordem=array_merge($dados['docentes'],$dados['direcao'],$dados['funcionarios'],$dados['administradores'],$dados['cadetes']);
    foreach($ordem as $r){
        $verChave->execute(['fpim-demo-'.$r['chave']]);
        $found=$verChave->fetch();
        if($found) {
            if($found['usuario']!==$r['usuario'] || $found['email']!==$r['email'] || $found['perfil']!==$r['perfil'])
                throw new RuntimeException('Marcador DEMO diverge do registro: '.$r['chave']);
            $id=(int)$found['usuario_id'];$jaExistentes++;
        } else {
            $verIdentidade->execute([$r['usuario'],$r['email']]);
            if($verIdentidade->fetch()) throw new RuntimeException('CONFLITO com conta existente não-DEMO: '.$r['chave'].'. Nenhum dado real será sobrescrito.');
            $senha = $r['chave']==='direcao-geral' ? $senhaDiretora : $senhaDemo;
            $senhaHash=password_hash($senha,PASSWORD_DEFAULT);
            $escolaId= $r['perfil']==='cadete' ? (int)$cursos[$r['curso_codigo']]['escola_id'] : ($r['escola_id']??null);
            $novo->execute([$r['nome'],$r['usuario'],$r['email'],$senhaHash,$r['perfil'],$escolaId]);
            $id=(int)$pdo->query('SELECT LASTVAL()')->fetchColumn();
            if($r['perfil']==='cadete') $matricula->execute([sprintf('FPIM-%s-%05d',date('Y'),$id),$id]);
            $marcar->execute(['fpim-demo-'.$r['chave'],$id]);$criados++;
        }
        if($r['perfil']==='cadete'){
            $idsCadetes[$r['chave']]=$id;
            $curso=$cursos[$r['curso_codigo']]??null;
            if(!$curso) throw new RuntimeException('Curso não encontrado: '.$r['curso_codigo']);
            $preferencia->execute([$id,(int)$curso['id']]);
        } else {
            $vincular->execute([$id,$r['cargo'],$r['setor'],$r['categoria'],'2026-08-03']);
            $vinculosCriados++;
            if($r['perfil']==='professor')$mapaDocentes[$r['curso_codigo']]=$id;
        }
    }
    // Duas disciplinas por cadete => 20 registros de notas/frequência fictícios.
    $grade=$pdo->prepare('INSERT INTO matriculas_disciplinas(cadete_id,disciplina_id,docente_id,periodo_letivo,nota,faltas,aulas_dadas)
        VALUES(?,?,?,?,?,?,?) ON CONFLICT (cadete_id,disciplina_id,periodo_letivo) DO NOTHING');
    foreach ($dados['cadetes'] as $idx=>$r) {
        $cursoCodigo=$r['curso_codigo'];$ci=array_search($cursoCodigo,array_column($dados['disciplinas_extra'],'curso_codigo'),true);
        if($ci===false)throw new RuntimeException('Disciplina extra não encontrada.');
        $codigo1=$dados['disciplinas_basicas'][$ci];
        $codigo2=$dados['disciplinas_extra'][$ci]['codigo'];
        foreach ([$codigo1,$codigo2] as $n=>$discCode) {
            if (!isset($basicas[$discCode])) throw new RuntimeException('Disciplina ausente: '.$discCode);
            $aulas=24 + (($idx+$n)%4)*2;
            $faltas=($idx*3+$n*5)%8;
            if($idx%17===0) $faltas=5 + $n; // casos de frequência abaixo de 85%
            $nota = ($idx%13===0 && $n===1) ? null : min(10, round(6.4+(($idx*7+$n*11)%35)/10,2));
            $grade->execute([$idsCadetes[$r['chave']],(int)$basicas[$discCode]['id'],$mapaDocentes[$cursoCodigo],PERIODO_DEMO,$nota,$faltas,$aulas]);
            $matriculasCriadas++;
        }
    }
    // Agenda: prazos relativos ao dia da execução, para demonstrar telas com eventos futuros.
    $existeAgenda=$pdo->prepare('SELECT id FROM agenda_academica WHERE titulo=? LIMIT 1');
    $inserirAgenda=$pdo->prepare('INSERT INTO agenda_academica(titulo,descricao,tipo,inicio,fim) VALUES(?,?,?,CURRENT_TIMESTAMP + (?::integer * INTERVAL \'1 day\'),CURRENT_TIMESTAMP + (?::integer * INTERVAL \'1 day\'))');
    foreach([
      ['[DEMO] Aula de Navegação Orbital','Simulação acadêmica fictícia.','aula',2],
      ['[DEMO] Avaliação de Sistemas de Bordo','Prova fictícia para validação da agenda.','prova',5],
      ['[DEMO] Semana das Civilizações','Evento fictício da comunidade estudantil.','evento',8],
      ['[DEMO] Prazo de Projeto Multiversal','Encerramento fictício de inscrições.','prazo',11],
      ['[DEMO] Fórum de Pesquisa Orbital','Encontro acadêmico fictício.','evento',14],
      ['[DEMO] Aula Prática de Segurança','Treinamento acadêmico fictício.','aula',17],
    ] as [$titulo,$descricao,$tipo,$dias]){
        $existeAgenda->execute([$titulo]);
        if(!$existeAgenda->fetch()) $inserirAgenda->execute([$titulo,$descricao,$tipo,$dias,$dias]);
    }
    $buscaProjeto=$pdo->prepare('SELECT id FROM projetos WHERE titulo=? LIMIT 1');
    $insProjeto=$pdo->prepare('INSERT INTO projetos(titulo,descricao,vagas,inscricoes_ate,ativo) VALUES(?,?,?,CURRENT_DATE + ?::integer,1)');
    $insParticipa=$pdo->prepare('INSERT INTO inscricoes_projetos(projeto_id,cadete_id) VALUES(?,?) ON CONFLICT (projeto_id,cadete_id) DO NOTHING');
    foreach([
      ['[DEMO] Mapeamento de Portais','Pesquisa fictícia sobre rotas multiversais.',18,21],
      ['[DEMO] Robótica de Bordo','Projeto fictício de automação para naves.',18,25],
      ['[DEMO] Culturas do Multiverso','Pesquisa fictícia de cooperação intercivilizacional.',18,28],
      ['[DEMO] Horta Orbital Sustentável','Projeto fictício de sustentabilidade na estação.',18,30]
    ] as $pi=>[$titulo,$descricao,$vagas,$dias]){
        $buscaProjeto->execute([$titulo]);$pid=$buscaProjeto->fetchColumn();
        if(!$pid){$insProjeto->execute([$titulo,$descricao,$vagas,$dias]);$pid=$pdo->query('SELECT LASTVAL()')->fetchColumn();$projetosCriados++;}
        // Distribuição cíclica: todos os dez cadetes aparecem em exatamente um dos 4 projetos.
        foreach ($dados['cadetes'] as $j => $cad) {
            if ($j % 4 === $pi) {
                $insParticipa->execute([(int)$pid, $idsCadetes[$cad['chave']]]);
            }
        }
    }
    $pdo->commit();
} catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    fwrite(STDERR,"ROLLBACK: {$e->getMessage()}\nNenhum registro desta execução foi confirmado.\n");exit(4);
}

// Limpa segredos da memória de processo o quanto antes; nunca imprime senhas.
$senhaDiretora='';$senhaDemo='';
echo "Carga concluída: {$criados} contas novas, {$jaExistentes} já existentes marcadas como DEMO.\n";
echo "Base demonstrativa: 10 cadetes, 16 docentes, 2 diretoras, 12 funcionários, 1 administração DEMO (41 contas).\n";
echo "Matrículas acadêmicas previstas: 20. Agenda: 6 eventos DEMO; Projetos: 4, com 10 participações.\n";
echo "A Direção Geral entra usando seu e-mail indicado; a senha foi salva exclusivamente como hash.\n";
echo "NÃO use estas contas de demonstração em produção; altere as senhas antes de publicar.\n";
