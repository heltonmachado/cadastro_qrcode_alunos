<?php
session_start();
require_once __DIR__ . '/../config/conexao.php';
if (!isset($_SESSION['usuario_id'])) { header('Location: /login.php'); exit; }
try { $conn = getConnection(); } catch (Throwable $e) { die('Não foi possível conectar ao banco de dados.'); }

function buscarAlunos($conn, $termo) {
    $termoLimpo = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $termo);
    $termoLike = "%" . $termoLimpo . "%";
    $sql = "SELECT u.id, u.nome, COALESCE(u.cpf,'') AS cpf, COALESCE(u.matricula,'') AS matricula, COALESCE(u.endereco,'') AS endereco, COALESCE(NULLIF(TRIM(u.curso),''),'Curso não informado') AS curso, COALESCE(u.estabelecimento,'') AS estabelecimento, COUNT(CASE WHEN p.presente=1 THEN p.id END) AS frequencia FROM usuarios u LEFT JOIN presencas p ON p.aluno_id=u.id AND p.data <= CURDATE() WHERE (u.nome LIKE ? ESCAPE '!' OR u.curso LIKE ? ESCAPE '!') GROUP BY u.id, u.nome, u.cpf, u.matricula, u.endereco, u.curso, u.estabelecimento ORDER BY u.nome ASC";
    $stmt = $conn->prepare($sql); $stmt->execute([$termoLike, $termoLike]); return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$termo = mb_substr(trim($_GET['termo'] ?? ''), 0, 100);

// EDITAR NOME / CURSO - só atualiza esses 2 campos, resto não mexe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_nome_curso'])) {
    $id = (int)($_POST['id'] ?? 0);
    $novoNome = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
    $novoCurso = mb_substr(trim($_POST['curso'] ?? ''), 0, 100);
    if ($id > 0 && $novoNome !== '' && $novoCurso !== '') {
        $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, curso = ? WHERE id = ?");
        $stmt->execute([$novoNome, $novoCurso, $id]);
    }
    header('Location: /alunos.php?termo=' . urlencode($termo));
    exit;
}

$alunos = buscarAlunos($conn, $termo);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Lista de Alunos</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com" /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="/css/alunos.css" />
    <link rel="stylesheet" href="/css/responsive.css" />
</head>
<body class="pagina-dashboard">
<nav class="navbar navbar-expand-lg navbar-eap"><div class="container d-flex justify-content-between align-items-center">
<a class="navbar-brand m-0" href="/index.php"><img src="/images/EAPLOGO.png" alt="Logo EAP"></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse flex-grow-0" id="navbarNav"><ul class="navbar-nav ms-auto">
<li class="nav-item"><a class="nav-link" href="/index.php">Dashboard</a></li>
<li class="nav-item"><a class="nav-link" href="/gerador_qrcode.php">Cadastro</a></li>
<li class="nav-item"><a class="nav-link active" href="/alunos.php">Alunos</a></li>
<li class="nav-item"><a class="nav-link" href="/leitor.php">Leitor QR Code</a></li>
<li class="nav-item"><a class="nav-link" href="/logout.php">Logout</a></li>
</ul></div></div></nav>
<div class="container py-4"><div class="form-container">
<h3 class="text-center mb-1">Alunos</h3>
<p class="text-center text-white-50 mb-4"><?= count($alunos) ?> aluno(s) encontrado(s)</p>
<form method="GET" class="mb-4"><div class="row g-2 justify-content-center">
<div class="col-12 col-md-8"><input type="text" class="form-control" name="termo" value="<?= htmlspecialchars($termo, ENT_QUOTES, 'UTF-8') ?>" placeholder="Digite o nome ou curso" /></div>
<div class="col-12 col-md-3"><button type="submit" class="btn btn-primary w-100">Buscar</button></div>
</div></form>
<?php if (count($alunos) > 0): ?>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Nome</th><th>Curso</th><th>Frequência</th><th>QR Code</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($alunos as $row): ?>
<tr>
<td><?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?></td>
<td><span class="badge-curso"><?= htmlspecialchars($row['curso'], ENT_QUOTES, 'UTF-8') ?></span></td>
<td><?= htmlspecialchars((string)$row['frequencia'], ENT_QUOTES, 'UTF-8') ?> Presenças</td>
<td><button type="button" class="btn btn-primary btn-sm btn-ver-qr" data-nome="<?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?>" data-cpf="<?= htmlspecialchars($row['cpf'], ENT_QUOTES, 'UTF-8') ?>" data-endereco="<?= htmlspecialchars($row['endereco'], ENT_QUOTES, 'UTF-8') ?>" data-matricula="<?= htmlspecialchars($row['matricula'], ENT_QUOTES, 'UTF-8') ?>" data-curso="<?= htmlspecialchars($row['curso'], ENT_QUOTES, 'UTF-8') ?>" data-estabelecimento="<?= htmlspecialchars($row['estabelecimento'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-qr-code"></i> Ver QR Code</button></td>
<td><button type="button" class="btn btn-primary btn-sm btn-editar-nome-curso" data-id="<?= $row['id'] ?>" data-nome="<?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?>" data-curso="<?= htmlspecialchars($row['curso'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-pencil"></i> Editar Nome / Curso</button></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p class="text-center text-white-50 mb-0">Nenhum aluno encontrado.</p><?php endif; ?>
</div></div>
<div class="modal fade" id="qrAlunoModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">QR Code do Aluno</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body text-center"><img id="qrAlunoImg" src="" class="img-fluid" /><p id="qrAlunoNome" class="mt-3 mb-0 fw-bold"></p><p id="qrAlunoMatricula" class="mb-0 text-white-50"></p><p id="qrAlunoCurso" class="mb-0 text-white-50"></p><a id="qrAlunoDownload" class="btn btn-primary mt-3" download="qrcode-aluno.png">Baixar QR Code</a></div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button></div>
</div></div></div>
<div class="modal fade" id="editarNomeCursoModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">Editar Nome / Curso</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<form method="POST">
<div class="modal-body">
<input type="hidden" name="id" id="editId">
<input type="hidden" name="editar_nome_curso" value="1">
<div class="mb-3"><label class="form-label">Nome</label><input type="text" class="form-control" name="nome" id="editNome" required></div>
<div class="mb-3"><label class="form-label">Curso</label><input type="text" class="form-control" name="curso" id="editCurso" required></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button><button type="submit" class="btn btn-primary">Salvar</button></div>
</form>
</div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<script>
const qrModal = new bootstrap.Modal(document.getElementById('qrAlunoModal'));
const qrImg = document.getElementById('qrAlunoImg');
const qrNome = document.getElementById('qrAlunoNome');
const qrMatricula = document.getElementById('qrAlunoMatricula');
const qrCurso = document.getElementById('qrAlunoCurso');
const qrDownload = document.getElementById('qrAlunoDownload');
document.querySelectorAll('.btn-ver-qr').forEach(function(btn){
  btn.addEventListener('click', function(){
    const nome = (this.dataset.nome || '').trim();
    const cpf = (this.dataset.cpf || '').trim();
    const endereco = (this.dataset.endereco || '').trim();
    const matricula = (this.dataset.matricula || '').trim();
    const curso = (this.dataset.curso || '').trim();
    const estabelecimento = (this.dataset.estabelecimento || '').trim();

    // CORRIGIDO: mesmo formato que o Gerador usa e que a API espera
    // nome;cpf;endereco;matricula;curso;estabelecimento
    // API lê: [1]=cpf e [3]=matricula
    const qrTexto = [nome, cpf, endereco, matricula, curso, estabelecimento].join(';');

    qrNome.textContent = nome;
    qrMatricula.textContent = matricula ? 'Matrícula: ' + matricula : '';
    qrCurso.textContent = curso;
    qrDownload.setAttribute('download','qrcode-' + (matricula || nome || 'aluno') + '.png');
    QRCode.toDataURL(qrTexto, { width: 260, margin: 1 }, function(err, url){ if(err) return; qrImg.src = url; qrDownload.href = url; qrModal.show(); });
  });
});

const editModal = new bootstrap.Modal(document.getElementById('editarNomeCursoModal'));
document.querySelectorAll('.btn-editar-nome-curso').forEach(function(btn){
  btn.addEventListener('click', function(){
    document.getElementById('editId').value = this.dataset.id || '';
    document.getElementById('editNome').value = this.dataset.nome || '';
    document.getElementById('editCurso').value = this.dataset.curso || '';
    editModal.show();
  });
});
</script>
</body>
</html>