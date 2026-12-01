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

// EXCLUIR ALUNO - apaga presenças primeiro, depois o aluno
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_aluno'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM presencas WHERE aluno_id = ?");
        $stmt->execute([$id]);
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
    }
    header('Location: /alunos.php?termo=' . urlencode($termo));
    exit;
}

$alunos = buscarAlunos($conn, $termo);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<title>Lista de Alunos</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com" /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="/css/alunos.css" />
    <link rel="stylesheet" href="/css/responsive.css" />
<style>
/* APENAS RESPONSIVO - não muda lógica, estilo, nem layout. Só posição/tamanho */
html, body { overflow-x: hidden; }
.form-container { max-width: 100%; }
.table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.table { min-width: 620px; }
.table th, .table td { white-space: nowrap; vertical-align: middle; }
td .d-flex { gap: 4px; }
td .d-flex .btn { white-space: nowrap; flex-shrink: 0; }
.badge-curso { white-space: normal; word-break: break-word; display: inline-block; max-width: 220px; }
/* MODAL */
.modal-dialog { max-width: calc(100% - 1rem); margin: 0.5rem auto; }
.modal-content { width: 100%; max-height: 92vh; display: flex; flex-direction: column; overflow: hidden; }
.modal-header { flex-shrink: 0; }
.modal-body { overflow-y: auto; -webkit-overflow-scrolling: touch; max-height: 70vh; }
.modal-footer { flex-shrink: 0; flex-wrap: wrap; }
#qrAlunoImg { max-width: 100%; height: auto; max-height: 45vh; object-fit: contain; }
#qrAlunoNome, #qrAlunoMatricula, #qrAlunoCurso, #excluirNome { word-break: break-word; overflow-wrap: anywhere; }
/* CELULAR 320-430 */
@media (max-width: 430px) {
  .container.py-4 { padding-left: 8px; padding-right: 8px; }
  .form-container { padding-left: 10px; padding-right: 10px; }
  .table { min-width: 560px; font-size: 0.88rem; }
  td .d-flex { flex-direction: column; min-width: 110px; }
  td .d-flex .btn { width: 100%; font-size: 0.82rem; padding: 5px 6px; }
  .btn-ver-qr { font-size: 0.82rem; padding: 5px 6px; }
  .badge-curso { max-width: 140px; font-size: 0.78rem; }
  .navbar-brand img { max-height: 38px; width: auto; }
  .modal-dialog { max-width: calc(100% - 1rem); }
  .modal-body { max-height: 65vh; padding: 14px 12px; }
  .modal-header, .modal-footer { padding: 10px 12px; }
  .modal-footer { flex-direction: column; }
  .modal-footer .btn { width: 100%; }
  #qrAlunoImg { max-height: 38vh; }
}
@media (max-width: 360px) {
  .container.py-4 { padding-left: 6px; padding-right: 6px; }
  .table { min-width: 520px; font-size: 0.84rem; }
  .form-control { font-size: 0.90rem; }
}
@media (max-width: 320px) {
  .table { min-width: 500px; font-size: 0.80rem; }
  td .d-flex .btn, .btn-ver-qr { font-size: 0.78rem; padding: 4px 5px; }
}
/* TABLET 431-768 */
@media (min-width: 431px) and (max-width: 768px) {
  .container.py-4 { max-width: 720px; }
  .table { min-width: 640px; font-size: 0.92rem; }
  td .d-flex { flex-direction: column; min-width: 120px; }
  td .d-flex .btn { width: 100%; }
  .modal-dialog { max-width: 500px; }
}
/* TABLET GRANDE 769-1024 */
@media (min-width: 769px) and (max-width: 1024px) {
  .container.py-4 { max-width: 960px; }
  .table { min-width: 680px; font-size: 0.95rem; }
  td .d-flex { flex-direction: row; min-width: 190px; }
  .modal-dialog { max-width: 520px; }
}
/* NOTEBOOK 1025-1440 */
@media (min-width: 1025px) and (max-width: 1440px) {
  .container.py-4 { max-width: 1140px; }
  .table { min-width: 0; width: 100%; }
  td .d-flex { flex-direction: row; }
  .modal-dialog { max-width: 500px; }
}
/* PC 1441-1920 */
@media (min-width: 1441px) and (max-width: 1920px) {
  .container.py-4 { max-width: 1280px; }
  .table { min-width: 0; width: 100%; }
  .modal-dialog { max-width: 500px; }
}
/* TV 1921-2560 */
@media (min-width: 1921px) and (max-width: 2560px) {
  .container.py-4 { max-width: 1500px; }
  .table { font-size: 1.05rem; }
  .modal-dialog { max-width: 560px; }
}
/* TV 4K 2561+ */
@media (min-width: 2561px) {
  .container.py-4 { max-width: 1700px; }
  .table { font-size: 1.15rem; }
  .modal-dialog { max-width: 640px; }
}
</style>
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
<td><button type="button" class="btn btn-primary btn-sm btn-ver-qr" data-nome="<?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?>" data-cpf="<?= htmlspecialchars($row['cpf'], ENT_QUOTES, 'UTF-8') ?>" data-endereco="<?= htmlspecialchars($row['endereco'], ENT_QUOTES, 'UTF-8') ?>" data-matricula="<?= htmlspecialchars($row['matricula'], ENT_QUOTES, 'UTF-8') ?>" data-curso="<?= htmlspecialchars($row['curso'], ENT_QUOTES, 'UTF-8') ?>" data-estabelecimento="<?= htmlspecialchars($row['estabelecimento'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-qr-code"></i> QRcode</button></td>
<td><div class="d-flex gap-1 flex-wrap"><button type="button" class="btn btn-primary btn-sm btn-editar-nome-curso" data-id="<?= $row['id'] ?>" data-nome="<?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?>" data-curso="<?= htmlspecialchars($row['curso'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-pencil"></i> Editar</button><button type="button" class="btn btn-danger btn-sm btn-excluir-aluno" data-id="<?= $row['id'] ?>" data-nome="<?= htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-trash"></i> Excluir</button></div></td>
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
<div class="modal-header"><h5 class="modal-title">Editar</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
<div class="modal fade" id="excluirAlunoModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title">Excluir Aluno</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<form method="POST">
<div class="modal-body text-center">
<input type="hidden" name="id" id="excluirId">
<input type="hidden" name="excluir_aluno" value="1">
<p class="mb-1">Tem certeza que deseja excluir?</p>
<p class="fw-bold mb-0" id="excluirNome"></p>
<p class="text-white-50 small mb-0">Essa ação não pode ser desfeita. As presenças desse aluno também serão apagadas.</p>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-danger">Excluir</button></div>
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

const excluirModal = new bootstrap.Modal(document.getElementById('excluirAlunoModal'));
document.querySelectorAll('.btn-excluir-aluno').forEach(function(btn){
  btn.addEventListener('click', function(){
    document.getElementById('excluirId').value = this.dataset.id || '';
    document.getElementById('excluirNome').textContent = this.dataset.nome || '';
    excluirModal.show();
  });
});
</script>
</body>
</html>