<?php
// Controle de autenticação e autorização.
session_start();

// Verifica se existe um usuário autenticado.
if (empty($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

// Identifica o perfil do usuário.
$tipoUsuario = strtolower(
    trim((string) ($_SESSION['tipoUsuario'] ?? ''))
);

// Impede que usuários RH acessem o Livro de Ocorrências.
if ($tipoUsuario === 'rh') {
    header('Location: portal_acessos/cadastro_rh.php');
    exit;
}

// Mantém o acesso dos usuários atuais.
$usuarioLogado = $_SESSION['usuario'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Livro de Ocorrências</title>

  <!-- Ícones -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer"/>

  <!-- CSS EMBUTIDO -->
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

    :root {
        --primary-color: #0a3d62;
        --secondary-color: #ffffff;
        --accent-color: #00a8ff;
        --text-color: #333333;
        --border-color: #cccccc;
        --shadow-color-light: rgba(0, 0, 0, 0.1);
        --shadow-color-medium: rgba(0, 0, 0, 0.2);
        --success-color: #2ecc71;
        --error-color: #e74c3c;
        --gradient-start: #FFDA79;
        --gradient-end: #2C3E50;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'Roboto', sans-serif;
        background: url('background.svg') no-repeat center center fixed;
        background-size: cover;
        background-blend-mode: lighten;
        color: #eee;
        padding: 24px 20px 40px;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        min-height: 100vh;
        overflow-x: hidden;
    }

    .logbook-container {
        background-color: rgba(255, 255, 255, 0.97);
        color: var(--text-color);
        padding: 28px 42px 32px;
        border-radius: 12px;
        box-shadow: 0 10px 30px var(--shadow-color-medium);
        width: 100%;
        max-width: 920px;
        transform: translateY(30px);
        animation: fadeInSlideUp 0.8s 0.2s ease-out forwards;
        opacity: 0;
    }

    @keyframes fadeInSlideUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    h1 {
        color: var(--primary-color);
        text-align: center;
        margin-bottom: 24px;
        font-weight: 700;
        font-size: 1.8rem;
        border-bottom: 3px solid var(--accent-color);
        padding-bottom: 15px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    h1 .fa-clipboard-list {
        margin-right: 15px;
        font-size: 1.8rem;
        color: var(--primary-color);
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 18px 20px;
        margin-bottom: 22px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    label {
        font-weight: 700;
        margin-bottom: 8px;
        color: var(--primary-color);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    input[type="text"],
    input[type="date"],
    input[type="time"],
    textarea,
    select {
        width: 100%;
        padding: 14px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 1rem;
        background-color: #fdfdfd;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) inset;
    }

    input:focus,
    textarea:focus,
    select:focus {
        outline: none;
        border-color: var(--accent-color);
        background-color: #fff;
        box-shadow: 0 0 0 4px rgba(0, 168, 255, 0.25);
    }

    input.input-error,
    textarea.input-error,
    select.input-error {
        border-color: var(--error-color) !important;
        box-shadow: 0 0 0 4px rgba(231, 76, 60, 0.25) !important;
    }

    textarea {
        resize: vertical;
        min-height: 105px;
    }

    .button-container {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 24px;
    }

    button {
        background-color: var(--primary-color);
        color: var(--secondary-color);
        border: none;
        padding: 14px 22px;
        border-radius: 8px;
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    button:hover {
        background-color: var(--accent-color);
        color: var(--primary-color);
        transform: translateY(-4px) scale(1.03);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.25);
    }

    #feedbackArea {
        margin-top: 25px;
        padding: 18px;
        border-radius: 8px;
        text-align: center;
        font-weight: bold;
        font-size: 1.05rem;
        display: none;
        opacity: 0;
        transition: opacity 0.5s ease, transform 0.4s ease;
        transform: translateY(10px);
    }

    #feedbackArea.success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
        box-shadow: 0 3px 8px rgba(21, 87, 36, 0.15);
    }

    #feedbackArea.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        box-shadow: 0 3px 8px rgba(114, 28, 36, 0.15);
    }

    #downloadLink {
        display: none;
    }

    label.required::after {
        content: " *";
        color: var(--error-color);
    }

    .header-logo-title {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 25px;
    }

    .header-logo {
      height: 60px;
      max-width: 180px;
      margin-bottom: 10px;
    }

    .secondary-btn {
      display: inline-block;
      background-color: var(--accent-color);
      color: var(--primary-color);
      border: none;
      padding: 14px 22px;
      border-radius: 8px;
      font-size: 0.95rem;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-left: 0;
      text-decoration: none;
      transition: background 0.2s, color 0.2s, transform 0.2s;
    }

    .secondary-btn:hover {
      background-color: var(--primary-color);
      color: var(--secondary-color);
      transform: translateY(-4px) scale(1.03);
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.25);
    }
    @media (max-width: 650px) {
      body { padding: 0; }
      .logbook-container { padding: 22px 16px; border-radius: 0; }
      .button-container > * { width: 100%; text-align: center; }
    }

    .top-buttons{display:flex;flex-direction:row;flex-wrap:nowrap;justify-content:flex-end;align-items:center;gap:6px;width:100%;margin:0 0 18px}
    .top-buttons button,.top-buttons .secondary-btn{width:auto!important;padding:11px 12px;font-size:.68rem;letter-spacing:0;white-space:nowrap;margin:0}
    .button-container > * { width: 100%; text-align: center; }
  
  </style>
</head>

<body>
    <div class="logbook-container">
        <div class="header-logo-title">
            <img src="logo.svg" alt="Logo" class="header-logo" />
            <h1>
                <i class="fa-solid fa-clipboard-list"></i>
                Livro de Ocorrências
            </h1>
        </div>

        <form id="logbookForm">

            <div class="button-container top-buttons">

                <button type="submit">
                    Salvar Ocorrência
                </button>

                <a href="listar_ocorrencias.php" class="secondary-btn">
                    Ver Ocorrências
                </a>

                <a href="controle_acesso.php" class="secondary-btn">
                    Controle de Acesso
                </a>

                <?php if (
                    $tipoUsuario === 'admin' ||
                    strtolower((string) $usuarioLogado) === 'portaria'
                ): ?>
                    <a
                        href="portal_acessos/painel_portaria.php"
                        class="secondary-btn"
                    >
                        Painel da Portaria
                    </a>
                <?php endif; ?>

                <!-- Cadastro RH: somente administradores -->
                <?php if (strtolower((string) $tipoUsuario) === 'admin'): ?>
                    <a
                        href="portal_acessos/cadastro_rh.php"
                        class="secondary-btn"
                    >
                        Cadastro RH
                    </a>
                    <a
                        href="portal_acessos/auditoria_portal.php"
                        class="secondary-btn"
                    >
                        Auditoria
                    </a>
                <?php endif; ?>

            </div>
        
      <div class="form-grid">
        <div class="form-group" style="display:none;">
          <label for="occurrenceDate" class="required">Data:</label>
          <input type="date" id="occurrenceDate" name="occurrenceDate" required readonly>
        </div>
        <div class="form-group" style="display:none;">
          <label for="occurrenceTime" class="required">Hora:</label>
          <input type="time" id="occurrenceTime" name="occurrenceTime" required readonly>
        </div>
        <div class="form-group"><label for="location" class="required">Local/Setor:</label><input type="text" id="location" name="location" required></div>
        <div class="form-group">
          <label for="securityOfficer" class="required">Usuário:</label>
          <input type="text" id="securityOfficer" name="securityOfficer" value="<?php echo htmlspecialchars($usuarioLogado); ?>" readonly>
        </div>
        <div class="form-group full-width"><label for="description" class="required">Descrição da Ocorrência:</label><textarea id="description" name="description" required></textarea></div>
        <div class="form-group"><label for="involvedPeople">Pessoas Envolvidas:</label><input type="text" id="involvedPeople" name="involvedPeople"></div>
        <div class="form-group"><label for="involvedVehicles">Veículos Envolvidos:</label><input type="text" id="involvedVehicles" name="involvedVehicles"></div>
        <div class="form-group full-width"><label for="actionsTaken">Providências Tomadas:</label><textarea id="actionsTaken" name="actionsTaken"></textarea></div>
        <div class="form-group"><label for="status">Status:</label><select id="status" name="status"><option value="Registrado">Registrado</option><option value="Em Andamento">Em Andamento</option><option value="Resolvido">Resolvido</option><option value="Encaminhado">Encaminhado</option></select></div>
        <div class="form-group"><label for="operationalLeadNotified">Líder Operacional Notificado:</label><input type="text" id="operationalLeadNotified" name="operationalLeadNotified"></div>
      </div>
    </form>
    <div id="feedbackArea"></div>
    <a id="downloadLink"></a>
  </div>

  <!-- JS EMBUTIDO -->
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.getElementById('logbookForm');
      const feedbackArea = document.getElementById('feedbackArea');
      const downloadLink = document.getElementById('downloadLink');
      let feedbackTimeout;

      form.addEventListener('submit', (event) => {
        event.preventDefault();

        // Preenche data e hora automaticamente
        const now = new Date();
        const dateStr = now.toLocaleDateString('en-CA'); // yyyy-mm-dd, no fuso local
        const timeStr = now.toTimeString().slice(0,5); // hh:mm

        document.getElementById('occurrenceDate').value = dateStr;
        document.getElementById('occurrenceTime').value = timeStr;

        const formData = new FormData(form);
        const occurrence = {};
        formData.forEach((value, key) => { occurrence[key] = value.trim(); });

        let isValid = true;
        const requiredFields = ['occurrenceDate', 'occurrenceTime', 'location', 'securityOfficer', 'description'];
        form.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

        requiredFields.forEach(fieldId => {
          const inputElement = document.getElementById(fieldId);
          if (inputElement && !occurrence[fieldId]) {
            isValid = false;
            inputElement.classList.add('input-error');
          }
        });

        hideFeedback();
        if (!isValid) {
          showFeedback('Por favor, preencha todos os campos obrigatórios (*).', 'error');
          const firstError = form.querySelector('.input-error');
          if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstError.focus();
          }
          return;
        }

        // Envia para o backend via AJAX
        fetch('salvar_ocorrencia.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(occurrence)
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            showFeedback('Ocorrência registrada com sucesso!', 'success');
            form.reset();
            form.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
          } else {
            showFeedback('Erro ao salvar ocorrência: ' + (data.error || ''), 'error');
          }
        })
        .catch(() => {
          showFeedback('Erro ao salvar ocorrência.', 'error');
        });
      });

      function showFeedback(message, type) {
        clearTimeout(feedbackTimeout);
        feedbackArea.textContent = message;
        feedbackArea.className = '';
        feedbackArea.classList.add(type);
        void feedbackArea.offsetWidth;
        feedbackArea.style.display = 'block';
        requestAnimationFrame(() => {
          feedbackArea.style.opacity = '1';
          feedbackArea.style.transform = 'translateY(0)';
        });
        feedbackTimeout = setTimeout(hideFeedback, 6000);
      }

      function hideFeedback() {
        clearTimeout(feedbackTimeout);
        feedbackArea.style.opacity = '0';
        feedbackArea.style.transform = 'translateY(10px)';
        feedbackArea.addEventListener('transitionend', function handler() {
          if (feedbackArea.style.opacity === '0') {
            feedbackArea.style.display = 'none';
            feedbackArea.className = '';
          }
          feedbackArea.removeEventListener('transitionend', handler);
        });
      }

      form.querySelectorAll('input, textarea, select').forEach(element => {
        element.addEventListener('input', () => {
          if (element.classList.contains('input-error')) {
            element.classList.remove('input-error');
          }
        });
      });
    });
  </script>
</body>
</html>
