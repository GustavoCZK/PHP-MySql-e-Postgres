<?php
declare(strict_types=1);
session_start();

// ============================================================================
// CONFIGURAÇÕES DE CONEXÃO (AJUSTE CONFORME SEU LARAGON)
// ============================================================================
const CONFIG_DB = [
    'mysql' => [
        'dsn'  => 'mysql:host=127.0.0.1;port=3306;dbname=biblioteca;charset=utf8mb4',
        'user' => 'root',
        'pass' => '',
    ],
    'pgsql' => [
        'dsn'  => 'pgsql:host=127.0.0.1;port=5432;dbname=biblioteca',
        'user' => 'postgres',
        'pass' => '', // No Laragon costuma ser vazio ou 'postgres'
    ],
];

// ============================================================================
// EXERCÍCIO 03: Implementar Database com escolha de driver (MySQL e PostgreSQL)
// ============================================================================
class Database
{
    public static function conectar(string $driver = 'mysql'): PDO
    {
        if (!isset(CONFIG_DB[$driver])) {
            throw new InvalidArgumentException("Driver não suportado: {$driver}");
        }

        $cfg = CONFIG_DB[$driver];
        $opcoes = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        return new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], $opcoes);
    }
}

// ============================================================================
// EXERCÍCIO 04: Criar entidade Livro e classe LivroRepository
// ============================================================================
class Livro
{
    public function __construct(
        public ?int $id,
        public string $titulo,
        public string $autor,
        public int $anoPublicacao
    ) {}
}

class LivroRepository
{
    public function __construct(private PDO $pdo) {}

    // EXERCÍCIO 02: Validar se a tabela 'livros' existe no SGBD atual
    public function validarEsquema(): bool
    {
        try {
            $this->pdo->query('SELECT 1 FROM livros LIMIT 1');
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    // EXERCÍCIO 05: Listar livros ordenados por título
    public function listarOrdenadosPorTitulo(): array
    {
        $stmt = $this->pdo->query('SELECT id, titulo, autor, ano_publicacao FROM livros ORDER BY titulo ASC');
        return $stmt->fetchAll();
    }

    // EXERCÍCIO 06: Buscar por ID com prepare/execute
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, titulo, autor, ano_publicacao FROM livros WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $livro = $stmt->fetch();

        return $livro !== false ? $livro : null;
    }

    // EXERCÍCIO 07: Cadastrar com parâmetros nomeados
    public function cadastrar(Livro $livro): int
    {
        $sql = 'INSERT INTO livros (titulo, autor, ano_publicacao)
                VALUES (:titulo, :autor, :ano)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':titulo' => $livro->titulo,
            ':autor'  => $livro->autor,
            ':ano'    => $livro->anoPublicacao,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}

// ============================================================================
// CONTROLE SEGURO DO DRIVER SELECIONADO (PADRÃO: MYSQL VIA SESSÃO)
// ============================================================================
$driverPost = filter_input(INPUT_POST, 'selecionar_driver', FILTER_SANITIZE_SPECIAL_CHARS);
if (in_array($driverPost, ['mysql', 'pgsql'], true)) {
    $_SESSION['driver_ativo'] = $driverPost;
}

if (!isset($_SESSION['driver_ativo']) || !in_array($_SESSION['driver_ativo'], ['mysql', 'pgsql'], true)) {
    $_SESSION['driver_ativo'] = 'mysql';
}

$driverAtual = $_SESSION['driver_ativo'];

// ============================================================================
// CONTROLADOR DA APLICAÇÃO (EXERCÍCIOS 01 A 10)
// ============================================================================
$mensagem = null;
$tipoMensagem = 'info';
$resultadoBusca = null;
$buscaRealizada = false;
$livros = [];
$erroConexao = null;
$esquemaValido = false;

try {
    $pdo = Database::conectar($driverAtual);
    $repo = new LivroRepository($pdo);
    $esquemaValido = $repo->validarEsquema();

    if (!$esquemaValido) {
        $arquivoSql = $driverAtual === 'mysql' ? 'schema_mysql.sql' : 'schema_pgsql.sql';
        $erroConexao = "Conectado ao {$driverAtual}, mas a tabela 'livros' não existe. Execute o arquivo {$arquivoSql} primeiro.";
    } else {
        // Ação: Cadastrar livro (Exercício 07)
        $acaoPost = filter_input(INPUT_POST, 'acao', FILTER_SANITIZE_SPECIAL_CHARS);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $acaoPost === 'cadastrar') {
            $titulo = trim((string) filter_input(INPUT_POST, 'titulo'));
            $autor  = trim((string) filter_input(INPUT_POST, 'autor'));
            $ano    = (int) filter_input(INPUT_POST, 'ano_publicacao', FILTER_VALIDATE_INT);

            if ($titulo !== '' && $autor !== '' && $ano > 0) {
                $novoId = $repo->cadastrar(new Livro(null, $titulo, $autor, $ano));
                $mensagem = "Livro cadastrado com sucesso no {$driverAtual}! ID gerado: #{$novoId}.";
                $tipoMensagem = 'sucesso';
            } else {
                $mensagem = 'Preencha todos os campos corretamente para cadastrar.';
                $tipoMensagem = 'aviso';
            }
        }

        // Ação: Buscar por ID (Exercícios 06 e 08)
        $buscarIdGet = filter_input(INPUT_GET, 'buscar_id', FILTER_VALIDATE_INT);
        if ($buscarIdGet !== null && $buscarIdGet !== false) {
            $buscaRealizada = true;
            $resultadoBusca = $repo->buscarPorId($buscarIdGet);
        }

        // Listagem ordenada (Exercício 05)
        $livros = $repo->listarOrdenadosPorTitulo();
    }
} catch (Throwable $e) {
    $erroConexao = "Erro de conexão ({$driverAtual}): " . $e->getMessage();
}

// Exercício 09: Comparar a mesma consulta nos dois SGBDs
$comparativo = [];
foreach (['mysql', 'pgsql'] as $drv) {
    try {
        $pdoComp = Database::conectar($drv);
        $repoComp = new LivroRepository($pdoComp);
        if ($repoComp->validarEsquema()) {
            $comparativo[$drv] = [
                'status' => 'ok',
                'dados'  => $repoComp->listarOrdenadosPorTitulo(),
            ];
        } else {
            $comparativo[$drv] = [
                'status' => 'erro',
                'msg'    => "Tabela 'livros' não encontrada. Rode schema_{$drv}.sql.",
            ];
        }
    } catch (Throwable $e) {
        $comparativo[$drv] = [
            'status' => 'erro',
            'msg'    => $e->getMessage(),
        ];
    }
}

$driversDisponiveis = PDO::getAvailableDrivers();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prática PDO & Repository — MySQL + PostgreSQL</title>
    <style>
        :root {
            --bg: #f4f6f9;
            --card: #ffffff;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e2e8f0;
            --ok-bg: #dcfce7;
            --ok-text: #166534;
            --warn-bg: #fef9c3;
            --warn-text: #854d0e;
            --err-bg: #fee2e2;
            --err-text: #991b1b;
        }
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 24px;
            line-height: 1.5;
        }
        .container { max-width: 1050px; margin: 0 auto; }
        header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
            background: var(--card);
            padding: 18px 22px;
            border-radius: 10px;
            border: 1px solid var(--border);
        }
        h1 { margin: 0; font-size: 1.4rem; }
        h2 { margin-top: 0; font-size: 1.15rem; color: var(--primary-dark); }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            background: #e0e7ff;
            color: #3730a3;
        }
        .badge.ok { background: var(--ok-bg); color: var(--ok-text); }
        .badge.err { background: var(--err-bg); color: var(--err-text); }
        .driver-form {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .driver-form label { font-weight: 600; font-size: 0.9rem; }
        .driver-form select {
            padding: 8px 12px;
            border-radius: 6px;
            border: 2px solid var(--primary);
            font-weight: 600;
            background: #eff6ff;
            color: var(--primary-dark);
            cursor: pointer;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            margin-bottom: 20px;
        }
        .alerta {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alerta.sucesso { background: var(--ok-bg); color: var(--ok-text); border: 1px solid #86efac; }
        .alerta.aviso { background: var(--warn-bg); color: var(--warn-text); border: 1px solid #fde047; }
        .alerta.erro { background: var(--err-bg); color: var(--err-text); border: 1px solid #fca5a5; }
        label.campo { display: block; font-size: 0.9rem; font-weight: 600; margin-bottom: 4px; }
        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        button {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: var(--primary-dark); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td {
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            font-size: 0.92rem;
        }
        th { background: #f8fafc; font-weight: 600; color: var(--muted); }
        .drivers-list { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .readme-box {
            background: #f8fafc;
            border-left: 4px solid var(--primary);
            padding: 14px 18px;
            border-radius: 0 8px 8px 0;
        }
    </style>
</head>
<body>
<div class="container">

    <header>
        <div>
            <h1>Biblioteca — Prática PDO &amp; Repository</h1>
            <small style="color: var(--muted);">
                SGBD Ativo: <strong><?= strtoupper(htmlspecialchars($driverAtual)) ?></strong>
            </small>
        </div>

        <form method="POST" action="" class="driver-form">
            <label for="selecionar_driver">Banco Ativo:</label>
            <select name="selecionar_driver" id="selecionar_driver" onchange="this.form.submit()">
                <option value="mysql" <?= $driverAtual === 'mysql' ? 'selected' : '' ?>>MySQL (Padrão)</option>
                <option value="pgsql" <?= $driverAtual === 'pgsql' ? 'selected' : '' ?>>PostgreSQL</option>
            </select>
            <noscript><button type="submit">Trocar</button></noscript>
        </form>
    </header>

    <?php if ($mensagem !== null): ?>
        <div class="alerta <?= htmlspecialchars($tipoMensagem) ?>">
            <?= htmlspecialchars($mensagem) ?>
        </div>
    <?php endif; ?>

    <?php if ($erroConexao !== null): ?>
        <div class="alerta erro">
            <strong>Atenção:</strong> <?= htmlspecialchars($erroConexao) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>01 &amp; 02. Ambiente PHP, Drivers PDO e Validação de Esquema</h2>
        <p>
            <strong>Versão do PHP:</strong> <?= htmlspecialchars(PHP_VERSION) ?> |
            <strong>Esquema (<?= strtoupper(htmlspecialchars($driverAtual)) ?>):</strong>
            <?php if ($esquemaValido): ?>
                <span class="badge ok">Tabela 'livros' validada</span>
            <?php else: ?>
                <span class="badge err">Pendente / Erro de conexão</span>
            <?php endif; ?>
        </p>
        <div>
            <strong>Drivers PDO instalados:</strong>
            <div class="drivers-list">
                <?php foreach ($driversDisponiveis as $drv): ?>
                    <span class="badge <?= in_array($drv, ['mysql', 'pgsql'], true) ? 'ok' : '' ?>">
                        <?= htmlspecialchars($drv) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="grid">
        <div class="card" style="margin-bottom: 0;">
            <h2>07. Cadastrar Livro (Parâmetros Nomeados)</h2>
            <form method="POST" action="">
                <input type="hidden" name="acao" value="cadastrar">

                <label class="campo" for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" placeholder="Ex: Clean Code" required>

                <label class="campo" for="autor">Autor</label>
                <input type="text" id="autor" name="autor" placeholder="Ex: Robert C. Martin" required>

                <label class="campo" for="ano_publicacao">Ano de Publicação</label>
                <input type="number" id="ano_publicacao" name="ano_publicacao" min="1000" max="2100" placeholder="Ex: 2008" required>

                <button type="submit">Salvar no <?= strtoupper(htmlspecialchars($driverAtual)) ?></button>
            </form>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h2>06 &amp; 08. Buscar por ID (Sem Erro Fatal)</h2>
            <form method="GET" action="">
                <label class="campo" for="buscar_id">ID do Livro</label>
                <input type="number" id="buscar_id" name="buscar_id" min="1" placeholder="Digite um ID (ex: 1 ou 999)" required>
                <button type="submit">Buscar por ID</button>
            </form>

            <?php if ($buscaRealizada): ?>
                <div style="margin-top: 16px;">
                    <?php if ($resultadoBusca !== null): ?>
                        <div class="alerta sucesso" style="margin-bottom: 0;">
                            <strong>Livro encontrado (#<?= (int) $resultadoBusca['id'] ?>):</strong><br>
                            <?= htmlspecialchars($resultadoBusca['titulo']) ?> —
                            <em><?= htmlspecialchars($resultadoBusca['autor']) ?></em>
                            (<?= (int) $resultadoBusca['ano_publicacao'] ?>)
                        </div>
                    <?php else: ?>
                        <div class="alerta aviso" style="margin-bottom: 0;">
                            <strong>Aviso (Ex. 08):</strong> Nenhum livro encontrado com o ID informado. Nenhuma exceção fatal foi disparada.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h2>05. Livros Cadastrados no <?= strtoupper(htmlspecialchars($driverAtual)) ?> (Ordenados por Título)</h2>
        <?php if (empty($livros)): ?>
            <p style="color: var(--muted);">Nenhum livro encontrado ou aguardando execução do script SQL.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título (A-Z)</th>
                        <th>Autor</th>
                        <th>Ano</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livros as $l): ?>
                        <tr>
                            <td>#<?= (int) $l['id'] ?></td>
                            <td><strong><?= htmlspecialchars($l['titulo']) ?></strong></td>
                            <td><?= htmlspecialchars($l['autor']) ?></td>
                            <td><?= (int) $l['ano_publicacao'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>09. Comparar a Mesma Consulta nos Dois SGBDs (MySQL vs PostgreSQL)</h2>
        <p style="color: var(--muted); font-size: 0.92rem;">
            Execução simultânea de <code>LivroRepository::listarOrdenadosPorTitulo()</code> nos dois bancos.
        </p>
        <div class="grid" style="margin-bottom: 0;">
            <?php foreach (['mysql' => 'MySQL', 'pgsql' => 'PostgreSQL'] as $chave => $nomeSgbd): ?>
                <div style="border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                    <h3 style="margin-top: 0; font-size: 1rem;"><?= $nomeSgbd ?></h3>
                    <?php if ($comparativo[$chave]['status'] === 'ok'): ?>
                        <span class="badge ok"><?= count($comparativo[$chave]['dados']) ?> registro(s)</span>
                        <ul>
                            <?php foreach ($comparativo[$chave]['dados'] as $item): ?>
                                <li><?= htmlspecialchars($item['titulo']) ?> (<?= (int) $item['ano_publicacao'] ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <span class="badge err">Indisponível</span>
                        <p style="font-size: 0.85rem; color: var(--err-text); margin-bottom: 0;">
                            <?= htmlspecialchars($comparativo[$chave]['msg']) ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h2>10. Explicação para o README.md: Por que PDO e Repository não são um ORM?</h2>
        <div class="readme-box">
            <p><strong>PDO (PHP Data Objects)</strong> é apenas uma camada de abstração de acesso a banco de dados. Ele padroniza a conexão e a execução de instruções SQL entre diferentes SGBDs, mas ainda exige que o desenvolvedor escreva todas as consultas SQL manualmente e receba arrays ou objetos genéricos.</p>
            <p><strong>Repository</strong> é um padrão de arquitetura (Design Pattern) que isola a lógica de persistência das regras de negócio, encapsulando consultas SQL dentro de métodos semânticos (como <code>buscarPorId</code> ou <code>cadastrar</code>).</p>
            <p style="margin-bottom: 0;"><strong>Um ORM (Object-Relational Mapping)</strong>, como Doctrine ou Eloquent, vai muito além: ele mapeia automaticamente tabelas em classes e atributos, gerencia relacionamentos (1:N, N:N), gera consultas SQL dinamicamente sem necessidade de escrevê-las manualmente, controla o ciclo de vida e mudanças de estado dos objetos em memória (<em>Unit of Work</em>) e automatiza migrações de esquema.</p>
        </div>
    </div>

</div>
</body>
</html>
