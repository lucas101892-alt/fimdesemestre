<?php
header('Content-Type: application/json; charset=utf-8');
__DIR__ . '/config/db.php';

$u      = (int)($_GET['current_user_id'] ?? $_POST['current_user_id'] ?? 0);
$action = $_GET['action'] ?? '';

if ($u <= 0) {
    echo json_encode(['error' => 'Usuário inválido']);
    exit;
}

switch ($action) {
    // ---------------------------------------------------------------------
    // LISTAR MENSAGENS ENTRE USUÁRIO ATUAL ($u) E CONTATO ($c)
    // ---------------------------------------------------------------------
    case 'list':
        $c = (int)($_GET['contact_id'] ?? 0);
        if ($c <= 0) {
            echo json_encode(['error' => 'Contato inválido']);
            exit;
        }

        $sql = "
            SELECT
                id,
                remetente_id,
                destinatario_id,
                conteudo,
                DATE_FORMAT(data_envio, '%d/%m %H:%i') AS data_envio,
                data_edicao IS NOT NULL AS editada
            FROM mensagem
            WHERE excluida = 0
            AND (
                    (remetente_id = :u AND destinatario_id = :c)
                OR (remetente_id = :c AND destinatario_id = :u)
            )
            ORDER BY data_envio ASC
        ";

        $s = $pdo->prepare($sql);
        $s->execute([':u' => $u, ':c' => $c]);
        echo json_encode($s->fetchAll());
        break;

    // ---------------------------------------------------------------------
    // ENVIAR MENSAGEM
    // ---------------------------------------------------------------------
    case 'send':
        $d   = (int)($_POST['destinatario_id'] ?? 0);
        $msg = trim($_POST['conteudo'] ?? '');

        if ($d <= 0 || $msg === '') {
            echo json_encode(['error' => 'Dados inválidos']);
            exit;
        }

        $sql = "
            INSERT INTO mensagem (remetente_id, destinatario_id, conteudo)
            VALUES (:u, :d, :m)
        ";
        $s = $pdo->prepare($sql);
        $s->execute([
            ':u' => $u,
            ':d' => $d,
            ':m' => $msg,
        ]);

        echo json_encode(['ok' => 1]);
        break;

    // ---------------------------------------------------------------------
    // MARCAR QUE O USUÁRIO ATUAL ESTÁ DIGITANDO PARA O CONTATO
    // ---------------------------------------------------------------------
    case 'typing':
        $c = (int)($_POST['contact_id'] ?? 0);
        if ($c <= 0) {
            echo json_encode(['error' => 'Contato inválido']);
            exit;
        }

        $sql = "
            INSERT INTO digitando (usuario_id, contato_id, ultima_atividade)
            VALUES (:u, :c, NOW())
            ON DUPLICATE KEY UPDATE ultima_atividade = NOW()
        ";
        $s = $pdo->prepare($sql);
        $s->execute([':u' => $u, ':c' => $c]);

        echo json_encode(['ok' => 1]);
        break;

    // ---------------------------------------------------------------------
    // VER SE O CONTATO ESTÁ DIGITANDO PARA O USUÁRIO ATUAL
    // ---------------------------------------------------------------------
    case 'typing_status':
        $c = (int)($_GET['contact_id'] ?? 0);
        if ($c <= 0) {
            echo json_encode(['error' => 'Contato inválido']);
            exit;
        }

        // limpa registros muito antigos (1 minuto) – opcional
        $pdo->exec("
            DELETE FROM digitando
            WHERE ultima_atividade < (NOW() - INTERVAL 1 MINUTE)
        ");

        $sql = "
            SELECT 1
            FROM digitando
            WHERE usuario_id = :c
            AND contato_id = :u
            AND ultima_atividade >= (NOW() - INTERVAL 3 SECOND)
        ";
        $s = $pdo->prepare($sql);
        $s->execute([':u' => $u, ':c' => $c]);
        $typing = $s->fetchColumn() ? 1 : 0;

        echo json_encode(['typing' => $typing]);
        break;

    // ---------------------------------------------------------------------
    // AÇÃO INVÁLIDA
    // ---------------------------------------------------------------------
    default:
        echo json_encode(['error' => 'Ação inválida']);
        break;
}
