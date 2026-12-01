const campoCpf = document.getElementById('cpf');

campoCpf.addEventListener('input', function () {
    const digitos = campoCpf.value.replace(/\D/g, '').slice(0, 11);
    let cpfFormatado = digitos;

    if (digitos.length > 9) {
        cpfFormatado = digitos.replace(/^(\d{3})(\d{3})(\d{3})(\d{1,2})$/, '$1.$2.$3-$4');
    } else if (digitos.length > 6) {
        cpfFormatado = digitos.replace(/^(\d{3})(\d{3})(\d{1,3})$/, '$1.$2.$3');
    } else if (digitos.length > 3) {
        cpfFormatado = digitos.replace(/^(\d{3})(\d{1,3})$/, '$1.$2');
    }

    campoCpf.value = cpfFormatado;
});

function mostrarMensagem(texto, aoFechar) {
    const textoEl = document.getElementById('mensagemTexto');
    if (textoEl) textoEl.textContent = texto;
    const modalEl = document.getElementById('mensagemModal');
    const modal = new bootstrap.Modal(modalEl);
    if (aoFechar) {
        modalEl.addEventListener('hidden.bs.modal', function handler() {
            modalEl.removeEventListener('hidden.bs.modal', handler);
            aoFechar();
        });
    }
    modal.show();
}

function mostrarConfirmacaoQR() {
    const modal = new bootstrap.Modal(document.getElementById('confirmQrModal'));
    modal.show();
}

let dadosParaQR = null;
let confirmouQR = false;

const btnConfirmarQR = document.getElementById('btnConfirmarQR');
if (btnConfirmarQR) {
    btnConfirmarQR.addEventListener('click', function () {
        confirmouQR = true;
        const confirmEl = document.getElementById('confirmQrModal');
        const confirmModal = bootstrap.Modal.getInstance(confirmEl);
        if (confirmModal) confirmModal.hide();
        if (dadosParaQR) {
            gerarQRCode(dadosParaQR);
        }
    });
}

const confirmQrModalEl = document.getElementById('confirmQrModal');
if (confirmQrModalEl) {
    confirmQrModalEl.addEventListener('hidden.bs.modal', function () {
        if (!confirmouQR) {
            document.getElementById('send-form').innerText = 'Enviar Formulário';
            dadosParaQR = null;
        }
        confirmouQR = false;
    });
}

function gerarQRCode(dados) {
    const { nome, cpfFormatado, endereco, matricula, curso, estabelecimento } = dados;
    const qrData = `${nome};${cpfFormatado};${endereco};${matricula};${curso};${estabelecimento}`;
    document.getElementById('send-form').innerText = 'Gerando...';

    QRCode.toDataURL(qrData, { width: 300, errorCorrectionLevel: 'H' }, function (err, url) {
        if (err) {
            mostrarMensagem('Erro ao gerar QR Code');
            document.getElementById('send-form').innerText = 'Enviar Formulário';
            return;
        }

        const qrImg = document.getElementById('qr-img');
        qrImg.src = url;

        const qrModal = new bootstrap.Modal(document.getElementById('qrModal'));
        qrModal.show();
    });
}

document.getElementById('send-form').addEventListener('click', function (e) {
    e.preventDefault();

    const nome = document.getElementById('nome').value.trim();
    const cpf = campoCpf.value.replace(/\D/g, '');
    const endereco = document.getElementById('endereco').value.trim();
    const matricula = document.getElementById('matricula').value.trim();
    const curso = document.getElementById('curso').value.trim();
    const estabelecimento = document.getElementById('estabelecimento').value.trim();

    if (!nome || !cpf || !endereco || !matricula || !curso || !estabelecimento) {
        mostrarMensagem('Todos os campos são obrigatórios!');
        return;
    }

    if (cpf.length !== 11) {
        mostrarMensagem('Informe um CPF com 11 números.', function () {
            campoCpf.focus();
        });
        return;
    }

    fetch('api/salvar_dados.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome, cpf, endereco, matricula, curso, estabelecimento })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const cpfFormatado = campoCpf.value;
            dadosParaQR = { nome, cpfFormatado, endereco, matricula, curso, estabelecimento };
            confirmouQR = false;
            mostrarConfirmacaoQR();
        } else {
            mostrarMensagem(data.message);
            document.getElementById('send-form').innerText = 'Enviar Formulário';
        }
    })
    .catch(err => {
        mostrarMensagem('Erro ao enviar dados: ' + err.message);
        document.getElementById('send-form').innerText = 'Enviar Formulário';
    });
});