// Máscara do CPF enquanto digita
const campoCpf = document.getElementById('cpf');
if (campoCpf) {
    campoCpf.addEventListener('input', function () {
        let v = this.value.replace(/\D/g, '').slice(0, 11);
        if (v.length > 9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
        else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
        else if (v.length > 3) v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
        this.value = v;
    });
}

// Limpa o CPF antes de enviar, envia só números
const formLogin = document.getElementById('formLogin');
if (formLogin) {
    formLogin.addEventListener('submit', function () {
        if (campoCpf) campoCpf.value = campoCpf.value.replace(/\D/g, '');
    });
}

// Mostrar / ocultar senha
const campoSenha = document.getElementById('senha');
const botaoToggleSenha = document.getElementById('toggleSenha');
if (campoSenha && botaoToggleSenha) {
    botaoToggleSenha.addEventListener('click', function () {
        const exibirSenha = campoSenha.type === 'password';
        campoSenha.type = exibirSenha ? 'text' : 'password';
        botaoToggleSenha.setAttribute('aria-pressed', String(exibirSenha));
        botaoToggleSenha.setAttribute('aria-label', exibirSenha ? 'Ocultar senha' : 'Exibir senha');
        botaoToggleSenha.innerHTML = exibirSenha
            ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>'
            : '<i class="bi bi-eye" aria-hidden="true"></i>';
    });
}

// Mostra o modal de erro se o PHP marcou que tem erro
const errorModalEl = document.getElementById('errorModal');
if (errorModalEl && errorModalEl.dataset.show === '1') {
    const errorModal = new bootstrap.Modal(errorModalEl);
    errorModal.show();
}
