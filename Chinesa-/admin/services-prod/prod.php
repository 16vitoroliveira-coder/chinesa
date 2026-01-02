<?php

function yarkandev_qrcode($valor, $nome, $id, $comissao = null, $afiliado_id = null)
{
    global $mysqli;

    $consulta_bullspay = "SELECT ativo FROM bullspay WHERE id = 1";
    $resultado_bullspay = $mysqli->query($consulta_bullspay);
    $bullspay_ativo = 0;

    if ($resultado_bullspay && $resultado_bullspay->num_rows > 0) {
        $bullspay_coluna = $resultado_bullspay->fetch_assoc();
        $bullspay_ativo = isset($bullspay_coluna['ativo']) ? (int)$bullspay_coluna['ativo'] : 0;
    }

    if ($bullspay_ativo == 1) {
        return criarQrCodeBullsPay($valor, $nome, $id, $comissao, $afiliado_id);
    }
    
    return [
        'error' => true,
        'message' => 'Gateway BullsPay não está ativo'
    ];
}

function criarQrCodeBullsPay($valor, $nome, $id, $comissao = null, $afiliado_id = null)
{
    global $data_bullspay, $url_base, $mysqli;

    $debug_info = [
        'timestamp' => date('Y-m-d H:i:s'),
        'step' => 'inicio',
        'parametros' => [
            'valor' => $valor,
            'nome' => $nome,
            'id' => $id,
            'comissao' => $comissao,
            'afiliado_id' => $afiliado_id
        ]
    ];

    // Verificar variáveis globais
    $debug_info['globals'] = [
        'data_bullspay_exists' => isset($data_bullspay),
        'url_base_exists' => isset($url_base),
        'mysqli_exists' => isset($mysqli)
    ];

    // Se data_bullspay não existe, carregar do banco
    if (!isset($data_bullspay)) {
        $debug_info['step'] = 'carregando_do_banco';
        
        $query = "SELECT * FROM bullspay WHERE id = 1";
        $result = $mysqli->query($query);
        
        if (!$result || $result->num_rows === 0) {
            $debug_info['error'] = 'Tabela bullspay não encontrada ou sem registros';
            die(json_encode($debug_info, JSON_PRETTY_PRINT));
        }
        
        $data_bullspay = $result->fetch_assoc();
        $debug_info['data_bullspay_loaded'] = true;
    }

    $debug_info['data_bullspay'] = $data_bullspay;

    // Verificar credenciais
    if (empty($data_bullspay['client_id']) || empty($data_bullspay['client_secret'])) {
        $debug_info['error'] = 'Credenciais não configuradas';
        die(json_encode($debug_info, JSON_PRETTY_PRINT));
    }

    $debug_info['step'] = 'preparando_requisicao';

    // Preparar dados da requisição
    $url = rtrim($data_bullspay['url'], '/') . '/api/transactions/create';
    $external_id = 'BULLS' . rand(11111, 99999) . '-' . date('YmdHis');

    $arrayemail = [
        "asd4_yasmin@gmail.com", "asd4_6549498@gmail.com", "asd43_5874@gmail.com",
        "asd14_652549498@gmail.com", "asf5_654489498@gmail.com", "asd4_659749498@gmail.com",
        "asd458_78@bol.com", "ab11_2589@gmail.com"
    ];
    $email = $arrayemail[array_rand($arrayemail)];

    $arrayphones = [
        "27999999999", "21987654321", "11988776655", "85966554433", 
        "47987456123", "62955443322", "51987123456", "31988665544"
    ];
    $phone = $arrayphones[array_rand($arrayphones)];

    $valor_centavos = (int)($valor * 100);

    $payload = [
        "amount" => $valor_centavos,
        "buyer_infos" => [
            "buyer_name" => !empty($nome) ? $nome : 'Cliente',
            "buyer_email" => $email,
            "buyer_document" => cpfRandom(0),
            "buyer_phone" => $phone
        ],
        "external_id" => $external_id,
        "payment_method" => "pix"
    ];

    $debug_info['requisicao'] = [
        'url' => $url,
        'external_id' => $external_id,
        'email' => $email,
        'phone' => $phone,
        'valor_centavos' => $valor_centavos,
        'payload' => $payload
    ];

    $debug_info['step'] = 'enviando_curl';

    $payloadJson = json_encode($payload);

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $payloadJson,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-Public-Key: ' . $data_bullspay['client_id'],
            'X-Private-Key: ' . $data_bullspay['client_secret'],
            'Content-Type: application/json'
        ],
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    
    if (curl_errno($curl)) {
        $error = curl_error($curl);
        curl_close($curl);
        $debug_info['curl_error'] = $error;
        die(json_encode($debug_info, JSON_PRETTY_PRINT));
    }
    curl_close($curl);

    $dados = json_decode($response, true);
    
    $debug_info['resposta_api'] = [
        'http_code' => $httpCode,
        'response_raw' => $response,
        'response_decoded' => $dados
    ];

    $debug_info['step'] = 'processando_resposta';

    // Verificar estrutura da resposta
    if (isset($dados['success']) && $dados['success'] === true && isset($dados['data']['payment_data']['id'])) {
        $debug_info['step'] = 'resposta_valida';
        
        $transaction_id = $dados['data']['payment_data']['id'];
        $qr_code_text = $dados['data']['pix_data']['qrcode'];
        
        // Verificar se função generateQRCode_pix existe
        if (!function_exists('generateQRCode_pix')) {
            $debug_info['error'] = 'Função generateQRCode_pix não existe';
            die(json_encode($debug_info, JSON_PRETTY_PRINT));
        }
        
        $qr_code_base64 = generateQRCode_pix($qr_code_text);
        $status = 'processamento';

        $insert = [
            'transacao_id' => $transaction_id,
            'usuario' => $id,
            'valor' => $valor,
            'tipo' => 'deposito',
            'data_hora' => date('Y-m-d H:i:s'),
            'qrcode' => $qr_code_base64,
            'status' => $status,
            'external_id' => $external_id,
            'code' => $qr_code_text,
            'comissao' => $comissao,
            'afiliado_id' => $afiliado_id
        ];

        $debug_info['dados_para_inserir'] = $insert;

        // Verificar se função insert_payment existe
        if (!function_exists('insert_payment')) {
            $debug_info['error'] = 'Função insert_payment não existe';
            die(json_encode($debug_info, JSON_PRETTY_PRINT));
        }

        $insert_paymentBD = insert_payment($insert);
        
        $debug_info['insert_result'] = $insert_paymentBD;
        
        if ($insert_paymentBD == 1) {
            $debug_info['step'] = 'sucesso';
            $debug_info['final_result'] = [
                'transaction_id' => $transaction_id,
                'external_id' => $external_id,
                'qrcode' => $qr_code_base64,
                'amount' => $valor,
                'status' => $status,
                'code' => $qr_code_text
            ];
        } else {
            $debug_info['error'] = 'Falha ao inserir transação no banco';
        }
    } else {
        $debug_info['error'] = 'Resposta da API inválida';
        $debug_info['estrutura_esperada'] = "dados['data']['payment_data']['id']";
    }

    die(json_encode($debug_info, JSON_PRETTY_PRINT));
}

// Função auxiliar para debug
function cpfRandom($mascara = "1")
{
    $n1 = rand(0, 9);
    $n2 = rand(0, 9);
    $n3 = rand(0, 9);
    $n4 = rand(0, 9);
    $n5 = rand(0, 9);
    $n6 = rand(0, 9);
    $n7 = rand(0, 9);
    $n8 = rand(0, 9);
    $n9 = rand(0, 9);
    $d1 = $n9 * 2 + $n8 * 3 + $n7 * 4 + $n6 * 5 + $n5 * 6 + $n4 * 7 + $n3 * 8 + $n2 * 9 + $n1 * 10;
    $d1 = 11 - (($d1) % 11);
    if ($d1 >= 10) {
        $d1 = 0;
    }
    $d2 = $d1 * 2 + $n9 * 3 + $n8 * 4 + $n7 * 5 + $n6 * 6 + $n5 * 7 + $n4 * 8 + $n3 * 9 + $n2 * 10 + $n1 * 11;
    $d2 = 11 - (($d2) % 11);
    if ($d2 >= 10) {
        $d2 = 0;
    }
    $retorno = '';
    if ($mascara == 1) {
        $retorno = '' . $n1 . $n2 . $n3 . "." . $n4 . $n5 . $n6 . "." . $n7 . $n8 . $n9 . "-" . $d1 . $d2;
    } else {
        $retorno = '' . $n1 . $n2 . $n3 . $n4 . $n5 . $n6 . $n7 . $n8 . $n9 . $d1 . $d2;
    }
    return $retorno;
}

?>