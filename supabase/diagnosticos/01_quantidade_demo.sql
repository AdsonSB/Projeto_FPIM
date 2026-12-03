-- FPIM / PostgreSQL / Supabase — SOMENTE LEITURA.
-- Quantas contas estão realmente no projeto e quais foram criadas pela carga DEMO?
SELECT u.perfil, COUNT(*) AS total
FROM fpim.usuarios u GROUP BY u.perfil ORDER BY u.perfil;

SELECT COUNT(*) AS cadetes_ficticios
FROM fpim.registros_demo r
JOIN fpim.usuarios u ON u.id = r.usuario_id
WHERE u.perfil = 'cadete' AND r.chave LIKE 'fpim-demo-cadete-%';

SELECT u.id, r.chave, u.usuario, u.escola_id
FROM fpim.registros_demo r
JOIN fpim.usuarios u ON u.id = r.usuario_id
WHERE u.perfil='cadete' AND r.chave ~ '^fpim-demo-cadete-[0-9]{3}$'
ORDER BY r.chave;

-- Excedentes da carga antiga: imprimir somente IDs e chaves; nenhum DELETE aqui.
SELECT u.id, r.chave, u.usuario
FROM fpim.registros_demo r
JOIN fpim.usuarios u ON u.id=r.usuario_id
WHERE u.perfil='cadete'
  AND r.chave ~ '^fpim-demo-cadete-[0-9]{3}$'
  AND substring(r.chave FROM '([0-9]{3})$')::int BETWEEN 11 AND 80
ORDER BY r.chave;
