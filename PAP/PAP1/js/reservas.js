document.addEventListener('DOMContentLoaded', function () {
    const dataInput = document.getElementById('data');
    const horaSelect = document.getElementById('hora');
    const formMessage = document.getElementById('form-message');

    // Define hoje como a data mínima
    const today = new Date().toISOString().split('T')[0];
    dataInput.setAttribute('min', today);

    function validarData() {
        const selectedDate = new Date(dataInput.value);
        if (!dataInput.value) {
            limparMensagem();
            limparHoras();
            return;
        }

        const day = selectedDate.getDay();

        if (day !== 0 && day !== 6) {
            mostrarMensagem("Só são permitidas reservas ao fim de semana (Sábados e Domingos).", true);
            dataInput.value = '';
            limparHoras();
            return false;
        } else {
            limparMensagem();
            atualizarHoras(day);
            return true;
        }
    }

    function mostrarMensagem(msg, erro = false) {
        formMessage.style.display = 'block';
        formMessage.textContent = msg;
        formMessage.style.color = erro ? 'red' : 'green';
    }

    function limparMensagem() {
        formMessage.style.display = 'none';
        formMessage.textContent = '';
    }

    function limparHoras() {
        horaSelect.innerHTML = '<option value="">Escolha a hora*</option>';
    }

    dataInput.addEventListener('input', validarData);
    dataInput.addEventListener('change', validarData);
    dataInput.addEventListener('blur', validarData);

    function atualizarHoras(day) {
        limparHoras();
        const horas = [];

        if (day === 6) {
            horas.push(...gerarHoras('19:30', '23:30', 30));
        } else if (day === 0) {
            horas.push(...gerarHoras('12:00', '16:30', 30));
        }

        for (const hora of horas) {
            const option = document.createElement('option');
            option.value = hora;
            option.textContent = hora;
            horaSelect.appendChild(option);
        }
    }

    function gerarHoras(inicio, fim, intervaloMinutos) {
        const [hInicio, mInicio] = inicio.split(':').map(Number);
        const [hFim, mFim] = fim.split(':').map(Number);
        const horas = [];

        let atual = new Date();
        atual.setHours(hInicio, mInicio, 0, 0);

        const fimDate = new Date();
        fimDate.setHours(hFim, mFim, 0, 0);

        while (atual <= fimDate) {
            const h = atual.getHours().toString().padStart(2, '0');
            const m = atual.getMinutes().toString().padStart(2, '0');
            horas.push(`${h}:${m}`);
            atual.setMinutes(atual.getMinutes() + intervaloMinutos);
        }

        return horas;
    }
});