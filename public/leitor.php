<?php
session_start();
require_once __DIR__ . '/../config/conexao.php';
if (!isset($_SESSION['usuario_id'])) { header('Location: /login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Leitor de QR Code</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com" /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@100;300;400;500;700;900&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="/css/login.css" />
</head>
<body class="pagina-dashboard">
<nav class="navbar navbar-expand-lg navbar-eap"><div class="container d-flex justify-content-between align-items-center">
<a class="navbar-brand m-0" href="/index.php"><img src="/images/EAPLOGO.png" alt="Logo EAP"></a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse flex-grow-0" id="navbarNav"><ul class="navbar-nav ms-auto">
<li class="nav-item"><a class="nav-link" href="/index.php">Dashboard</a></li>
<li class="nav-item"><a class="nav-link" href="/gerador_qrcode.php">Cadastro</a></li>
<li class="nav-item"><a class="nav-link" href="/alunos.php">Alunos</a></li>
<li class="nav-item"><a class="nav-link active" href="/leitor.php">Leitor QR Code</a></li>
<li class="nav-item"><a class="nav-link" href="/logout.php">Logout</a></li>
</ul></div></div></nav>
<div class="container py-4"><div class="form-container text-center">
<h3 class="mb-1">Leitor de QR Code</h3>
<p class="text-white-50 mb-4">Aponte a câmera para o QR Code.</p>
<div class="scanner-container"><video id="video" autoplay playsinline></video><canvas id="canvas"></canvas><div class="scan-frame"></div></div>
<div class="alert mt-3 mb-0" id="output" style="display: none;"></div>
<p class="text-white-50 mt-3 mb-0 small">A presença é registrada automaticamente ao ler o QR Code.</p>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr/dist/jsQR.js"></script>
<script>
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const canvasContext = canvas.getContext('2d');
const output = document.getElementById('output');
let requisicaoPresencaEmAndamento = false;
let ultimoQrCodeLido = null;
let framesSemQrCode = 0;
const framesParaLiberarQrCode = 10;
navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then((stream) => {
  video.srcObject = stream; video.setAttribute('playsinline', true); video.play(); requestAnimationFrame(tick);
}).catch(err => { showError(`Erro ao acessar a câmera: ${err.message}`); });
function showMessage(message, isSuccess = false) {
  output.style.display = 'block'; output.textContent = message;
  output.classList.remove('alert-danger','alert-info'); output.classList.add(isSuccess ? 'alert-info' : 'alert-danger');
  setTimeout(() => { output.style.display = 'none'; }, 5000);
}
function showError(m){ showMessage(m,false); }
function showSuccess(m){ showMessage(m,true); }
function tick() {
  if (video.readyState === video.HAVE_ENOUGH_DATA) {
    canvas.width = video.videoWidth; canvas.height = video.videoHeight;
    canvasContext.drawImage(video, 0, 0, canvas.width, canvas.height);
    const imageData = canvasContext.getImageData(0, 0, canvas.width, canvas.height);
    const code = jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'attemptBoth' });
    if (code) {
      framesSemQrCode = 0;
      if (!requisicaoPresencaEmAndamento && code.data !== ultimoQrCodeLido) {
        requisicaoPresencaEmAndamento = true; ultimoQrCodeLido = code.data;
        fetch('api/salvar_presencas.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ qrCodeData: code.data }) })
        .then(response => response.json().then(data => ({ response, data })))
        .then(({ response, data }) => {
          if (data.success) { showSuccess(`${data.message} Retire o QR Code e aproxime o próximo aluno.`); }
          else { showError(data.message || `Falha ao registrar presença (HTTP ${response.status}).`); }
          requisicaoPresencaEmAndamento = false;
        })
        .catch(() => { showError('Não foi possível comunicar com o servidor para registrar a presença.'); ultimoQrCodeLido = null; requisicaoPresencaEmAndamento = false; });
      }
    } else if (!requisicaoPresencaEmAndamento && ultimoQrCodeLido !== null) {
      framesSemQrCode++; if (framesSemQrCode >= framesParaLiberarQrCode) { ultimoQrCodeLido = null; framesSemQrCode = 0; }
    }
  }
  requestAnimationFrame(tick);
}
</script>
</body>
</html>