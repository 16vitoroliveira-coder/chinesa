<?php
session_start();
include_once('../admin/services/database.php');
include_once('../admin/services/funcao.php');
include_once('../admin/services/crud.php');
global $mysqli;

// Receber dados da solicitação POST JSON
$data = json_decode(file_get_contents("php://input"), true);

// Log do payload recebido
error_log('[BULLSPAY WEBHOOK] Payload recebido: ' . json_encode($data));

// Verificar se o JSON foi decodificado com sucesso
if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
    error_log('[BULLSPAY WEBHOOK] Erro ao decodificar JSON');
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON format']);
    exit;
}

// Para teste via Postman, aceitar formato direto também
if (!isset($data['event_type']) && isset($data['unic_id'])) {
    $data = [
        'event_type' => 'transaction',
        'data' => $data
    ];
}

// Verificar estrutura da BullsPay
if (!isset($data['event_type']) || !isset($data['data'])) {
    error_log('[BULLSPAY WEBHOOK] Estrutura inválida - event_type ou data ausente');
    http_response_code(400);
    echo json_encode(['error' => 'Missing event_type or data in payload']);
    exit;
}

$idTransaction = PHP_SEGURO($data['data']['unic_id']);
$statusTransaction = PHP_SEGURO($data['data']['status']);

error_log("[BULLSPAY WEBHOOK] Processando - ID: $idTransaction, Status: $statusTransaction");

#====================================================================#

function busca_valor_ipn_bullspay($transacao_id){
    global $mysqli;
    
    error_log("[BULLSPAY WEBHOOK] Buscando dados da transação: $transacao_id");
    
    // Buscar dados da transação
    $qry = "SELECT usuario, valor, comissao, afiliado_id, status FROM transacoes WHERE transacao_id=?";
    $stmt = $mysqli->prepare($qry);
    
    if (!$stmt) {
        error_log("[BULLSPAY WEBHOOK] Erro ao preparar query: " . $mysqli->error);
        return false;
    }
    
    $stmt->bind_param("s", $transacao_id);
    $stmt->execute();
    $stmt->bind_result($usuario, $valor, $comissao, $afiliado_id, $status_atual);
    $resultado = $stmt->fetch();
    $stmt->close();
    
    if (!$resultado) {
        error_log("[BULLSPAY WEBHOOK] Transação não encontrada: $transacao_id");
        return false;
    }
    
    error_log("[BULLSPAY WEBHOOK] Dados: Usuario=$usuario, Valor=$valor, Status=$status_atual, Comissão=$comissao, Afiliado=$afiliado_id");
    
    // Buscar usuário
    $retornaUSER = get_user_by_id_bullspay($usuario);
    
    if (!$retornaUSER) {
        error_log("[BULLSPAY WEBHOOK] Usuário não encontrado: $usuario");
        return false;
    }
    
    // Aplicar bônus (se função existir)
    $resultado_bonus = ['sucesso' => false, 'valor_bonus' => 0, 'porcentagem' => 0, 'mensagem' => 'Função não disponível'];
    if (function_exists('aplicar_bonus_primeiro_deposito')) {
        $resultado_bonus = aplicar_bonus_primeiro_deposito($usuario, $valor);
    }
    
    // Usar cupom (se função existir)
    if (function_exists('usar_cupom')) {
        usar_cupom($usuario, $valor);
    }
    
    // Atualizar saldo do usuário
    if (function_exists('enviarSaldo')) {
        $retorno_saldo = enviarSaldo($retornaUSER['mobile'], $valor);
        error_log("[BULLSPAY WEBHOOK] enviarSaldo executado: " . ($retorno_saldo ? 'Sucesso' : 'Falha'));
    } else {
        // Fallback: atualizar saldo diretamente
        $qry_saldo = "UPDATE usuarios SET saldo = saldo + ? WHERE id = ?";
        $stmt_saldo = $mysqli->prepare($qry_saldo);
        if ($stmt_saldo) {
            $stmt_saldo->bind_param("di", $valor, $usuario);
            $retorno_saldo = $stmt_saldo->execute();
            $stmt_saldo->close();
            error_log("[BULLSPAY WEBHOOK] Saldo atualizado diretamente: +R$ $valor");
        } else {
            $retorno_saldo = false;
        }
    }
    
    // Processar comissão do afiliado
    if (!empty($afiliado_id) && !empty($comissao) && $comissao > 0) {
        $resultado_comissao = processar_comissao_afiliado_bullspay($afiliado_id, $comissao, $transacao_id);
        error_log("[BULLSPAY WEBHOOK] Comissão processada: " . ($resultado_comissao ? 'Sucesso' : 'Falha'));
    }
    
    return [
        'mobile' => $retornaUSER['mobile'],
        'valor' => $valor,
        'saldo' => $retorno_saldo,
        'comissao_processada' => !empty($comissao) ? $comissao : 0,
        'afiliado_id' => $afiliado_id,
        'bonus_aplicado' => $resultado_bonus['sucesso'],
        'valor_bonus' => $resultado_bonus['sucesso'] ? $resultado_bonus['valor_bonus'] : 0,
        'porcentagem_bonus' => $resultado_bonus['sucesso'] ? $resultado_bonus['porcentagem'] : 0,
        'mensagem_bonus' => $resultado_bonus['mensagem']
    ];
}

function processar_comissao_afiliado_bullspay($afiliado_id, $comissao, $transacao_id) {
    global $mysqli;
    
    try {
        $qry_afiliado = "SELECT id, mobile, saldo FROM usuarios WHERE id = ?";
        $stmt_afiliado = $mysqli->prepare($qry_afiliado);
        
        if (!$stmt_afiliado) {
            error_log("[BULLSPAY WEBHOOK] Erro ao preparar query do afiliado");
            return false;
        }
        
        $stmt_afiliado->bind_param("i", $afiliado_id);
        $stmt_afiliado->execute();
        $stmt_afiliado->bind_result($id_afiliado, $mobile_afiliado, $saldo_atual);
        $afiliado_existe = $stmt_afiliado->fetch();
        $stmt_afiliado->close();
        
        if (!$afiliado_existe) {
            error_log("[BULLSPAY WEBHOOK] Afiliado ID $afiliado_id não encontrado");
            return false;
        }
        
        $novo_saldo = $saldo_atual + $comissao;
        $sql_update = "UPDATE usuarios SET saldo = ? WHERE id = ?";
        $stmt_update = $mysqli->prepare($sql_update);
        
        if (!$stmt_update) {
            return false;
        }
        
        $stmt_update->bind_param("di", $novo_saldo, $afiliado_id);
        
        if ($stmt_update->execute()) {
            error_log("[BULLSPAY WEBHOOK] Comissão R$ $comissao adicionada ao afiliado $afiliado_id");
            $stmt_update->close();
            return true;
        } else {
            $stmt_update->close();
            return false;
        }
        
    } catch (Exception $e) {
        error_log("[BULLSPAY WEBHOOK] Erro ao processar comissão: " . $e->getMessage());
        return false;
    }
}

function get_user_by_id_bullspay($user_id) {
    global $mysqli;
    
    $qry = "SELECT mobile FROM usuarios WHERE id=?";
    $stmt = $mysqli->prepare($qry);
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($mobile);
    $resultado = $stmt->fetch();
    $stmt->close();
    
    return $resultado ? ['mobile' => $mobile] : false;
}

function att_paymentpix_bullspay($transacao_id){
    global $mysqli;
    
    error_log("[BULLSPAY WEBHOOK] Atualizando status para 'pago': $transacao_id");
    
    // Primeiro processar o pagamento
    $dadosTransacao = busca_valor_ipn_bullspay($transacao_id);
    
    if (!$dadosTransacao) {
        error_log("[BULLSPAY WEBHOOK] Falha ao processar dados da transação");
        return false;
    }
    
    // Depois atualizar o status para 'pago'
    $sql = $mysqli->prepare("UPDATE transacoes SET status='pago' WHERE transacao_id=?");
    
    if (!$sql) {
        error_log("[BULLSPAY WEBHOOK] Erro ao preparar update do status: " . $mysqli->error);
        return false;
    }
    
    $sql->bind_param("s", $transacao_id);
    if ($sql->execute()) {
        $affected = $sql->affected_rows;
        error_log("[BULLSPAY WEBHOOK] Status atualizado para 'pago'. Linhas afetadas: $affected");
        $sql->close();
        
        if ($affected > 0) {
            return $dadosTransacao;
        } else {
            error_log("[BULLSPAY WEBHOOK] Nenhuma linha afetada - transação pode não existir");
            return false;
        }
    }
    
    error_log("[BULLSPAY WEBHOOK] Falha ao atualizar status: " . $sql->error);
    $sql->close();
    return false;
}

#====================================================================#

// Verificar se a transação existe
$check_query = "SELECT id, usuario, valor, status FROM transacoes WHERE transacao_id = ?";
$check_stmt = $mysqli->prepare($check_query);
$check_stmt->bind_param("s", $idTransaction);
$check_stmt->execute();
$check_stmt->bind_result($check_id, $check_usuario, $check_valor, $check_status);
$transacao_existe = $check_stmt->fetch();
$check_stmt->close();

if (!$transacao_existe) {
    error_log("[BULLSPAY WEBHOOK] Transação $idTransaction não encontrada");
    http_response_code(404);
    echo json_encode(['error' => 'Transaction not found', 'transaction_id' => $idTransaction]);
    exit;
}

error_log("[BULLSPAY WEBHOOK] Transação encontrada - Status atual: $check_status");

// Processar baseado no status
switch ($statusTransaction) {
    case 'paid':
        error_log("[BULLSPAY WEBHOOK] Processando pagamento confirmado: $idTransaction");
        
        if ($check_status === 'pago') {
            error_log("[BULLSPAY WEBHOOK] Transação já processada");
            http_response_code(200);
            echo json_encode([
                'message' => 'Transaction already processed',
                'transaction_id' => $idTransaction,
                'current_status' => $check_status
            ]);
            exit;
        }
        
        $dadosTransacao = att_paymentpix_bullspay($idTransaction);
        
        if ($dadosTransacao) {
            $mobile = $dadosTransacao['mobile'];
            $valor = $dadosTransacao['valor'];
            $comissao_processada = $dadosTransacao['comissao_processada'];
            
            error_log("[BULLSPAY WEBHOOK] Pagamento processado com sucesso - Usuário: $mobile, Valor: R$ $valor");
            
            http_response_code(200);
            echo json_encode([
                'success' => 'Transaction processed successfully',
                'transaction_id' => $idTransaction,
                'amount' => $valor,
                'mobile' => $mobile,
                'commission_processed' => $comissao_processada,
                'status_updated' => 'pago'
            ]);
        } else {
            error_log("[BULLSPAY WEBHOOK] Falha ao processar pagamento: $idTransaction");
            http_response_code(500);
            echo json_encode([
                'error' => 'Failed to process payment',
                'transaction_id' => $idTransaction
            ]);
        }
        break;
        
    case 'failed':
    case 'refunded':
    case 'chargeback':
        error_log("[BULLSPAY WEBHOOK] Processando falha/estorno: $idTransaction");
        
        $sql = $mysqli->prepare("UPDATE transacoes SET status='expirado' WHERE transacao_id=?");
        if ($sql) {
            $sql->bind_param("s", $idTransaction);
            $resultado = $sql->execute();
            $sql->close();
        }
        
        http_response_code(200);
        echo json_encode([
            'message' => 'Transaction status updated',
            'transaction_id' => $idTransaction,
            'status' => $statusTransaction,
            'updated' => $resultado ?? false
        ]);
        break;
        
    case 'pending':
        error_log("[BULLSPAY WEBHOOK] Transação pendente: $idTransaction");
        http_response_code(200);
        echo json_encode([
            'message' => 'Transaction still pending',
            'transaction_id' => $idTransaction,
            'status' => $statusTransaction
        ]);
        break;
        
    default:
        error_log("[BULLSPAY WEBHOOK] Status não reconhecido: $statusTransaction");
        http_response_code(200);
        echo json_encode([
            'message' => 'Status not handled',
            'transaction_id' => $idTransaction,
            'status' => $statusTransaction
        ]);
        break;
}
?>