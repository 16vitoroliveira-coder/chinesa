<?php
/*
 **   **  _______  ______    ___   *  *______  __    _ 
|  | |  ||   *   ||    * |  |   | | ||   _   ||  |  | |
|  |_|  ||  |_|  ||   | ||  |   |_| ||  |_|  ||   |_| |
|       ||       ||   |_||_ |      _||       ||       |
|_     *||       ||    *_  ||     |_ |       ||  _    |
  |   |  |   *   ||   |  | ||    *  ||   _   || | |   |
  |___|  |__| |__||___|  |_||___| |_||__| |__||_|  |__|
Desenvolvido por: Yarkan M.
Instagram: @yarkandev
Wpp: https://wa.me/+5584999591257
/* Main Settings REST API CHINESA V4 */

// Configurações de Segurança
ini_set("display_errors", 0); // Desabilitar em produção
error_reporting(E_ALL);

// Headers de Segurança
header("Content-Type: application/json; charset=utf-8");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Função para sanitizar entrada
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Função para validar JSON
function validateJsonInput() {
    $raw_input = file_get_contents("php://input");
    
    // Verificar se não está vazio
    if (empty($raw_input)) {
        return [];
    }
    
    // Tentar decodificar como JSON primeiro
    $json_data = json_decode($raw_input, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return sanitizeInput($json_data);
    }
    
    // Se não for JSON válido, tentar parse_str
    parse_str($raw_input, $parsed_data);
    return sanitizeInput($parsed_data);
}

// Processar dados de entrada de forma segura
$data = validateJsonInput();

// Função melhorada para envio de erros
function sendError($code, $message) {
    // Log de erro para auditoria
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $uri = $_SERVER['REQUEST_URI'] ?? 'unknown';
    error_log("[API_ERROR] Code: {$code} | Message: {$message} | IP: {$ip} | URI: {$uri}");
    
    http_response_code($code);
    echo json_encode([
        "error" => $message,
        "timestamp" => date('c')
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Validação de método HTTP
$allowed_methods = ['GET', 'POST', 'OPTIONS'];
$requestMethod = $_SERVER["REQUEST_METHOD"] ?? '';
if (!in_array($requestMethod, $allowed_methods)) {
    sendError(405, "Método HTTP não permitido");
}

// Sanitizar e validar URI
$requestURI = $_SERVER["REQUEST_URI"] ?? '';
$requestURI = filter_var($requestURI, FILTER_SANITIZE_URL);

// Verificação básica contra tentativas maliciosas
$suspicious_patterns = [
    '../', '..\\', '/etc/', '/proc/', 'cmd.exe', 'powershell',
    'union select', 'drop table', 'insert into', 'delete from',
    '<script', 'javascript:', 'eval(', 'base64_decode'
];

foreach ($suspicious_patterns as $pattern) {
    if (stripos($requestURI, $pattern) !== false) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        error_log("[SECURITY_ALERT] Tentativa maliciosa detectada - IP: {$ip} | URI: {$requestURI}");
        sendError(400, "Requisição inválida");
    }
}

// Rate limiting básico por IP
function checkRateLimit() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rate_file = sys_get_temp_dir() . '/api_rate_' . md5($ip);
    $max_requests = 120; // 120 requests por hora
    $time_window = 3600; // 1 hora
    $current_time = time();
    
    if (file_exists($rate_file)) {
        $rate_data = json_decode(file_get_contents($rate_file), true);
        
        if ($rate_data && isset($rate_data['count'], $rate_data['start_time'])) {
            // Reset se passou do tempo
            if ($current_time - $rate_data['start_time'] > $time_window) {
                $rate_data = ['count' => 1, 'start_time' => $current_time];
            } else {
                $rate_data['count']++;
                
                if ($rate_data['count'] > $max_requests) {
                    error_log("[RATE_LIMIT] IP {$ip} excedeu limite de {$max_requests} requests/hora");
                    sendError(429, "Muitas tentativas. Tente novamente mais tarde.");
                }
            }
        } else {
            $rate_data = ['count' => 1, 'start_time' => $current_time];
        }
    } else {
        $rate_data = ['count' => 1, 'start_time' => $current_time];
    }
    
    file_put_contents($rate_file, json_encode($rate_data));
}

// Aplicar rate limiting (descomente para ativar)
// checkRateLimit();

// Tratamento CORS para requisições OPTIONS
if ($requestMethod === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *'); // Ajustar para domínios específicos em produção
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 86400');
    http_response_code(200);
    exit();
}

// Variável de controle de rotas
$rotaEncontrada = false;

// Includes seguros - verificar se arquivos existem
$required_files = [
    "./../../admin/services-prod/prod.php",
    "./../../admin/services/database.php", 
    "./../../admin/services/funcao.php",
    "./../../admin/services/crud.php"
];

foreach ($required_files as $file) {
    if (!file_exists($file)) {
        error_log("[API_ERROR] Arquivo obrigatório não encontrado: {$file}");
        sendError(500, "Erro interno do servidor");
    }
    include_once $file;
}

function rolloverCpa() { }

function getBoxList($mysqli, $token)
{
    // Verificar o token
    $qry = "SELECT * FROM usuarios WHERE token = '$token'";
    $resp = mysqli_query($mysqli, $qry);

    if (mysqli_num_rows($resp) > 0) {
        $user = mysqli_fetch_assoc($resp);
        $convite = $user["invite_code"];

        // Buscar membros que satisfazem o requisito de depósito e apostas
        $qry_deposito = "SELECT us.id, us.invitation_code, (SELECT SUM(bet_money) FROM historico_play WHERE id_user = us.id) AS valor_jogado FROM usuarios us INNER JOIN transacoes ts ON ts.usuario = us.id WHERE us.invitation_code = '{$convite}' AND ts.status = 'pago' AND ts.valor >= (SELECT minDepForCpa FROM afiliados_config) AND (SELECT SUM(bet_money) FROM historico_play WHERE id_user = us.id) >= (SELECT minResgate FROM afiliados_config) GROUP BY us.id, us.invitation_code;";
        $filtrar_depositos = mysqli_query($mysqli, $qry_deposito);

        // Recuperar valores de afiliados_config
        $configAfiliadosQry =
            "SELECT minResgate, minDepForCpa, RevShareLvl1 FROM afiliados_config LIMIT 1";
        $configAfiliadosResp = mysqli_query($mysqli, $configAfiliadosQry);
        $configAfiliados = mysqli_fetch_assoc($configAfiliadosResp);

        $minDepForCpa = intval($configAfiliados["minDepForCpa"]); // Limite de depósito
        $valid_bet_amount = intval($configAfiliados["minResgate"]); // Valor mínimo de apostas válidas

        // Verifica se o tipo de pagamento é 2, para definir o total_mem_count como 0
        $total_mem_count =
            $user["tipo_pagamento"] == 2
                ? 0
                : mysqli_num_rows($filtrar_depositos);

        // Obter o número de pessoas convidadas diretamente da coluna pessoas_convidadas na tabela usuarios
        $invite_count = $user["pessoas_convidadas"];

        // Buscar o valor atual de 'num' na tabela 'bau' para o usuário específico
        $qry = "SELECT num FROM bau WHERE token = '$token'";
        $resp = mysqli_query($mysqli, $qry);
        $row = mysqli_fetch_assoc($resp);
        $nums = $row["num"];

        // Converter a string de números em um array
        $numsArray = !empty($nums) ? explode(",", $nums) : [];

        // Obter os valores dos baús da tabela config
        $config_qry =
            "SELECT niveisbau, qntsbaus, nvlbau, pessoasbau FROM config";
        $config_resp = mysqli_query($mysqli, $config_qry);
        $config = mysqli_fetch_assoc($config_resp);

        // Converter a string de níveis em um array
        $niveis_bau = explode(",", $config["niveisbau"]);
        $quantidade_baus = $config["qntsbaus"];
        $pessoas_bau = $config["pessoasbau"];

        // Calcular a quantidade de baús por nível
        $baus_por_nivel = ceil($quantidade_baus / count($niveis_bau));

        // Criar a lista de baús com valores do banco de dados
        $baus = [];
        for ($i = 1; $i <= $quantidade_baus; $i++) {
            // Determinar o nível do baú com base na posição
            $nivel_index = floor(($i - 1) / $baus_por_nivel);
            $money = isset($niveis_bau[$nivel_index])
                ? (float) $niveis_bau[$nivel_index]
                : (float) end($niveis_bau);

            // Calcular a condição necessária para cada baú
            $condition = $i * $pessoas_bau;
            $is_get = 1;

            if (in_array($condition, $numsArray)) {
                $is_get = 3; // Baú já resgatado
            } elseif ($total_mem_count >= $condition) {
                $is_get = 2; // Baú disponível para resgate
            }

            $baus[] = [
                "mem_count" => $condition,
                "bonus_amount" => $money,
                "sort" => $i,
                "state" => $is_get,
            ];
        }

        return [
            "status" => true,
            "data" => [
                "list" => $baus,
                "total_mem_count" => $total_mem_count,
                "deposit_limit" => $minDepForCpa,
                "valid_bet_amount" => $valid_bet_amount,
                "title" => "Recomende amigos e ganhe bônus",
                "promo_content_json" => [
                    [
                        "title" => "222",
                        "content" => "33333",
                    ],
                ],
                "promo_rule_json" => [
                    [
                        "content" =>
                            "Somente o subordinado recem-registrado,os subordinados atendem aos requisitos de atividade e concluir Configure o metodo de retirada.",
                    ],
                    [
                        "content" =>
                            "Recomende amigos e ganhe bônus。Convidar diferentes números de amigos pode gerar bônus correspondentes. O número máximo de amigos convidados é 50.000. Quanto mais você convidar, maior será uma recompensa.",
                    ],
                    [
                        "content" =>
                            "Esta atividade é um presente extra da plataforma, você pode desfrutar de outras recompensas e comissões de agentes ao mesmo tempo e desfrutar de múltiplas alegrias.",
                    ],
                    [
                        "content" =>
                            "As recompensas incluem coleta manual em IOS, Android, H5 e PC e serão reabastecidas automaticamente durante a transição.",
                    ],
                    [
                        "content" =>
                            "O bónus atribuído neste evento (excluindo o prémio principal) requer 5 apostas válidas antes de poder ser levantado.As apostas estão limitadas a: slot machines (todos os jogos), pesca (todos os jogos) e cartas (todos os jogos).",
                    ],
                    [
                        "content" =>
                            "Esta atividade está limitada às operações normais dos correntistas. É proibido o leasing, a utilização de plug-ins, as apostas com contas diferentes, a escovagem mútua, a exploração de lacunas e outros meios técnicos. Caso contrário, as recompensas serão canceladas ou deduzidas, a conta será congelada ou mesmo colocada na lista negra.",
                    ],
                    [
                        "content" =>
                            "Para evitar diferenças na compreensão do texto, a plataforma reserva-se o direito de interpretação final deste evento.",
                    ],
                ],
                "is_manual" => 1,
                "avail_amount" => 0,
            ],
        ];
    } else {
        return [
            "code" => 0,
            "msg" => "Usuário sem efetuar login",
            "time" => time(),
            "data" => null,
        ];
    }
}

// Função auxiliar para atualizar atividade do usuário
function updateUserActivity($mysqli, $user_id) {
    $user_id = (int)$user_id;
    
    // Verificar se o registro já existe usando prepared statement
    $check_stmt = $mysqli->prepare("SELECT user_id FROM user_activity WHERE user_id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Atualizar o timestamp usando prepared statement
        $update_stmt = $mysqli->prepare("UPDATE user_activity SET last_activity = NOW() WHERE user_id = ?");
        $update_stmt->bind_param("i", $user_id);
        $update_stmt->execute();
    } else {
        // Inserir um novo registro usando prepared statement
        $insert_stmt = $mysqli->prepare("INSERT INTO user_activity (user_id, last_activity) VALUES (?, NOW())");
        $insert_stmt->bind_param("i", $user_id);
        $insert_stmt->execute();
    }
}

// Função auxiliar para gerar ID único seguro
function generateUniqueId() {
    // Gera um ID mais seguro e único usando random_bytes
    return bin2hex(random_bytes(16)) . '_' . time() . '_' . uniqid();
}

/*-----------------------------------------------------------------------------------------------*/

switch ($requestMethod) {
    case "POST":
        /* Rotas POST */
        // Rota De Cadastro
        if ($requestURI === "/api/member/reg") {
            $rotaEncontrada = true;
            
            function filterUrl($url) {
                // Use uma expressão regular para encontrar o parâmetro 'id' na URL
                preg_match("/id=([^&#]*)/", $url, $matches);
        
                // Se o parâmetro 'id' estiver presente, reconstrua a URL
                if (isset($matches[1])) {
                    $id = $matches[1];
                    // Divida a URL na posição do fragmento (hash)
                    $parts = parse_url($url);
                    // Construa a URL base (sem query e fragment)
                    $baseUrl = $parts["scheme"] . "://" . $parts["host"];
                    if (isset($parts["path"])) {
                        $baseUrl .= $parts["path"];
                    }
                    // Reconstrua a URL com o formato desejado
                    return $baseUrl . "?id=" . $id . "#/index";
                }
        
                // Se o parâmetro 'id' não estiver presente, retorne a URL original
                return $url;
            }
            
            function getRealIP() {
                if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
                    return $_SERVER['HTTP_CLIENT_IP'];
                } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                    $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
                    return trim($ips[0]);
                } elseif (!empty($_SERVER['HTTP_X_FORWARDED'])) {
                    return $_SERVER['HTTP_X_FORWARDED'];
                } elseif (!empty($_SERVER['HTTP_X_CLUSTER_CLIENT_IP'])) {
                    return $_SERVER['HTTP_X_CLUSTER_CLIENT_IP'];
                } else {
                    return $_SERVER['REMOTE_ADDR'];
                }
            }
            
            // Validação e sanitização de dados de entrada
            if (!isset($data["password"]) || !isset($data["username"]) || 
                empty(trim($data["password"])) || empty(trim($data["username"]))) {
                $response = [
                    "code" => 0,
                    "msg" => "Dados obrigatórios não fornecidos",
                    "data" => "Username e password são obrigatórios."
                ];
                echo json_encode($response);
                exit();
            }
            
            $jsonDataModificado = $data;
            $password = trim($data["password"]);
            $nome_user = trim($data["username"]);
            $real_name = trim($data["username"]);
            $celular = isset($data["phone"]) ? trim($data["phone"]) : "+555555555";
            $url = $url_base;
            $afiliado = isset($data["link_id"]) ? trim($data["link_id"]) : null;
            $ip_usuario = getRealIP();
        
            // Validações adicionais
            if (strlen($password) < 6) {
                $response = [
                    "code" => 0,
                    "msg" => "Senha muito curta",
                    "data" => "A senha deve ter pelo menos 6 caracteres."
                ];
                echo json_encode($response);
                exit();
            }
        
            if (strlen($nome_user) < 3) {
                $response = [
                    "code" => 0,
                    "msg" => "Username muito curto",
                    "data" => "O username deve ter pelo menos 3 caracteres."
                ];
                echo json_encode($response);
                exit();
            }
        
            // Processar afiliado se fornecido
            if (!empty($afiliado)) {
                // SISTEMA DE PROBABILIDADE DE INDICAÇÃO - VERIFICAR ANTES DE INSERIR
                $queryAfiliado = $mysqli->prepare("SELECT id, invite_code, pessoas_convidadas_real, chanceCpa_individual FROM usuarios WHERE invite_code = ?");
                $queryAfiliado->bind_param("s", $afiliado);
                $queryAfiliado->execute();
                $resultAfiliado = $queryAfiliado->get_result();
                
                if ($resultAfiliado->num_rows > 0) {
                    $afiliadoData = $resultAfiliado->fetch_assoc();
                    $pessoasConvidadas = $afiliadoData['pessoas_convidadas_real'] + 1;
                    
                    // Atualizar pessoas_convidadas_real (sempre aumenta)
                    $sqlUpdateAfiliado = $mysqli->prepare("UPDATE usuarios SET pessoas_convidadas_real = ? WHERE invite_code = ?");
                    $sqlUpdateAfiliado->bind_param("is", $pessoasConvidadas, $afiliado);
                    $sqlUpdateAfiliado->execute();
        
                    // Verificar se o afiliado tem configuração individual
                    $chanceCpa = null;
                    $tipoConfig = "";
                    
                    if (!empty($afiliadoData['chanceCpa_individual'])) {
                        // Usar configuração individual do afiliado
                        $chanceCpa = $afiliadoData['chanceCpa_individual'];
                        $tipoConfig = "Individual";
                    } else {
                        // Usar configuração global
                        $sqlFetchChanceCpa = $mysqli->prepare("SELECT chanceCpa FROM afiliados_config LIMIT 1");
                        $sqlFetchChanceCpa->execute();
                        $result = $sqlFetchChanceCpa->get_result();
                        
                        if ($result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            $chanceCpa = $row['chanceCpa'];
                            $tipoConfig = "Global";
                        } else {
                            $chanceCpa = 1; // Valor padrão
                            $tipoConfig = "Padrão";
                        }
                    }
                    
                    // Log para debug
                    error_log("[PROBABILIDADE_INDICACAO] Afiliado: $afiliado | Convites: $pessoasConvidadas | ChanceCpa: $chanceCpa ($tipoConfig)");
                    
                    // Aplicar a lógica da Probabilidade de Indicação (LÓGICA ORIGINAL)
                    if ($chanceCpa !== null && $chanceCpa > 1) {
                        // Se chanceCpa > 1, anula quando for divisível por chanceCpa
                        if ($pessoasConvidadas % $chanceCpa == 0) {
                            // É divisível = ANULA o afiliado (não credita)
                            $afiliado = null;
                            error_log("[PROBABILIDADE_INDICACAO] Convite $pessoasConvidadas É DIVISÍVEL por $chanceCpa - ANULANDO afiliado (convite #{$pessoasConvidadas})");
                        } else {
                            // NÃO é divisível = CREDITA (mantém afiliado)
                            error_log("[PROBABILIDADE_INDICACAO] Convite $pessoasConvidadas NÃO É DIVISÍVEL por $chanceCpa - CREDITANDO afiliado (convite #{$pessoasConvidadas})");
                        }
                    } else {
                        // chanceCpa = 1 = sempre credita
                        error_log("[PROBABILIDADE_INDICACAO] ChanceCpa = $chanceCpa - SEMPRE CREDITA (convite #{$pessoasConvidadas})");
                    }
                    
                    // Log adicional para mostrar o padrão
                    if ($chanceCpa > 1) {
                        $posicaoNoCiclo = $pessoasConvidadas % $chanceCpa;
                        $proximaAnulacao = $chanceCpa - $posicaoNoCiclo;
                        if ($proximaAnulacao == $chanceCpa) $proximaAnulacao = 0;
                        
                        error_log("[PROBABILIDADE_INDICACAO] Posição no ciclo: $posicaoNoCiclo/$chanceCpa | Próxima anulação em: " . ($proximaAnulacao == 0 ? "AGORA" : "$proximaAnulacao convite(s)"));
                    }
                } else {
                    // Código de afiliado inválido
                    $afiliado = null;
                }
            }
        
            // Verificar se o usuário já existe usando prepared statement
            $query = $mysqli->prepare("SELECT id FROM usuarios WHERE mobile = ?");
            $query->bind_param("s", $nome_user);
            $query->execute();
            $result = $query->get_result();
        
            if ($result->num_rows > 0) {
                // Já tem cadastro
                $response = [
                    "code" => 0,
                    "msg" => "Conta Duplicada",
                    "data" => "Conta já existente, reveja seus dados.",
                ];
                echo json_encode($response);
                exit();
            } else {
                // Criar usuário com base na API
                $code_api = trim((string) $real_name);
        
                $datadia = date("Y-m-d H:i:s");
                $token = hash('sha256', $real_name . random_bytes(16) . $datadia);
                
                // Gerar código de convite com um limite de 7 caracteres
                $afinveted = str_pad(random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT);
                
                // Hash da senha com custo adequado
                $senha = password_hash($password, PASSWORD_DEFAULT, ["cost" => 12]);
        
                $tipo_pagamento = 1; // 1 SOMENTE CPA, 2 SOMENTE REV, 0 CPA+REV
        
                // Inserir usuário usando prepared statement
                $sql1 = $mysqli->prepare(
                    "INSERT INTO usuarios (mobile, celular, password, real_name, spassword, url, token, data_cad, invite_code, invitation_code, tipo_pagamento, ip_cadastro) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $sql1->bind_param(
                    "ssssssssssss",
                    $nome_user,
                    $celular,
                    $senha,
                    $real_name,
                    $senha,
                    $url,
                    $token,
                    $datadia,
                    $afinveted,
                    $afiliado,
                    $tipo_pagamento,
                    $ip_usuario
                );
        
                if ($sql1->execute()) {
                    // Atualizar a contagem de pessoas convidadas do afiliado (apenas se afiliado não foi anulado)
                    if ($afiliado) {
                        $queryAfiliado = $mysqli->prepare("SELECT pessoas_convidadas FROM usuarios WHERE invite_code = ?");
                        $queryAfiliado->bind_param("s", $afiliado);
                        $queryAfiliado->execute();
                        $resultAfiliado = $queryAfiliado->get_result();
                        
                        if ($resultAfiliado->num_rows > 0) {
                            $afiliadoData = $resultAfiliado->fetch_assoc();
                            $pessoasConvidadas = $afiliadoData["pessoas_convidadas"] + 1;
                            $sqlUpdateAfiliado = $mysqli->prepare(
                                "UPDATE usuarios SET pessoas_convidadas = ? WHERE invite_code = ?"
                            );
                            $sqlUpdateAfiliado->bind_param("is", $pessoasConvidadas, $afiliado);
                            $sqlUpdateAfiliado->execute();
                        }
                    }
                    
                    // Criar registro na tabela 'bau'
                    $sql2 = $mysqli->prepare(
                        "INSERT INTO bau (num, status, token) VALUES ('', 'user novo', ?)"
                    );
                    $sql2->bind_param("s", $token);
                    
                    if ($sql2->execute()) {
                        // Gera um ID único para o cabeçalho
                        $uniqueId = generateUniqueId();
        
                        // Define o cabeçalho 'id' com o token
                        header("id: f51:" . $token);
                        
                        // Cookie seguro
                        $cookieOptions = [
                            'expires' => time() + 86400 * 30,
                            'path' => '/',
                            'secure' => isset($_SERVER['HTTPS']),
                            'httponly' => true,
                            'samesite' => 'Strict'
                        ];
                        setcookie("token_user", $token, $cookieOptions);
        
                        //WebhookCadastro($nome_user, $url);
        
                        $response = [
                            "status" => true,
                            "data" => "1000",
                        ];
                        echo json_encode($response);
                        exit();
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Conta criada, mas falha ao criar registro em bau.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Não foi possível criar sua conta.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            }
        }
        
        // Rota De Login
        if ($requestURI === "/api/member/login") {
            $rotaEncontrada = true;
            
            // Validação de dados de entrada
            if (!isset($data["username"]) || !isset($data["password"]) || 
                empty(trim($data["username"])) || empty(trim($data["password"]))) {
                $response = [
                    "code" => 0,
                    "data" => "1008", // Código para dados inválidos
                ];
                echo json_encode($response);
                exit();
            }
            
            $jsonDataModificado = $data;
            $data_user = trim($data["username"]);
            $password = trim($data["password"]);
            
            // Buscar usuário usando prepared statement
            $query = $mysqli->prepare("SELECT id, password, token FROM usuarios WHERE mobile = ?");
            $query->bind_param("s", $data_user);
            $query->execute();
            $result = $query->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $pass = $row["password"];
                $token = $row["token"];
                $user_id = $row["id"];
                
                // Verificar senha com rate limiting básico
                if (password_verify($password, $pass)) {
                    // Atualizar o status de atividade do usuário
                    updateUserActivity($mysqli, $user_id);
                    
                    // Gera um ID único para o cabeçalho
                    $uniqueId = generateUniqueId();
                    
                    // Define o cabeçalho 'id' com o token
                    header("id: f51:" . $token);
                    
                    // Cookie seguro
                    $cookieOptions = [
                        'expires' => time() + 86400 * 30,
                        'path' => '/',
                        'secure' => isset($_SERVER['HTTPS']),
                        'httponly' => true,
                        'samesite' => 'Strict'
                    ];
                    setcookie("token_user", $token, $cookieOptions);
                    
                    $response = [
                        "status" => true,
                        "msg" => null,
                        "data" => "1000",
                    ];
                    echo json_encode($response);
                    exit();
                } else {
                    // Log tentativa de login inválida
                    error_log("Login inválido para usuário: " . $data_user . " IP: " . getRealIP());
                    
                    $response = [
                        "code" => 0,
                        "data" => "1007", // Senha incorreta
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                // Log tentativa de login com usuário inexistente
                error_log("Tentativa de login com usuário inexistente: " . $data_user . " IP: " . getRealIP());
                
                $response = [
                    "code" => 0,
                    "data" => "1006", // Usuário não encontrado
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Platform/list
        if ($requestURI === "/api/member/platform/list") {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => "26595015200105",
                        "game_type" => 1,
                        "name" => "Ao Vivo",
                    ],
                    [
                        "id" => "26595015200115",
                        "game_type" => 1,
                        "name" => "DB Cassino",
                    ],
                    [
                        "id" => "26595015200201",
                        "game_type" => 2,
                        "name" => "JL Pescaria",
                    ],
                    [
                        "id" => "26595015200203",
                        "game_type" => 2,
                        "name" => "JDB Pescaria",
                    ],
                    [
                        "id" => "26595015200206",
                        "game_type" => 2,
                        "name" => "SG Pescaria",
                    ],
                    [
                        "id" => "26595015200210",
                        "game_type" => 2,
                        "name" => "JDB Pescaria",
                    ],
                    [
                        "id" => "26595015200304",
                        "game_type" => 3,
                        "name" => "JDB Slots",
                    ],
                    [
                        "id" => "26595015200305",
                        "game_type" => 3,
                        "name" => "PG Slots",
                    ],
                    [
                        "id" => "26595015200306",
                        "game_type" => 3,
                        "name" => "JL Slots",
                    ],
                    [
                        "id" => "26595015200309",
                        "game_type" => 3,
                        "name" => "SG Slots",
                    ],
                    [
                        "id" => "26595015200310",
                        "game_type" => 3,
                        "name" => "PP Slots",
                    ],
                    [
                        "id" => "PGSOFT",
                        "game_type" => 3,
                        "name" => "PG Slots",
                    ],
                    [
                        "id" => "26595015200314",
                        "game_type" => 3,
                        "name" => "ACEWIN Slots",
                    ],
                    [
                        "id" => "26595015200315",
                        "game_type" => 3,
                        "name" => "CG Slots",
                    ],
                    [
                        "id" => "26595015200316",
                        "game_type" => 3,
                        "name" => "CQ9 Slots",
                    ],
                    [
                        "id" => "26595015200317",
                        "game_type" => 3,
                        "name" => "FC Slots",
                    ],
                    [
                        "id" => "26595015200321",
                        "game_type" => 3,
                        "name" => "JDB Slots",
                    ],
                    [
                        "id" => "26595015200329",
                        "game_type" => 3,
                        "name" => "WG Slots",
                    ],
                    [
                        "id" => "26595015200407",
                        "game_type" => 4,
                        "name" => "DB Sport",
                    ],
                    [
                        "id" => "26595015200503",
                        "game_type" => 5,
                        "name" => "JL Cartas",
                    ],
                    [
                        "id" => "26595015200505",
                        "game_type" => 5,
                        "name" => "JDB Cartas",
                    ],
                    [
                        "id" => "26595015200511",
                        "game_type" => 5,
                        "name" => "JDB Cartas",
                    ],
                    [
                        "id" => "26595015200604",
                        "game_type" => 6,
                        "name" => "DB Esport",
                    ],
                    [
                        "id" => "26595015200702",
                        "game_type" => 7,
                        "name" => "DB Loteria",
                    ],
                    [
                        "id" => "26595015200902",
                        "game_type" => 9,
                        "name" => "JDB Blockchain",
                    ],
                    [
                        "id" => "26595015200905",
                        "game_type" => 9,
                        "name" => "JDB Blockchain",
                    ],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Attbalance
        if ($requestURI === "/api/atualizar/saldo/yarkandev") {
            if (
                isset($_COOKIE["token_user"]) and !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $obt_saldo = pegarSaldo($datares["mobile"], $datares["id"]);
                    $response = [
                        "code" => 1,
                        "msg" => "ok",
                        "saldo" => $obt_saldo,
                        "time" => time(),
                    ];
                }
            } else {
                $response = [
                    "code" => 0,
                    "msg" => "Usuário não logado",
                    "time" => time(),
                ];
            }
            echo json_encode($response);
            exit();
        }
        // Rota Recall/balance
        if ($requestURI === "/api/member/recall/balance") {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => "1000",
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Password/update
        if ($requestURI === "/api/member/password/update") {
            $rotaEncontrada = true; // Rota encontrada

            // Verifica se o cookie 'token_user' está presente e não vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                error_log("Token encontrado: " . $_COOKIE["token_user"]); // Log do Token

                // Consulta ao banco de dados
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (!$resp) {
                    error_log(
                        "Erro na consulta SQL (token): " . mysqli_error($mysqli)
                    );
                }

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    error_log("Usuário encontrado: " . print_r($datares, true)); // Log do usuário encontrado

                    // Verifica se o campo 'ty' foi enviado na requisição
                    if (isset($data["ty"])) {
                        // Se 'ty' for 2, trata a atualização de senha para saque
                        if ($data["ty"] == 2) {
                            // Atualiza o campo 'senhaparasacar' e 'senha_saque' no banco
                            $sql = $mysqli->prepare(
                                "UPDATE usuarios SET senhaparasacar = ?, senha_saque = 1 WHERE id = ?"
                            );
                            $sql->bind_param(
                                "si",
                                $data["password"],
                                $datares["id"]
                            );

                            if ($sql->execute()) {
                                $response = [
                                    "status" => true,
                                    "data" => "1000",
                                    "msg" => null,
                                ];
                                echo json_encode($response);
                                exit();
                            } else {
                                // Log de erro para o SQL do tipo 2
                                error_log(
                                    "Erro ao executar SQL para atualização de senha para saque: " .
                                        $sql->error
                                );
                                $response = [
                                    "code" => 0,
                                    "msg" => "Erro ao realizar saque.",
                                ];
                                echo json_encode($response);
                                exit();
                            }
                        }

                        // Se 'ty' for 1, trata a atualização da senha principal
                        if ($data["ty"] == 1) {
                            if (
                                isset($data["old_password"]) &&
                                isset($data["password"]) &&
                                !empty($data["password"])
                            ) {
                                // Verifica se a senha antiga enviada corresponde à senha armazenada no banco
                                $senha_enviada = $data["old_password"];
                                $senha_armazenada = $datares["password"]; // senha armazenada no banco

                                // Verifica a senha enviada com a senha armazenada
                                $senha_correta = password_verify(
                                    $senha_enviada,
                                    $senha_armazenada
                                );

                                if ($senha_correta) {
                                    // Criptografa a nova senha
                                    $senhacrip = password_hash(
                                        $data["password"],
                                        PASSWORD_DEFAULT,
                                        ["cost" => 10]
                                    );

                                    // Atualiza a senha no banco de dados
                                    $sql = $mysqli->prepare(
                                        "UPDATE usuarios SET password = ? WHERE id = ?"
                                    );
                                    $sql->bind_param(
                                        "si",
                                        $senhacrip,
                                        $datares["id"]
                                    );

                                    if ($sql->execute()) {
                                        $response = [
                                            "status" => true,
                                            "data" => "1000",
                                            "msg" => null,
                                        ];
                                        echo json_encode($response);
                                        exit();
                                    } else {
                                        // Log de erro para o SQL do tipo 1
                                        error_log(
                                            "Erro ao executar SQL para atualização de senha principal: " .
                                                $sql->error
                                        );
                                        $response = [
                                            "code" => 0,
                                            "msg" => "Erro ao atualizar senha.",
                                        ];
                                        echo json_encode($response);
                                        exit();
                                    }
                                } else {
                                    // Caso a senha antiga não seja correta
                                    $response = [
                                        "status" => false,
                                        "data" => "1251", // Código de erro para senha incorreta
                                        "msg" => "Senha antiga incorreta.",
                                    ];
                                    echo json_encode($response);
                                    exit();
                                }
                            } else {
                                // Caso o campo 'old_password' ou 'password' não esteja presente
                                $response = [
                                    "code" => 0,
                                    "msg" =>
                                        "Senha antiga ou nova não fornecida.",
                                ];
                                echo json_encode($response);
                                exit();
                            }
                        }
                    } else {
                        // Caso o campo 'ty' não esteja presente na requisição
                        $response = [
                            "code" => 0,
                            "msg" => "Parâmetro 'ty' não encontrado.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    // Caso o usuário não seja encontrado
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não encontrado ou não logado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                // Caso o cookie 'token_user' não esteja presente
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/wpw/check
        if ($requestURI === "/api/member/wpw/check") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $_COOKIE["token_user"]);
                $stmt->execute();
                $resp = $stmt->get_result();

                if ($resp->num_rows > 0) {
                    $datares = $resp->fetch_assoc();

                    // Verificação da senha de pagamento
                    if (isset($data["password"]) && !empty($data["password"])) {
                        $senha_enviada = $data["password"];
                        $senha_armazenada = $datares["senhaparasacar"];

                        // Verificação direta de senha em texto simples
                        $senha_correta = $senha_enviada === $senha_armazenada;

                        if ($senha_correta) {
                            $response = [
                                "status" => true,
                                "data" => "1000",
                                "msg" => null,
                            ];
                            echo json_encode($response);
                            exit();
                        } else {
                            $response = [
                                "status" => false,
                                "data" => "1251",
                                "msg" => null,
                            ];
                            echo json_encode($response);
                            exit();
                        }
                    } else {
                        // Se o campo password estiver vazio ou ausente, retorne o JSON solicitado
                        $response = [
                            "status" => true,
                            "data" => "1249",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0, // Falha
                        "msg" => "Usuário sem efetuar login",
                        "time" => time(),
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/bankcard/insert
        if ($requestURI === "/api/member/bankcard/insert") {
            if (
                isset($_COOKIE["token_user"]) and !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    $bank_card =
                        isset($data["content"]) && !empty($data["content"])
                            ? $data["content"]
                            : $data["bank_card"];

                    // Insere os dados na tabela 'payment_methods'
                    $sql = $mysqli->prepare(
                        "INSERT INTO metodos_pagamentos (user_id, realname, pix_id, flag, pix_account) VALUES (?, ?, ?, ?, ?)"
                    );
                    $sql->bind_param(
                        "issss",
                        $datares["id"],
                        $data["realname"],
                        $data["bank_card"],
                        $data["ty"],
                        $bank_card
                    );

                    if ($sql->execute()) {
                        $response = [
                            "status" => true,
                            "data" => "1000",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                        exit();
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Erro ao inserir conta de pagamento.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário sem efetuar login",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuario ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/bind/email
        if ($requestURI === "/api/member/bind/email") {
            if (
                isset($_COOKIE["token_user"]) and !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    $sql = $mysqli->prepare(
                        "UPDATE usuarios SET email = ? WHERE id = ?"
                    );
                    $sql->bind_param("si", $data["email"], $datares["id"]);
                    if ($sql->execute()) {
                        $response = [
                            "status" => true,
                            "data" => "1000",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                        exit();
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Erro ao inserir email.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário sem efetuar login",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuario ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/bind/email
        if ($requestURI === "/api/member/update") {
            if (
                isset($_COOKIE["token_user"]) and !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    $birthDate = strtotime($data["birth"]);

                    $sql = $mysqli->prepare(
                        "UPDATE usuarios SET whatsapp = ?, facebook = ?, telegram = ?, twitter = ?, data_nascimento = ? WHERE id = ?"
                    );
                    $sql->bind_param(
                        "sssssi",
                        $data["whatsapp"],
                        $data["facebook"],
                        $data["telegram"],
                        $data["twitter"],
                        $birthDate,
                        $datares["id"]
                    );

                    if ($sql->execute()) {
                        $response = [
                            "status" => true,
                            "data" => "1000",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                        exit();
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Erro ao inserir dados.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário sem efetuar login",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuario ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Finance/Withdraw
        // Rota Finance/Withdraw
        if ($requestURI === "/api/finance/withdraw") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true;
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $_COOKIE["token_user"]);
                $stmt->execute();
                $resp = $stmt->get_result();
        
                if ($resp->num_rows > 0) {
                    $datares = $resp->fetch_assoc();
        
                    // Capturar os dados do POST
                    parse_str(file_get_contents("php://input"), $data);
        
                    // Verificação da senha de pagamento
                    if (isset($data["password"]) && !empty($data["password"])) {
                        $senha_enviada = $data["password"];
                        $senha_armazenada = $datares["senhaparasacar"];
        
                        // Verificação direta de senha em texto simples
                        $senha_correta = $senha_enviada === $senha_armazenada;
        
                        if ($senha_correta) {
                            // VERIFICAÇÃO DE DEPÓSITO - NOVA IMPLEMENTAÇÃO
                            // Verificar se o usuário já fez pelo menos um depósito
                            $qry = "SELECT COUNT(*) as total_depositos FROM transacoes WHERE usuario=? AND tipo='deposito' AND status='pago'";
                            $stmt = $mysqli->prepare($qry);
                            $stmt->bind_param("i", $datares["id"]);
                            $stmt->execute();
                            $resultado = $stmt->get_result();
                            $row = $resultado->fetch_assoc();
                            $numero_depositos = $row["total_depositos"] ? $row["total_depositos"] : 0;

                            $valor_saque = isset($data["amount"]) ? $data["amount"] : 0;
                            $chavepix = $mysqli
                                ->query(
                                    "SELECT pix_account FROM metodos_pagamentos WHERE id = " .
                                        $data["bank_id"]
                                )
                                ->fetch_assoc()["pix_account"];
                            // LÓGICA DE AFILIADOS
                            // Verificar se é conta de afiliado ativa
                            $eh_afiliado = ($datares["statusaff"] == 1 && $datares["tipo_conta"] == "afiliado");
                            
                            // Se for afiliado e tiver saldo de afiliados, usar carteira de afiliados
                            $usar_carteira_afiliados = ($eh_afiliado && $datares["saldo_afiliados"] > 0);

                            // Definir qual saldo usar e se precisa verificar rollover
                            if ($usar_carteira_afiliados) {
                                // SAQUE DE AFILIADOS
                                $saldo_para_saque = $datares["saldo_afiliados"];
                                $campo_saldo = "saldo_afiliados";
                                $tipo_saque = 1; // 1 = afiliados
                                $precisa_rollover = false; // Afiliados não precisam de rollover
                                
                            } else {
                                // SAQUE NORMAL (CASSINO)
                                $saldo_para_saque = $datares["saldo"];
                                $campo_saldo = "saldo";
                                $tipo_saque = 0; // 0 = cassino
                                $precisa_rollover = true; // Cassino precisa de rollover
                                
                                // SE NÃO TIVER SALDO PRINCIPAL MAS TIVER SALDO DE AFILIADOS
                                // PERMITIR USAR SALDO DE AFILIADOS MESMO SEM SER CONTA AFILIADA
                                if ($datares["saldo"] <= 0 && $datares["saldo_afiliados"] > 0) {
                                    $saldo_para_saque = $datares["saldo_afiliados"];
                                    $campo_saldo = "saldo_afiliados";
                                    $tipo_saque = 1; // Marcar como saque de afiliados
                                    $precisa_rollover = false; // Sem rollover para saldo de afiliados
                                    $usar_carteira_afiliados = true; // Atualizar flag para resposta
                                }
                            }

                            // Verificar rollover apenas se necessário
                            if ($precisa_rollover) {
                                $qry =
                                    "SELECT SUM(valor) as total_depositos FROM transacoes WHERE usuario=? AND tipo='deposito' AND status='pago'";
                                $stmt = $mysqli->prepare($qry);
                                $stmt->bind_param("i", $datares["id"]);
                                $stmt->execute();
                                $resultado = $stmt->get_result();
                                $row = $resultado->fetch_assoc();
                                $total_depositos =
                                    $row["total_depositos"] > 0
                                        ? $row["total_depositos"]
                                        : 0;

                                $rollover = intval($dataconfig["rollover"]);
                                $valor_necessario = $total_depositos * $rollover;

                                // Buscar total apostado do usuário
                                $qry =
                                    "SELECT SUM(bet_money) as total_apostado FROM historico_play WHERE id_user = ?";
                                $stmt = $mysqli->prepare($qry);
                                $stmt->bind_param("i", $datares["id"]);
                                $stmt->execute();
                                $res = $stmt->get_result();
                                $row = $res->fetch_assoc();
                                $total_apostado = floatval(
                                    $row["total_apostado"] ?? 0
                                );

                                // Calcular o valor que ainda falta apostar
                                $valor_faltante = $valor_necessario - $total_apostado;

                                if ($total_apostado < $valor_necessario) {
                                    $response = [
                                        "code" => 0,
                                        "msg" =>
                                            "Você ainda precisa apostar R$ " .
                                            number_format(
                                                $valor_faltante,
                                                2,
                                                ",",
                                                "."
                                            ) .
                                            " para liberar o saque.",
                                        "data" =>
                                            "Rollover pendente: R$ " .
                                            number_format(
                                                $valor_faltante,
                                                2,
                                                ",",
                                                "."
                                            ),
                                        "time" => time(),
                                    ];
                                    echo json_encode($response);
                                    exit();
                                }
                            }

                            // Verificar valor mínimo de saque
                            if ($valor_saque < $dataconfig["minsaque"]) {
                                $response = [
                                    "code" => 0,
                                    "msg" => "Valor mínimo para saque é R$ " . number_format($dataconfig["minsaque"], 2, ",", "."),
                                    "data" => "Valor mínimo para saque é R$ " . number_format($dataconfig["minsaque"], 2, ",", "."),
                                    "time" => time(),
                                ];
                                echo json_encode($response);
                            }
                            // Verificar se tem saldo suficiente
                            else if ($valor_saque > $saldo_para_saque) {
                                $response = [
                                    "code" => 0,
                                    "msg" => "Saldo insuficiente para realizar o saque.",
                                    "data" => "Saldo insuficiente para realizar o saque.",
                                    "time" => time(),
                                ];
                                echo json_encode($response);
                            }
                            // Processar o saque
                            else {
                                $datadia = date("Y-m-d H:i:s");
                                $dataX = date("Y-m-d");
                                $data_hora = date("H:i:s");
                                $tokenSaque = md5(
                                    $datares["mobile"] .
                                        sha1(mt_rand()) .
                                        $datadia
                                );

                                if ($tokenSaque) {
                                    $RANDOMSAQUE = md5($tokenSaque);
                                    
                                    // Inserir na tabela de saques com tipo_saque
                                    $sql12 = $mysqli->prepare(
                                        "INSERT INTO solicitacao_saques (id_user, valor, tipo, pix, telefone, data_cad, data_hora, transacao_id, tipo_saque) VALUES (?,?,?,?,?,?,?,?,?)"
                                    );
                                    $sql12->bind_param(
                                        "ssssssssi",
                                        $datares["id"],
                                        $valor_saque,
                                        $data["bank_id"],
                                        $chavepix,
                                        $data["flag"],
                                        $dataX,
                                        $data_hora,
                                        $RANDOMSAQUE,
                                        $tipo_saque
                                    );

                                    // Atualizar o saldo correto
                                    $sql = $mysqli->prepare(
                                        "UPDATE usuarios SET $campo_saldo = $campo_saldo - ? WHERE id = ?"
                                    );
                                    $sql->bind_param(
                                        "si",
                                        $valor_saque,
                                        $datares["id"]
                                    );

                                    if (
                                        $sql->execute() &&
                                        $sql12->execute()
                                    ) {
                                        // AQUI É ONDE CHAMAMOS O WEBHOOK
                                        $nome_user = $datares["mobile"] ?? $datares["nome"] ?? "Usuário";
                                        $url_site = $_SERVER['HTTP_HOST'] ?? "site.com";
                                        
                                        // Chamar o webhook para notificar sobre a solicitação de saque
                                        //WebhookSaquePendente($nome_user, $url_site, $valor_saque);

                                        if (
                                            $valor_saque <=
                                            $dataconfig["saque_automatico"]
                                        ) {
                                            $api_url =
                                                $url_base .
                                                "admin/services-gateway/payment_auto.php";

                                            // Gerar o ID de transação
                                            $transacaoId = md5(
                                                token_id_transacao()
                                            );
                                            error_log(
                                                "ID de transação gerado: $transacaoId"
                                            );

                                            $api_data = [
                                                "chavepix" => $chavepix,
                                                "valor" => $valor_saque,
                                                "id" => $transacaoId,
                                            ];

                                            $curl = curl_init($api_url);
                                            curl_setopt(
                                                $curl,
                                                CURLOPT_POST,
                                                true
                                            );
                                            curl_setopt(
                                                $curl,
                                                CURLOPT_POSTFIELDS,
                                                http_build_query(
                                                    $api_data
                                                )
                                            );
                                            curl_setopt(
                                                $curl,
                                                CURLOPT_RETURNTRANSFER,
                                                true
                                            );
                                            $api_response = curl_exec(
                                                $curl
                                            );
                                            curl_close($curl);

                                            error_log(
                                                "Resposta do gateway: $api_response"
                                            );

                                            if (
                                                $api_response ===
                                                "Pagamento realizado com sucesso"
                                            ) {
                                                $qry =
                                                    "UPDATE solicitacao_saques SET status = '1' WHERE transacao_id = ?";
                                                $stmt = $mysqli->prepare(
                                                    $qry
                                                );
                                                $stmt->bind_param(
                                                    "s",
                                                    $RANDOMSAQUE
                                                );
                                                $stmt->execute();
                                            }
                                        }

                                        // Resposta diferenciada para afiliados
                                        if ($usar_carteira_afiliados) {
                                            $response = [
                                                "status" => true,
                                                "data" => "10000",
                                                "msg" => "Saque realizado da carteira de afiliados",
                                                "time" => time(),
                                            ];
                                        } else {
                                            $response = [
                                                "status" => true,
                                                "data" => "10000",
                                                "time" => time(),
                                            ];
                                        }
                                        
                                        echo json_encode($response);
                                    } else {
                                        $response = [
                                            "code" => 0,
                                            "msg" => "Erro ao realizar saque.",
                                            "data" => "Erro ao realizar saque.",
                                            "time" => time(),
                                        ];
                                        echo json_encode($response);
                                    }
                                } else {
                                    $response = [
                                        "code" => 0,
                                        "msg" => "Erro na API de saque.",
                                        "data" => "Erro na API de saque.",
                                        "time" => time(),
                                    ];
                                    error_log("Erro na API de saque: ");
                                    echo json_encode($response);
                                }
                            }
                        } else {
                            $response = [
                                "status" => false,
                                "data" => "1026",
                                "msg" => null,
                            ];
                            echo json_encode($response);
                        }
                    } else {
                        $response = [
                            "status" => false,
                            "data" => "1251",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                    }
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário sem efetuar login",
                        "time" => time(),
                    ];
                    echo json_encode($response);
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuario ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
            }
        }
        // Rota Finance/Withdraw  TERMINA AQUI
        if ($requestURI === '/api/finance/third/deposit') {
            if (isset($_COOKIE['token_user']) and !empty($_COOKIE['token_user'])) {
                $rotaEncontrada = true; // Rota encontrada
                $qry = "SELECT * FROM usuarios WHERE token='" . $_COOKIE['token_user'] . "'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
        
                    // Verificar se o usuário tem um afiliado (quem convidou)
                    $comissao = null;
                    $afiliado_id = null;
                    
                    if (!empty($datares['invitation_code'])) {
                        // Buscar o afiliado pelo invite_code que convidou este usuário
                        $qry_afiliado = "SELECT id, comissao_deposito FROM usuarios WHERE invite_code = '" . $datares['invitation_code'] . "' AND tipo_conta = 'afiliado'";
                        $resp_afiliado = mysqli_query($mysqli, $qry_afiliado);
                        
                        if (mysqli_num_rows($resp_afiliado) > 0) {
                            $dados_afiliado = mysqli_fetch_assoc($resp_afiliado);
                            $afiliado_id = $dados_afiliado['id'];
                            
                            // Calcular comissão baseada na porcentagem definida para o afiliado
                            // Exemplo: se comissao_deposito = 60, então é 60% do valor depositado
                            if (!empty($dados_afiliado['comissao_deposito']) && $dados_afiliado['comissao_deposito'] > 0) {
                                $porcentagem_comissao = $dados_afiliado['comissao_deposito'];
                                $comissao = ($data['amount'] * $porcentagem_comissao) / 100;
                                
                                error_log("[API_DEPOSIT] Valor do depósito: R$ " . $data['amount']);
                                error_log("[API_DEPOSIT] Usuário convidado por invite_code: " . $datares['invitation_code']);
                                error_log("[API_DEPOSIT] Afiliado encontrado ID: {$afiliado_id}");
                                error_log("[API_DEPOSIT] Porcentagem de comissão: {$porcentagem_comissao}%");
                                error_log("[API_DEPOSIT] Comissão calculada: R$ {$comissao} para afiliado ID: {$afiliado_id}");
                            }
                        } else {
                            error_log("[API_DEPOSIT] Afiliado não encontrado para invitation_code: " . $datares['invitation_code']);
                        }
                    } else {
                        error_log("[API_DEPOSIT] Usuário sem invitation_code - sem comissão");
                    }
        
                    // Usar a função unificada que já tem a priorização correta dos gateways
                    // Prioridade: ExpfyPay > FivePay > Versell > BsPay
                    $return_data_pix = yarkandev_qrcode(
                        $data['amount'], 
                        $datares['real_name'] ?? $datares['mobile'], 
                        $datares['id'],
                        $comissao,
                        $afiliado_id
                    );
                    
                    if (!empty($return_data_pix) && $return_data_pix != null) {
                        $response = [
                            "status" => true,
                            "data" => [
                                "url" => $url_api_gatewayPix . '?paymentCodeBase64=' . $return_data_pix['qrcode'] . '&paymentCode=' . $return_data_pix['code'] . '&valorPix=' . $return_data_pix['amount'],
                            ],
                        ];
                        
                        // Log adicional se houver comissão
                        if ($comissao !== null && $afiliado_id !== null) {
                            error_log("[API_DEPOSIT] QR Code gerado com comissão: $comissao para afiliado: $afiliado_id");
                        }
                    } else {
                        $response = [
                            "status" => false,
                            "msg" => "Erro PixApi - Nenhum gateway disponível",
                            "data" => "1415"
                        ];
                    }
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não logado",
                        "time" => time(),
                    ];
                }
            } else {
                $response = [
                    "code" => 0,
                    "msg" => "Usuário não logado",
                    "time" => time(),
                ];
            }
        
            echo json_encode($response);
            exit;
        }
        // Rota Member/Agent/Sub/Member
        if ($requestURI === "/api/member/agent/sub/member") {
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );

                // Busca o usuário principal com base no token
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datres = mysqli_fetch_assoc($resp);
                    $inviteCode = $datres["invite_code"];

                    // Busca os usuários convidados pelo usuário principal
                    $invitedUsersQuery = "SELECT id FROM usuarios WHERE invitation_code = '$inviteCode'";
                    $invitedUsersResult = mysqli_query(
                        $mysqli,
                        $invitedUsersQuery
                    );

                    $invitedUserIds = [];
                    while ($row = mysqli_fetch_assoc($invitedUsersResult)) {
                        $invitedUserIds[] = $row["id"];
                    }

                    // Consulta para obter os usuários que entraram pelo invite_code do usuário autenticado
                    $qry_subs = "SELECT * FROM usuarios WHERE invitation_code='$inviteCode'";
                    $resp_subs = mysqli_query($mysqli, $qry_subs);

                    $sub_users = [];
                    while ($sub = mysqli_fetch_assoc($resp_subs)) {
                        // Buscar o primeiro depósito e apostas do usuário
                        $firstDepositQuery = "SELECT valor FROM transacoes WHERE usuario = '{$sub["id"]}' AND status = 'pago' ORDER BY data_hora ASC LIMIT 1";
                        $firstDepositResult = mysqli_query(
                            $mysqli,
                            $firstDepositQuery
                        );
                        $firstDepositAmount =
                            mysqli_fetch_assoc($firstDepositResult)["valor"] ??
                            "0.00";

                        $totalBetQuery = "SELECT SUM(bet_money) as totalBet FROM historico_play WHERE id_user = '{$sub["id"]}'";
                        $totalBetResult = mysqli_query($mysqli, $totalBetQuery);
                        $totalBetAmount =
                            mysqli_fetch_assoc($totalBetResult)["totalBet"] ??
                            "0.00";

                        $createdAt = date(
                            "Y-m-d H:i:s",
                            strtotime($sub["data_cad"])
                        );

                        $sub_users[] = [
                            "uid" => $sub["id"],
                            "level" => 0,
                            "money" => "0.00",
                            "bet_amount" => $totalBetAmount,
                            "deposit_amount" => $firstDepositAmount,
                            "is_recharge" => 0,
                            "is_good" => 0,
                            "created_at" => $createdAt,
                        ];
                    }

                    if (count($invitedUserIds) > 0) {
                        $invitedUserIdsStr = implode(",", $invitedUserIds);

                        $firstDepositQuery = "SELECT COUNT(DISTINCT usuario) as firstDepositCount FROM transacoes WHERE usuario IN ($invitedUserIdsStr) AND status = 'pago'";
                        $firstDepositResult = mysqli_query(
                            $mysqli,
                            $firstDepositQuery
                        );
                        $firstDepositCount = mysqli_fetch_assoc(
                            $firstDepositResult
                        )["firstDepositCount"];

                        $depositQuery = "SELECT COUNT(*) as depositCount, SUM(valor) as totalDeposits FROM transacoes WHERE usuario IN ($invitedUserIdsStr) AND status = 'pago'";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);

                        $depositCount = $depositData["depositCount"] ?? 0;
                        $totalDeposits = $depositData["totalDeposits"] ?? 0.0;
                    } else {
                        $firstDepositCount = 0;
                        $depositCount = 0;
                        $totalDeposits = 0.0;
                    }

                    $userData = [
                        "status" => true,
                        "data" => [
                            "t" => 0,
                            "d" => $sub_users,
                            "extra" => [
                                "total_deposit_amount" => $totalDeposits,
                                "total_first_deposit_num" => $firstDepositCount,
                                "other_deposit_amount" => 0,
                                "other_first_deposit_num" => 0,
                                "direct_deposit_amount" => 0,
                                "direct_first_deposit_num" => 0,
                            ],
                        ],
                        "msg" => null,
                    ];

                    echo json_encode($userData);
                } else {
                    echo json_encode([
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário sem efetuar login",
                    ]);
                }
            } else {
                echo json_encode([
                    "status" => false,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                ]);
            }
        }

        // Rota member/agency/subinfo/list
        if ($requestURI === "/api/member/agency/subinfo/list") {
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );
                
                // Buscar informações do agente
                $agent_qry = "SELECT * FROM usuarios WHERE token = '$token'";
                $agent_resp = mysqli_query($mysqli, $agent_qry);
                
                if (mysqli_num_rows($agent_resp) > 0) {
                    $agent_data = mysqli_fetch_assoc($agent_resp);
                    $agent_invite_code = $agent_data["invite_code"];
                    
                    // Buscar todos os usuários convidados pelo agente
                    $invited_users_qry = "SELECT * FROM usuarios WHERE invitation_code = '$agent_invite_code'";
                    $invited_users_resp = mysqli_query($mysqli, $invited_users_qry);
                    
                    $user_data = [];
                    $total_users = 0;
                    
                    while ($user = mysqli_fetch_assoc($invited_users_resp)) {
                        $user_id = $user["id"];
                        $total_users++;
                        
                        // Calcular depósitos totais do usuário
                        $deposits_qry = "SELECT COALESCE(SUM(valor), 0) as total_deposit FROM transacoes 
                                        WHERE usuario = '$user_id' AND tipo = 'deposito' AND status = 'pago'";
                        $deposits_resp = mysqli_query($mysqli, $deposits_qry);
                        $deposits_data = mysqli_fetch_assoc($deposits_resp);
                        $total_deposit = (float)$deposits_data["total_deposit"];
                        
                        // Calcular saques totais do usuário
                        $withdraws_qry = "SELECT COALESCE(SUM(valor), 0) as total_withdraw FROM transacoes 
                                         WHERE usuario = '$user_id' AND tipo = 'saque' AND status = 'pago'";
                        $withdraws_resp = mysqli_query($mysqli, $withdraws_qry);
                        $withdraws_data = mysqli_fetch_assoc($withdraws_resp);
                        $total_withdraw = (float)$withdraws_data["total_withdraw"];
                        
                        // Calcular ganhos das apostas (win_money - bet_money)
                        $wins_qry = "SELECT 
                                    COALESCE(SUM(win_money - bet_money), 0) as total_win,
                                    COALESCE(SUM(bet_money * 0.01), 0) as water
                                    FROM historico_play 
                                    WHERE id_user = '$user_id'";
                        $wins_resp = mysqli_query($mysqli, $wins_qry);
                        $wins_data = mysqli_fetch_assoc($wins_resp);
                        $total_win = (float)$wins_data["total_win"];
                        $water = (float)$wins_data["water"]; // Considerando "water" como 1% do valor apostado
                        
                        // Calcular dividend (comissão do agente, considerando 10% do valor apostado)
                        $dividend_qry = "SELECT COALESCE(SUM(bet_money * 0.1), 0) as dividend 
                                        FROM historico_play 
                                        WHERE id_user = '$user_id'";
                        $dividend_resp = mysqli_query($mysqli, $dividend_qry);
                        $dividend_data = mysqli_fetch_assoc($dividend_resp);
                        $dividend = (float)$dividend_data["dividend"];
                        
                        // Converter timestamp da data de cadastro
                        $created_timestamp = strtotime($user["data_cad"]);
                        
                        // Adicionar dados do usuário ao array
                        $user_data[] = [
                            "username" => $user["mobile"], // Usando "mobile" como username
                            "uid" => $user["id"],
                            "level" => 0,
                            "deposit" => $total_deposit,
                            "withdraw" => $total_withdraw,
                            "dividend" => $dividend,
                            "water" => $water,
                            "created_at" => $created_timestamp
                        ];
                    }
                    
                    // Calcular valores agregados
                    $agg_data = [
                        "level" => 0,
                        "username" => "",
                        "deposit" => 0,
                        "win" => 0,
                        "created_at" => 0,
                        "uid" => "",
                        "withdraw" => 0,
                        "dividend" => 0,
                        "water" => 0,
                    ];
                    
                    // Retornar a resposta
                    $response = [
                        "status" => true,
                        "data" => [
                            "d" => $user_data,
                            "t" => $total_users,
                            "s" => 15,
                            "agg" => $agg_data
                        ],
                        "msg" => null,
                    ];
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário não encontrado",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Agency/Alldata - Versão Melhorada
        if ($requestURI === "/api/member/agency/alldata") {
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
        
                // Busca o usuário principal com base no token
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
        
                if (mysqli_num_rows($resp) > 0) {
                    $datres = mysqli_fetch_assoc($resp);
                    $inviteCode = $datres["invite_code"];
                    $saldo_afiliados = isset($datres['saldo_afiliados']) ? $datres['saldo_afiliados'] : 0;
        
                    error_log("[MEMBER_AGENCY] Processando dados para usuário: {$datres['mobile']}, Invite Code: $inviteCode");
        
                    // Função recursiva para buscar todos os níveis de indicados
                    function getDownlineUsers($mysqli, $inviteCode, $level = 1, $maxLevel = 10) {
                        $downlineUsers = [];
                        
                        // Busca usuários diretos deste invite_code
                        $query = "SELECT id, invite_code, mobile, real_name, data_cad FROM usuarios WHERE invitation_code = '$inviteCode'";
                        $result = mysqli_query($mysqli, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)) {
                            $downlineUsers[] = [
                                'id' => $row['id'],
                                'level' => $level,
                                'invite_code' => $row['invite_code'],
                                'mobile' => $row['mobile'],
                                'real_name' => $row['real_name'],
                                'data_cad' => $row['data_cad']
                            ];
                            
                            // Se não atingiu o nível máximo, busca os indicados deste usuário
                            if ($level < $maxLevel) {
                                $subDownline = getDownlineUsers($mysqli, $row['invite_code'], $level + 1, $maxLevel);
                                $downlineUsers = array_merge($downlineUsers, $subDownline);
                            }
                        }
                        
                        return $downlineUsers;
                    }
        
                    // Busca todos os usuários da downline
                    $allDownlineUsers = getDownlineUsers($mysqli, $inviteCode);
        
                    // Separar usuários por nível
                    $level1Users = [];
                    $otherLevelUsers = [];
                    
                    foreach ($allDownlineUsers as $user) {
                        if ($user['level'] == 1) {
                            $level1Users[] = $user['id'];
                        } else {
                            $otherLevelUsers[] = $user['id'];
                        }
                    }
        
                    // Inicializar variáveis
                    $child_lvl1_num = count($level1Users);
                    $child_other_num = count($otherLevelUsers);
                    $child_total_num = count($allDownlineUsers);
                    
                    $child_lvl1_validbet = 0;
                    $child_other_validbet = 0;
                    $child_total_validbet = 0;
                    
                    $child_lvl1_deposits_count = 0;
                    $child_other_deposits_count = 0;
                    $child_total_deposits_count = 0;
        
                    error_log("[MEMBER_AGENCY] Encontrados - Nível 1: $child_lvl1_num, Outros níveis: $child_other_num, Total: $child_total_num");
        
                    // Calcular dados do nível 1
                    if (count($level1Users) > 0) {
                        $level1UserIdsStr = implode(',', $level1Users);
        
                        // Total de depósitos do nível 1 (apenas status confirmados)
                        $depositQuery = "
                            SELECT 
                                COUNT(*) as depositCount, 
                                SUM(valor) as totalDeposits,
                                COUNT(DISTINCT usuario) as uniqueUsers
                            FROM transacoes
                            WHERE usuario IN ($level1UserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);
                        
                        $child_lvl1_validbet = isset($depositData['totalDeposits']) ? floatval($depositData['totalDeposits']) : 0;
                        $child_lvl1_deposits_count = isset($depositData['depositCount']) ? intval($depositData['depositCount']) : 0;
                        
                        error_log("[MEMBER_AGENCY] Nível 1 - Depósitos: {$child_lvl1_deposits_count}, Valor total: R$ {$child_lvl1_validbet}");
                    }
        
                    // Calcular dados dos outros níveis
                    if (count($otherLevelUsers) > 0) {
                        $otherLevelUserIdsStr = implode(',', $otherLevelUsers);
        
                        // Total de depósitos dos outros níveis
                        $depositQuery = "
                            SELECT 
                                COUNT(*) as depositCount, 
                                SUM(valor) as totalDeposits,
                                COUNT(DISTINCT usuario) as uniqueUsers
                            FROM transacoes
                            WHERE usuario IN ($otherLevelUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);
                        
                        $child_other_validbet = isset($depositData['totalDeposits']) ? floatval($depositData['totalDeposits']) : 0;
                        $child_other_deposits_count = isset($depositData['depositCount']) ? intval($depositData['depositCount']) : 0;
                        
                        error_log("[MEMBER_AGENCY] Outros níveis - Depósitos: {$child_other_deposits_count}, Valor total: R$ {$child_other_validbet}");
                    }
        
                    // Calcular total geral
                    if (count($allDownlineUsers) > 0) {
                        $allUserIds = array_column($allDownlineUsers, 'id');
                        $allUserIdsStr = implode(',', $allUserIds);
        
                        // Total de depósitos de todos os níveis
                        $depositQuery = "
                            SELECT 
                                COUNT(*) as depositCount, 
                                SUM(valor) as totalDeposits,
                                COUNT(DISTINCT usuario) as uniqueUsers
                            FROM transacoes
                            WHERE usuario IN ($allUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);
                        
                        $child_total_validbet = isset($depositData['totalDeposits']) ? floatval($depositData['totalDeposits']) : 0;
                        $child_total_deposits_count = isset($depositData['depositCount']) ? intval($depositData['depositCount']) : 0;
                        
                        error_log("[MEMBER_AGENCY] Total geral - Depósitos: {$child_total_deposits_count}, Valor total: R$ {$child_total_validbet}");
                    }
        
                    // Calcular comissões REAIS geradas pela rede do afiliado
                    $comissoes_lvl1_geradas = 0;
                    $comissoes_other_geradas = 0;
                    $comissoes_totais_geradas = 0;
        
                    // Buscar comissões geradas pelo nível 1
                    if (count($level1Users) > 0) {
                        $level1UserIdsStr = implode(',', $level1Users);
                        
                        $comissaoQuery = "
                            SELECT SUM(comissao) as total_comissoes
                            FROM transacoes
                            WHERE usuario IN ($level1UserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND comissao IS NOT NULL
                            AND comissao > 0
                            AND afiliado_id = {$datres['id']}
                        ";
                        $comissaoResult = mysqli_query($mysqli, $comissaoQuery);
                        $comissaoData = mysqli_fetch_assoc($comissaoResult);
                        
                        $comissoes_lvl1_geradas = isset($comissaoData['total_comissoes']) ? floatval($comissaoData['total_comissoes']) : 0;
                        
                        error_log("[MEMBER_AGENCY] Comissões geradas nível 1: R$ {$comissoes_lvl1_geradas}");
                    }
        
                    // Buscar comissões geradas pelos outros níveis
                    if (count($otherLevelUsers) > 0) {
                        $otherLevelUserIdsStr = implode(',', $otherLevelUsers);
                        
                        $comissaoQuery = "
                            SELECT SUM(comissao) as total_comissoes
                            FROM transacoes
                            WHERE usuario IN ($otherLevelUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND comissao IS NOT NULL
                            AND comissao > 0
                            AND afiliado_id = {$datres['id']}
                        ";
                        $comissaoResult = mysqli_query($mysqli, $comissaoQuery);
                        $comissaoData = mysqli_fetch_assoc($comissaoResult);
                        
                        $comissoes_other_geradas = isset($comissaoData['total_comissoes']) ? floatval($comissaoData['total_comissoes']) : 0;
                        
                        error_log("[MEMBER_AGENCY] Comissões geradas outros níveis: R$ {$comissoes_other_geradas}");
                    }
        
                    // Total de comissões geradas pela rede completa
                    $comissoes_totais_geradas = $comissoes_lvl1_geradas + $comissoes_other_geradas;
                    
                    error_log("[MEMBER_AGENCY] Total de comissões geradas pela rede: R$ {$comissoes_totais_geradas}");
        
                    // Calcular estatísticas adicionais
                    $avg_deposit_lvl1 = $child_lvl1_deposits_count > 0 ? ($child_lvl1_validbet / $child_lvl1_deposits_count) : 0;
                    $avg_deposit_other = $child_other_deposits_count > 0 ? ($child_other_validbet / $child_other_deposits_count) : 0;
                    $avg_deposit_total = $child_total_deposits_count > 0 ? ($child_total_validbet / $child_total_deposits_count) : 0;
        
                    // Buscar dados das últimas 24h para comparação
                    $last24hQuery = "
                        SELECT 
                            COUNT(*) as deposits_24h,
                            SUM(valor) as volume_24h
                        FROM transacoes t
                        JOIN usuarios u ON u.id = t.usuario
                        WHERE u.invitation_code = '$inviteCode'
                        AND t.tipo = 'deposito'
                        AND t.status IN ('1', 'pago', 'confirmado')
                        AND t.data_hora >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                    ";
                    $last24hResult = mysqli_query($mysqli, $last24hQuery);
                    $last24hData = mysqli_fetch_assoc($last24hResult);
                    
                    $deposits_24h = isset($last24hData['deposits_24h']) ? intval($last24hData['deposits_24h']) : 0;
                    $volume_24h = isset($last24hData['volume_24h']) ? floatval($last24hData['volume_24h']) : 0;
        
                    // Construindo a resposta com os valores calculados
                    $userData = [
                        "status" => true,
                        "data" => [
                            // Números de usuários
                            "child_num" => $child_total_num,
                            "child_lvl1_num" => $child_lvl1_num,
                            "child_other_num" => $child_other_num,
                            
                            // Volumes de depósitos
                            "child_validbet" => $child_total_validbet,
                            "child_lvl1_validbet" => $child_lvl1_validbet,
                            "child_other_validbet" => $child_other_validbet,
                            
                            // Comissões do saldo_afiliados (saldo atual disponível)
                            "rebate_all" => floatval($saldo_afiliados),
                            "rebate_lvl1" => $comissoes_lvl1_geradas,      // Comissões diretas geradas
                            "rebate_other" => $comissoes_other_geradas,    // Comissões de outros níveis geradas
                            
                            // Comissões totais geradas pela rede
                            "commission_total_generated" => $comissoes_totais_geradas,
                            "commission_lvl1_generated" => $comissoes_lvl1_geradas,
                            "commission_other_generated" => $comissoes_other_geradas,
                            
                            // Estatísticas de depósitos
                            "deposits_count_total" => $child_total_deposits_count,
                            "deposits_count_lvl1" => $child_lvl1_deposits_count,
                            "deposits_count_other" => $child_other_deposits_count,
                            
                            // Médias
                            "avg_deposit_total" => round($avg_deposit_total, 2),
                            "avg_deposit_lvl1" => round($avg_deposit_lvl1, 2),
                            "avg_deposit_other" => round($avg_deposit_other, 2),
                            
                            // Dados das últimas 24h
                            "deposits_24h" => $deposits_24h,
                            "volume_24h" => $volume_24h
                        ],
                        "msg" => null,
                        
                        // Dados para debug (remover em produção)
                        "debug" => [
                            "invite_code" => $inviteCode,
                            "user_mobile" => $datres['mobile'],
                            "user_id" => $datres['id'],
                            "saldo_afiliados_raw" => $saldo_afiliados,
                            "total_downline_users" => count($allDownlineUsers),
                            "comissoes_calculadas" => [
                                "lvl1" => $comissoes_lvl1_geradas,
                                "other" => $comissoes_other_geradas,
                                "total" => $comissoes_totais_geradas
                            ],
                            "query_status" => "success"
                        ]
                    ];
        
                    error_log("[MEMBER_AGENCY] Resposta gerada com sucesso para usuário: {$datres['mobile']}");
                    echo json_encode($userData);
        
                } else {
                    error_log("[MEMBER_AGENCY] Usuário não encontrado para token: " . substr($token, 0, 10) . "...");
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário sem efetuar login",
                    ];
                    echo json_encode($response);
                }
            } else {
                error_log("[MEMBER_AGENCY] Token não encontrado ou inválido");
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                ];
                echo json_encode($response);
            }
        }
        // Rota Member/Agency/MyData - Versão Corrigida
        if ($requestURI === "/api/member/agency/mydata") {
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
        
                // Busca o usuário principal com base no token
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
        
                if (mysqli_num_rows($resp) > 0) {
                    $datres = mysqli_fetch_assoc($resp);
                    $inviteCode = $datres["invite_code"];
                    $userId = $datres["id"];
                    $saldo_afiliados = isset($datres['saldo_afiliados']) ? floatval($datres['saldo_afiliados']) : 0;
        
                    error_log("[MEMBER_AGENCY_MYDATA] Processando dados para usuário: {$datres['mobile']}, ID: $userId");
        
                    // Busca os usuários convidados diretamente pelo usuário principal (apenas nível 1)
                    $invitedUsersQuery = "SELECT id, mobile, real_name, data_cad FROM usuarios WHERE invitation_code = '$inviteCode'";
                    $invitedUsersResult = mysqli_query($mysqli, $invitedUsersQuery);
        
                    $invitedUserIds = [];
                    while ($row = mysqli_fetch_assoc($invitedUsersResult)) {
                        $invitedUserIds[] = $row["id"];
                    }
        
                    $add_lvl1_num = count($invitedUserIds); // Quantidade de membros diretos adicionados
        
                    if (count($invitedUserIds) > 0) {
                        $invitedUserIdsStr = implode(",", $invitedUserIds);
        
                        // 1. Quantidade de usuários únicos que fizeram pelo menos um depósito
                        $firstDepositQuery = "
                            SELECT COUNT(DISTINCT usuario) as firstDepositCount
                            FROM transacoes
                            WHERE usuario IN ($invitedUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $firstDepositResult = mysqli_query($mysqli, $firstDepositQuery);
                        $firstDepositCount = mysqli_fetch_assoc($firstDepositResult)["firstDepositCount"];
        
                        // 2. Total de depósitos e soma dos valores (apenas nível 1)
                        $depositQuery = "
                            SELECT 
                                COUNT(*) as depositCount, 
                                SUM(valor) as totalDeposits,
                                COUNT(DISTINCT usuario) as uniqueUsers
                            FROM transacoes
                            WHERE usuario IN ($invitedUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);
        
                        // Verificar se os dados foram retornados corretamente
                        $depositCount = isset($depositData["depositCount"]) ? intval($depositData["depositCount"]) : 0;
                        $totalDeposits = isset($depositData["totalDeposits"]) ? floatval($depositData["totalDeposits"]) : 0;
                        $uniqueUsers = isset($depositData["uniqueUsers"]) ? intval($depositData["uniqueUsers"]) : 0;
        
                        // 3. Calcular comissões REAIS geradas pelos depósitos dos indicados diretos
                        $comissaoQuery = "
                            SELECT 
                                SUM(comissao) as total_comissoes_geradas,
                                COUNT(*) as transacoes_com_comissao
                            FROM transacoes
                            WHERE usuario IN ($invitedUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND comissao IS NOT NULL
                            AND comissao > 0
                            AND afiliado_id = $userId
                        ";
                        $comissaoResult = mysqli_query($mysqli, $comissaoQuery);
                        $comissaoData = mysqli_fetch_assoc($comissaoResult);
                        
                        $total_comissoes_geradas = isset($comissaoData['total_comissoes_geradas']) ? floatval($comissaoData['total_comissoes_geradas']) : 0;
                        $transacoes_com_comissao = isset($comissaoData['transacoes_com_comissao']) ? intval($comissaoData['transacoes_com_comissao']) : 0;
        
                        // 4. Calcular dados das últimas 24h para "desempenho"
                        $performance24hQuery = "
                            SELECT 
                                COUNT(*) as deposits_24h,
                                SUM(valor) as volume_24h,
                                SUM(comissao) as comissoes_24h
                            FROM transacoes
                            WHERE usuario IN ($invitedUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND data_hora >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                            AND afiliado_id = $userId
                        ";
                        $performance24hResult = mysqli_query($mysqli, $performance24hQuery);
                        $performance24hData = mysqli_fetch_assoc($performance24hResult);
                        
                        $deposits_24h = isset($performance24hData['deposits_24h']) ? intval($performance24hData['deposits_24h']) : 0;
                        $volume_24h = isset($performance24hData['volume_24h']) ? floatval($performance24hData['volume_24h']) : 0;
                        $comissoes_24h = isset($performance24hData['comissoes_24h']) ? floatval($performance24hData['comissoes_24h']) : 0;
        
                        error_log("[MEMBER_AGENCY_MYDATA] Calculado - Membros: $add_lvl1_num, Depósitos: $depositCount, Volume: R$ $totalDeposits, Comissões: R$ $total_comissoes_geradas");
        
                    } else {
                        // Se não houver usuários convidados, os valores serão zero
                        $firstDepositCount = 0;
                        $depositCount = 0;
                        $totalDeposits = 0.0;
                        $uniqueUsers = 0;
                        $total_comissoes_geradas = 0;
                        $transacoes_com_comissao = 0;
                        $deposits_24h = 0;
                        $volume_24h = 0;
                        $comissoes_24h = 0;
        
                        error_log("[MEMBER_AGENCY_MYDATA] Nenhum usuário indicado encontrado para {$datres['mobile']}");
                    }
        
                    // Construindo a resposta com os valores calculados corretamente
                    $userData = [
                        "status" => true,
                        "data" => [
                            // Dados básicos dos indicados diretos
                            "add_lvl1_num" => $add_lvl1_num,                    // Membros diretos adicionados
                            "first_deposit_count" => $firstDepositCount,        // Usuários únicos que depositaram
                            "deposit_mem_count" => $depositCount,               // Total de depósitos realizados
                            "deposit_amount" => $totalDeposits,                 // Volume total depositado
                            
                            // Dados de desempenho e comissões
                            "valid_bet_amount" => $total_comissoes_geradas,     // Total de comissões geradas (substituindo total_rev)
                            "cg_rebate" => $saldo_afiliados,                    // Saldo atual de comissões disponível
                            
                            // Dados adicionais de performance
                            "commission_transactions" => $transacoes_com_comissao, // Transações que geraram comissão
                            "unique_depositors" => $uniqueUsers,                // Usuários únicos que depositaram
                            
                            // Performance das últimas 24h
                            "performance_24h" => [
                                "deposits" => $deposits_24h,
                                "volume" => $volume_24h,
                                "commissions" => $comissoes_24h
                            ]
                        ],
                        "msg" => null,
                        
                        // Debug info (remover em produção)
                        "debug" => [
                            "user_id" => $userId,
                            "invite_code" => $inviteCode,
                            "user_mobile" => $datres['mobile'],
                            "saldo_afiliados_raw" => $saldo_afiliados,
                            "total_invited_users" => $add_lvl1_num,
                            "calculations" => [
                                "deposits_count" => $depositCount,
                                "deposits_volume" => $totalDeposits,
                                "commissions_generated" => $total_comissoes_geradas,
                                "current_balance" => $saldo_afiliados
                            ]
                        ]
                    ];
        
                    echo json_encode($userData);
        
                } else {
                    error_log("[MEMBER_AGENCY_MYDATA] Usuário não encontrado para token: " . substr($token, 0, 10) . "...");
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário sem efetuar login",
                    ];
                    echo json_encode($response);
                }
            } else {
                error_log("[MEMBER_AGENCY_MYDATA] Token não encontrado ou inválido");
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                ];
                echo json_encode($response);
            }
        }
        // Rota Member/Rebate/Agency/Brief
        if ($requestURI === "/api/member/rebate/agency/brief") {
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );

                // Busca o usuário principal com base no token
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datres = mysqli_fetch_assoc($resp);
                    $inviteCode = $datres["invite_code"];

                    // Busca os usuários convidados pelo usuário principal
                    $invitedUsersQuery = "SELECT id FROM usuarios WHERE invitation_code = '$inviteCode'";
                    $invitedUsersResult = mysqli_query(
                        $mysqli,
                        $invitedUsersQuery
                    );

                    $invitedUserIds = [];
                    while ($row = mysqli_fetch_assoc($invitedUsersResult)) {
                        $invitedUserIds[] = $row["id"];
                    }

                    if (count($invitedUserIds) > 0) {
                        $invitedUserIdsStr = implode(",", $invitedUserIds);

                        // Exemplo: Quantidade de primeiros depósitos pagos (um por cada afiliado)
                        $firstDepositQuery = "
                            SELECT COUNT(DISTINCT usuario) as firstDepositCount
                            FROM transacoes
                            WHERE usuario IN ($invitedUserIdsStr)
                            AND status = 'pago'
                        ";
                        $firstDepositResult = mysqli_query(
                            $mysqli,
                            $firstDepositQuery
                        );
                        $firstDepositCount = mysqli_fetch_assoc(
                            $firstDepositResult
                        )["firstDepositCount"];

                        // Exemplo: Total de depósitos pagos e soma dos valores
                        $depositQuery = "
                            SELECT COUNT(*) as depositCount, SUM(valor) as totalDeposits
                            FROM transacoes
                            WHERE usuario IN ($invitedUserIdsStr)
                            AND status = 'pago'
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);

                        // Verificar se os dados foram retornados corretamente
                        $depositCount = isset($depositData["depositCount"])
                            ? $depositData["depositCount"]
                            : 0;
                        $totalDeposits = isset($depositData["totalDeposits"])
                            ? $depositData["totalDeposits"]
                            : 0;
                    } else {
                        // Se não houver usuários convidados, os valores serão zero
                        $firstDepositCount = 0;
                        $depositCount = 0;
                        $totalDeposits = 0.0;
                    }

                    // Construindo a resposta com os valores zeros como solicitado
                    $userData = [
                        "status" => true,
                        "data" => [
                            "parent_uid" => 0,
                            "paid_amount" => 0,
                            "total_bet_amount" => 0,
                            "total_amount" => 0,
                            "last_paid_amount" => 0,
                            "last_total_amount" => 0,
                            "total_num" => 0,
                            "child1_total_num" => isset(
                                $datres["pessoas_convidadas"]
                            )
                                ? (int) $datres["pessoas_convidadas"]
                                : 0,
                            "child1_total_amount" => 0,
                            "other_total_num" => 0,
                            "other_total_amount" => 0,
                            "net_amount" => 0,
                            "valid_bet_amount" => 0,
                            "bet_num" => 0,
                        ],
                        "msg" => null,
                    ];

                    // Converte o array associativo para JSON
                    echo json_encode($userData);
                } else {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário sem efetuar login",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/History/Save
        if ($requestURI === "/api/member/history/save") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $userId = $datares["id"];

                    // Consultar o histórico atual do usuário
                    $sql = "SELECT historico FROM usuarios WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        $historicoAtual = $result->fetch_assoc()["historico"];

                        // Verifica se já existe histórico
                        if ($historicoAtual) {
                            $historicogay = explode(",", $historicoAtual);
                            $historicogay = array_map("trim", $historicogay);

                            if (!in_array($data["code"], $historicogay)) {
                                // se nao ta no historico, adiciona o novo jogo com virgula
                                $novoHistorico =
                                    $historicoAtual . "," . $data["code"];
                            } else {
                                // se ja tem nao faz nd
                                $novoHistorico = $historicoAtual;
                            }

                            // Se já existe, adiciona o novo código com vírgula
                            //  $novoHistorico = $historicoAtual . ',' . $data['code'];
                        } else {
                            // Se não existe, apenas usa o novo código
                            $novoHistorico = $data["code"];
                        }
                    } else {
                        // Se não houver registro no histórico, apenas adiciona o novo código
                        $novoHistorico = $data["code"];
                    }

                    // Atualizar o histórico do usuário
                    $sqlUpdate = $mysqli->prepare(
                        "UPDATE usuarios SET historico = ? WHERE id = ?"
                    );
                    $sqlUpdate->bind_param("si", $novoHistorico, $userId);
                    if ($sqlUpdate->execute()) {
                        $response = [
                            "status" => true,
                            "data" => "1000",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                        exit();
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Erro ao atualizar histórico.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0, // Indica falha
                        "msg" => "Usuário sem efetuar login", // Mensagem de erro
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Favorites/Save
        if ($requestURI === "/api/member/favorites/save") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $userId = $datares["id"];

                    // Consultar o histórico atual do usuário
                    $sql = "SELECT favoritos FROM usuarios WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        $historicoAtual = $result->fetch_assoc()["favoritos"];

                        // Verifica se já existe histórico
                        if ($historicoAtual) {
                            // Se já existe, adiciona o novo código com vírgula
                            $novoHistorico =
                                $historicoAtual . "," . $data["code"];
                        } else {
                            // Se não existe, apenas usa o novo código
                            $novoHistorico = $data["code"];
                        }
                    } else {
                        // Se não houver registro no histórico, apenas adiciona o novo código
                        $novoHistorico = $data["code"];
                    }

                    // Atualizar o histórico do usuário
                    $sqlUpdate = $mysqli->prepare(
                        "UPDATE usuarios SET favoritos = ? WHERE id = ?"
                    );
                    $sqlUpdate->bind_param("si", $novoHistorico, $userId);
                    if ($sqlUpdate->execute()) {
                        $response = [
                            "status" => true,
                            "data" => "1000",
                            "msg" => null,
                        ];
                        echo json_encode($response);
                        exit();
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Erro ao atualizar histórico.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0, // Indica falha
                        "msg" => "Usuário sem efetuar login", // Mensagem de erro
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Favorites/Remove
        if ($requestURI === "/api/member/favorites/remove") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $userId = $datares["id"];

                    // Consultar os favoritos atuais do usuário
                    $sql = "SELECT favoritos FROM usuarios WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        $favoritosAtuais = $result->fetch_assoc()["favoritos"];

                        // Verifica se existem favoritos
                        if ($favoritosAtuais) {
                            // Transforma a string de favoritos em um array
                            $arrayFavoritos = explode(",", $favoritosAtuais);

                            // Remove o código específico do array
                            $arrayFavoritos = array_filter(
                                $arrayFavoritos,
                                function ($item) use ($data) {
                                    return trim($item) !== trim($data["code"]);
                                }
                            );

                            // Converte o array de volta para string
                            $novosFavoritos = implode(",", $arrayFavoritos);

                            // Atualizar os favoritos do usuário
                            $sqlUpdate = $mysqli->prepare(
                                "UPDATE usuarios SET favoritos = ? WHERE id = ?"
                            );
                            $sqlUpdate->bind_param(
                                "si",
                                $novosFavoritos,
                                $userId
                            );

                            if ($sqlUpdate->execute()) {
                                $response = [
                                    "status" => true,
                                    "data" => "1000",
                                    "msg" => null,
                                ];
                                echo json_encode($response);
                                exit();
                            } else {
                                $response = [
                                    "code" => 0,
                                    "msg" => "Erro ao atualizar favoritos.",
                                ];
                                echo json_encode($response);
                                exit();
                            }
                        } else {
                            // Se não há favoritos, não há nada para remover
                            $response = [
                                "status" => true,
                                "data" => "1000",
                                "msg" => "Nenhum favorito para remover.",
                            ];
                            echo json_encode($response);
                            exit();
                        }
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Erro ao buscar favoritos.",
                        ];
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0, // Indica falha
                        "msg" => "Usuário sem efetuar login", // Mensagem de erro
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Promo/invite/list
        if ($requestURI === "/api/promo/invite/list") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $response = getBoxList($mysqli, $_COOKIE["token_user"]); // A função getBoxList serve para obter a lista de baús disponíveis para um usuário específico, com base no token do usuário.
                echo json_encode($response);
                exit(); // Retornar o resultado da função getBoxList
            } else {
                $response = [
                    "code" => 0, // indica falha
                    "msg" => "Token não fornecido",
                    "time" => time(),
                    "data" => "Você não está logado.",
                ];
                echo json_encode($response);
                exit();
            }
        }
        // ROTA API/MEMBER/SEARCH ( BUSCAR JOGOS )
        if ($requestURI === "/api/member/slot/search") {
            $rotaEncontrada = true;
        
            // Verificando se foi passado um 'keyword' para a pesquisa
            $keyword = isset($data["keyword"]) ? $data["keyword"] : "";
            $provedor = isset($data["pid"]) ? $data["pid"] : 0;
        
            // Variável para armazenar se o usuário está logado
            $usuarioLogado = false;
            $userId = 0;
            $historicoAtual = [];
        
            // Verificar se o usuário está logado (opcional, para favoritos)
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $qry = "SELECT * FROM usuarios WHERE token='" . $_COOKIE["token_user"] . "'";
                $resp = mysqli_query($mysqli, $qry);
        
                if (mysqli_num_rows($resp) > 0) {
                    $usuarioLogado = true;
                    $datares = mysqli_fetch_assoc($resp);
                    $userId = $datares["id"];
        
                    // Consultar o histórico atual do usuário
                    $sql = "SELECT favoritos FROM usuarios WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();
        
                    if ($result && $result->num_rows > 0) {
                        $historicoRow = $result->fetch_assoc();
                        $historicoAtual = !empty($historicoRow["favoritos"])
                            ? explode(",", $historicoRow["favoritos"])
                            : [];
                    }
                }
            }
        
            // SQL para obter os dados dos jogos - CORRIGIDO: adicionado filtro de status
            if ($provedor == 0) {
                // Se pid for igual a 0, consulta sem o WHERE de provider, mas com status = 1
                $sql = "SELECT id, game_code, game_name, provider, banner FROM games WHERE status = 1 AND game_name LIKE ? ORDER BY popular DESC";
            } else {
                // Se pid não for 0, consulta com WHERE de provider e status = 1
                $sql = "SELECT id, game_code, game_name, provider, banner FROM games WHERE status = 1 AND provider = ? AND game_name LIKE ? ORDER BY popular DESC";
            }
        
            // Preparar a consulta SQL
            $stmt = $mysqli->prepare($sql);
        
            // Se keyword for passado, usar LIKE
            $searchTerm = "%" . $keyword . "%";
            if ($provedor == 0) {
                // Caso pid seja 0, não precisamos passar o parâmetro de provider
                $stmt->bind_param("s", $searchTerm);
            } else {
                // Caso pid não seja 0, passamos o provider (agora como string) e o keyword
                $stmt->bind_param("ss", $provedor, $searchTerm); // CORRIGIDO: ambos como string
            }
        
            $stmt->execute();
            $result = $stmt->get_result();
            $games_data = [];
        
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    // Verifica se o jogo está no histórico (apenas se estiver logado)
                    $isFavorite = $usuarioLogado
                        ? (in_array($row["id"], $historicoAtual) ? 1 : 0)
                        : 0;
        
                    $games_data[] = [
                        "id" => $row["id"],
                        "platform_id" => $row["provider"],
                        "en_name" => $row["game_name"],
                        "client_type" => "",
                        "game_type" => "3",
                        "game_id" => $row["id"],
                        "img" => $row["banner"],
                        "is_hot" => 1,
                        "is_new" => 1,
                        "name" => $row["game_name"],
                        "sorting" => 99,
                        "vn_alias" => "Hổ May Mắn",
                        "prefix" => "f51",
                        "game_code" => "",
                        "updated_at" => 0,
                        "updated_name" => "",
                        "currency" => "BRL",
                        "is_recommend" => 1,
                        "maintained" => 1,
                        "min_admission" => 1,
                        "is_lobby" => 0,
                        "hot_sort" => 99,
                        "is_favorites" => $isFavorite,
                    ];
                }
        
                $response = [
                    "status" => true,
                    "data" => [
                        "d" => $games_data,
                        "t" => count($games_data),
                    ],
                ];
            } else {
                $response = [
                    "status" => true,
                    "data" => [
                        "d" => [],
                        "t" => 0,
                    ],
                ];
            }
        
            echo json_encode($response, JSON_UNESCAPED_SLASHES);
        }
        // Rota de member/agency/mypick //
        if ($requestURI === "/api/member/agency/mypick") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );
                
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $agent_id = $datares["id"];
                    $agent_invite_code = $datares["invite_code"];
                    
                    // Buscar número de subordinados
                    $sub_num_qry = "SELECT COUNT(*) as sub_num FROM usuarios WHERE invitation_code = '$agent_invite_code'";
                    $sub_num_resp = mysqli_query($mysqli, $sub_num_qry);
                    $sub_num_data = mysqli_fetch_assoc($sub_num_resp);
                    $sub_num = (int)$sub_num_data["sub_num"];
                    
                    // Calcular total de comissões (water) - considerando 1% do valor apostado
                    $water_qry = "SELECT 
                                COALESCE(SUM(h.bet_money * 0.01), 0) as water 
                                FROM historico_play h 
                                JOIN usuarios u ON h.id_user = u.id 
                                WHERE u.invitation_code = '$agent_invite_code'";
                    $water_resp = mysqli_query($mysqli, $water_qry);
                    $water_data = mysqli_fetch_assoc($water_resp);
                    $water = (float)$water_data["water"];
                    
                    // Calcular total de comissões VIP (vip_upgrade)
                    $vip_upgrade_qry = "SELECT 
                                       COALESCE(SUM(recompensa_vip), 0) as vip_upgrade 
                                       FROM usuarios 
                                       WHERE invitation_code = '$agent_invite_code'";
                    $vip_upgrade_resp = mysqli_query($mysqli, $vip_upgrade_qry);
                    $vip_upgrade_data = mysqli_fetch_assoc($vip_upgrade_resp);
                    $vip_upgrade = (float)$vip_upgrade_data["vip_upgrade"];
                    
                    // Calcular valor total recebido (total_get)
                    $total_get = $water + $vip_upgrade;
                    
                    // Lista de subordinados recentes com suas apostas
                    $recent_subs_qry = "SELECT 
                                      u.id as uid, 
                                      u.mobile as username, 
                                      COALESCE(SUM(h.bet_money), 0) as bet_amount,
                                      u.pessoas_convidadas as sub_count,
                                      UNIX_TIMESTAMP(u.data_cad) as created_at
                                      FROM usuarios u 
                                      LEFT JOIN historico_play h ON u.id = h.id_user
                                      WHERE u.invitation_code = '$agent_invite_code'
                                      GROUP BY u.id
                                      ORDER BY u.data_cad DESC
                                      LIMIT 15";
                    $recent_subs_resp = mysqli_query($mysqli, $recent_subs_qry);
                    
                    $recent_subs_data = [];
                    while ($sub = mysqli_fetch_assoc($recent_subs_resp)) {
                        $recent_subs_data[] = [
                            "username" => $sub["username"],
                            "uid" => $sub["uid"],
                            "level" => 0,
                            "sub_num" => (int)$sub["sub_count"],
                            "water" => (float)$sub["bet_amount"] * 0.01, // Comissão de 1%
                            "vip_upgrade" => 0, // Valor padrão ou calcule se tiver dados específicos
                            "created_at" => (int)$sub["created_at"],
                            "bet_amount" => (float)$sub["bet_amount"]
                        ];
                    }
                    
                    $response = [
                        "status" => true,
                        "data" => [
                            "d" => $recent_subs_data,
                            "t" => $sub_num,
                            "s" => 15,
                            "agg" => [
                                "username" => $datares["mobile"], // Usando "mobile" como username
                                "uid" => $agent_id,
                                "level" => 0,
                                "sub_num" => $sub_num,
                                "water" => $water,
                                "vip_upgrade" => $vip_upgrade,
                                "total_get" => $total_get,
                            ],
                        ],
                        "msg" => null,
                    ];
                    
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota de member/direct/agency/finance //
        if ($requestURI === "/api/member/direct/agency/finance") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );
                
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $agent_id = $datares["id"];
                    $agent_invite_code = $datares["invite_code"];
                    $agent_saldo = (float)$datares["saldo"];
                    
                    // Verificar se foi passado um ID de usuário específico na requisição
                    $target_user_id = null;
                    if (preg_match('/\/api\/member\/direct\/agency\/finance\/(\d+)/', $requestURI, $matches)) {
                        $target_user_id = $matches[1];
                    } elseif (isset($_GET['user_id'])) {
                        $target_user_id = mysqli_real_escape_string($mysqli, $_GET['user_id']);
                    }
                    
                    // Se não foi fornecido um ID específico, mostrar os subordinados diretos
                    if (!$target_user_id) {
                        // Buscar subordinados diretos
                        $subs_qry = "SELECT * FROM usuarios WHERE invitation_code = '$agent_invite_code'";
                        $subs_resp = mysqli_query($mysqli, $subs_qry);
                        
                        $userData = [];
                        $total_dept_amount = 0;
                        $total_deposit_count = 0;
                        $total_first_deposits = 0;
                        
                        while ($sub = mysqli_fetch_assoc($subs_resp)) {
                            $sub_id = $sub["id"];
                            $sub_invite_code = $sub["invite_code"];
                            
                            // Buscar número de subordinados deste subordinado
                            $sub_sub_count_qry = "SELECT COUNT(*) as sub_num FROM usuarios WHERE invitation_code = '$sub_invite_code'";
                            $sub_sub_count_resp = mysqli_query($mysqli, $sub_sub_count_qry);
                            $sub_sub_count_data = mysqli_fetch_assoc($sub_sub_count_resp);
                            $sub_sub_count = (int)$sub_sub_count_data["sub_num"];
                            
                            // Buscar depósitos deste subordinado
                            $sub_deposit_qry = "SELECT 
                                               COALESCE(SUM(valor), 0) as total_deposit,
                                               COUNT(*) as deposit_count
                                               FROM transacoes 
                                               WHERE usuario = '$sub_id' 
                                               AND tipo = 'deposito' 
                                               AND status = 'pago'";
                            $sub_deposit_resp = mysqli_query($mysqli, $sub_deposit_qry);
                            $sub_deposit_data = mysqli_fetch_assoc($sub_deposit_resp);
                            $sub_deposit_amount = (float)$sub_deposit_data["total_deposit"];
                            $sub_deposit_count = (int)$sub_deposit_data["deposit_count"];
                            
                            $total_dept_amount += $sub_deposit_amount;
                            $total_deposit_count += $sub_deposit_count;
                            
                            if ($sub_deposit_count > 0) {
                                $total_first_deposits++;
                            }
                            
                            // Buscar o primeiro depósito deste subordinado
                            $sub_first_deposit_qry = "SELECT MIN(valor) as first_amount 
                                                   FROM transacoes 
                                                   WHERE usuario = '$sub_id' 
                                                   AND tipo = 'deposito' 
                                                   AND status = 'pago'";
                            $sub_first_deposit_resp = mysqli_query($mysqli, $sub_first_deposit_qry);
                            $sub_first_deposit_data = mysqli_fetch_assoc($sub_first_deposit_resp);
                            $sub_first_deposit = (float)$sub_first_deposit_data["first_amount"];
                            
                            // Adicionar ao array de resultados
                            $userData[] = [
                                "username" => $sub["mobile"],
                                "uid" => (string)$sub_id,
                                "sub_num" => $sub_sub_count,
                                "level" => 0,
                                "total_dept_amount" => $sub_deposit_amount,
                                "balance" => (float)$sub["saldo"],
                                "deposit_num" => $sub_deposit_count
                            ];
                        }
                        
                        // Calcular o valor médio do primeiro depósito
                        $first_deposit_avg_qry = "SELECT AVG(first_deposits.first_amount) as first_deposit_avg
                                                FROM (
                                                    SELECT MIN(t.valor) as first_amount
                                                    FROM transacoes t
                                                    JOIN usuarios u ON t.usuario = u.id
                                                    WHERE u.invitation_code = '$agent_invite_code'
                                                    AND t.tipo = 'deposito'
                                                    AND t.status = 'pago'
                                                    GROUP BY t.usuario
                                                ) as first_deposits";
                        $first_deposit_avg_resp = mysqli_query($mysqli, $first_deposit_avg_qry);
                        $first_deposit_avg_data = mysqli_fetch_assoc($first_deposit_avg_resp);
                        $first_deposit_avg = (float)$first_deposit_avg_data["first_deposit_avg"];
                        
                        $response = [
                            "status" => true,
                            "data" => [
                                "d" => $userData,
                                "t" => count($userData),
                                "s" => 15,
                                "agg" => [
                                    "total_dept_amount" => $total_dept_amount,
                                    "first_deposit_amount" => $first_deposit_avg,
                                    "first_deposit_num" => $total_first_deposits,
                                    "deposit_num" => $total_deposit_count
                                ],
                            ],
                            "msg" => null,
                        ];
                    } else {
                        // Mostrar subordinados do usuário específico
                        // Verificar se o usuário alvo está na rede do agente
                        $is_in_network = false;
                        
                        // Caso 1: É o próprio agente
                        if ($target_user_id == $agent_id) {
                            $is_in_network = true;
                        } else {
                            // Caso 2: Verificar se está na rede do agente
                            $current_id = $target_user_id;
                            $max_depth = 10; // Limitar a profundidade para evitar loops
                            
                            for ($i = 0; $i < $max_depth; $i++) {
                                $invitation_code_qry = "SELECT invitation_code FROM usuarios WHERE id = '$current_id'";
                                $invitation_code_resp = mysqli_query($mysqli, $invitation_code_qry);
                                
                                if (mysqli_num_rows($invitation_code_resp) > 0) {
                                    $invitation_code_data = mysqli_fetch_assoc($invitation_code_resp);
                                    $invitation_code = $invitation_code_data["invitation_code"];
                                    
                                    if (!$invitation_code) {
                                        // Chegou ao topo da cadeia
                                        break;
                                    }
                                    
                                    // Buscar o ID do usuário que tem esse código de convite
                                    $inviter_qry = "SELECT id FROM usuarios WHERE invite_code = '$invitation_code'";
                                    $inviter_resp = mysqli_query($mysqli, $inviter_qry);
                                    
                                    if (mysqli_num_rows($inviter_resp) > 0) {
                                        $inviter_data = mysqli_fetch_assoc($inviter_resp);
                                        $inviter_id = $inviter_data["id"];
                                        
                                        if ($inviter_id == $agent_id) {
                                            // Encontrou o agente na cadeia
                                            $is_in_network = true;
                                            break;
                                        }
                                        
                                        // Continuar subindo na cadeia
                                        $current_id = $inviter_id;
                                    } else {
                                        break;
                                    }
                                } else {
                                    break;
                                }
                            }
                        }
                        
                        if (!$is_in_network) {
                            $response = [
                                "status" => false,
                                "data" => null,
                                "msg" => "Usuário não está na sua rede.",
                            ];
                            echo json_encode($response);
                            exit();
                        }
                        
                        // Buscar informações do usuário alvo
                        $target_user_qry = "SELECT * FROM usuarios WHERE id = '$target_user_id'";
                        $target_user_resp = mysqli_query($mysqli, $target_user_qry);
                        
                        if (mysqli_num_rows($target_user_resp) > 0) {
                            $target_user = mysqli_fetch_assoc($target_user_resp);
                            $target_invite_code = $target_user["invite_code"];
                            
                            // Buscar subordinados do usuário alvo
                            $target_subs_qry = "SELECT * FROM usuarios WHERE invitation_code = '$target_invite_code'";
                            $target_subs_resp = mysqli_query($mysqli, $target_subs_qry);
                            
                            $userData = [];
                            $total_dept_amount = 0;
                            $total_deposit_count = 0;
                            $total_first_deposits = 0;
                            
                            while ($sub = mysqli_fetch_assoc($target_subs_resp)) {
                                $sub_id = $sub["id"];
                                $sub_invite_code = $sub["invite_code"];
                                
                                // Buscar número de subordinados deste subordinado
                                $sub_sub_count_qry = "SELECT COUNT(*) as sub_num FROM usuarios WHERE invitation_code = '$sub_invite_code'";
                                $sub_sub_count_resp = mysqli_query($mysqli, $sub_sub_count_qry);
                                $sub_sub_count_data = mysqli_fetch_assoc($sub_sub_count_resp);
                                $sub_sub_count = (int)$sub_sub_count_data["sub_num"];
                                
                                // Buscar depósitos deste subordinado
                                $sub_deposit_qry = "SELECT 
                                                   COALESCE(SUM(valor), 0) as total_deposit,
                                                   COUNT(*) as deposit_count
                                                   FROM transacoes 
                                                   WHERE usuario = '$sub_id' 
                                                   AND tipo = 'deposito' 
                                                   AND status = 'pago'";
                                $sub_deposit_resp = mysqli_query($mysqli, $sub_deposit_qry);
                                $sub_deposit_data = mysqli_fetch_assoc($sub_deposit_resp);
                                $sub_deposit_amount = (float)$sub_deposit_data["total_deposit"];
                                $sub_deposit_count = (int)$sub_deposit_data["deposit_count"];
                                
                                $total_dept_amount += $sub_deposit_amount;
                                $total_deposit_count += $sub_deposit_count;
                                
                                if ($sub_deposit_count > 0) {
                                    $total_first_deposits++;
                                }
                                
                                // Adicionar ao array de resultados
                                $userData[] = [
                                    "username" => $sub["mobile"],
                                    "uid" => (string)$sub_id,
                                    "sub_num" => $sub_sub_count,
                                    "level" => 0,
                                    "total_dept_amount" => $sub_deposit_amount,
                                    "balance" => (float)$sub["saldo"],
                                    "deposit_num" => $sub_deposit_count
                                ];
                            }
                            
                            // Calcular o valor médio do primeiro depósito
                            $first_deposit_avg_qry = "SELECT AVG(first_deposits.first_amount) as first_deposit_avg
                                                    FROM (
                                                        SELECT MIN(t.valor) as first_amount
                                                        FROM transacoes t
                                                        JOIN usuarios u ON t.usuario = u.id
                                                        WHERE u.invitation_code = '$target_invite_code'
                                                        AND t.tipo = 'deposito'
                                                        AND t.status = 'pago'
                                                        GROUP BY t.usuario
                                                    ) as first_deposits";
                            $first_deposit_avg_resp = mysqli_query($mysqli, $first_deposit_avg_qry);
                            $first_deposit_avg_data = mysqli_fetch_assoc($first_deposit_avg_resp);
                            $first_deposit_avg = (float)$first_deposit_avg_data["first_deposit_avg"];
                            
                            $response = [
                                "status" => true,
                                "data" => [
                                    "d" => $userData,
                                    "t" => count($userData),
                                    "s" => 15,
                                    "agg" => [
                                        "total_dept_amount" => $total_dept_amount,
                                        "first_deposit_amount" => $first_deposit_avg,
                                        "first_deposit_num" => $total_first_deposits,
                                        "deposit_num" => $total_deposit_count
                                    ],
                                ],
                                "msg" => null,
                            ];
                        } else {
                            $response = [
                                "status" => false,
                                "data" => null,
                                "msg" => "Usuário não encontrado.",
                            ];
                        }
                    }
                    
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota de member/direct/agency/bet //
        if ($requestURI === "/api/member/direct/agency/bet") {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                
                // Verificar se foi passado um ID de usuário específico na requisição
                // Extrair o ID da URL caso esteja no formato "/api/member/direct/agency/bet/928375261"
                $target_user_id = null;
                if (preg_match('/\/api\/member\/direct\/agency\/bet\/(\d+)/', $requestURI, $matches)) {
                    $target_user_id = $matches[1];
                } elseif (isset($_GET['user_id'])) {
                    $target_user_id = mysqli_real_escape_string($mysqli, $_GET['user_id']);
                }
                
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $agent_id = $datares["id"];
                    $agent_invite_code = $datares["invite_code"];
                    
                    // Definir o código de convite a ser usado na busca
                    $search_invite_code = $agent_invite_code;
                    
                    // Se foi fornecido um ID específico, usar o código de convite desse usuário
                    if ($target_user_id) {
                        $user_invite_code_qry = "SELECT invite_code FROM usuarios WHERE id = '$target_user_id'";
                        $user_invite_code_resp = mysqli_query($mysqli, $user_invite_code_qry);
                        
                        if (mysqli_num_rows($user_invite_code_resp) > 0) {
                            $user_invite_code_data = mysqli_fetch_assoc($user_invite_code_resp);
                            $search_invite_code = $user_invite_code_data["invite_code"];
                            
                            // Verificar se este usuário está na rede do agente
                            $is_in_network = false;
                            
                            // Caso 1: É o próprio agente
                            if ($target_user_id == $agent_id) {
                                $is_in_network = true;
                            } else {
                                // Caso 2: É um subordinado direto ou indireto
                                $current_id = $target_user_id;
                                $max_depth = 10; // Limitar a profundidade para evitar loops
                                
                                for ($i = 0; $i < $max_depth; $i++) {
                                    $invitation_code_qry = "SELECT invitation_code FROM usuarios WHERE id = '$current_id'";
                                    $invitation_code_resp = mysqli_query($mysqli, $invitation_code_qry);
                                    
                                    if (mysqli_num_rows($invitation_code_resp) > 0) {
                                        $invitation_code_data = mysqli_fetch_assoc($invitation_code_resp);
                                        $invitation_code = $invitation_code_data["invitation_code"];
                                        
                                        if (!$invitation_code) {
                                            // Chegou ao topo da cadeia
                                            break;
                                        }
                                        
                                        // Buscar o ID do usuário que tem esse código de convite
                                        $inviter_qry = "SELECT id FROM usuarios WHERE invite_code = '$invitation_code'";
                                        $inviter_resp = mysqli_query($mysqli, $inviter_qry);
                                        
                                        if (mysqli_num_rows($inviter_resp) > 0) {
                                            $inviter_data = mysqli_fetch_assoc($inviter_resp);
                                            $inviter_id = $inviter_data["id"];
                                            
                                            if ($inviter_id == $agent_id) {
                                                // Encontrou o agente na cadeia
                                                $is_in_network = true;
                                                break;
                                            }
                                            
                                            // Continuar subindo na cadeia
                                            $current_id = $inviter_id;
                                        } else {
                                            break;
                                        }
                                    } else {
                                        break;
                                    }
                                }
                            }
                            
                            // Se não estiver na rede do agente, usar o código do agente
                            if (!$is_in_network) {
                                $search_invite_code = $agent_invite_code;
                            }
                        }
                    }
                    
                    // Buscar usuários com esse código de convite
                    $invited_users_qry = "SELECT * FROM usuarios WHERE invitation_code = '$search_invite_code'";
                    $invited_users_resp = mysqli_query($mysqli, $invited_users_qry);
                    
                    $userData = [];
                    $total_valid_bet_amount = 0;
                    $total_users = 0;
                    
                    // Debug: Registrar consulta e resultados
                    error_log("Query: $invited_users_qry");
                    error_log("Results: " . mysqli_num_rows($invited_users_resp));
                    
                    // Processar cada usuário convidado
                    while ($user = mysqli_fetch_assoc($invited_users_resp)) {
                        $user_id = $user["id"];
                        $total_users++;
                        
                        // Buscar informações de apostas do usuário
                        $bet_qry = "SELECT 
                            COUNT(*) as bet_num,
                            COALESCE(SUM(bet_money), 0) as valid_bet_amount
                            FROM historico_play 
                            WHERE id_user = '$user_id'";
                        
                        $bet_resp = mysqli_query($mysqli, $bet_qry);
                        $bet_data = mysqli_fetch_assoc($bet_resp);
                        
                        $valid_bet_amount = (float)$bet_data["valid_bet_amount"];
                        $total_valid_bet_amount += $valid_bet_amount;
                        
                        // Adicionar este usuário ao array de resultados
                        $userData[] = [
                            "username" => $user["mobile"], // Usando "mobile" como username
                            "uid" => $user["id"],
                            "level" => 0,
                            "bet_num" => (int)$bet_data["bet_num"],
                            "valid_bet_amount" => $valid_bet_amount,
                            "sub_num" => (int)$user["pessoas_convidadas"]
                        ];
                        
                        // Debug: Registrar detalhes do usuário
                        error_log("User: " . $user["mobile"] . ", ID: " . $user["id"] . ", Sub_num: " . $user["pessoas_convidadas"]);
                    }
                    
                    // Se não houver convidados, retornar array vazio
                    if (empty($userData)) {
                        $response = [
                            "status" => true,
                            "data" => [
                                "d" => [],
                                "t" => 0,
                                "s" => 15,
                                "agg" => [
                                    "valid_bet_amount" => 0,
                                    "total_valid_bet_amount" => 0,
                                    "other_valid_bet_amount" => 0,
                                ],
                            ],
                            "msg" => null,
                        ];
                    } else {
                        // Calcular valores agregados
                        $all_users_bet_qry = "SELECT COALESCE(SUM(bet_money), 0) as all_bet FROM historico_play";
                        $all_users_bet_resp = mysqli_query($mysqli, $all_users_bet_qry);
                        $all_users_bet_data = mysqli_fetch_assoc($all_users_bet_resp);
                        
                        $other_valid_bet_amount = (float)$all_users_bet_data["all_bet"] - $total_valid_bet_amount;
                        
                        $response = [
                            "status" => true,
                            "data" => [
                                "d" => $userData,
                                "t" => $total_users,
                                "s" => 15,
                                "agg" => [
                                    "valid_bet_amount" => $total_valid_bet_amount,
                                    "total_valid_bet_amount" => $total_valid_bet_amount,
                                    "other_valid_bet_amount" => $other_valid_bet_amount,
                                ],
                            ],
                            "msg" => null,
                        ];
                    }
                    
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Direct/Agency/State
        if ($requestURI === "/api/member/direct/agency/state") {
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $rotaEncontrada = true; // Rota encontrada
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
        
                // Busca o usuário principal com base no token
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
        
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $agent_id = $datares["id"];
                    
                    // Atualizar a atividade do agente
                    updateUserActivity($mysqli, $agent_id);
                    
                    $invite_code = $datares["invite_code"];
                    
                    // Verificar se foi passado um ID de usuário específico na requisição
                    $target_user_id = null;
                    if (preg_match('/\/api\/member\/direct\/agency\/state\/(\d+)/', $requestURI, $matches)) {
                        $target_user_id = $matches[1];
                    } elseif (isset($_GET['user_id'])) {
                        $target_user_id = mysqli_real_escape_string($mysqli, $_GET['user_id']);
                    }
                    
                    // Determine which invite_code to use
                    $search_invite_code = $invite_code;
                    
                    // If target_user_id is provided, check if it's in the agent's network and use its invite_code
                    if ($target_user_id) {
                        $is_in_network = false;
                        
                        // Case 1: It's the agent
                        if ($target_user_id == $agent_id) {
                            $is_in_network = true;
                        } else {
                            // Case 2: Check if it's in the agent's network
                            $current_id = $target_user_id;
                            $max_depth = 10; // Limit depth to avoid infinite loops
                            
                            for ($i = 0; $i < $max_depth; $i++) {
                                $invitation_code_qry = "SELECT invitation_code FROM usuarios WHERE id = '$current_id'";
                                $invitation_code_resp = mysqli_query($mysqli, $invitation_code_qry);
                                
                                if (mysqli_num_rows($invitation_code_resp) > 0) {
                                    $invitation_code_data = mysqli_fetch_assoc($invitation_code_resp);
                                    $invitation_code = $invitation_code_data["invitation_code"];
                                    
                                    if (!$invitation_code) {
                                        // Reached the top of the chain
                                        break;
                                    }
                                    
                                    $inviter_qry = "SELECT id FROM usuarios WHERE invite_code = '$invitation_code'";
                                    $inviter_resp = mysqli_query($mysqli, $inviter_qry);
                                    
                                    if (mysqli_num_rows($inviter_resp) > 0) {
                                        $inviter_data = mysqli_fetch_assoc($inviter_resp);
                                        $inviter_id = $inviter_data["id"];
                                        
                                        if ($inviter_id == $agent_id) {
                                            // Found the agent in the chain
                                            $is_in_network = true;
                                            break;
                                        }
                                        
                                        $current_id = $inviter_id;
                                    } else {
                                        break;
                                    }
                                } else {
                                    break;
                                }
                            }
                        }
                        
                        if ($is_in_network) {
                            $target_user_qry = "SELECT invite_code FROM usuarios WHERE id = '$target_user_id'";
                            $target_user_resp = mysqli_query($mysqli, $target_user_qry);
                            
                            if (mysqli_num_rows($target_user_resp) > 0) {
                                $target_user_data = mysqli_fetch_assoc($target_user_resp);
                                $search_invite_code = $target_user_data["invite_code"];
                            }
                        }
                    }
        
                    // Busca os usuários convidados pelo usuário de referência
                    $invited_users_qry = "SELECT u.*, 
                                        IFNULL(a.last_activity, u.data_cad) as last_activity
                                        FROM usuarios u
                                        LEFT JOIN user_activity a ON u.id = a.user_id
                                        WHERE u.invitation_code = '$search_invite_code'";
                    $invited_users_resp = mysqli_query($mysqli, $invited_users_qry);
        
                    $user_data = [];
                    $invited_user_ids = [];
                    $total_reg_num = 0;
                    
                    // Define o limite de tempo para considerar um usuário online (15 minutos = 900 segundos)
                    $online_threshold = time() - 900;
                    
                    // Processar cada usuário convidado
                    while ($user = mysqli_fetch_assoc($invited_users_resp)) {
                        $user_id = $user["id"];
                        $invited_user_ids[] = $user_id;
                        $total_reg_num++;
                        
                        $sub_num = (int)$user["pessoas_convidadas"]; 
                        
                        // Verificar status online/offline
                        $last_activity_time = strtotime($user["last_activity"]);
                        $is_online = ($last_activity_time > $online_threshold) ? 1 : 0;
                        $online_status = $is_online ? "Online" : "Offline";
                        
                        // Buscar último login e data de cadastro
                        $last_login_at = $last_activity_time;
                        $created_at = strtotime($user["data_cad"]);
                        
                        // Buscar depósitos do usuário
                        $deposit_qry = "SELECT 
                                     COUNT(*) as deposit_count,
                                     SUM(valor) as total_deposit
                                     FROM transacoes 
                                     WHERE usuario = '$user_id' 
                                     AND tipo = 'deposito' 
                                     AND status = 'pago'";
                        $deposit_resp = mysqli_query($mysqli, $deposit_qry);
                        $deposit_data = mysqli_fetch_assoc($deposit_resp);
                        $total_deposit = (float)($deposit_data["total_deposit"] ?? 0);
                        
                        // Buscar primeiro depósito
                        $first_deposit_qry = "SELECT valor, data_hora 
                                         FROM transacoes 
                                         WHERE usuario = '$user_id' 
                                         AND tipo = 'deposito' 
                                         AND status = 'pago'
                                         ORDER BY data_hora ASC
                                         LIMIT 1";
                        $first_deposit_resp = mysqli_query($mysqli, $first_deposit_qry);
                        $first_deposit = 0;
                        $first_deposit_amount = 0;
                        
                        if (mysqli_num_rows($first_deposit_resp) > 0) {
                            $first_deposit_data = mysqli_fetch_assoc($first_deposit_resp);
                            $first_deposit = 1;
                            $first_deposit_amount = (float)$first_deposit_data["valor"];
                        }
                        
                        // Buscar apostas válidas
                        $valid_bet_qry = "SELECT COALESCE(SUM(bet_money), 0) as valid_bet_amount 
                                     FROM historico_play 
                                     WHERE id_user = '$user_id'";
                        $valid_bet_resp = mysqli_query($mysqli, $valid_bet_qry);
                        $valid_bet_data = mysqli_fetch_assoc($valid_bet_resp);
                        $valid_bet_amount = (float)($valid_bet_data["valid_bet_amount"] ?? 0);
                        
                        // Adicionar este usuário ao array de resultados
                        $user_data[] = [
                            "username" => $user["mobile"],
                            "uid" => (string)$user_id,
                            "level" => 0,
                            "sub_num" => $sub_num,
                            "state" => 1, // Assumindo que 1 = ativo (normal)
                            "online" => $is_online,
                            "online_status" => $online_status, // Campo adicional para texto descritivo
                            "created_at" => $created_at,
                            "last_login_at" => $last_login_at,
                            "first_deposit" => $first_deposit,
                            "first_deposit_amount" => $first_deposit_amount,
                            "total_dept_amount" => $total_deposit,
                            "valid_bet_amount" => $valid_bet_amount
                        ];
                    }
        
                    // Inicializa os contadores agregados
                    $deposit_count = 0;
                    $first_deposit_count = 0;
                    $first_deposit_total = 0;
                    $total_deposit_amount = 0;
                    $total_valid_bet_amount = 0;
        
                    if (count($invited_user_ids) > 0) {
                        $invited_user_ids_str = implode(",", $invited_user_ids);
        
                        // Contagem de depósitos e valor total
                        $deposit_qry = "SELECT COUNT(*) as deposit_count, COALESCE(SUM(valor), 0) as total_deposits 
                                      FROM transacoes 
                                      WHERE usuario IN ($invited_user_ids_str) 
                                      AND tipo = 'deposito' 
                                      AND status = 'pago'";
                        $deposit_resp = mysqli_query($mysqli, $deposit_qry);
                        
                        if ($deposit_resp && mysqli_num_rows($deposit_resp) > 0) {
                            $deposit_data = mysqli_fetch_assoc($deposit_resp);
                            $deposit_count = (int)$deposit_data["deposit_count"];
                            $total_deposit_amount = (float)$deposit_data["total_deposits"];
                        }
        
                        // Contagem de primeiros depósitos
                        $first_deposit_qry = "SELECT COUNT(DISTINCT usuario) as first_deposit_count, 
                                            COALESCE(SUM(first_deposit_amount), 0) as first_deposit_total
                                            FROM (
                                                SELECT usuario, MIN(valor) as first_deposit_amount
                                                FROM transacoes 
                                                WHERE usuario IN ($invited_user_ids_str) 
                                                AND tipo = 'deposito' 
                                                AND status = 'pago'
                                                GROUP BY usuario
                                            ) AS t";
                        $first_deposit_resp = mysqli_query($mysqli, $first_deposit_qry);
                        
                        if ($first_deposit_resp && mysqli_num_rows($first_deposit_resp) > 0) {
                            $first_deposit_data = mysqli_fetch_assoc($first_deposit_resp);
                            $first_deposit_count = (int)$first_deposit_data["first_deposit_count"];
                            $first_deposit_total = (float)$first_deposit_data["first_deposit_total"];
                        }
        
                        // Soma total de apostas válidas
                        $valid_bet_qry = "SELECT COALESCE(SUM(bet_money), 0) as total_bet 
                                       FROM historico_play 
                                       WHERE id_user IN ($invited_user_ids_str)";
                        $valid_bet_resp = mysqli_query($mysqli, $valid_bet_qry);
                        
                        if ($valid_bet_resp && mysqli_num_rows($valid_bet_resp) > 0) {
                            $valid_bet_data = mysqli_fetch_assoc($valid_bet_resp);
                            $total_valid_bet_amount = (float)$valid_bet_data["total_bet"];
                        }
                    }
        
                    // Prepara a resposta com os dados dos usuários e dados agregados
                    $response = [
                        "status" => true,
                        "data" => [
                            "d" => $user_data,
                            "t" => count($user_data),
                            "s" => 15,
                            "agg" => [
                                "reg_num" => $total_reg_num,
                                "deposit_num" => $deposit_count,
                                "first_deposit_num" => $first_deposit_count,
                                "first_deposit_amount" => $first_deposit_total,
                                "total_dept_amount" => $total_deposit_amount,
                                "valid_bet_amount" => $total_valid_bet_amount
                            ],
                        ],
                        "msg" => null,
                    ];
        
                    echo json_encode($response);
                    exit();
                } else {
                    echo json_encode([
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário sem efetuar login",
                    ]);
                    exit();
                }
            } else {
                echo json_encode([
                    "status" => false,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                ]);
                exit();
            }
        }

        // Rota Member/Agency/MyBet - Versão Completa
        if ($requestURI === "/api/member/agency/mybet") {
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $rotaEncontrada = true; // Rota encontrada
                
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $inviteCode = $datares["invite_code"];
                    $userId = $datares["id"];
                    
                    error_log("[MEMBER_AGENCY_MYBET] Processando dados para usuário: {$datares['mobile']}, ID: $userId");
                    
                    // Função recursiva para buscar todos os níveis de indicados
                    function getDownlineUsers($mysqli, $inviteCode, $level = 1, $maxLevel = 10) {
                        $downlineUsers = [];
                        
                        // Busca usuários diretos deste invite_code
                        $query = "SELECT id, invite_code, mobile FROM usuarios WHERE invitation_code = '$inviteCode'";
                        $result = mysqli_query($mysqli, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)) {
                            $downlineUsers[] = [
                                'id' => $row['id'],
                                'level' => $level,
                                'invite_code' => $row['invite_code'],
                                'mobile' => $row['mobile']
                            ];
                            
                            // Se não atingiu o nível máximo, busca os indicados deste usuário
                            if ($level < $maxLevel) {
                                $subDownline = getDownlineUsers($mysqli, $row['invite_code'], $level + 1, $maxLevel);
                                $downlineUsers = array_merge($downlineUsers, $subDownline);
                            }
                        }
                        
                        return $downlineUsers;
                    }
                    
                    // Busca todos os usuários da downline
                    $allDownlineUsers = getDownlineUsers($mysqli, $inviteCode);
                    
                    // Separar usuários por nível
                    $level1Users = [];
                    $otherLevelUsers = [];
                    
                    foreach ($allDownlineUsers as $user) {
                        if ($user['level'] == 1) {
                            $level1Users[] = $user['id'];
                        } else {
                            $otherLevelUsers[] = $user['id'];
                        }
                    }
                    
                    // Inicializar variáveis
                    $child_lvl1_validbet = 0;
                    $child_other_validbet = 0;
                    $child_validbet = 0;
                    $rendimento_total = 0;
                    
                    error_log("[MEMBER_AGENCY_MYBET] Encontrados - Nível 1: " . count($level1Users) . ", Outros níveis: " . count($otherLevelUsers));
                    
                    // Calcular depósitos do nível 1
                    if (count($level1Users) > 0) {
                        $level1UserIdsStr = implode(',', $level1Users);
                        
                        $depositQuery = "
                            SELECT 
                                SUM(valor) as totalDeposits,
                                COUNT(*) as depositCount
                            FROM transacoes
                            WHERE usuario IN ($level1UserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);
                        
                        $child_lvl1_validbet = isset($depositData['totalDeposits']) ? floatval($depositData['totalDeposits']) : 0;
                        
                        error_log("[MEMBER_AGENCY_MYBET] Depósitos nível 1: R$ {$child_lvl1_validbet}");
                    }
                    
                    // Calcular depósitos dos outros níveis
                    if (count($otherLevelUsers) > 0) {
                        $otherLevelUserIdsStr = implode(',', $otherLevelUsers);
                        
                        $depositQuery = "
                            SELECT 
                                SUM(valor) as totalDeposits,
                                COUNT(*) as depositCount
                            FROM transacoes
                            WHERE usuario IN ($otherLevelUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                        ";
                        $depositResult = mysqli_query($mysqli, $depositQuery);
                        $depositData = mysqli_fetch_assoc($depositResult);
                        
                        $child_other_validbet = isset($depositData['totalDeposits']) ? floatval($depositData['totalDeposits']) : 0;
                        
                        error_log("[MEMBER_AGENCY_MYBET] Depósitos outros níveis: R$ {$child_other_validbet}");
                    }
                    
                    // Total geral de depósitos
                    $child_validbet = $child_lvl1_validbet + $child_other_validbet;
                    
                    // Calcular rendimento total (comissões geradas por toda a rede)
                    if (count($allDownlineUsers) > 0) {
                        $allUserIds = array_column($allDownlineUsers, 'id');
                        $allUserIdsStr = implode(',', $allUserIds);
                        
                        $rendimentoQuery = "
                            SELECT 
                                SUM(comissao) as total_comissoes,
                                COUNT(*) as transacoes_com_comissao
                            FROM transacoes
                            WHERE usuario IN ($allUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND comissao IS NOT NULL
                            AND comissao > 0
                            AND afiliado_id = $userId
                        ";
                        $rendimentoResult = mysqli_query($mysqli, $rendimentoQuery);
                        $rendimentoData = mysqli_fetch_assoc($rendimentoResult);
                        
                        $rendimento_total = isset($rendimentoData['total_comissoes']) ? floatval($rendimentoData['total_comissoes']) : 0;
                        
                        error_log("[MEMBER_AGENCY_MYBET] Rendimento total (comissões): R$ {$rendimento_total}");
                    }
                    
                    // Calcular timestamp atual para report_time
                    $report_time = time();
                    
                    // Construindo a resposta
                    $response = [
                        "status" => true,
                        "data" => [
                            "d" => null,  // Dados detalhados (null por enquanto)
                            "t" => count($allDownlineUsers),  // Total de usuários na rede
                            "s" => 0,     // Status/Summary (deixar 0 por compatibilidade)
                            "agg" => [
                                "child_validbet" => $child_validbet,          // Total geral de depósitos (N1 + N2+)
                                "child_lvl1_validbet" => $child_lvl1_validbet, // Depósitos do nível 1 (D.Direto)
                                "child_other_validbet" => $child_other_validbet, // Depósitos dos outros níveis (D.dos Outros)
                                "report_time" => $report_time,                // Timestamp do relatório
                                
                                // Dados adicionais de rendimento
                                "rendimento_total" => $rendimento_total,      // Total de comissões geradas
                                "saldo_disponivel" => floatval($datares['saldo_afiliados']), // Saldo atual disponível
                                
                                // Estatísticas extras
                                "usuarios_nivel1" => count($level1Users),
                                "usuarios_outros_niveis" => count($otherLevelUsers),
                                "usuarios_total" => count($allDownlineUsers)
                            ],
                        ],
                        "msg" => null,
                        
                        // Debug info (remover em produção)
                        "debug" => [
                            "user_id" => $userId,
                            "invite_code" => $inviteCode,
                            "user_mobile" => $datares['mobile'],
                            "calculations" => [
                                "level1_deposits" => $child_lvl1_validbet,
                                "other_levels_deposits" => $child_other_validbet,
                                "total_deposits" => $child_validbet,
                                "total_commissions" => $rendimento_total,
                                "current_balance" => $datares['saldo_afiliados']
                            ],
                            "network_structure" => [
                                "level1_users_count" => count($level1Users),
                                "other_levels_users_count" => count($otherLevelUsers),
                                "total_network_size" => count($allDownlineUsers)
                            ]
                        ]
                    ];
                    
                    error_log("[MEMBER_AGENCY_MYBET] Resposta gerada - Total: R$ {$child_validbet}, Nível 1: R$ {$child_lvl1_validbet}, Outros: R$ {$child_other_validbet}, Rendimento: R$ {$rendimento_total}");
                    
                    echo json_encode($response);
                    
                } else {
                    error_log("[MEMBER_AGENCY_MYBET] Usuário não encontrado para token");
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                }
            } else {
                error_log("[MEMBER_AGENCY_MYBET] Token não encontrado ou inválido");
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
            }
        }

        // Rota promo/invite/record/detail
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/promo/invite/record/detail"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada

                // Obter o token do usuário
                $token_user = $_COOKIE["token_user"];

                // Consultar o banco de dados para obter os dados do usuário associado ao token
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $token_user);
                $stmt->execute();
                $result_user = $stmt->get_result();

                if ($result_user->num_rows > 0) {
                    $datres = $result_user->fetch_assoc();
                    $inviteCode = $datres["invite_code"];

                    // Busca os usuários convidados pelo usuário principal
                    $invitedUsersQuery =
                        "SELECT id FROM usuarios WHERE invitation_code = ?";
                    $stmt = $mysqli->prepare($invitedUsersQuery);
                    $stmt->bind_param("s", $inviteCode);
                    $stmt->execute();
                    $invitedUsersResult = $stmt->get_result();

                    $invitedUserIds = [];
                    while ($row = $invitedUsersResult->fetch_assoc()) {
                        $invitedUserIds[] = $row["id"];
                    }

                    // Consulta para obter os usuários que entraram pelo invite_code do usuário autenticado
                    $qry_subs =
                        "SELECT * FROM usuarios WHERE invitation_code = ?";
                    $stmt = $mysqli->prepare($qry_subs);
                    $stmt->bind_param("s", $inviteCode);
                    $stmt->execute();
                    $resp_subs = $stmt->get_result();

                    $sub_users = [];
                    while ($sub = $resp_subs->fetch_assoc()) {
                        // Buscar o primeiro depósito do usuário convidado
                        $firstDepositQuery = "
                            SELECT valor 
                            FROM transacoes 
                            WHERE usuario = ? AND status = 'pago' 
                            ORDER BY data_hora ASC 
                            LIMIT 1
                        ";
                        $stmt_deposit = $mysqli->prepare($firstDepositQuery);
                        $stmt_deposit->bind_param("i", $sub["id"]);
                        $stmt_deposit->execute();
                        $firstDepositResult = $stmt_deposit->get_result();
                        $firstDepositData = $firstDepositResult->fetch_assoc();
                        $firstDepositAmount = isset($firstDepositData["valor"])
                            ? $firstDepositData["valor"]
                            : "0.00";

                        // Buscar o total de apostas do usuário convidado
                        $totalBetQuery = "
                            SELECT SUM(bet_money) as totalBet
                            FROM historico_play
                            WHERE id_user = ?
                        ";
                        $stmt_bet = $mysqli->prepare($totalBetQuery);
                        $stmt_bet->bind_param("i", $sub["id"]);
                        $stmt_bet->execute();
                        $totalBetResult = $stmt_bet->get_result();
                        $totalBetData = $totalBetResult->fetch_assoc();
                        $totalBetAmount = isset($totalBetData["totalBet"])
                            ? $totalBetData["totalBet"]
                            : "0.00";

                        $createdAt = date(
                            "Y-m-d H:i:s",
                            strtotime($sub["data_cad"])
                        );

                        $sub_users[] = [
                            "username" => $sub["id"],
                            "level" => 0,
                            "money" => "0.00",
                            "bet_amount" => $totalBetAmount,
                            "deposit_amount" => $firstDepositAmount,
                            "is_recharge" => 0,
                            "is_good" => 0,
                            "created_at" => $createdAt,
                        ];
                    }

                    if (count($invitedUserIds) > 0) {
                        // Preparar a lista de IDs para consulta IN
                        $placeholders =
                            str_repeat("?,", count($invitedUserIds) - 1) . "?";

                        // Exemplo: Quantidade de primeiros depósitos pagos (um por cada afiliado)
                        $firstDepositQuery = "
                            SELECT COUNT(DISTINCT usuario) as firstDepositCount
                            FROM transacoes
                            WHERE usuario IN ($placeholders)
                            AND status = 'pago'
                        ";
                        $stmt_first = $mysqli->prepare($firstDepositQuery);

                        // Definir os parâmetros dinâmicos para bind_param
                        $types = str_repeat("i", count($invitedUserIds));
                        $stmt_first->bind_param($types, ...$invitedUserIds);
                        $stmt_first->execute();
                        $firstDepositResult = $stmt_first->get_result();
                        $firstDepositData = $firstDepositResult->fetch_assoc();
                        $firstDepositCount =
                            $firstDepositData["firstDepositCount"];

                        // Exemplo: Total de depósitos pagos e soma dos valores
                        $depositQuery = "
                            SELECT COUNT(*) as depositCount, SUM(valor) as totalDeposits
                            FROM transacoes
                            WHERE usuario IN ($placeholders)
                            AND status = 'pago'
                        ";
                        $stmt_deposit = $mysqli->prepare($depositQuery);
                        $stmt_deposit->bind_param($types, ...$invitedUserIds);
                        $stmt_deposit->execute();
                        $depositResult = $stmt_deposit->get_result();
                        $depositData = $depositResult->fetch_assoc();

                        // Verificar se os dados foram retornados corretamente
                        $depositCount = isset($depositData["depositCount"])
                            ? $depositData["depositCount"]
                            : 0;
                        $totalDeposits = isset($depositData["totalDeposits"])
                            ? $depositData["totalDeposits"]
                            : 0;
                    } else {
                        // Se não houver usuários convidados, os valores serão zero
                        $firstDepositCount = 0;
                        $depositCount = 0;
                        $totalDeposits = 0.0;
                    }

                    // Construindo a resposta com os valores
                    $userData = [
                        "status" => true,
                        "data" => [
                            "t" => 0,
                            "d" => $sub_users,
                            "extra" => [
                                "total_deposit_amount" => $totalDeposits,
                                "total_first_deposit_num" => $firstDepositCount,
                                "other_deposit_amount" => 0,
                                "other_first_deposit_num" => 0,
                                "direct_deposit_amount" => 0,
                                "direct_first_deposit_num" => 0,
                            ],
                        ],
                        "msg" => null,
                    ];

                    // Converte o array associativo para JSON
                    echo json_encode($userData);
                } else {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" =>
                            "Usuário não encontrado para o token fornecido.",
                    ];
                    echo json_encode($response);
                }

                // Fechar todas as statements
                if (isset($stmt)) {
                    $stmt->close();
                }
                if (isset($stmt_deposit)) {
                    $stmt_deposit->close();
                }
                if (isset($stmt_bet)) {
                    $stmt_bet->close();
                }
                if (isset($stmt_first)) {
                    $stmt_first->close();
                }
            } else {
                // Token do usuário não está presente ou é vazio
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Token de usuário inválido ou ausente.",
                ];
                echo json_encode($response);
            }
        }

        function enviarsaldoAfiliado($mobile, $valorbau)
        {
            global $mysqli;

            $qry = "UPDATE usuarios SET saldo_afiliados = saldo_afiliados + $valorbau WHERE mobile = '$mobile'";
            $qry2 = "UPDATE usuarios SET saldo = saldo + $valorbau WHERE mobile = '$mobile'";
            $resp = mysqli_query($mysqli, $qry);
            mysqli_query($mysqli, $qry2);

            if (mysqli_affected_rows($mysqli) >= 1) {
                return true;
            } else {
                return false;
            }
        }

        // Rota Abrir Baú
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/promo/invite/open") {
            $rotaEncontrada = true; // Rota encontrada

            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );

                // Verificar o token
                $qry = "SELECT * FROM usuarios WHERE token = '$token'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) === 0) {
                    $response = [
                        "code" => 0,
                        "msg" => "Faça login primeiramente",
                        "time" => time(),
                        "data" => null,
                    ];
                    echo json_encode($response);
                    exit();
                } else {
                    $datres = mysqli_fetch_assoc($resp);

                    // Obter dados do POST ou GET
                    $postData = json_decode(
                        file_get_contents("php://input"),
                        true
                    );
                    $requestData = $postData ?: $_REQUEST;

                    if (
                        isset($requestData["mem_count"]) &&
                        !empty($requestData["mem_count"])
                    ) {
                        $numerobau = $requestData["mem_count"];

                        // Obter a lista de baús para o usuário
                        $boxList = getBoxList($mysqli, $token);

                        if (isset($boxList["data"]["list"])) {
                            $baus = $boxList["data"]["list"];
                            $valorbau = 0;
                            $bau_id = null; // Variável para armazenar o 'sort' do baú

                            // Encontrar o valor e o ID (sort) do baú correspondente
                            foreach ($baus as $bau) {
                                if ($bau["mem_count"] == $numerobau) {
                                    $valorbau = $bau["bonus_amount"]; // O campo 'bonus_amount' contém o valor do baú
                                    $bau_id = $bau["sort"]; // Salvar o ID do baú correspondente
                                    $bau_state = $bau["state"]; // Estado do baú
                                    break; // Saia do loop ao encontrar o baú
                                }
                            }

                            // Verificar se o baú está disponível para resgate (state == 2)
                            if (
                                $valorbau > 0 &&
                                $bau_id !== null &&
                                $bau_state == 2
                            ) {
                                // Buscar o valor atual de 'num' na tabela 'bau' para o usuário específico
                                $qry = "SELECT num FROM bau WHERE token='$token'";
                                $resp = mysqli_query($mysqli, $qry);

                                if (mysqli_num_rows($resp) > 0) {
                                    $row = mysqli_fetch_assoc($resp);
                                    $nums = $row["num"];

                                    // Adicionar o novo número do baú ao valor existente
                                    if (!empty($nums)) {
                                        $numsArray = explode(",", $nums);
                                        if (!in_array($numerobau, $numsArray)) {
                                            // Verificar se o ID do baú já não está presente
                                            $numsArray[] = $numerobau; // Adicionar o novo ID do baú
                                            $newNums = implode(",", $numsArray);
                                        } else {
                                            $newNums = $nums; // O número já está presente
                                        }
                                    } else {
                                        $newNums = $numerobau; // Primeira vez que está adicionando o ID do baú
                                    }

                                    // Atualizar o valor do campo 'num' na tabela 'bau'
                                    $abrirbau_qry = "UPDATE bau SET num='$newNums' WHERE token='$token'";
                                    $abrirbau_resp = mysqli_query(
                                        $mysqli,
                                        $abrirbau_qry
                                    );

                                    if (mysqli_affected_rows($mysqli) >= 0) {
                                        // Chamar a função enviarSaldo
                                        if (
                                            enviarsaldoAfiliado(
                                                $datres["mobile"],
                                                $valorbau
                                            )
                                        ) {
                                            $response = [
                                                "status" => true, // Sucesso
                                                "msg" => null,
                                                "data" => "1000",
                                            ];
                                        } else {
                                            $response = [
                                                "status" => true, // Sucesso
                                                "msg" => "Erro ao enviar saldo",
                                                "data" => "1006",
                                            ];
                                        }
                                    } else {
                                        $response = [
                                            "code" => 0,
                                            "msg" => "Erro ao resgatar baú",
                                            "time" => time(),
                                            "data" => null,
                                        ];
                                    }
                                } else {
                                    // Se não existir registro na tabela bau, criar um novo
                                    $inserir_qry = "INSERT INTO bau (token, num) VALUES ('$token', '$numerobau')";
                                    $inserir_resp = mysqli_query(
                                        $mysqli,
                                        $inserir_qry
                                    );

                                    if (mysqli_affected_rows($mysqli) >= 1) {
                                        // Chamar a função enviarSaldo
                                        if (
                                            enviarsaldoAfiliado(
                                                $datres["mobile"],
                                                $valorbau
                                            )
                                        ) {
                                            $response = [
                                                "status" => true, // Sucesso
                                                "msg" => null,
                                                "data" => "1000",
                                            ];
                                        } else {
                                            $response = [
                                                "status" => true, // Sucesso
                                                "msg" => "Erro ao enviar saldo",
                                                "data" => "1006",
                                            ];
                                        }
                                    } else {
                                        $response = [
                                            "code" => 0,
                                            "msg" =>
                                                "Erro ao criar registro de baú",
                                            "time" => time(),
                                            "data" => null,
                                        ];
                                    }
                                }
                            } else {
                                $response = [
                                    "code" => 0,
                                    "msg" =>
                                        "Baú não disponível para resgate ou inválido",
                                    "time" => time(),
                                    "data" => null,
                                ];
                            }
                        } else {
                            $response = [
                                "code" => 0,
                                "msg" => "Erro ao obter lista de baús",
                                "time" => time(),
                                "data" => null,
                            ];
                        }
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Número do baú não fornecido",
                            "time" => time(),
                            "data" => null,
                        ];
                    }
                }
            } else {
                $response = [
                    "code" => 0,
                    "msg" => "Token não fornecido",
                    "time" => time(),
                    "data" => null,
                ];
            }

            echo json_encode($response);
            exit();
        }

        // Rota para adicionar feedback
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/feedback/add"
        ) {
            $rotaEncontrada = true; // Rota encontrada

            // Verificar se é um método POST
            if ($_SERVER["REQUEST_METHOD"] === "POST") {
                // Capturar dados do formulário
                $uid = isset($_POST["uid"]) ? intval($_POST["uid"]) : null;
                $content = isset($_POST["content"])
                    ? trim($_POST["content"])
                    : "";

                // Verificar se os dados necessários foram fornecidos
                if (!$uid || empty($content)) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" =>
                            "Dados incompletos. É necessário fornecer uid e content.",
                    ];
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    return; // Termina a execução desta rota
                }

                // Verifique se a variável de conexão `$mysqli` está definida
                if (!isset($mysqli)) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" =>
                            "Erro: Conexão com o banco de dados não está configurada.",
                    ];
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    return;
                }

                // Verificar se a tabela member_feedback existe
                $check_table = $mysqli->query(
                    "SHOW TABLES LIKE 'member_feedback'"
                );
                if ($check_table->num_rows === 0) {
                    // Criar a tabela se não existir
                    $create_table = "CREATE TABLE IF NOT EXISTS `member_feedback` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `uid` int(11) NOT NULL,
                        `content` text NOT NULL,
                        `status` tinyint(1) DEFAULT 0,
                        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                        PRIMARY KEY (`id`),
                        KEY `idx_uid` (`uid`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci";

                    if (!$mysqli->query($create_table)) {
                        $response = [
                            "status" => false,
                            "data" => null,
                            "msg" => "Erro ao criar tabela: " . $mysqli->error,
                        ];
                        $response_json = json_encode(
                            $response,
                            JSON_PRETTY_PRINT
                        );
                        echo $response_json;
                        return;
                    }
                }

                // Verificar se o usuário existe
                $stmt = $mysqli->prepare(
                    "SELECT id FROM usuarios WHERE id = ? LIMIT 1"
                );
                if (!$stmt) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Erro ao preparar consulta: " . $mysqli->error,
                    ];
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    return;
                }

                $stmt->bind_param("i", $uid);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 0) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário não encontrado.",
                    ];
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    return;
                }

                // Inserir o feedback
                $stmt = $mysqli->prepare(
                    "INSERT INTO member_feedback (uid, content) VALUES (?, ?)"
                );
                if (!$stmt) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Erro ao preparar inserção: " . $mysqli->error,
                    ];
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    return;
                }

                $stmt->bind_param("is", $uid, $content);

                if (!$stmt->execute()) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Erro ao adicionar feedback: " . $stmt->error,
                    ];
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    return;
                }

                $feedback_id = $mysqli->insert_id;

                $response = [
                    "status" => true,
                    "data" => [
                        "feedback_id" => $feedback_id,
                        "created_at" => date("Y-m-d H:i:s"),
                    ],
                    "msg" => "Feedback adicionado com sucesso",
                    "data" => "Seu feedback foi enviado",
                ];
            } else {
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Método não permitido. Use POST para esta rota.",
                ];
            }

            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Webtrack
        if ($requestURI === "/api/webtrack/addLogin") {
            $rotaEncontrada = true; // Rota encontrada

            $response = [
                "code" => 0,
                "message" => "success",
                "data" => [],
            ];

            echo json_encode($response);
        }
        // Rota Member/agency/config/list
        if ($requestURI === "/api/member/agency/config/list") {
            $rotaEncontrada = true; // Rota encontrada

            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => "1",
                        "module_name" => "我的业绩",
                        "api_path" => "Income",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" =>
                            "child_validbet,child_lvl1_validbet,child_other_validbet",
                        "updated_at" => 1731666395,
                        "bottom_field_all" =>
                            "child_validbet,child_lvl1_validbet,child_other_validbet",
                        "flag" => 0,
                        "sort" => 1,
                    ],
                    [
                        "id" => "2",
                        "module_name" => "我的佣金",
                        "api_path" => "Rebate",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "total_paid_amount,paid_amount",
                        "updated_at" => 1731666398,
                        "bottom_field_all" => "total_paid_amount,paid_amount",
                        "flag" => 0,
                        "sort" => 2,
                    ],
                    [
                        "id" => "3",
                        "module_name" => "下级数据",
                        "api_path" => "Member",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" =>
                            "sub_num,total_dept_amount,created_at,valid_bet_amount,last_login_at,online,state",
                        "updated_at" => 1731666404,
                        "bottom_field_all" =>
                            "sub_num,total_dept_amount,created_at,valid_bet_amount,last_login_at,online,state",
                        "flag" => 0,
                        "sort" => 3,
                    ],
                    [
                        "id" => "4",
                        "module_name" => "下级投注",
                        "api_path" => "Transaction",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "valid_bet_amount,sub_num",
                        "updated_at" => 1731666410,
                        "bottom_field_all" => "valid_bet_amount,sub_num",
                        "flag" => 0,
                        "sort" => 5,
                    ],
                    [
                        "id" => "5",
                        "module_name" => "下级财务",
                        "api_path" => "SubordinateIncome",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "total_dept_amount,balance,sub_num",
                        "updated_at" => 1731666408,
                        "bottom_field_all" =>
                            "total_dept_amount,balance,sub_num",
                        "flag" => 0,
                        "sort" => 4,
                    ],
                    [
                        "id" => "6",
                        "module_name" => "下级领取",
                        "api_path" => "DirectlyGet",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "sub_num,water,vip_upgrade,total_get",
                        "updated_at" => 1731666414,
                        "bottom_field_all" =>
                            "sub_num,water,vip_upgrade,total_get",
                        "flag" => 0,
                        "sort" => 6,
                    ],
                    [
                        "id" => "7",
                        "module_name" => "下级汇总",
                        "api_path" => "AgentOverview",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "deposit,dividend,water",
                        "updated_at" => 1732744237,
                        "bottom_field_all" =>
                            "deposit,withdraw,win,dividend,water",
                        "flag" => 0,
                        "sort" => 7,
                    ],
                    [
                        "id" => "8",
                        "module_name" => "下级展示设置",
                        "api_path" => "sub_show_switch",
                        "is_show" => 0,
                        "is_top" => 0,
                        "bottom_field" => "",
                        "updated_at" => 1732752967,
                        "bottom_field_all" => "",
                        "flag" => 1,
                        "sort" => 0,
                    ],
                    [
                        "id" => "9",
                        "module_name" => "直属下级人数",
                        "api_path" => "super_switch",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "",
                        "updated_at" => 1731575618,
                        "bottom_field_all" => "",
                        "flag" => 1,
                        "sort" => 0,
                    ],
                    [
                        "id" => "10",
                        "module_name" => "教程展示",
                        "api_path" => "tutorial_switch",
                        "is_show" => 1,
                        "is_top" => 0,
                        "bottom_field" => "",
                        "updated_at" => 1731575620,
                        "bottom_field_all" => "",
                        "flag" => 1,
                        "sort" => 0,
                    ],
                ],
                "msg" => null,
            ];

            echo json_encode($response);
        }
        // Rota promo/sync/dept/promo
        if ($requestURI === "/api/promo/sync/dept/promo") {
            $rotaEncontrada = true; // Rota encontrada

            $response = [
                "status" => true,
                "data" => null,
                "msg" => null,
            ];

            echo json_encode($response);
        }
        break;

    case "GET":
        /* Rotas GET */
        // Rota Member/balance
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/balance") {
            $rotaEncontrada = true; // Rota encontrada
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );
                // Usando prepared statement para segurança
                $stmt = $mysqli->prepare(
                    "SELECT * FROM usuarios WHERE token = ?"
                );
                $stmt->bind_param("s", $token);
                $stmt->execute();
                $resp = $stmt->get_result();
                if ($resp->num_rows > 0) {
                    $datres = $resp->fetch_assoc();
                    
                    // Calculando saldo total (saldo + saldo_afiliados)
                    $saldo_total = floatval($datres["saldo"]) + floatval($datres["saldo_afiliados"]);
                    
                    $userData = [
                        "status" => true,
                        "data" => [
                            "uid" => $datres["id"],
                            "balance" => number_format($saldo_total, 2, '.', ''), // Soma dos dois saldos
                            "lock_amount" => "0.00",
                        ],
                    ];
                    // Converte o array associativo para JSON e retorna com código 200
                    http_response_code(200);
                    echo json_encode($userData);
                } else {
                    $response = [
                        "code" => 0, // Indica falha
                        "msg" => "Usuário sem efetuar login", // Mensagem de erro
                    ];
                    http_response_code(401); // Unauthorized
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                    "time" => time(),
                ];
                http_response_code(400); // Bad Request
                echo json_encode($response);
                exit();
            }
        }
        // Rota Withdraw/fee
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/finance/withdraw/fee?"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => "",
                        "tag_id" => "",
                        "fmin" => 0,
                        "fmax" => 20,
                        "amount" => 0,
                        "flags" => 1,
                        "updated_name" => "",
                        "updated_at" => 0,
                    ],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Webset/list
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/webset/list") {
            $rotaEncontrada = true; // Rota encontrada
            $navbarValue = isset($dataconfig["navbar"])
                ? $dataconfig["navbar"]
                : "1"; // Definir um valor padrão para "navbar" caso não exista

            $nav_bottom_h5 = json_encode([
                [
                    "id" => "100001",
                    "icon" => "HomeIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "首页",
                    "title" => "首页",
                    "action" => "Home",
                    "is_before" => 1,
                    "is_after" => 1,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 0,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100002",
                    "icon" => "FavorableIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "优惠",
                    "title" => "优惠",
                    "action" => "favorable",
                    "is_before" => 1,
                    "is_after" => 1,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 1,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100006",
                    "icon" => "PromotionIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "推广",
                    "title" => "推广",
                    "action" => "promotion",
                    "is_before" => 1,
                    "is_after" => 1,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 3,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100005",
                    "icon" => "RegisterIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "注册",
                    "title" => "注册",
                    "action" => "register",
                    "is_before" => 0,
                    "is_after" => 0,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 3,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100007",
                    "icon" => "RechargeIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "充值",
                    "title" => "充值",
                    "action" => "recharge",
                    "is_before" => 1,
                    "is_after" => 1,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 4,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100003",
                    "icon" => "ProfileIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "我的",
                    "title" => "我的",
                    "action" => "profile",
                    "is_before" => 1,
                    "is_after" => 1,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 5,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100009",
                    "icon" => "SupportIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "客服",
                    "title" => "客服",
                    "action" => "support",
                    "is_before" => 0,
                    "is_after" => 0,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 6,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100008",
                    "icon" => "WithdrawIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "提现",
                    "title" => "提现",
                    "action" => "withdraw",
                    "is_before" => 0,
                    "is_after" => 0,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 7,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100010",
                    "icon" => "VIPIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "VIP",
                    "title" => "VIP",
                    "action" => "vip",
                    "is_before" => 0,
                    "is_after" => 0,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 8,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100004",
                    "icon" => "LoginIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "登录",
                    "title" => "登录",
                    "action" => "login",
                    "is_before" => 0,
                    "is_after" => 0,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 9,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
                [
                    "id" => "100011",
                    "icon" => "DownloadIcon_" . $navbarValue, // Atribuindo o valor do "icon" com base no valor de 'navbar'
                    "name" => "APP下载",
                    "title" => "APP下载",
                    "action" => "download",
                    "is_before" => 0,
                    "is_after" => 0,
                    "client" => "h5",
                    "area" => 0,
                    "sort_by" => 10,
                    "created_at" => 1720676435,
                    "updated_at" => 1720676435,
                    "iconStyle" => 1,
                ],
            ]);

            // POPUP AQUI

            $stmt = $mysqli->prepare("SELECT * FROM popups WHERE status = 2");
            $stmt->execute();
            $result = $stmt->get_result();

            $popups = [];
            while ($row = $result->fetch_assoc()) {
                $popups[] = [
                    "id" => $row["id"],
                    "ty" => "",
                    "name" => $row["titulo"],
                    "portal" => ["pc", "h5", "app"],
                    "img" => $row["img"],
                    "link" => $row["redirect_url"],
                    "oper" => "",
                    "sway" => 0,
                    "sort" => $row["id"] + 1,
                    "state" => 1,
                    "op_at" => 1734184323,
                    "login_bf" => 2,
                    "login_af" => 2,
                    "close_today" => 0,
                    "recipient_type" => 0,
                    "recipient" => "",
                ];
            }

            $response = [
                "status" => true,
                "data" => [
                    "pages_turning_style" => "2",
                    "currencyRequired" => "0",
                    "banner_bottom_switch" => "1",
                    "pool_award_style" => $dataconfig["jackpot"],
                    "footerJson" =>
                        '{"styleDisplay":"1","quickNavigateToggle":"1","cassinoAry":"返水,VIP,邀请/代理,任务中心,活动,待领取,历史","gameAry":"捕鱼,电子","suporteAry":"在线客服","快速跳转地址":"历史","shareSettingsToggle":"1","officialChannelToggle":"1","licenseImgToggle":"0","partnerInfoToggle":"1","licenseToggle":"0","hzValue":"","pzValue":"","partnerInfoData":[{"image":"/image/1724220117041..webp","name":"JDB","operationTime":"2025-08-21 03:02:02","operator":"mango01","id":"_1gsbr2rwm"},{"image":"/image/1724220126421..webp","name":"JILI","operationTime":"2025-08-21 03:02:09","operator":"mango01","id":"_2fgwmvp70"},{"image":"/image/1724220135199..webp","name":"PG","operationTime":"2025-08-21 03:02:18","operator":"mango01","id":"_4drxwjogn"},{"image":"/image/1724220142647..webp","name":"GC","operationTime":"2025-08-21 03:02:26","operator":"mango01","id":"_gqmphdwhj"},{"image":"/image/1724220149222..webp","name":"PIX","operationTime":"2025-08-21 03:02:32","operator":"mango01","id":"_o1mtg5mic"}],"licenseInfo":[{"image":"/image/1724220587697..webp","name":"MGA","operationTime":"2025-08-21 03:09:52","operator":"mango01","id":"_f26kelw6d"},{"image":"/image/1724220597985..webp","name":"GLI","operationTime":"2025-08-21 03:10:35","operator":"mango01","id":"_x3pqd4zva"},{"image":"/image/1724220640166..webp","name":"GC","operationTime":"2025-08-21 03:10:43","operator":"mango01","id":"_3fjlt8bhm"},{"image":"/image/1724220646502..webp","name":"PAGCOR","operationTime":"2025-08-21 03:10:53","operator":"mango01","id":"_ibe2y2dng"}],"licenseImgData":[],"copyrightInfo":["© 2020–2025. Todos os direitos reservados."],"companyInfoHtml":"<p style=\"line-height: 1.5;\"><span style=\"font-size: 14px;\"> O grupo é a empresa de operação de cassino online mais famosa do mundo e oferece entretenimento emocionante e divertido com dealers ao vivo incluindo cidade, jogos de mesa, eletrônicos, pesca, loteria, esportes, etc. Group é autorizado e regulamentado pelo Governo de Curaçao e opera de acordo com a licença número Antillephone emitida para 8048/JAZ. Group passou por todas as auditorias em conformidade e está legalmente autorizado a operar todos os jogos de oportunidade e apostas.</span></p><p style=\"line-height: 1.5;\"><span style=\"font-size: 14px;\"><br></span></p>"}',
                    "deposit_to" => "/activity-detail/17395548563954431/deposit",
                    "pool_money_style" => $dataconfig["numero_jackpot"],
                    "pop" => $popups,
                    "pool_forward" => "/",
                    "deposit_tips" => " ",
                    "sort_jackpot" => $dataconfig["sort_jackpot"],
                    "requiredRegisterCPF" => "0",
                    "float" => [],
                    "nav_bottom_app" =>
                        '[{"id":"100001","icon":"HomeIcon_3","name":"首页","title":"首页","action":"Home","is_before":1,"is_after":1,"client":"app","area":0,"sort_by":0,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100002","icon":"FavorableIcon_1","name":"优惠","title":"优惠","action":"favorable","is_before":1,"is_after":1,"client":"app","area":0,"sort_by":1,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100006","icon":"PromotionIcon_1","name":"推广","title":"推广","action":"promotion","is_before":1,"is_after":1,"client":"app","area":0,"sort_by":2,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100005","icon":"RegisterIcon_1","name":"注册","title":"注册","action":"register","is_before":1,"is_after":0,"client":"app","area":0,"sort_by":3,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100007","icon":"RechargeIcon_1","name":"充值","title":"充值","action":"recharge","is_before":0,"is_after":1,"client":"app","area":0,"sort_by":4,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100003","icon":"ProfileIcon_1","name":"我的","title":"我的","action":"profile","is_before":1,"is_after":1,"client":"app","area":0,"sort_by":5,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100004","icon":"LoginIcon_1","name":"登录","title":"登录","action":"login","is_before":0,"is_after":0,"client":"app","area":0,"sort_by":6,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100009","icon":"SupportIcon_1","name":"客服","title":"客服","action":"support","is_before":0,"is_after":0,"client":"app","area":0,"sort_by":7,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100008","icon":"WithdrawIcon_1","name":"提现","title":"提现","action":"withdraw","is_before":0,"is_after":0,"client":"app","area":0,"sort_by":8,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1},{"id":"100010","icon":"VIPIcon_1","name":"VIP","title":"VIP","action":"vip","is_before":0,"is_after":0,"client":"app","area":0,"sort_by":9,"created_at":1720676435,"updated_at":1720676435,"iconStyle":1}]',
                    "googleH5AppID" =>
                        "759104052409-kjfinnfn3f2e518dcitvoro92t7d2pvo.apps.googleusercontent.com",
                    //"deposit_img_h5" => "/image/1731785642797..webp",
                    "marqueeType" => "2",
                    "facebookQuickLogin" => "0",
                    "facebookH5AppID" => "1031588484922166",
                    "snapchatRequired" => "0",
                    "guide_title" => "RUM-AK",
                    "realNameRequired" => "0",
                    "official_channels" =>
                        '[{"id":"2352249","prefix":"","name":"instagram","icon":"/image/1734184510598..gif","link":"https://www.instagram.com/brgroupoficial/","status":1,"remark":"","sort_order":1,"operator":"","operation_time":1734184516},{"id":"2352248","prefix":"","name":"telegram.me","icon":"/image/1734184493767..webp","link":"https://telegram.me/SEUGRUPO.NA.API.PHP","status":1,"remark":"","sort_order":1,"operator":"","operation_time":1734184495}]',
                    "pool_forward_flag" => "/",
                    "logRegisterStyle" => "2", // ESTILO DO POPUP DE LOGIN E REGISTRO 1 AO 3
                    "player_switch" => "2",
                    "lang_switch" => "1",
                    "phoneRequired" => "1",
                    "pool_forward_jump_type" => "1",
                    "auto_withdraw_channels" => "2501,2061",
                    "pool_custom_style" => "/uploads/jackpot_custom.webp",
                    "t_limits" =>
                        '[{"id":"538923381501373445","tag_id":"0","fmin":10,"fmax":50000,"updated_name":"lws01","updated_at":1712137324}]',
                    "facebookH5Secret" => "8ec5f9a24e59c46e3d0ba37c21f7c1f4",
                    "s_wdraw_fst_deptamount" => "0",
                    "share" => [
                        [
                            "id" => "12166615184061732",
                            "ty" => "",
                            "name" => "line",
                            "portal" => [""],
                            "img" => "/image/1710154471108..webp",
                            "link" => "https://line.me/R/ti/p/",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 8,
                            "state" => 1,
                            "op_at" => 1727191827,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "14797924984634028",
                            "ty" => "",
                            "name" => "ins",
                            "portal" => [""],
                            "img" => "/image/1729570442485..gif",
                            "link" => "https://www.instagram.com",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 1,
                            "state" => 1,
                            "op_at" => 1729570444,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "507339199868328987",
                            "ty" => "",
                            "name" => "facebook",
                            "portal" => [""],
                            "img" => "/image/1710154419122..webp",
                            "link" =>
                                "https://www.facebook.com/sharer/sharer.php?u=xxxxx",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 2,
                            "state" => 1,
                            "op_at" => 1712855731,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "507346558646967565",
                            "ty" => "",
                            "name" => "telegram",
                            "portal" => [""],
                            "img" => "/image/1728706304768..webp",
                            "link" => "https://telegram.me",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 2,
                            "state" => 1,
                            "op_at" => 1729570399,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "507347921991100188",
                            "ty" => "",
                            "name" => "youtube",
                            "portal" => [""],
                            "img" => "/image/1710154410968..webp",
                            "link" => "https://www.youtube.com/",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 4,
                            "state" => 1,
                            "op_at" => 1710154412,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "507350188537890161",
                            "ty" => "",
                            "name" => "whatsapp",
                            "portal" => [""],
                            "img" => "/image/1710154463790..webp",
                            "link" => "https://wa.me/?text=xxxxx",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 1,
                            "state" => 1,
                            "op_at" => 1712855692,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "507352469121437887",
                            "ty" => "",
                            "name" => "twitter",
                            "portal" => [""],
                            "img" => "/image/1712855638183..webp",
                            "link" => "https://twitter.com/intent/tweet",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 6,
                            "state" => 1,
                            "op_at" => 1712855644,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                        [
                            "id" => "507353360508835083",
                            "ty" => "",
                            "name" => "tiktok",
                            "portal" => [""],
                            "img" => "/image/1710154454428..webp",
                            "link" => "https://www.tiktok.com/",
                            "oper" => "",
                            "sway" => 0,
                            "sort" => 7,
                            "state" => 1,
                            "op_at" => 1710154456,
                            "login_bf" => 0,
                            "login_af" => 0,
                            "close_today" => 0,
                            "recipient_type" => 0,
                            "recipient" => "",
                        ],
                    ],
                    "game_recommend" => "1",
                    "img_shape" => "1", // TIPO DA IMAGEM, NORMAL 1 OU PEQUENA 2
                    "authLogReg" => "0", // 1 LIGA CAPTCHA, 0 DESLIGA
                    "banner_switch" => "3",
                    "homePopupStyle" => "1", // TIPO DO POPUP DE ANUNCIOS, NORMAL 1, TABS EM CIMA 2, TABS EM BAIXO 3, 4 NORMAL COM AS TABS NA DIREITA
                    "pCenterStyle" => "3", // 1 AO 6
                    "player_autoplay" => "2",
                    "googleH5Secret" => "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",
                    "banner_img" => "/uploads/{$dataconfig["baixar"]}",
                    "banner_text" => $dataconfig["mensagem_app"], // TEXTO EXIBIDO DENTRO DO POPUP DE DOWNLOAD
                    "pool_forward_name" => "/",
                    "banner_hidden_proxy" => "",
                    "authLogRegType" => "nine", //slide ou nine tipo do captcha
                    "decimalPlaces" => "2",
                    "nav_bottom_h5" => $nav_bottom_h5,
                    "Redirect_Url" => $url_base,
                    "pool_style" => $dataconfig["jackpot"],
                    "pool_forward_id" => "/",
                    "personal_information_real_name" => "1",
                    "hot_game_record_num" => "20000",
                    "marqueeTxt" => "{$dataconfig["marquee"]}",
                    "pool_switch" => "1",
                    "quickLogin" => "google",
                    "register_need_snapchat_switch" => "1",
                    "netsignal_switch" => "1",
                    "register_need_name_switch" => "0",
                    "favicon_img" => "/uploads/{$dataconfig["favicon"]}",
                    "group_name" => "Panda-ak.com",
                    "deposit_img_pc" => "/image/1708935841207.webp",
                    "FloatingStyle" => "1",
                    "logo_img" => "/uploads/{$dataconfig["logo"]}",
                    "web_title" => "lexus-br.com",
                    "isShowCPF" => "0",
                    "holidayTheme" =>
                        '[{"theme_name":"圣诞节","theme_switch":"1","start_time":"2024-12-09 00:00:00","end_time":"2024-12-31 23:59:59","value":"christmas"},{"theme_name":"元旦","theme_switch":"0","start_time":"2024-12-09 00:00:00","end_time":"2024-12-31 23:59:59","value":"newYear"}]',
                    "reg_need_phone" => "1",
                    "prefix" => "n01",
                    "googleQuickLogin" => "0",
                    "t_fees" =>
                        '[{"id":"1","tag_id":"","fmin":0,"fmax":20,"amount":0,"flags":1,"updated_name":"lws01","updated_at":1712137324}]',
                ],
                "msg" => null,
            ];
            // Use JSON_UNESCAPED_UNICODE to avoid escaping Unicode characters
            $response_json = json_encode(
                $response,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            );
            echo $response_json;
        }
        // Rota Member/nav
        // ROTA: /api/member/nav - CORRIGIDA
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/nav") {
            $rotaEncontrada = true;
            
            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => 0,
                        "code" => 0,
                        "name" => "Hot",
                        "title" => "热门",
                        "icon" => "",
                        "url" => "",
                        "currency" => "",
                        "state" => 1,
                        "sort" => 0,
                        "show_by" => '{"sh":3,"ss":3,"fh":3,"fs":3}',
                        "open_by" => 0,
                        "created_at" => 1721440897,
                        "updated_at" => 1722501993,
                        "operator_id" => 4662433674467505,
                        "operator_name" => "admin",
                        "prefix" => "n01",
                        "img" => "",
                        "l" => [],
                    ],
                    [
                        "id" => 3,
                        "code" => 3,
                        "name" => "Slots",
                        "title" => "电子",
                        "icon" => "",
                        "url" => "",
                        "currency" => "",
                        "state" => 1,
                        "sort" => 2,
                        "show_by" => '{"sh":2,"ss":2,"fh":2,"fs":2}',
                        "open_by" => 0,
                        "created_at" => 1721440897,
                        "updated_at" => 1722502399,
                        "operator_id" => 4662433674467505,
                        "operator_name" => "admin",
                        "prefix" => "n01",
                        "img" => "",
                        "l" => [
                            [
                                "id" => "PGSOFT", // CORRIGIDO: usando string do provedor
                                "name" => "PG Slots",
                                "wallet_id" => "PGSOFT",
                                "wallet_name" => "PG",
                                "sub" => [
                                    "PGSOFT",
                                    "36595015200322",
                                    "26595015200305",
                                ],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 100,
                                "share_wallet" => 0,
                                "platform_is_hot" => 1,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "",
                                "promo_image" => "/uploads/provedores/pgsoft.webp",
                                "popular_image" => "/image/1734459557618..webp",
                                "games_count" => 108,
                                "code" => "",
                                "pid" => "PGSOFT", // CORRIGIDO: usando string do provedor
                                "img" => "/uploads/provedores/pgsoft.webp",
                                "automatic" => 1,
                            ],
                            [
                                "id" => "PRAGMATIC", // CORRIGIDO: usando string do provedor
                                "name" => "PP Slots",
                                "wallet_id" => "36595015200324",
                                "wallet_name" => "ppmk_single_wallet",
                                "sub" => ["36595015200324"],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 98,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "",
                                "promo_image" => "https://savgsdg.harepgapp.com/game_pictures/p/EA/301/3/default.avif",
                                "popular_image" => "/image/1734459745202..webp",
                                "games_count" => 382,
                                "code" => "",
                                "pid" => "PRAGMATIC", // CORRIGIDO: usando string do provedor
                                "img" => "https://savgsdg.harepgapp.com/game_pictures/p/EA/301/3/default.avif",
                                "automatic" => 1,
                            ],
                            [
                                "id" => "slot-jdb", // Manter como slot-jdb
                                "name" => "JDB",
                                "wallet_id" => "26595015200309",
                                "wallet_name" => "SG/JL/JDB/PG/PP",
                                "sub" => ["26595015200306"],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 98,
                                "share_wallet" => 0,
                                "platform_is_hot" => 1,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "BRL",
                                "promo_image" => "https://gadsgads.saxpgapp.com/game_pictures/p/EA/310/3/default.avif?p0=1748661607",
                                "popular_image" => "/image/1734459774217..webp",
                                "games_count" => 81,
                                "code" => "",
                                "pid" => "slot-jdb", // CORRIGIR: de "jdb" para "slot-jdb"
                                "img" => "https://gadsgads.saxpgapp.com/game_pictures/p/EA/310/3/default.avif?p0=1748661607",
                                "automatic" => 1,
                            ],
                            [
                                "id" => "SPRIBE", // CORRIGIDO: usando string do provedor
                                "name" => "SPRIBE",
                                "wallet_id" => "26595015200309",
                                "wallet_name" => "SG/JL/JDB/PG/PP",
                                "sub" => ["26595015200304"],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 97,
                                "share_wallet" => 0,
                                "platform_is_hot" => 1,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "BRL",
                                "promo_image" => "/uploads/SPRIBE.webp",
                                "popular_image" => "/image/1734459903566..webp",
                                "games_count" => 99,
                                "code" => "",
                                "pid" => "SPRIBE", // CORRIGIDO: usando string do provedor
                                "img" => "/uploads/SPRIBE.webp",
                                "automatic" => 1,
                            ],
                            [
                                "id" => "slot-cq9", // CORRIGIDO: usando string do provedor
                                "name" => "CQ9 Slots",
                                "wallet_id" => "26595015200316",
                                "wallet_name" => "gf_cq9_wallet",
                                "sub" => ["26595015200316"],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 93,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "",
                                "promo_image" => "",
                                "popular_image" => "",
                                "games_count" => 165,
                                "code" => "",
                                "pid" => "CQ9", // CORRIGIDO: usando string do provedor
                                "img" => "/image/Slots-CQ9.png.webp",
                                "automatic" => 1,
                            ],
                        /*    [
                                "id" => "FC", // CORRIGIDO: usando string do provedor
                                "name" => "FC Slots",
                                "wallet_id" => "26595015200317",
                                "wallet_name" => "gf_fcslot_wallet",
                                "sub" => ["26595015200317"],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 92,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "",
                                "promo_image" => "",
                                "popular_image" => "",
                                "games_count" => 41,
                                "code" => "",
                                "pid" => "FC", // CORRIGIDO: usando string do provedor
                                "img" => "https://ukkm7m-5021-ppp.s3.sa-east-1.amazonaws.com/game_pictures/p/EA/302/3/default.avif?p0=1748661607",
                                "automatic" => 1,
                            ],
                            [
                                "id" => "ACEWIN", // CORRIGIDO: usando string do provedor
                                "name" => "Slots AceWin",
                                "wallet_id" => "36595015200314",
                                "wallet_name" => "ace_win_single_wallet",
                                "sub" => ["36595015200314"],
                                "game_type" => 3,
                                "maintained" => 2,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 91,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "BRL",
                                "promo_image" => "",
                                "popular_image" => "",
                                "games_count" => 56,
                                "code" => "",
                                "pid" => "ACEWIN", // CORRIGIDO: usando string do provedor
                                "img" => "/image/Slots-ACEWIN.png.webp",
                                "automatic" => 0,
                            ],  */
                            [
                                "id" => "slot-tada", // CORRIGIDO: usando string do provedor
                                "name" => "TaDa Slots",
                                "wallet_id" => "26595015100306",
                                "wallet_name" => "tada_wallet",
                                "sub" => ["26595015100306"],
                                "game_type" => 3,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 89,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "",
                                "promo_image" => "",
                                "popular_image" => "",
                                "games_count" => 89,
                                "code" => "",
                                "pid" => "slot-tada", // CORRIGIDO: usando string do provedor
                                "img" => "/image/Slots-TD.png.webp",
                                "automatic" => 1,
                            ],
                        /*    [
                                "id" => "SG", // CORRIGIDO: usando string do provedor
                                "name" => "SG Slots",
                                "wallet_id" => "26595015200309",
                                "wallet_name" => "SG/JL/JDB/PG/PP",
                                "sub" => ["26595015200309"],
                                "game_type" => 3,
                                "maintained" => 2,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 88,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "",
                                "promo_image" => "",
                                "popular_image" => "",
                                "games_count" => 117,
                                "code" => "",
                                "pid" => "SG", // CORRIGIDO: usando string do provedor
                                "img" => "/image/Slots-SG.png.webp",
                                "automatic" => 1,
                            ], */
                        ],
                    ],
                /*    [
                        "id" => 2,
                        "code" => 2,
                        "name" => "Blockchain",
                        "title" => "小游戏",
                        "icon" => "",
                        "url" => "",
                        "currency" => "",
                        "state" => 1,
                        "sort" => 3,
                        "show_by" => '{"sh":2,"ss":2,"fh":2,"fs":2}',
                        "open_by" => 0,
                        "created_at" => 1721440897,
                        "updated_at" => 1722502396,
                        "operator_id" => 4662433674467505,
                        "operator_name" => "admin",
                        "prefix" => "n01",
                        "img" => "",
                        "l" => [
                            [
                                "id" => "JDB", // CORRIGIDO: usando string do provedor
                                "name" => "JDB",
                                "wallet_id" => "26595015200309",
                                "wallet_name" => "SG/JL/JDB/PG/PP",
                                "sub" => ["26595015200201"],
                                "game_type" => 2,
                                "maintained" => 1,
                                "maintained_start" => 0,
                                "maintained_end" => 0,
                                "flags" => 3,
                                "state" => 1,
                                "seq" => 96,
                                "share_wallet" => 0,
                                "platform_is_hot" => 0,
                                "min_admission" => 0,
                                "jump_type" => 0,
                                "currency" => "BRL",
                                "promo_image" => "",
                                "popular_image" => "",
                                "games_count" => 12,
                                "code" => "",
                                "pid" => "JDB", // CORRIGIDO: usando string do provedor
                                "img" => "https://savgsdg.harepgapp.com/game_pictures/p/EA/310/11/default.avif",
                                "automatic" => 1,
                            ],
                        ], 
                    ],  */
                ],
            ];
        
            echo json_encode($response, JSON_UNESCAPED_SLASHES);
        }
        // Rota Promo/welfare/getconf
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/promo/welfare/getconf"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    "entrance" => "2,1",
                    "limited" => '""',
                    "pick" => "1",
                    "login_before" => "",
                    "login_after" => "",
                    "flow_multiple" => "1",
                    "is_audit" => 1,
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }

        // Rota para listar feedbacks (GET)
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/feedback/list") {
        $rotaEncontrada = true; // Rota encontrada
    
        // Verificar se é um método GET
        if ($_SERVER["REQUEST_METHOD"] === "GET") {
            // Obter parâmetros da URL
            $uid = isset($_GET["uid"]) ? intval($_GET["uid"]) : null;
            $page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;
            $page_size = isset($_GET["page_size"]) ? intval($_GET["page_size"]) : 1000;
    
            // Garantir valores mínimos
            $page = max(1, $page);
            $page_size = max(1, min(1000, $page_size)); // Limitar entre 1 e 1000
    
            // Validar parâmetros obrigatórios
            if ($uid) {
                global $mysqli;
    
                try {
                    // Simulamos uma resposta bem-sucedida mesmo sem verificar o usuário
                    // para evitar problemas com a estrutura do banco de dados
                    $total_items = 1; // Simulamos que só tem um item
                    
                    // Exemplo de registro de feedback
                    $records = [
                        [
                            "id" => "155073746346402610",
                            "prefix" => "bs8",
                            "uid" => $uid,
                            "username" => "yarkan", // Nome de exemplo
                            "currency" => "BRL",
                            "content" => "dasdasdasdasdasdas",
                            "attachment_url" => "",
                            "attachment_type" => "",
                            "submit_time" => time(),
                            "state" => 0,
                            "importance" => 0,
                            "reward_amount" => 0,
                            "audit_multiplier" => 1,
                            "reply_content" => "",
                            "operator" => "",
                            "operate_time" => 0,
                            "created_at" => time(),
                            "updated_at" => time()
                        ]
                    ];
    
                    $response = [
                        "status" => true,
                        "data" => [
                            "s" => $page_size,
                            "d" => $records,
                            "t" => $total_items,
                            "a" => 0
                        ],
                        "msg" => null
                    ];
                } catch (Exception $e) {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Erro ao processar solicitação: " . $e->getMessage()
                    ];
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Parâmetro uid é obrigatório"
                ];
            }
        } else {
            $response = [
                "status" => false,
                "data" => null,
                "msg" => "Método não permitido. Use GET para esta rota."
            ];
        }
    
        // Definir cabeçalho para JSON
        header('Content-Type: application/json; charset=utf-8');
        
        // Retornar a resposta JSON
        echo json_encode($response);
    }

        // Rota Promo/welfare/config
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/promo/welfare/config") {
            $rotaEncontrada = true; // Rota encontrada
            
            // Verificar autenticação
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $user = mysqli_fetch_assoc($resp);
                    $user_id = $user["id"];
                    
                    // Lista de recompensas disponíveis - NOVA ESTRUTURA ORGANIZADA
                    $available_rewards = [
                        "1" => ["title" => "Faça o download do APP, instale e faça login no aplicativo pela primeira vez", "amount" => 0.99],
                        "2" => ["title" => "Salve atalho de mesa", "amount" => 0.50],
                        "3" => ["title" => "Primeira retirada", "amount" => 1.99],
                        "4" => ["title" => "Definir nascimento", "amount" => 1.99],
                        "5" => ["title" => "Definir senha de saque", "amount" => 1.99],
                        "6" => ["title" => "Adicionar conta de saque", "amount" => 2.99],
                        "7" => ["title" => "Definir avatar", "amount" => 2.99],
                        "8" => ["title" => "Vincular telefone à conta", "amount" => 1.99],
                        "9" => ["title" => "Completar perfil com e-mail", "amount" => 1.50],
                        "10" => ["title" => "Realizar primeiro depósito", "amount" => 3.99],
                    //    "11" => ["title" => "Apostar em um jogo qualquer", "amount" => 2.50],
                    //    "12" => ["title" => "Compartilhar o site nas redes sociais", "amount" => 1.75],
                    ];
                    
                    $tasks = [];
                    
                    foreach ($available_rewards as $id => $info) {
                        // Verificar SE e SOMENTE SE a tarefa foi realmente concluída
                        $is_completed = false;
                        
                        switch($id) {
                            case "1": // Login app - verificação real necessária
                                // Por enquanto assume como não concluída, mas tarefa aparece como pendente
                                $is_completed = false;
                                break;
                            case "2": // Atalho mesa - verificação real necessária  
                                // Por enquanto assume como não concluída, mas tarefa aparece como pendente
                                $is_completed = false;
                                break;
                            case "3": // Primeira retirada - Verificação REAL
                                // Verificar se existe alguma retirada paga
                                $withdraw_qry = "SELECT COUNT(*) as count FROM transacoes 
                                              WHERE usuario = '$user_id' 
                                              AND tipo = 'saque' 
                                              AND status = 'pago'";
                                $withdraw_result = mysqli_query($mysqli, $withdraw_qry);
                                if ($withdraw_result) {
                                    $withdraw_data = mysqli_fetch_assoc($withdraw_result);
                                    $is_completed = $withdraw_data["count"] > 0;
                                } else {
                                    $is_completed = false; // Em caso de erro na query
                                }
                                break;
                            case "4": // Data nascimento - Verificação REAL
                                $is_completed = !empty($user["data_nascimento"]) || !empty($user["birth"]);
                                break;
                            case "5": // Definir senha de saque - Verificação REAL
                                $is_completed = !empty($user["senha_saque"]) || !empty($user["withdrawal_password"]);
                                break;
                            case "6": // Adicionar conta de saque - Verificação REAL
                                // Verificar se tem conta bancária ou chave PIX cadastrada
                                $bank_qry = "SELECT COUNT(*) as count FROM contas_bancarias 
                                           WHERE usuario_id = '$user_id'";
                                $bank_result = mysqli_query($mysqli, $bank_qry);
                                if ($bank_result) {
                                    $bank_data = mysqli_fetch_assoc($bank_result);
                                    $is_completed = $bank_data["count"] > 0 || !empty($user["chave_pix"]);
                                } else {
                                    // Se a tabela não existir, verificar apenas chave PIX
                                    $is_completed = !empty($user["chave_pix"]);
                                }
                                break;
                            case "7": // Definir avatar - Verificação REAL
                                $is_completed = ($user["avatar"] !== 1 && $user["avatar"] > 1);
                                break;
                            case "8": // Vincular telefone
                                $is_completed = !empty($user["celular"]) && $user["celular"] != $user["mobile"];
                                break;
                            case "9": // Completar perfil com e-mail
                                $is_completed = !empty($user["email"]);
                                break;
                            case "10": // Primeiro depósito
                                // Verificar se existe algum depósito pago
                                $deposit_qry = "SELECT COUNT(*) as count FROM transacoes 
                                              WHERE usuario = '$user_id' 
                                              AND tipo = 'deposito' 
                                              AND status = 'pago'";
                                $deposit_result = mysqli_query($mysqli, $deposit_qry);
                                if ($deposit_result) {
                                    $deposit_data = mysqli_fetch_assoc($deposit_result);
                                    $is_completed = $deposit_data["count"] > 0;
                                } else {
                                    $is_completed = false; // Em caso de erro na query
                                }
                                break;
                            case "11": // Apostar em jogo
                                // Verificar se fez alguma aposta
                                $bet_qry = "SELECT COUNT(*) as count FROM historico_play 
                                          WHERE id_user = '$user_id'";
                                $bet_result = mysqli_query($mysqli, $bet_qry);
                                if ($bet_result) {
                                    $bet_data = mysqli_fetch_assoc($bet_result);
                                    $is_completed = $bet_data["count"] > 0;
                                } else {
                                    $is_completed = false; // Em caso de erro na query
                                }
                                break;
                            case "12": // Compartilhar site
                                // Essa teria que ter um campo na tabela de usuários para rastrear
                                // Por enquanto vamos assumir como não concluída
                                $is_completed = false;
                                break;
                        }
                        
                        // Verificar se já recebeu recompensa
                        $check_qry = "SELECT * FROM tarefas_concluidas 
                                     WHERE id_usuario = '$user_id' 
                                     AND welfare_id = '$id'";
                        $check_resp = mysqli_query($mysqli, $check_qry);
                        
                        $already_rewarded = ($check_resp && mysqli_num_rows($check_resp) > 0);
                        
                        // Lógica de estados:
                        // 500: Completado (tarefa concluída E recompensa já resgatada)
                        // 501: Prosseguir (tarefa NÃO concluída, pendente)
                        // 502: Receber (tarefa concluída, recompensa NÃO resgatada)
                        
                        $state = 501; // Por padrão, assumimos pendente (Prosseguir)
                        
                        if ($is_completed) {
                            if ($already_rewarded) {
                                $state = 500; // Completado
                            } else {
                                $state = 502; // Receber
                            }
                        }
                        
                        // Criar entrada para a tarefa (todas as tarefas devem aparecer)
                        $task = [
                            "id" => "1226094" . str_pad($id, 12, mt_rand(0, 9), STR_PAD_LEFT),
                            "promo_id" => "85100667711113",
                            "welfare_id" => $id,
                            "prefix" => "f51",
                            "title" => $info["title"],
                            "uid" => $user_id,
                            "username" => $user["mobile"],
                            "flag" => 1,
                            "state" => $state,
                            "limited_at" => 0,
                            "expired_at" => 0,
                            "receipt_at" => $already_rewarded ? time() : 0,
                            "remark" => "",
                            "device" => "0",
                            "device_ty" => "",
                            "ip" => "",
                            "amount" => $info["amount"],
                            "flow_multiple" => 1,
                            "created_at" => time(),
                            "check_deposit" => $id == "10" ? 1 : 0, // Apenas para primeiro depósito
                            "first_deposit_done" => 0,
                        ];
                        
                        $tasks[] = $task;
                    }
                    
                    $response = [
                        "status" => true,
                        "data" => $tasks,
                        "msg" => null,
                        "debug" => count($tasks) // Para verificar quantas tarefas estão sendo retornadas
                    ];
                } else {
                    $response = [
                        "status" => false,
                        "data" => "Usuário não autenticado.",
                        "msg" => "Usuário não autenticado.",
                    ];
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => "Usuário não autenticado.",
                    "msg" => "Usuário não autenticado.",
                ];
            }
            
            // Use JSON_UNESCAPED_UNICODE to avoid escaping Unicode characters
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit();
        }
        // Rota Member/award
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/award") {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    "amount" => 11575274645,
                    "num" => 0,
                    "prefix" => "f51",
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Banner

        // Verifica se a URI corresponde à rota desejada
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/banner") {
            $rotaEncontrada = true; // Rota encontrada

            // Variável de timestamp para evitar cache nas imagens
            $timestamp = time();

            // Verifique se a variável de conexão `$mysqli` está definida
            if (!isset($mysqli)) {
                die("Erro: Conexão com o banco de dados não está configurada.");
            }

            // Consulta ao banco de dados para buscar os banners
            $query =
                "SELECT id, titulo, img FROM banner WHERE status = 1 ORDER BY id ASC";
            $result = $mysqli->query($query);

            if (!$result) {
                die("Erro ao consultar o banco de dados: " . $mysqli->error);
            }

            $response_data = [];

            // Processa os banners encontrados
            while ($banner = $result->fetch_assoc()) {
                $response_data[] = [
                    "id" => (string) $banner["id"],
                    "title" => $banner["titulo"],
                    "content" => "",
                    "url" => "/activity/recommend-friends", // URL pode ser ajustada conforme necessidade
                    "sort" => (string) $banner["id"],
                    "images" => "/uploads/{$banner["img"]}?v=$timestamp", // Adicionando timestamp para evitar cache
                    "flags" => "1",
                    "kf_type" => 0,
                ];
            }

            // Monta a resposta com os banners do banco de dados
            $response = [
                "status" => true,
                "data" => $response_data,
            ];

            // Converte a resposta para JSON e envia para o cliente
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }

        // Rota Member/Slot/Hotgame - COM PRIORIDADE PGSOFT
        // Rota Member/Slot/Hotgame - COM PRIORIDADE PGSOFT E JOGOS ESPECÍFICOS
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/slot/hotgame") {
            header("Cache-Control: no-cache, must-revalidate");
            header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
        
            $response = [];
        
            // Parâmetros page e page_size da URL, valores padrão
            $page_size = 9; // fixo
            $page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;
            if ($page < 1) $page = 1;
            $offset = ($page - 1) * $page_size;
            
            // SQL para total de jogos populares
            $total_sql = "SELECT COUNT(*) AS total FROM games WHERE popular = 1";
            $total_result = $mysqli->query($total_sql);
        
            if (!$total_result) {
                error_log("Erro na consulta SQL de total de jogos: " . mysqli_error($mysqli));
                $response = [
                    "status" => false,
                    "msg" => "Erro ao acessar os jogos.",
                ];
                echo json_encode($response);
                exit();
            }
        
            $total_row = $total_result->fetch_assoc();
            $total_games = (int)$total_row["total"];
            $total_pages = ceil($total_games / $page_size);
        
            // Se a página solicitada for maior que o total de páginas, retorna sem dados
            if ($page > $total_pages && $total_games > 0) {
                $response = [
                    "status" => false,
                    "msg" => "Nenhum jogo encontrado",
                ];
                echo json_encode($response);
                exit();
            }
        
            // Definir ordem de prioridade dos jogos específicos
            $priority_games = [
                'Fortune Snake' => 1,
                'Fortune Tiger' => 2,
                'Fortune Rabbit' => 3,
                'Fortune Ox' => 4,
                'Fortune Mouse' => 5,
                'Cash Mania' => 6,
                'Fortune Dragon' => 7,
                'Grafitti Rush' => 8,
                'Ganesha Gold' => 9
            ];
        
            // Query MODIFICADA para priorizar PGSOFT e jogos específicos
            $sql = "SELECT id, game_code, game_name, provider, banner 
                    FROM games 
                    WHERE popular = 1 
                    ORDER BY 
                        CASE WHEN UPPER(provider) = 'PGSOFT' THEN 0 ELSE 1 END,
                        CASE 
                            WHEN game_name = 'Fortune Snake' THEN 1
                            WHEN game_name = 'Fortune Tiger' THEN 2  
                            WHEN game_name = 'Fortune Rabbit' THEN 3
                            WHEN game_name = 'Fortune Ox' THEN 4
                            WHEN game_name = 'Fortune Mouse' THEN 5
                            WHEN game_name = 'Cash Mania' THEN 6
                            WHEN game_name = 'Fortune Dragon' THEN 7
                            WHEN game_name = 'Grafitti Rush' THEN 8
                            WHEN game_name = 'Ganesha Gold' THEN 9
                            ELSE 999
                        END,
                        id DESC 
                    LIMIT ?, ?";
                        
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) {
                error_log("Erro no prepare: " . $mysqli->error);
                $response = [
                    "status" => false,
                    "msg" => "Erro ao preparar a consulta.",
                ];
                echo json_encode($response);
                exit();
            }
            $stmt->bind_param("ii", $offset, $page_size);
            $stmt->execute();
            $result = $stmt->get_result();
        
            if (!$result) {
                error_log("Erro na execução da consulta: " . $mysqli->error);
                $response = [
                    "status" => false,
                    "msg" => "Erro ao acessar os jogos.",
                ];
                echo json_encode($response);
                exit();
            }
        
            $games_data = [];
        
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $isFavorite = 0;
        
                    // Verifica se usuário está logado e busca favoritos
                    if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                        $qry = "SELECT favoritos FROM usuarios WHERE token = ?";
                        $stmtFav = $mysqli->prepare($qry);
                        if ($stmtFav) {
                            $stmtFav->bind_param("s", $_COOKIE["token_user"]);
                            $stmtFav->execute();
                            $resp = $stmtFav->get_result();
        
                            if ($resp && $resp->num_rows > 0) {
                                $datares = $resp->fetch_assoc();
                                $historicoAtual = !empty($datares["favoritos"]) ? explode(",", $datares["favoritos"]) : [];
                                $isFavorite = in_array($row["id"], $historicoAtual) ? 1 : 0;
                            }
                            $stmtFav->close();
                        }
                    }
        
                    // Verificar se é PGSOFT
                    $is_pgsoft = (strtoupper($row["provider"]) === 'PGSOFT') ? 1 : 0;
                    
                    // Verificar se é um jogo prioritário
                    $is_priority_game = isset($priority_games[$row["game_name"]]) ? 1 : 0;
                    $priority_order = isset($priority_games[$row["game_name"]]) ? $priority_games[$row["game_name"]] : 999;
        
                    // Definir sorting baseado na prioridade
                    $sorting = 99; // padrão
                    if ($is_pgsoft && $is_priority_game) {
                        $sorting = $priority_order; // Jogos PGSOFT prioritários ficam com ordem específica
                    } elseif ($is_pgsoft) {
                        $sorting = 10; // Outros jogos PGSOFT ficam após os prioritários
                    }
        
                    $games_data[] = [
                        "id" => $row["id"],
                        "platform_id" => "36595015200324",
                        "en_name" => $row["game_name"],
                        "client_type" => "",
                        "game_type" => "3",
                        "game_id" => $row["id"],
                        "img" => $row["banner"],
                        "is_hot" => 1,
                        "is_new" => 1,
                        "name" => $row["game_name"],
                        "sorting" => $sorting,
                        "vn_alias" => "Hổ May Mắn",
                        "prefix" => "f51",
                        "game_code" => $row["game_code"],
                        "updated_at" => 0,
                        "updated_name" => "",
                        "currency" => "BRL",
                        "is_recommend" => ($is_pgsoft && $is_priority_game) ? 1 : 0,
                        "maintained" => 0,
                        "min_admission" => 1,
                        "is_lobby" => 0,
                        "hot_sort" => $sorting, // Usar mesmo valor do sorting
                        "is_favorites" => $isFavorite,
                        "provider" => $row["provider"],
                        "is_pgsoft" => $is_pgsoft,
                        "is_priority_game" => $is_priority_game, // Flag para identificar jogos prioritários
                        "priority_order" => $priority_order, // Ordem de prioridade
                    ];
                }
        
                // Log para debug: quantos jogos PGSOFT e prioritários foram retornados
                $pgsoft_count = array_sum(array_column($games_data, 'is_pgsoft'));
                $priority_count = array_sum(array_column($games_data, 'is_priority_game'));
                error_log("[HOTGAME] Página $page: $pgsoft_count jogos PGSOFT, $priority_count jogos prioritários de " . count($games_data) . " total");
        
                $response = [
                    "status" => true,
                    "data" => [
                        "d" => $games_data,
                        "t" => $total_games,
                        "total_pages" => $total_pages,
                        "current_page" => $page,
                        // Dados adicionais para debug
                        "pgsoft_priority" => true,
                        "pgsoft_count_this_page" => $pgsoft_count,
                        "priority_games_count_this_page" => $priority_count,
                    ],
                ];
            } else {
                $response = [
                    "status" => false,
                    "msg" => "Nenhum jogo encontrado",
                ];
            }
        
            $stmt->close();
        
            echo json_encode($response, JSON_UNESCAPED_SLASHES);
            exit();
        }
        // Rota Promo/List  promoções
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/promo/list") {
            $rotaEncontrada = true; // Rota encontrada

            // Base URL automática
            $base_url =
                $_SERVER["REQUEST_SCHEME"] .
                "://" .
                $_SERVER["HTTP_HOST"] .
                "/uploads/";

            // Consulta SQL para pegar as promoções ativas (status = 1)
            $query = "SELECT img FROM promocoes WHERE status = 1";
            $result = $mysqli->query($query);

            // Verifica se há resultados
            if ($result->num_rows > 0) {
                $promocoes = [];

                while ($row = $result->fetch_assoc()) {
                    $promocoes[] = [
                        "static" => [
                            "list_web" => $base_url . $row["img"],
                            "list_h5" => $base_url . $row["img"],
                            "title_web" => $base_url . $row["img"],
                            "title_h5" => $base_url . $row["img"],
                            "share_h5" => "",
                        ],
                        "id" => uniqid(),
                        "title" => "Promoção ativa",
                        "state" => 1,
                        "flag" => "invite",
                        "grade" => "",
                        "login_af" => 0,
                        "login_bf" => 0,
                        "link_url" => "",
                    ];
                }

                // Retorna a resposta com promoções dinâmicas
                $response = [
                    "status" => true,
                    "data" => $promocoes,
                    "msg" => null,
                ];
            } else {
                // Caso não encontre promoções ativas
                $response = [
                    "status" => false,
                    "msg" => "Nenhuma promoção ativa encontrada.",
                ];
            }

            // Envia a resposta como JSON
            echo json_encode($response, JSON_PRETTY_PRINT);
        }

        // Rota Member/Notices
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/notices") {
            $rotaEncontrada = true; // Rota encontrada

            $stmt = $mysqli->prepare("SELECT * FROM popups WHERE status = 1");
            $stmt->execute();
            $result = $stmt->get_result();

            $popups = [];
            while ($row = $result->fetch_assoc()) {
                $popups[] = [
                    // "id" => $row['id'],
                    // "ty" => "",
                    // "name" => $row['name'],
                    // "portal" => ["pc", "h5", "app"],
                    // "img" => $url_base . 'uploads/' . $row['img'],
                    // "link" => $row['link'],
                    // "oper" => "",
                    // "sway" => 0,
                    // "sort" => 0,
                    // "state" => $row['status'],
                    // "op_at" => time(),
                    // "login_bf" => 2,
                    // "login_af" => 2,
                    // "close_today" => 0,
                    // "recipient_type" => 0,
                    // "recipient" => "",
                    "id" => $row["id"],
                    "title" => $row["titulo"],
                    "content" => $row["content"],
                    "redirect" => 2,
                    "redirect_url" => "",
                    "state" => 2,
                    "created_at" => 1731367362,
                    "created_uid" => "224241695755407081",
                    "created_name" => "superadmin",
                    "prefix" => "l37",
                    "is_pop" => 1,
                    "login_bf" => 2,
                    "login_af" => 2,
                    "is_read" => 1,
                ];
            }

            if (!empty($popups)) {
                $response = [
                    "status" => true,
                    "data" => [
                        "d" => $popups,
                    ],
                    "t" => 0,
                ];
            } else {
                $response = [
                    "status" => true,
                    "msg" => "Nenhum popup encontrado.",
                ];
            }

            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Player/list
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/player/list"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    "d" => [
                        [
                            "id" => "1", // ADICIONE SEMPRE O PROXIMO NUMERO. EX: ID ANTERIOR 266, NESSE ID COLOCA 267
                            "music_name" => "You Spin Me Round", // NOME DA MUSICA
                            "size" => "163000", // TAMANHO DA MUSICA, COLOCA UM TAMANHO APROXIMADO EM BYTES. 367000 BYTES DA UNS 3,67MB
                            "src" =>
                                "/br-music/siteadmin_upload_music_You+Spin+Me+Round.mp3", // CAMINHO DE ONDE ESTA O ARQUIVO DA MUSICA
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                            // RESTO É SÓ PRA ENCHER LINGUIÇA
                        ],
                        [
                            "id" => "2",
                            "music_name" => "Se Mordendo De Raiva",
                            "size" => "167000",
                            "src" => "/br-music/se mordendo de raiva.mp3", // CAMINHO DE ONDE ESTA O ARQUIVO DA MUSICA
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "3", // ID 2
                            "music_name" => "Yesterday-The Beatles",
                            "size" => "367000",
                            "src" => "/br-music/yesterday.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "4", // ID 2
                            "music_name" => "See You Again-Wiz+Khalifa",
                            "size" => "362000",
                            "src" => "/br-music/seeyou.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "5", // ID 2
                            "music_name" => "Without You-Mariah Carey",
                            "size" => "92000",
                            "src" => "/br-music/mariah.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "6", // ID 2
                            "music_name" => "Live It Up",
                            "size" => "317000",
                            "src" => "/br-music/live.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "7", // ID 2
                            "music_name" => "Waiting for Love",
                            "size" => "351000",
                            "src" => "/br-music/love.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "8", // ID 2
                            "music_name" => "Wait Wait Wait",
                            "size" => "321000",
                            "src" => "/br-music/wait.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "9", // ID 2
                            "music_name" => "Victory-anonymous",
                            "size" => "495000",
                            "src" => "/br-music/victory.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                        [
                            "id" => "10", // ID 2
                            "music_name" => "The Nights(Remix)",
                            "size" => "295000",
                            "src" => "/br-music/remix.mp3",
                            "sort" => 0,
                            "status" => 0,
                            "update_name" => "",
                            "update_at" => 0,
                            "create_at" => 0,
                        ],
                    ],
                    "t" => 8,
                    "config" => [
                        "player_switch" => 1,
                        "player_autoplay" => 0,
                    ],
                ],
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Marquee
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/marquee") {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota App/Upgrade
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/app/upgrade"
        ) {
            // Captura a query string
            $queryString = parse_url($requestURI, PHP_URL_QUERY);
            parse_str($queryString, $queryParams);

            // Verifica se a query string contém a chave 'dv'
            if (isset($queryParams["dv"]) && $queryParams["dv"] == 35) {
                $rotaEncontrada = true; // Rota encontrada

                // Aqui você pode definir a resposta como antes
                $response = [
                    "status" => true,
                    "data" => [
                        "id" => "",
                        "platform" => "android",
                        "version" => $dataconfig["versao_app_android"],
                        "is_force" => 0,
                        "content" => "
                 1 Otimização de campanha
                 ",
                        "url" => $dataconfig["link_app_android"],
                        "updated_at" => 0,
                        "updated_uid" => "",
                        "updated_name" => "",
                        "prefix" => "",
                        "model_type" => 0,
                    ],
                ];

                // Use JSON_UNESCAPED_UNICODE to avoid escaping Unicode characters
                $response_json = json_encode(
                    $response,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                );
                echo $response_json;
            }
            // Verifica se a query string contém a chave 'dv'
            if (isset($queryParams["dv"]) && $queryParams["dv"] == 36) {
                $rotaEncontrada = true; // Rota encontrada

                // Aqui você pode definir a resposta como antes
                $response = [
                    "status" => true,
                    "data" => [
                        "id" => "",
                        "platform" => "ios",
                        "version" => $dataconfig["versao_app_ios"],
                        "is_force" => 0,
                        "content" => "
                    1 Otimização de campanha
                    ",
                        "url" => $dataconfig["link_app_ios"],
                        "updated_at" => 0,
                        "updated_uid" => "",
                        "updated_name" => "",
                        "prefix" => "",
                        "model_type" => 0,
                    ],
                ];

                // Use JSON_UNESCAPED_UNICODE to avoid escaping Unicode characters
                $response_json = json_encode(
                    $response,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                );
                echo $response_json;
            }
        }
        // Rota Member/Point/Statistics
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/point/statistics"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    "facebook" => "",
                    "kwai" => "",
                    "tiktok" => "",
                    "google" => "",
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Rebate/Config
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/rebate/config"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => 3117973535451604,
                        "game_type" => 3,
                        "bet_amount" => 0,
                        "rebate_amount" => 0.1,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3118183146219625,
                        "game_type" => 3,
                        "bet_amount" => 1,
                        "rebate_amount" => 0.15,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3118402711650122,
                        "game_type" => 3,
                        "bet_amount" => 5,
                        "rebate_amount" => 0.18,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3118603221577640,
                        "game_type" => 3,
                        "bet_amount" => 10,
                        "rebate_amount" => 0.2,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3118811288439380,
                        "game_type" => 3,
                        "bet_amount" => 50,
                        "rebate_amount" => 0.3,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3119007217308780,
                        "game_type" => 3,
                        "bet_amount" => 100,
                        "rebate_amount" => 0.4,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3119159847745440,
                        "game_type" => 3,
                        "bet_amount" => 200,
                        "rebate_amount" => 0.6,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3119305445801466,
                        "game_type" => 3,
                        "bet_amount" => 500,
                        "rebate_amount" => 1,
                        "ty" => 1,
                    ],
                    [
                        "id" => 3119507707122527,
                        "game_type" => 3,
                        "bet_amount" => 1000,
                        "rebate_amount" => 1.5,
                        "ty" => 1,
                    ],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Info & Member/Short/Info
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/info" ||
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/short/info"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datres = mysqli_fetch_assoc($resp);

                    // Calculando o total de bet
                    $qry =
                        "SELECT SUM(bet_money) as total_bets FROM historico_play WHERE id_user=?";
                    $stmt = $mysqli->prepare($qry);
                    $stmt->bind_param("i", $datres["id"]);
                    $stmt->execute();
                    $resultado = $stmt->get_result();
                    $row = $resultado->fetch_assoc();
                    $total_bets =
                        $row["total_bets"] > 0 ? $row["total_bets"] : 0;

                    $bonusvip = 0; // inicializar com 0
                    $recompensa_vip = $datres["recompensa_vip"];

                    //var_dump($total_bets);

                    if ($total_bets >= 1000000000) {
                        $bonusvip = 6515.0;
                    } elseif ($total_bets >= 100000000) {
                        $bonusvip = 3000.0;
                    } elseif ($total_bets >= 20000000) {
                        $bonusvip = 1500.0;
                    } elseif ($total_bets >= 10000000) {
                        $bonusvip = 1250.0;
                    } elseif ($total_bets >= 7000000) {
                        $bonusvip = 800.0;
                    } elseif ($total_bets >= 5000000) {
                        $bonusvip = 600.0;
                    } elseif ($total_bets >= 3000000) {
                        $bonusvip = 400.0;
                    } elseif ($total_bets >= 1000000) {
                        $bonusvip = 200.0;
                    } elseif ($total_bets >= 600000) {
                        $bonusvip = 100.0;
                    } elseif ($total_bets >= 300000) {
                        $bonusvip = 50.0;
                    } elseif ($total_bets >= 100000) {
                        $bonusvip = 20.0;
                    } elseif ($total_bets >= 30000) {
                        $bonusvip = 10.0;
                    } elseif ($total_bets >= 10000) {
                        $bonusvip = 5.0;
                    }

                    if ($bonusvip > 0 && $recompensa_vip != $bonusvip) {
                        $saldo_novo = $datres["saldo"] + $bonusvip;
                        $nivel_vip_novo = $datres["vip"] + 1;
                        $total_recompensas_vip =
                            $datres["total_recompensa_vip"] + $bonusvip;
                        $atualizarsaldoqry = $mysqli->prepare(
                            "UPDATE usuarios SET saldo = ?, vip = ?, recompensa_vip = ?, total_recompensa_vip = ? WHERE id = ?"
                        );
                        $atualizarsaldoqry->bind_param(
                            "diddi",
                            $saldo_novo,
                            $nivel_vip_novo,
                            $bonusvip,
                            $total_recompensas_vip,
                            $datres["id"]
                        );
                        $atualizarsaldoqry->execute();
                    }

                    $proxvip = $datres["vip"] + 1;

                    $valor_vip_novo = 0; // iniciz o valor como 0

                    switch ($datres["vip"]) {
                        case 0:
                            $valor_vip_novo = 10000;
                            break;
                        case 1:
                            $valor_vip_novo = 30000;
                            break;
                        case 2:
                            $valor_vip_novo = 100000;
                            break;
                        case 3:
                            $valor_vip_novo = 300000;
                            break;
                        case 4:
                            $valor_vip_novo = 600000;
                            break;
                        case 5:
                            $valor_vip_novo = 1000000;
                            break;
                        case 6:
                            $valor_vip_novo = 3000000;
                            break;
                        case 7:
                            $valor_vip_novo = 5000000;
                            break;
                        case 8:
                            $valor_vip_novo = 7000000;
                            break;
                        case 9:
                            $valor_vip_novo = 10000000;
                            break;
                        case 10:
                            $valor_vip_novo = 13000000;
                            break;
                        case 11:
                            $valor_vip_novo = 16000000;
                            break;
                        case 12:
                            $valor_vip_novo = 20000000;
                            break;
                        case 13:
                            $valor_vip_novo = 100000000;
                            break;
                        case 14:
                            $valor_vip_novo = 1000000000;
                            break;
                        case 15:
                            $valor_vip_novo = 1000000000;
                            break;
                    }
                    
                    // Calculando o total de depósitos pagos
                    $qry_depositos = "SELECT SUM(valor) as total_depositos FROM transacoes WHERE usuario = ? AND tipo = 'deposito' AND status = 'pago'";
                    $stmt_depositos = $mysqli->prepare($qry_depositos);
                    $stmt_depositos->bind_param("i", $datres["id"]);
                    $stmt_depositos->execute();
                    $resultado_depositos = $stmt_depositos->get_result();
                    $row_depositos = $resultado_depositos->fetch_assoc();
                    $total_depositos = $row_depositos["total_depositos"] > 0 ? $row_depositos["total_depositos"] : 0;
                    
                    // Calculando o total de saques processados/pagos
                    $qry_saques = "SELECT SUM(valor) as total_saques FROM solicitacao_saques WHERE id_user = ? AND status = 1"; // assumindo que status 1 = pago
                    $stmt_saques = $mysqli->prepare($qry_saques);
                    $stmt_saques->bind_param("i", $datres["id"]);
                    $stmt_saques->execute();
                    $resultado_saques = $stmt_saques->get_result();
                    $row_saques = $resultado_saques->fetch_assoc();
                    $total_saques = $row_saques["total_saques"] > 0 ? $row_saques["total_saques"] : 0;

                    $userData = [
                        "status" => true,
                        "data" => [
                            "uid" => $datres["id"],
                            "username" => $datres["mobile"],
                            "password" => "0",
                            "birth" => $datres["data_nascimento"],
                            "realname" => "",
                            "email" => $datres["email"],
                            "phone" => $datres["celular"],
                            "zalo" => "",
                            "prefix" => "f51",
                            "tester" => "1",
                            "withdraw_pwd" => $datres["senha_saque"],
                            "regip" =>
                                "2804:15fc:1013:7601:d9b5:26b6:ded1:f82a",
                            "reg_device" => "xbwrlskpkz4b67ygeadbpj08hkssujif",
                            "reg_url" => "/?id=205158614",
                            "created_at" => 1725613453,
                            "last_login_ip" =>
                                "2804:15fc:1013:7601:d9b5:26b6:ded1:f82a",
                            "last_login_at" => 1725618194,
                            "source_id" => 1,
                            "first_deposit_at" => 0,
                            "first_deposit_amount" => "0.000",
                            "first_bet_at" => 0,
                            "first_bet_amount" => "0.000",
                            "second_deposit_at" => 0,
                            "second_deposit_amount" => "0.000",
                            "top_uid" => "174474690",
                            "top_name" => "xingchencaowin",
                            "parent_uid" => "205158614",
                            "parent_name" => "marciotb",
                            "bankcard_total" => 0,
                            "last_login_device" =>
                                "y4670ybncamy9l2mf59zvzlgme50cwaj",
                            "last_login_source" => 24,
                            "remarks" => "",
                            "state" => 1,
                            "level" => $datres["vip"],
                            "balance" => "0.0000",
                            "lock_amount" => "0.0000",
                            "commission" => "0.0000",
                            "group_name" => "xingchencaowin",
                            "agency_type" => 391,
                            "address" => "",
                            "avatar" => $datres["avatar"],
                            "last_withdraw_at" => "0",
                            "automatic" => 1,
                            "facebook" => $datres["facebook"],
                            "whatsapp" => $datres["whatsapp"],
                            "telegram" => $datres["telegram"],
                            "twitter" => $datres["twitter"],
                            "referer" => "",
                            "link_id" => "",
                            "device" => 0,
                            "fphone" => "",
                            "total_dept_amount" => number_format($total_depositos, 3), // Valor dinâmico calculado
                            "total_wdraw_amount" => number_format($total_saques, 3),   // Valor dinâmico calculado
                            "link_black_list" => 0,
                            "next_bet_requirement" => $valor_vip_novo, // campo do proximo valor do vip
                            "current_bet" => $total_bets,
                            "rate" => "30.00000",
                            "next_level" => $proxvip,
                            "rebate_amount" => "",
                            "agency_amount" => "",
                            "token" => $datres["token"],
                        ],
                        "msg" => null,
                    ];

                    // Converte o array associativo para JSON
                    echo json_encode($userData);
                } else {
                    $response = [
                        "code" => 0, // Indica falha
                        "msg" => "Usuário sem efetuar login", // Mensagem de erro
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Token não encontrado ou inválido",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Message/num
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/message/num"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => 0,
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Password/Check
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/password/check"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $_COOKIE["token_user"]);
                $stmt->execute();
                $resp = $stmt->get_result();

                if ($resp->num_rows > 0) {
                    $datares = $resp->fetch_assoc();

                    // Verificação do campo senha_saque
                    if (isset($datares["senha_saque"])) {
                        if ($datares["senha_saque"] == 1) {
                            $response = [
                                "status" => true,
                                "data" => "1000",
                                "msg" => null,
                            ];
                        } else {
                            $response = [
                                "status" => true,
                                "data" => "1249",
                                "msg" => null,
                            ];
                        }
                        echo json_encode($response);
                        exit();
                    }
                } else {
                    $response = [
                        "code" => 0, // Falha
                        "msg" => "Usuário sem efetuar login",
                        "time" => time(),
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Link/list
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/link/list") {
            $rotaEncontrada = true; // Rota encontrada
            // Verifica se o cookie 'token_user' está definido e não está vazio
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $token = mysqli_real_escape_string(
                    $mysqli,
                    $_COOKIE["token_user"]
                );
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datres = mysqli_fetch_assoc($resp);
                    $userData = [
                        "status" => true,
                        "data" => [
                            [
                                "id" => $datres["id"],
                                "uid" => $datres["id"],
                                "username" => $datres["mobile"],
                                "short_url" => "id=" . $datres["invite_code"],
                                "code" => $datres["invite_code"],
                                "prefix" => "",
                                "created_at" => "",
                                "tester" => "",
                            ],
                        ],
                        "msg" => null,
                    ];

                    // Converte o array associativo para JSON
                    echo json_encode($userData);
                } else {
                    $response = [
                        "code" => 0, // Indica falha
                        "data" => "Usuário sem efetuar login",
                        "msg" => "Usuário sem efetuar login", // Mensagem de erro
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => "Você não está logado.",
                    "msg" => "Token não encontrado ou inválido",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }

if (parse_url($requestURI, PHP_URL_PATH) === "/api/promo/promo/wait/pick") {
            $rotaEncontrada = true; // Rota encontrada
            
            // Verificar autenticação
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $user = mysqli_fetch_assoc($resp);
                    $user_id = $user["id"];
                    
                    // Lista de recompensas disponíveis - NOVA ESTRUTURA ORGANIZADA
                    $available_rewards = [
                        "1" => ["title" => "Faça o download do APP, instale e faça login no aplicativo pela primeira vez", "amount" => 0.99],
                        "2" => ["title" => "Salve atalho de mesa", "amount" => 0.50],
                        "3" => ["title" => "Primeira retirada", "amount" => 1.99],
                        "4" => ["title" => "Definir nascimento", "amount" => 1.99],
                        "5" => ["title" => "Definir senha de saque", "amount" => 1.99],
                        "6" => ["title" => "Adicionar conta de saque", "amount" => 2.99],
                        "7" => ["title" => "Definir avatar", "amount" => 2.99],
                        "8" => ["title" => "Vincular telefone à conta", "amount" => 1.99],
                        "9" => ["title" => "Completar perfil com e-mail", "amount" => 1.50],
                        "10" => ["title" => "Realizar primeiro depósito", "amount" => 3.99],
                    //    "11" => ["title" => "Apostar em um jogo qualquer", "amount" => 2.50],
                    //    "12" => ["title" => "Compartilhar o site nas redes sociais", "amount" => 1.75],
                    ];
                    
                    // Verificar cada tarefa se foi concluída e não recompensada
                    $tasks_to_collect = [];
                    
                    // Verificar tarefas
                    foreach ($available_rewards as $id => $info) {
                        // Verificar se a tarefa foi concluída
                        $is_completed = false;
                        
                        switch($id) {
                            case "1": // Login app - verificação real necessária
                                $is_completed = false; // Implementar verificação real quando necessário
                                break;
                            case "2": // Atalho mesa - verificação real necessária  
                                $is_completed = false; // Implementar verificação real quando necessário
                                break;
                            case "3": // Primeira retirada - Verificação REAL
                                // Verificar se existe alguma retirada paga
                                $withdraw_qry = "SELECT COUNT(*) as count FROM transacoes 
                                              WHERE usuario = '$user_id' 
                                              AND tipo = 'saque' 
                                              AND status = 'pago'";
                                $withdraw_result = mysqli_query($mysqli, $withdraw_qry);
                                if ($withdraw_result) {
                                    $withdraw_data = mysqli_fetch_assoc($withdraw_result);
                                    $is_completed = $withdraw_data["count"] > 0;
                                } else {
                                    $is_completed = false;
                                }
                                break;
                            case "4": // Data nascimento - Verificação REAL
                                $is_completed = !empty($user["data_nascimento"]) || !empty($user["birth"]);
                                break;
                            case "5": // Definir senha de saque - Verificação REAL
                                $is_completed = !empty($user["senha_saque"]) || !empty($user["withdrawal_password"]);
                                break;
                            case "6": // Adicionar conta de saque - Verificação REAL
                                // Verificar se tem conta bancária ou chave PIX cadastrada
                                $bank_qry = "SELECT COUNT(*) as count FROM contas_bancarias 
                                           WHERE usuario_id = '$user_id'";
                                $bank_result = mysqli_query($mysqli, $bank_qry);
                                if ($bank_result) {
                                    $bank_data = mysqli_fetch_assoc($bank_result);
                                    $is_completed = $bank_data["count"] > 0 || !empty($user["chave_pix"]);
                                } else {
                                    $is_completed = !empty($user["chave_pix"]);
                                }
                                break;
                            case "7": // Definir avatar - Verificação REAL
                                $is_completed = ($user["avatar"] !== 1 && $user["avatar"] > 1);
                                break;
                            case "8": // Vincular telefone
                                $is_completed = !empty($user["celular"]) && $user["celular"] != $user["mobile"];
                                break;
                            case "9": // Completar perfil com e-mail
                                $is_completed = !empty($user["email"]);
                                break;
                            case "10": // Primeiro depósito
                                // Verificar se existe algum depósito pago
                                $deposit_qry = "SELECT COUNT(*) as count FROM transacoes 
                                              WHERE usuario = '$user_id' 
                                              AND tipo = 'deposito' 
                                              AND status = 'pago'";
                                $deposit_result = mysqli_query($mysqli, $deposit_qry);
                                if ($deposit_result) {
                                    $deposit_data = mysqli_fetch_assoc($deposit_result);
                                    $is_completed = $deposit_data["count"] > 0;
                                } else {
                                    $is_completed = false;
                                }
                                break;
                            case "11": // Apostar em jogo
                                // Verificar se fez alguma aposta
                                $bet_qry = "SELECT COUNT(*) as count FROM historico_play 
                                          WHERE id_user = '$user_id'";
                                $bet_result = mysqli_query($mysqli, $bet_qry);
                                if ($bet_result) {
                                    $bet_data = mysqli_fetch_assoc($bet_result);
                                    $is_completed = $bet_data["count"] > 0;
                                } else {
                                    $is_completed = false;
                                }
                                break;
                            case "12": // Compartilhar site
                                // Essa teria que ter um campo na tabela de usuários para rastrear
                                // Por enquanto vamos assumir como não concluída
                                $is_completed = false;
                                break;
                        }
                        
                        // Verificar se já recebeu recompensa
                        $check_qry = "SELECT * FROM tarefas_concluidas 
                                     WHERE id_usuario = '$user_id' 
                                     AND welfare_id = '$id'";
                        $check_resp = mysqli_query($mysqli, $check_qry);
                        
                        $already_rewarded = ($check_resp && mysqli_num_rows($check_resp) > 0);
                        
                        // Adicionar à lista somente se for estado 502 (Concluída mas não resgatada)
                        if ($is_completed && !$already_rewarded) {
                            $tasks_to_collect[] = [
                                "id" => $id,
                                "title" => $info["title"],
                                "amount" => $info["amount"]
                            ];
                        }
                    }
                    
                    // Se tiver tarefas para coletar, retornar a primeira
                    if (!empty($tasks_to_collect)) {
                        $task = $tasks_to_collect[0];
                        $task_id = $task["id"];
                        $amount = $task["amount"];
                        $title = $task["title"];
                        
                        // Criar formato de resposta esperado
                        $reward_data = [
                            "id" => "1635777" . str_pad(mt_rand(0, 999999), 11, mt_rand(0, 9), STR_PAD_LEFT),
                            "promo_id" => "85100667711113",
                            "welfare_id" => $task_id,
                            "prefix" => "",
                            "title" => $title,
                            "uid" => "",
                            "username" => "",
                            "flag" => 0,
                            "state" => 502, // Estado para prêmio disponível para coleta
                            "limited_at" => 0,
                            "expired_at" => 0,
                            "receipt_at" => 0,
                            "remark" => "",
                            "device" => "",
                            "device_ty" => "",
                            "ip" => "",
                            "amount" => $amount,
                            "flow_multiple" => 0,
                            "created_at" => time(),
                            "check_deposit" => $task_id == "10" ? 1 : 0, // Apenas para primeiro depósito
                            "first_deposit_done" => 0,
                            "temp_add_record" => 0
                        ];
                        
                        // Retornar resposta no formato esperado
                        $response = [
                            "status" => true,
                            "data" => [
                                "d" => [$reward_data],
                                "agg" => (string)$amount
                            ],
                            "msg" => null
                        ];
                    } else {
                        // Nenhuma tarefa pendente
                        $response = [
                            "status" => true,
                            "data" => [
                                "d" => null,
                                "agg" => "0"
                            ],
                            "msg" => null
                        ];
                    }
                } else {
                    $response = [
                        "status" => false,
                        "data" => [
                            "d" => null,
                            "agg" => "0"
                        ],
                        "msg" => "Usuário não autenticado."
                    ];
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => [
                        "d" => null,
                        "agg" => "0"
                    ],
                    "msg" => "Usuário não autenticado."
                ];
            }
            
            // Garantir que a resposta seja em JSON e com os headers corretos
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        }
        
        // Rota Promo/Welfare/Receive
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/promo/welfare/receive") {
        $rotaEncontrada = true; // Rota encontrada
        
        // Verificar autenticação
        if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
            $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
            $qry = "SELECT * FROM usuarios WHERE token='$token'";
            $resp = mysqli_query($mysqli, $qry);
            
            if (mysqli_num_rows($resp) > 0) {
                $user = mysqli_fetch_assoc($resp);
                $user_id = $user["id"];
                
                // ===== VERIFICAÇÃO DE DEPÓSITO MÍNIMO =====
                // Verificar se o usuário tem pelo menos um depósito de R$ 20,00 ou mais
                $deposit_check_qry = "SELECT COUNT(*) as count FROM transacoes 
                                    WHERE usuario = '$user_id' 
                                    AND tipo = 'deposito' 
                                    AND status = 'pago' 
                                    AND valor >= 20.00";
                $deposit_check_result = mysqli_query($mysqli, $deposit_check_qry);
                
                $has_minimum_deposit = false;
                if ($deposit_check_result) {
                    $deposit_check_data = mysqli_fetch_assoc($deposit_check_result);
                    $has_minimum_deposit = $deposit_check_data["count"] > 0;
                }
                
                // Se não tem depósito mínimo, retornar erro
                if (!$has_minimum_deposit) {
                    $response = [
                        "status" => false,
                        "data" => "Para resgatar recompensas, você precisa ter pelo menos um depósito de R$ 20,00.",
                        "msg" => "Depósito mínimo de R$ 20,00 necessário para resgatar recompensas."
                    ];
                    
                    header('Content-Type: application/json');
                    echo json_encode($response);
                    exit();
                }
                // ===== FIM DA VERIFICAÇÃO DE DEPÓSITO =====
                
                // Obter parâmetros GET
                $reward_id = isset($_GET['id']) ? mysqli_real_escape_string($mysqli, $_GET['id']) : null;
                $device_no = isset($_GET['device_no']) ? mysqli_real_escape_string($mysqli, $_GET['device_no']) : null;
                $timestamp = isset($_GET['t']) ? mysqli_real_escape_string($mysqli, $_GET['t']) : null;
                
                // Lista de recompensas disponíveis - NOVA ESTRUTURA ORGANIZADA
                $available_rewards = [
                    "1" => ["title" => "Faça o download do APP, instale e faça login no aplicativo pela primeira vez", "amount" => 0.99],
                    "2" => ["title" => "Salve atalho de mesa", "amount" => 0.50],
                    "3" => ["title" => "Primeira retirada", "amount" => 1.99],
                    "4" => ["title" => "Definir nascimento", "amount" => 1.99],
                    "5" => ["title" => "Definir senha de saque", "amount" => 1.99],
                    "6" => ["title" => "Adicionar conta de saque", "amount" => 2.99],
                    "7" => ["title" => "Definir avatar", "amount" => 2.99],
                    "8" => ["title" => "Vincular telefone à conta", "amount" => 1.99],
                    "9" => ["title" => "Completar perfil com e-mail", "amount" => 1.50],
                    "10" => ["title" => "Realizar primeiro depósito", "amount" => 3.99],
                //    "11" => ["title" => "Apostar em um jogo qualquer", "amount" => 2.50],
                //    "12" => ["title" => "Compartilhar o site nas redes sociais", "amount" => 1.75],
                ];
                
                // Tentar extrair welfare_id do reward_id, se possível
                preg_match('/(\d+)$/', $reward_id, $matches);
                $extracted_welfare_id = isset($matches[1]) ? $matches[1] : null;
                
                // Encontrar a próxima tarefa concluída mas não recompensada
                $welfare_id = null;
                $amount = null;
                $title = null;
                
                // Se temos um welfare_id extraído, verifique se a tarefa está disponível
                if ($extracted_welfare_id && isset($available_rewards[$extracted_welfare_id])) {
                    // Verificar se já recebeu recompensa (primeira verificação)
                    $check_task_qry = "SELECT * FROM tarefas_concluidas 
                                     WHERE id_usuario = '$user_id' 
                                     AND welfare_id = '$extracted_welfare_id'";
                    $check_task_resp = mysqli_query($mysqli, $check_task_qry);
                    $already_rewarded = ($check_task_resp && mysqli_num_rows($check_task_resp) > 0);
                    
                    // Verificar se a tarefa está concluída
                    $is_completed = false;
                    
                    switch($extracted_welfare_id) {
                        case "1": // Login app - verificação real necessária
                            $is_completed = false; // Implementar verificação real quando necessário
                            break;
                        case "2": // Atalho mesa - verificação real necessária  
                            $is_completed = false; // Implementar verificação real quando necessário
                            break;
                        case "3": // Primeira retirada - Verificação REAL
                            // Verificar se existe alguma retirada paga
                            $withdraw_qry = "SELECT COUNT(*) as count FROM transacoes 
                                          WHERE usuario = '$user_id' 
                                          AND tipo = 'saque' 
                                          AND status = 'pago'";
                            $withdraw_result = mysqli_query($mysqli, $withdraw_qry);
                            if ($withdraw_result) {
                                $withdraw_data = mysqli_fetch_assoc($withdraw_result);
                                $is_completed = $withdraw_data["count"] > 0;
                            } else {
                                $is_completed = false;
                            }
                            break;
                        case "4": // Data nascimento - Verificação REAL
                            $is_completed = !empty($user["data_nascimento"]) || !empty($user["birth"]);
                            break;
                        case "5": // Definir senha de saque - Verificação REAL
                            $is_completed = !empty($user["senha_saque"]) || !empty($user["withdrawal_password"]);
                            break;
                        case "6": // Adicionar conta de saque - Verificação REAL
                            // Verificar se tem conta bancária ou chave PIX cadastrada
                            $bank_qry = "SELECT COUNT(*) as count FROM contas_bancarias 
                                       WHERE usuario_id = '$user_id'";
                            $bank_result = mysqli_query($mysqli, $bank_qry);
                            if ($bank_result) {
                                $bank_data = mysqli_fetch_assoc($bank_result);
                                $is_completed = $bank_data["count"] > 0 || !empty($user["chave_pix"]);
                            } else {
                                $is_completed = !empty($user["chave_pix"]);
                            }
                            break;
                        case "7": // Definir avatar - Verificação REAL
                            $is_completed = ($user["avatar"] !== 1 && $user["avatar"] > 1);
                            break;
                        case "8": // Vincular telefone
                            $is_completed = !empty($user["celular"]) && $user["celular"] != $user["mobile"];
                            break;
                        case "9": // Completar perfil com e-mail
                            $is_completed = !empty($user["email"]);
                            break;
                        case "10": // Primeiro depósito
                            // Verificar se existe algum depósito pago
                            $deposit_qry = "SELECT COUNT(*) as count FROM transacoes 
                                          WHERE usuario = '$user_id' 
                                          AND tipo = 'deposito' 
                                          AND status = 'pago'";
                            $deposit_result = mysqli_query($mysqli, $deposit_qry);
                            if ($deposit_result) {
                                $deposit_data = mysqli_fetch_assoc($deposit_result);
                                $is_completed = $deposit_data["count"] > 0;
                            } else {
                                $is_completed = false;
                            }
                            break;
                        case "11": // Apostar em jogo
                            // Verificar se fez alguma aposta
                            $bet_qry = "SELECT COUNT(*) as count FROM historico_play 
                                      WHERE id_user = '$user_id'";
                            $bet_result = mysqli_query($mysqli, $bet_qry);
                            if ($bet_result) {
                                $bet_data = mysqli_fetch_assoc($bet_result);
                                $is_completed = $bet_data["count"] > 0;
                            } else {
                                $is_completed = false;
                            }
                            break;
                        case "12": // Compartilhar site
                            // Essa teria que ter um campo na tabela de usuários para rastrear
                            // Por enquanto vamos assumir como não concluída
                            $is_completed = false;
                            break;
                    }
                    
                    // Se a tarefa está concluída e não foi recompensada, usamos ela
                    if ($is_completed && !$already_rewarded) {
                        $welfare_id = $extracted_welfare_id;
                        $amount = $available_rewards[$welfare_id]["amount"];
                        $title = $available_rewards[$welfare_id]["title"];
                    }
                }
                
                // Se não encontramos uma tarefa específica, buscamos a próxima disponível
                if (!$welfare_id) {
                    // Verificar tarefas concluídas mas não recompensadas
                    foreach ($available_rewards as $id => $info) {
                        // Verificar se a tarefa foi concluída
                        $is_completed = false;
                        
                        switch($id) {
                            case "1": // Login app - verificação real necessária
                                $is_completed = false; // Implementar verificação real quando necessário
                                break;
                            case "2": // Atalho mesa - verificação real necessária  
                                $is_completed = false; // Implementar verificação real quando necessário
                                break;
                            case "3": // Primeira retirada - Verificação REAL
                                // Verificar se existe alguma retirada paga
                                $withdraw_qry = "SELECT COUNT(*) as count FROM transacoes 
                                              WHERE usuario = '$user_id' 
                                              AND tipo = 'saque' 
                                              AND status = 'pago'";
                                $withdraw_result = mysqli_query($mysqli, $withdraw_qry);
                                if ($withdraw_result) {
                                    $withdraw_data = mysqli_fetch_assoc($withdraw_result);
                                    $is_completed = $withdraw_data["count"] > 0;
                                } else {
                                    $is_completed = false;
                                }
                                break;
                            case "4": // Data nascimento - Verificação REAL
                                $is_completed = !empty($user["data_nascimento"]) || !empty($user["birth"]);
                                break;
                            case "5": // Definir senha de saque - Verificação REAL
                                $is_completed = !empty($user["senha_saque"]) || !empty($user["withdrawal_password"]);
                                break;
                            case "6": // Adicionar conta de saque - Verificação REAL
                                // Verificar se tem conta bancária ou chave PIX cadastrada
                                $bank_qry = "SELECT COUNT(*) as count FROM contas_bancarias 
                                           WHERE usuario_id = '$user_id'";
                                $bank_result = mysqli_query($mysqli, $bank_qry);
                                if ($bank_result) {
                                    $bank_data = mysqli_fetch_assoc($bank_result);
                                    $is_completed = $bank_data["count"] > 0 || !empty($user["chave_pix"]);
                                } else {
                                    $is_completed = !empty($user["chave_pix"]);
                                }
                                break;
                            case "7": // Definir avatar - Verificação REAL
                                $is_completed = ($user["avatar"] !== 1 && $user["avatar"] > 1);
                                break;
                            case "8": // Vincular telefone
                                $is_completed = !empty($user["celular"]) && $user["celular"] != $user["mobile"];
                                break;
                            case "9": // Completar perfil com e-mail
                                $is_completed = !empty($user["email"]);
                                break;
                            case "10": // Primeiro depósito
                                // Verificar se existe algum depósito pago
                                $deposit_qry = "SELECT COUNT(*) as count FROM transacoes 
                                              WHERE usuario = '$user_id' 
                                              AND tipo = 'deposito' 
                                              AND status = 'pago'";
                                $deposit_result = mysqli_query($mysqli, $deposit_qry);
                                if ($deposit_result) {
                                    $deposit_data = mysqli_fetch_assoc($deposit_result);
                                    $is_completed = $deposit_data["count"] > 0;
                                } else {
                                    $is_completed = false;
                                }
                                break;
                            case "11": // Apostar em jogo
                                // Verificar se fez alguma aposta
                                $bet_qry = "SELECT COUNT(*) as count FROM historico_play 
                                          WHERE id_user = '$user_id'";
                                $bet_result = mysqli_query($mysqli, $bet_qry);
                                if ($bet_result) {
                                    $bet_data = mysqli_fetch_assoc($bet_result);
                                    $is_completed = $bet_data["count"] > 0;
                                } else {
                                    $is_completed = false;
                                }
                                break;
                            case "12": // Compartilhar site
                                // Essa teria que ter um campo na tabela de usuários para rastrear
                                // Por enquanto vamos assumir como não concluída
                                $is_completed = false;
                                break;
                        }
                        
                        // Verificar se já recebeu recompensa
                        $check_qry = "SELECT * FROM tarefas_concluidas 
                                     WHERE id_usuario = '$user_id' 
                                     AND welfare_id = '$id'";
                        $check_resp = mysqli_query($mysqli, $check_qry);
                        
                        $already_rewarded = ($check_resp && mysqli_num_rows($check_resp) > 0);
                        
                        // Se concluída e não recompensada (estado 502), usar esta
                        if ($is_completed && !$already_rewarded) {
                            $welfare_id = $id;
                            $amount = $info["amount"];
                            $title = $info["title"];
                            break; // Pegamos a primeira tarefa disponível
                        }
                    }
                }
                
                // Se encontrou uma tarefa para processar
                if ($welfare_id) {
                    // Processar a recompensa
                    $update_qry = "UPDATE usuarios 
                                  SET saldo = saldo + '$amount' 
                                  WHERE id = '$user_id'";
                    
                    if (mysqli_query($mysqli, $update_qry)) {
                        // Registrar a tarefa como concluída
                        $register_qry = "INSERT INTO tarefas_concluidas 
                                        (id_usuario, welfare_id, concluido_em, recompensa, status) 
                                        VALUES ('$user_id', '$welfare_id', NOW(), '$amount', 1)
                                        ON DUPLICATE KEY UPDATE 
                                        concluido_em = NOW(), 
                                        recompensa = '$amount', 
                                        status = 1";
                        
                        mysqli_query($mysqli, $register_qry);
                        
                        // Criar resposta de sucesso
                        $response = [
                            "status" => true,
                            "data" => [
                                "amount" => $amount,
                                "welfare_id" => $welfare_id,
                                "id" => $reward_id ?: "1635777" . str_pad(mt_rand(0, 999999), 11, mt_rand(0, 9), STR_PAD_LEFT),
                                "title" => $title
                            ],
                            "msg" => "Parabéns! Você recebeu R$" . number_format($amount, 2, ",", ".") . "!"
                        ];
                        
                        // Log de sucesso
                        error_log("Recompensa processada: welfare_id=$welfare_id, amount=$amount, user=$user_id");
                    } else {
                        $response = [
                            "status" => false,
                            "data" => "Erro ao processar recompensa. Tente novamente.",
                            "msg" => "Erro ao processar recompensa. Tente novamente."
                        ];
                        
                        // Log de erro
                        error_log("Erro ao processar recompensa: " . mysqli_error($mysqli));
                    }
                } else {
                    $response = [
                        "status" => false,
                        "data" => "Nenhuma recompensa disponível para coleta.",
                        "msg" => "Nenhuma recompensa disponível para coleta."
                    ];
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => "Usuário não autenticado.",
                    "msg" => "Usuário não autenticado."
                ];
            }
        } else {
            $response = [
                "status" => false,
                "data" => "Usuário não autenticado.",
                "msg" => "Usuário não autenticado."
            ];
        }
        
        // Garantir que a resposta seja em JSON e com os headers corretos
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

        // Rota Member/Point/Statistics/Deposit
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/point/statistics/deposit"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Finance/Channel/type
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/finance/channel/type"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    // [
                    //     "id" => "18",
                    //     "name" => "Moeda digital",
                    //     "alias" => "Moeda digital",
                    //     "state" => 0,
                    //     "sort" => 5,
                    //     "flow_multiple" => 1
                    // ],
                    [
                        "id" => "8",
                        "name" => "PIX",
                        "alias" => "PIX",
                        "state" => 1,
                        "sort" => 100,
                        "flow_multiple" => 1,
                    ],
                ],
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Finance/Channel/list
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/finance/channel/list"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            // Obter a configuração do banco de dados
            $dataconfig_query =
                "SELECT mindep, minimo_deposito FROM config WHERE id = 1";
            $dataconfig_result = mysqli_query($mysqli, $dataconfig_query);
            $dataconfig = mysqli_fetch_assoc($dataconfig_result);

            // Obter e validar o valor mínimo de depósito
            $min_deposit_value = isset($dataconfig["minimo_deposito"])
                ? (int) $dataconfig["minimo_deposito"]
                : 10;

            // Verificar se existe a configuração e separá-la por vírgula
            $mindep = isset($dataconfig["mindep"])
                ? explode(",", $dataconfig["mindep"])
                : [];

            // Filtrar valores menores que o mínimo
            $filtered_mindep = [];
            foreach ($mindep as $deposit_amount) {
                if ((int) $deposit_amount >= $min_deposit_value) {
                    $filtered_mindep[] = $deposit_amount;
                }
            }

            // Se não houver valores válidos, usar o valor mínimo
            if (empty($filtered_mindep)) {
                $filtered_mindep[] = (string) $min_deposit_value;
            }

            // Construir a lista de bônus com base nos valores de mindep filtrados
            $bonus_list = [];
            foreach ($filtered_mindep as $deposit_amount) {
                $bonus_list[] = [
                    "deposit_amount" => (int) $deposit_amount,
                    "bonus_amount" => 0, // Você pode restaurar a lógica de bônus se desejar: (int) $deposit_amount * 0.1
                    "rate" => 0,
                    "levels" => "",
                    "bonus_type" => 0,
                ];
            }

            // Resposta com os dados
            $response = [
                "status" => true,
                "data" => [
                    [
                        "updated_at" => 1731029386,
                        "is_zone" => 1,
                        "factory_name" => "",
                        "deposit" => 0,
                        "receipt_address" => "",
                        "channel_type_id" => "8",
                        "fmax" => 50000,
                        "discount" => "0.00",
                        "operator" => "",
                        "protocol" => "",
                        "is_verify_member" => 0,
                        "state" => "1",
                        "is_rang" => 2,
                        "crowd" => 0,
                        "web_img" => "",
                        "daily_max_amount" => 9999999,
                        "account_number" => "",
                        "daily_finish_amount" => 0,
                        "bonus_list1" => [],
                        "show_name" => "PIX [HOT] 🔥",
                        "sort" => 2,
                        "h5_img" => "",
                        "grade_list" =>
                            "2025,1009,48,47,46,44,43,42,41,40,39,38,37,36,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                        "currency" => "",
                        "bank_name" => "",
                        "account_holder" => "",
                        "bonus_list2" => [],
                        "fmin" => $min_deposit_value, // Usar valor mínimo aqui
                        "app_img" => "",
                        "flag" => 1,
                        "third_code" => "",
                        // Alteração fundamental: definir "min" para o valor mínimo em vez de 0
                        "list" =>
                            '[{"max": 0, "min": ' .
                            $min_deposit_value .
                            ', "flag": 1, "rate": "0", "level": "2025,1009,48,47,46,44,43,42,41,40,39,38,37,36,35,34,1001,2026,1003,1004,1005,1006,1007,1008,1002", "tagsArr": ["2025", "1009", "48", "47", "46", "44", "43", "42", "41", "40", "39", "38", "37", "36", "35", "34", "1001", "2026", "1003", "1004", "1005", "1006", "1007", "1008", "1002"]}]',
                        "amount_list" => implode(",", $filtered_mindep), // Usar valores filtrados
                        "vip_list" => "0,1,2,3,4,5,6,7,8,9,10,11,12,13,14",
                        "is_fast" => 1,
                        "transfer_note_type" => 0,
                        "created_at" => 1,
                        "bonus_list" => $bonus_list,
                        "balance" => "",
                        "offline_flag" => 0,
                        "id" => "1200",
                        "factory_id" => "200",
                        "comment" => "CASHPAY代收",
                    ],
                ],
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Record/Trade
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/record/trade"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                // Supondo que a variável $mysqli é a conexão com o banco de dados já existente

                // Obter o token do usuário
                $token_user = $_COOKIE["token_user"];

                // Captura a query string
                $queryString = parse_url($requestURI, PHP_URL_QUERY);
                parse_str($queryString, $queryParams);

                // Verifica se a query string contém a chave 'flag'
                if (
                    isset($queryParams["flag"]) &&
                    $queryParams["flag"] == 272
                ) {
                    // Consultar o banco de dados para obter o ID do usuário associado ao token
                    $qry = "SELECT * FROM usuarios WHERE token=?";
                    $stmt = $mysqli->prepare($qry);
                    $stmt->bind_param("s", $token_user);
                    $stmt->execute();
                    $result_user = $stmt->get_result();

                    if ($result_user->num_rows > 0) {
                        $user = $result_user->fetch_assoc();
                        $user_id = $user["id"];

                        // Consultar os saques do usuário específico
                        $sql =
                            "SELECT * FROM solicitacao_saques WHERE id_user = ?";
                        $stmt = $mysqli->prepare($sql);
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();

                        if ($result) {
                            if ($result->num_rows > 0) {
                                // Armazenar os dados dos saques em um array
                                $saques = [];
                                while ($row = $result->fetch_assoc()) {
                                    // Determinar o valor de "state" com base no "status"
                                    $state = 0;
                                    if ($row["status"] === "0") {
                                        $state = 361;
                                    } elseif ($row["status"] === "1") {
                                        $state = 362;
                                    }

                                    $chaveph = localizarchavepix($row["pix"]);

                                    // Filtrar os dados retornados para incluir apenas os campos desejados
                                    $saques[] = [
                                        "flag" => 271,
                                        "id" => $row["id"], // Substitua com o campo correspondente
                                        "ty" => 1,
                                        // Exibir apenas os primeiros 12 caracteres do transacao_id
                                        "bill_no" => substr(
                                            $row["transacao_id"],
                                            0,
                                            12
                                        ),
                                        "platform_id" => "",
                                        "transfer_type" => 1,
                                        "amount" => $row["valor"], // Substitua com o campo correspondente
                                        "created_at" => $row["data_cad"] . " " . $row["data_hora"], // CORREÇÃO: Combina data e hora
                                        "state" => $state, // Estado com base no status
                                        "remark" => $chaveph, // Substitua com o campo correspondente
                                        "ptitle" => "",
                                        "username" => $user["mobile"], // Substitua com o campo correspondente
                                        "parent_name" =>
                                            $user["invitation_code"] ||
                                            "phillypsdev", // Substitua com o campo correspondente
                                        "balance" => "",
                                        "channel_id" => "8",
                                        "channel_name" => "PIX",
                                        "pay_name" => "PIX7",
                                        "real_name" => $user["mobile"], // Substitua com o campo correspondente
                                        "account" => "",
                                        "updated_at" => 0,
                                        "ramount" => "",
                                        "discount" => "",
                                        "bank_ty" => 0,
                                        "channel_type_name" => "PIX",
                                    ];
                                }

                                // Preparar a resposta com os dados coletados e o número total de linhas
                                $response = [
                                    "status" => true,
                                    "data" => [
                                        "t" => $result->num_rows, // Número total de rows
                                        "d" => $saques,
                                    ],
                                    "s" => 0,
                                    "agg" => null,
                                    "msg" => null,
                                ];
                            } else {
                                $response = [
                                    "status" => true,
                                    "data" => [
                                        "t" => 0, // Sem transações
                                        "d" => [],
                                    ],
                                    "s" => 0,
                                    "agg" => null,
                                    "msg" => null,
                                ];
                            }
                        } else {
                            // Erro na execução da consulta
                            $response = [
                                "status" => false,
                                "message" =>
                                    "Erro ao consultar a tabela de transações.",
                            ];
                        }
                    } else {
                        // Usuário não encontrado para o token fornecido
                        $response = [
                            "status" => false,
                            "message" =>
                                "Usuário não encontrado para o token fornecido.",
                        ];
                    }

                    $stmt->close();
                    // Exibir a resposta em formato JSON
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    exit();
                }
                if (isset($queryParams["ty"]) && $queryParams["ty"] == 0) {
                    // Consultar o banco de dados para obter o ID do usuário associado ao token
                    $qry = "SELECT * FROM usuarios WHERE token=?";
                    $stmt = $mysqli->prepare($qry);
                    $stmt->bind_param("s", $token_user);
                    $stmt->execute();
                    $result_user = $stmt->get_result();

                    if ($result_user->num_rows > 0) {
                        $user = $result_user->fetch_assoc();
                        $user_id = $user["id"];

                        // Consultar os saques do usuário específico
                        $sql = "SELECT * FROM transacoes WHERE usuario = ?";
                        $stmt = $mysqli->prepare($sql);
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();

                        if ($result) {
                            if ($result->num_rows > 0) {
                                // Armazenar os dados dos saques em um array
                                $saques = [];
                                while ($row = $result->fetch_assoc()) {
                                    // Determinar o valor de "state" com base no "status"
                                    $state = 0;
                                    if ($row["status"] === "processamento") {
                                        $state = 361;
                                    } elseif ($row["status"] === "pago") {
                                        $state = 362;
                                    }

                                    // Filtrar os dados retornados para incluir apenas os campos desejados
                                    $saques[] = [
                                        "flag" => 271,
                                        "id" => $row["id"], // Substitua com o campo correspondente
                                        "ty" => 1,
                                        // Exibir apenas os primeiros 12 caracteres do transacao_id
                                        "bill_no" => substr(
                                            $row["transacao_id"],
                                            0,
                                            12
                                        ),
                                        "platform_id" => "",
                                        "transfer_type" => 1,
                                        "amount" => $row["valor"], // Substitua com o campo correspondente
                                        "created_at" => $row["data_hora"], // Para tabela transacoes (já deve ser DATETIME)
                                        "state" => $state, // Estado com base no status
                                        "remark" => $row["tipo"], // Substitua com o campo correspondente
                                        "ptitle" => "",
                                        "username" => $user["mobile"], // Substitua com o campo correspondente
                                        "parent_name" =>
                                            $user["invitation_code"] ||
                                            "phillypsdev", // Substitua com o campo correspondente
                                        "balance" => "",
                                        "channel_id" => "8",
                                        "channel_name" => "PIX",
                                        "pay_name" => "PIX7",
                                        "real_name" => $user["mobile"], // Substitua com o campo correspondente
                                        "account" => "",
                                        "updated_at" => 0,
                                        "ramount" => "",
                                        "discount" => "",
                                        "bank_ty" => 0,
                                        "channel_type_name" => "PIX",
                                    ];
                                }

                                // Preparar a resposta com os dados coletados e o número total de linhas
                                $response = [
                                    "status" => true,
                                    "data" => [
                                        "t" => $result->num_rows, // Número total de rows
                                        "d" => $saques,
                                    ],
                                    "s" => 0,
                                    "agg" => null,
                                    "msg" => null,
                                ];
                            } else {
                                $response = [
                                    "status" => true,
                                    "data" => [
                                        "t" => 0, // Sem transações
                                        "d" => [],
                                    ],
                                    "s" => 0,
                                    "agg" => null,
                                    "msg" => null,
                                ];
                            }
                        } else {
                            // Erro na execução da consulta
                            $response = [
                                "status" => false,
                                "message" =>
                                    "Erro ao consultar a tabela de transações.",
                            ];
                        }
                    } else {
                        // Usuário não encontrado para o token fornecido
                        $response = [
                            "status" => false,
                            "message" =>
                                "Usuário não encontrado para o token fornecido.",
                        ];
                    }

                    $stmt->close();
                    // Exibir a resposta em formato JSON
                    $response_json = json_encode($response, JSON_PRETTY_PRINT);
                    echo $response_json;
                    exit();
                }
            } else {
                // Token do usuário não está presente ou é vazio
                $response = [
                    "status" => false,
                    "message" => "Token de usuário inválido ou ausente.",
                ];
                $response_json = json_encode($response, JSON_PRETTY_PRINT);
                echo $response_json;
            }
        }
        // Rota Member/Record/Trade/Detail
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/record/trade/detail"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                // Supondo que a variável $mysqli é a conexão com o banco de dados já existente

                // Obter o token do usuário
                $token_user = $_COOKIE["token_user"];

                // Consultar o banco de dados para obter o ID do usuário associado ao token
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $token_user);
                $stmt->execute();
                $result_user = $stmt->get_result();

                if ($result_user->num_rows > 0) {
                    $user = $result_user->fetch_assoc();
                    $user_id = $user["id"];

                    // Consultar os saques do usuário específico
                    $sql = "SELECT * FROM solicitacao_saques WHERE id_user = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result) {
                        if ($result->num_rows > 0) {
                            // Armazenar os dados dos saques em um array
                            $saques = [];
                            while ($row = $result->fetch_assoc()) {
                                // Determinar o valor de "state" com base no "status"
                                $state = 0;
                                if ($row["status"] == 0) {
                                    $state = 371;
                                } elseif ($row["status"] == 1) {
                                    $state = 374;
                                } elseif ($row["status"] == 2) {
                                    $state = 381;
                                }

                                $chaveph = localizarchavepix($row["pix"]);

                                // Filtrar os dados retornados para incluir apenas os campos desejados
                                $saques[] = [
                                    "flag" => 271,
                                    "id" => $row["id"], // Substitua com o campo correspondente
                                    "ty" => 1,
                                    // Exibir apenas os primeiros 12 caracteres do transacao_id
                                    "bill_no" => substr(
                                        $row["transacao_id"],
                                        0,
                                        12
                                    ),
                                    "platform_id" => "",
                                    "transfer_type" => 1,
                                    "amount" => $row["valor"], // Substitua com o campo correspondente
                                    "created_at" => $row["data_cad"], // Substitua com o campo correspondente
                                    "state" => $state, // Estado com base no status
                                    "remark" => $chaveph, // Substitua com o campo correspondente
                                    "ptitle" => "",
                                    "username" => $user["mobile"], // Substitua com o campo correspondente
                                    "parent_name" =>
                                        $user["invitation_code"] ||
                                        "phillypsdev", // Substitua com o campo correspondente
                                    "balance" => "",
                                    "channel_id" => "8",
                                    "channel_name" => "PIX",
                                    "pay_name" => "PIX7",
                                    "real_name" => $user["mobile"], // Substitua com o campo correspondente
                                    "account" => "",
                                    "updated_at" => 0,
                                    "ramount" => "",
                                    "discount" => "",
                                    "bank_ty" => 0,
                                    "channel_type_name" => "PIX",
                                ];
                            }

                            // Preparar a resposta com os dados coletados e o número total de linhas
                            $response = [
                                "status" => true,
                                "data" => [
                                    "t" => $result->num_rows, // Número total de rows
                                    "d" => $saques,
                                ],
                                "s" => 0,
                                "agg" => null,
                                "msg" => null,
                            ];
                        } else {
                            $response = [
                                "status" => true,
                                "data" => [
                                    "t" => 0, // Sem transações
                                    "d" => [],
                                ],
                                "s" => 0,
                                "agg" => null,
                                "msg" => null,
                            ];
                        }
                    } else {
                        // Erro na execução da consulta
                        $response = [
                            "status" => false,
                            "message" =>
                                "Erro ao consultar a tabela de transações.",
                        ];
                    }
                } else {
                    // Usuário não encontrado para o token fornecido
                    $response = [
                        "status" => false,
                        "message" =>
                            "Usuário não encontrado para o token fornecido.",
                    ];
                }

                $stmt->close();
                // Exibir a resposta em formato JSON
                $response_json = json_encode($response, JSON_PRETTY_PRINT);
                echo $response_json;
            } else {
                // Token do usuário não está presente ou é vazio
                $response = [
                    "status" => false,
                    "message" => "Token de usuário inválido ou ausente.",
                ];
                $response_json = json_encode($response, JSON_PRETTY_PRINT);
                echo $response_json;
            }
        }

        if (parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/record/trade/types") {
            $rotaEncontrada = true; // Rota encontrada

            // Validar parâmetros obrigatórios
            $ch_flag = isset($_GET["ch_flag"]) ? $_GET["ch_flag"] : null;
            $timestamp = isset($_GET["t"]) ? $_GET["t"] : null;

            if ($ch_flag === "all" && !empty($timestamp)) {
                $response = [
                    "status" => 200,
                    "msg" => "ok",
                    "data" => [],
                ];
            } else {
                $response = [
                    "status" => 400,
                    "msg" => "Parâmetros inválidos",
                ];
            }

            echo json_encode($response, JSON_PRETTY_PRINT);
        }

        // Rota Member/Bankcard/Pixtypelist
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/bankcard/withdrawmethods"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        "displayName" => "CPF", //
                        "ty" => 3,
                        "enable" => true, // DESATIVAR E ATIVAR METODO PIX CPF
                        "num" => 1,
                    ],
                    [
                        "displayName" => "PNONE",
                        "ty" => 2,
                        "enable" => true,
                        "num" => 1,
                    ],
                    [
                        "displayName" => "EMAIL",
                        "ty" => 1,
                        "enable" => true,
                        "num" => 1,
                    ],
                    [
                        "displayName" => "CNPJ",
                        "ty" => 4,
                        "enable" => true,
                        "num" => 1,
                    ],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Finance/Withdraw/Processing
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/finance/withdraw/processing"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    "id" => "",
                    "bid" => "",
                    "amount" => "",
                    "ramount" => "",
                    "state" => "",
                    "created_at" => "",
                    "min_amount" => $dataconfig["minsaque"],
                    "max_amount" => $dataconfig["maxsaque"],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/bankcard/list
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/bankcard/list"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                // Consulta para obter informações do usuário com base no token
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    // Consulta as contas de pagamento do usuário na tabela 'metodos_pagamentos'
                    $paymentQuery =
                        "SELECT * FROM metodos_pagamentos WHERE user_id='" .
                        $datares["id"] .
                        "'";
                    $paymentResult = mysqli_query($mysqli, $paymentQuery);

                    if (mysqli_num_rows($paymentResult) > 0) {
                        $paymentMethods = [];
                        while ($row = mysqli_fetch_assoc($paymentResult)) {
                            $paymentMethods[] = [
                                "id" => $row["id"],
                                "uid" => $datares["id"], // Use o id do usuário para 'uid'
                                "username" => $datares["mobile"],
                                "bank_card" => $row["pix_id"],
                                "created_at" => (int) $row["created_at"], // Certifique-se de que 'created_at' seja retornado como inteiro
                                "state" => (int) $row["state"], // 'state' também como inteiro
                                "updated_at" => (int) $row["created_at"], // 'updated_at' usa o mesmo valor de 'created_at'
                                "realname" => $row["realname"],
                                "content" => $row["pix_account"],
                                "ty" => (int) $row["flag"], // Valor fixo 'ty' como 3
                            ];
                        }

                        // Prepara a resposta no formato JSON solicitado
                        $response = [
                            "status" => true,
                            "data" => $paymentMethods, // Removido array extra para retornar corretamente a lista de métodos de pagamento
                            "msg" => null,
                        ];
                    } else {
                        // Se não houver métodos de pagamento encontrados
                        $response = [
                            "status" => true,
                            "data" => [],
                            "msg" => null,
                        ];
                    }
                } else {
                    // Caso o usuário não seja encontrado no banco de dados
                    $response = [
                        "status" => false,
                        "msg" => "Usuário não encontrado",
                    ];
                }
            } else {
                // Caso o token do usuário não esteja presente ou esteja vazio
                $response = [
                    "status" => false,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
            }

            // Envia a resposta em JSON
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Finance/Withdraw/Fee
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/finance/withdraw/fee"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => "",
                        "tag_id" => "",
                        "fmin" => 0,
                        "fmax" => 20,
                        "amount" => 0,
                        "flags" => 1,
                        "updated_name" => "",
                        "updated_at" => 0,
                    ],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/Record/Game
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/record/game"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                // Consulta para obter informações do usuário com base no token
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    // Consulta as contas de pagamento do usuário na tabela 'metodos_pagamentos'
                    $paymentQuery =
                        "SELECT * FROM historico_play WHERE id_user='" .
                        $datares["id"] .
                        "'";
                    $paymentResult = mysqli_query($mysqli, $paymentQuery);

                    if (mysqli_num_rows($paymentResult) > 0) {
                        $paymentMethods = [];
                        while ($row = mysqli_fetch_assoc($paymentResult)) {
                            $paymentMethods[] = [
                                "bill_no" => $row["txn_id"],
                                "api_type" => $row["txn_id"], // Use o id do usuário para 'uid'
                                "api_types" => $row["txn_id"],
                                "player_name" => $datares["mobile"],
                                "name" => $datares["mobile"], // Certifique-se de que 'created_at' seja retornado como inteiro
                                "net_amount" => $row["bet_money"], // 'state' também como inteiro
                                "bet_time" => $row["created_at"], // 'updated_at' usa o mesmo valor de 'created_at'
                                "game_type" => "3",
                                "bet_amount" => $row["bet_money"],
                                "valid_bet_amount" => $row["bet_money"], // Valor fixo 'ty' como 3
                                "flag" => 1, // Valor fixo 'ty' como 3
                                "play_type" => $row["nome_game"], // Valor fixo 'ty' como 3
                                "prefix" => "f51", // Valor fixo 'ty' como 3
                                "result" =>
                                    "gameName:" .
                                    $row["nome_game"] .
                                    "|Hand number:126", // Valor fixo 'ty' como 3
                                "api_name" => "Slots", // Valor fixo 'ty' como 3
                                "api_bill_no" => $row["txn_id"], // Valor fixo 'ty' como 3
                                "game_name" => $row["nome_game"], // Valor fixo 'ty' como 3
                            ];
                        }

                        // Prepara a resposta no formato JSON solicitado
                        $response = [
                            "status" => true,
                            "data" => [
                                "t" => count($paymentMethods),
                                "d" => $paymentMethods,
                            ], // Removido array extra para retornar corretamente a lista de métodos de pagamento
                            "msg" => null,
                        ];
                    } else {
                        // Se não houver métodos de pagamento encontrados
                        $response = [
                            "status" => true,
                            "data" => [],
                            "msg" => null,
                        ];
                    }
                } else {
                    // Caso o usuário não seja encontrado no banco de dados
                    $response = [
                        "status" => false,
                        "msg" => "Usuário não encontrado",
                    ];
                }
            } else {
                // Caso o token do usuário não esteja presente ou esteja vazio
                $response = [
                    "status" => false,
                    "msg" => "Usuário ou senha incorretos",
                    "time" => time(),
                ];
            }

            // Envia a resposta em JSON
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }

        // Rota Webset/list
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/awardrecord"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    "p" => [
                        [
                            "name" => "aen***xp8",
                            "amount" => "31.29",
                            "avatar" => "",
                            "date" => 1739635921888,
                        ],
                        [
                            "name" => "and***006",
                            "amount" => "210.08",
                            "avatar" => "",
                            "date" => 1739635531578,
                        ],
                        [
                            "name" => "vpr***999",
                            "amount" => "2956.46",
                            "avatar" => "",
                            "date" => 1739635820860,
                        ],
                        [
                            "name" => "luc***521",
                            "amount" => "6195.80",
                            "avatar" => "",
                            "date" => 1739635952990,
                        ],
                        [
                            "name" => "lil***188",
                            "amount" => "3490.44",
                            "avatar" => "",
                            "date" => 1739636059502,
                        ],
                        [
                            "name" => "kan***520",
                            "amount" => "1377.76",
                            "avatar" => "",
                            "date" => 1739636041195,
                        ],
                        [
                            "name" => "mas***666",
                            "amount" => "4946.52",
                            "avatar" => "",
                            "date" => 1739635909825,
                        ],
                        [
                            "name" => "esz***klm",
                            "amount" => "915.95",
                            "avatar" => "",
                            "date" => 1739635490961,
                        ],
                        [
                            "name" => "tat***333",
                            "amount" => "308.93",
                            "avatar" => "",
                            "date" => 1739635519348,
                        ],
                        [
                            "name" => "pla***003",
                            "amount" => "411.34",
                            "avatar" => "",
                            "date" => 1739635976788,
                        ],
                        [
                            "name" => "hen***388",
                            "amount" => "628.59",
                            "avatar" => "",
                            "date" => 1739635760249,
                        ],
                        [
                            "name" => "rho***888",
                            "amount" => "4596.88",
                            "avatar" => "",
                            "date" => 1739635556241,
                        ],
                        [
                            "name" => "fel***678",
                            "amount" => "1189.59",
                            "avatar" => "",
                            "date" => 1739635688918,
                        ],
                        [
                            "name" => "cla***998",
                            "amount" => "1919.48",
                            "avatar" => "",
                            "date" => 1739636029718,
                        ],
                        [
                            "name" => "ana***vxa",
                            "amount" => "152.76",
                            "avatar" => "",
                            "date" => 1739635729297,
                        ],
                        [
                            "name" => "rlk***sm1",
                            "amount" => "516.50",
                            "avatar" => "",
                            "date" => 1739636036746,
                        ],
                        [
                            "name" => "lob***997",
                            "amount" => "899.79",
                            "avatar" => "",
                            "date" => 1739635621639,
                        ],
                        [
                            "name" => "wil***999",
                            "amount" => "321.41",
                            "avatar" => "",
                            "date" => 1739635573462,
                        ],
                        [
                            "name" => "gar***bhr",
                            "amount" => "2854.69",
                            "avatar" => "",
                            "date" => 1739635568255,
                        ],
                        [
                            "name" => "ana***pro",
                            "amount" => "4353.39",
                            "avatar" => "",
                            "date" => 1739635526338,
                        ],
                        [
                            "name" => "mig***003",
                            "amount" => "351.00",
                            "avatar" => "",
                            "date" => 1739635657712,
                        ],
                        [
                            "name" => "mir***001",
                            "amount" => "2500.66",
                            "avatar" => "",
                            "date" => 1739635988358,
                        ],
                        [
                            "name" => "jul***876",
                            "amount" => "692.32",
                            "avatar" => "",
                            "date" => 1739635748782,
                        ],
                        [
                            "name" => "oct***007",
                            "amount" => "8631.04",
                            "avatar" => "",
                            "date" => 1739635508064,
                        ],
                        [
                            "name" => "isa***013",
                            "amount" => "497.75",
                            "avatar" => "",
                            "date" => 1739635651563,
                        ],
                        [
                            "name" => "luc***992",
                            "amount" => "913.34",
                            "avatar" => "",
                            "date" => 1739635802509,
                        ],
                        [
                            "name" => "dia***vip",
                            "amount" => "2556.53",
                            "avatar" => "",
                            "date" => 1739635903520,
                        ],
                        [
                            "name" => "hyp***boy",
                            "amount" => "589.15",
                            "avatar" => "",
                            "date" => 1739635862139,
                        ],
                        [
                            "name" => "ale***o4q",
                            "amount" => "336.76",
                            "avatar" => "",
                            "date" => 1739635484662,
                        ],
                        [
                            "name" => "gab***234",
                            "amount" => "4296.78",
                            "avatar" => "",
                            "date" => 1739635513143,
                        ],
                        [
                            "name" => "ér***789",
                            "amount" => "2608.76",
                            "avatar" => "",
                            "date" => 1739635682743,
                        ],
                        [
                            "name" => "mar***000",
                            "amount" => "62.26",
                            "avatar" => "",
                            "date" => 1739636077855,
                        ],
                        [
                            "name" => "ash***188",
                            "amount" => "957.52",
                            "avatar" => "",
                            "date" => 1739636054212,
                        ],
                        [
                            "name" => "sim***995",
                            "amount" => "9467.23",
                            "avatar" => "",
                            "date" => 1739635940308,
                        ],
                        [
                            "name" => "jel***123",
                            "amount" => "33014.77",
                            "avatar" => "",
                            "date" => 1739635814879,
                        ],
                        [
                            "name" => "sup***013",
                            "amount" => "3997.81",
                            "avatar" => "",
                            "date" => 1739635579073,
                        ],
                        [
                            "name" => "mig***hub",
                            "amount" => "2100.98",
                            "avatar" => "",
                            "date" => 1739636011517,
                        ],
                        [
                            "name" => "qqf***uvw",
                            "amount" => "701.03",
                            "avatar" => "",
                            "date" => 1739636006924,
                        ],
                        [
                            "name" => "edu***9gk",
                            "amount" => "107.03",
                            "avatar" => "",
                            "date" => 1739636047242,
                        ],
                        [
                            "name" => "ell***xyz",
                            "amount" => "1086.64",
                            "avatar" => "",
                            "date" => 1739635999166,
                        ],
                        [
                            "name" => "har***982",
                            "amount" => "443.43",
                            "avatar" => "",
                            "date" => 1739636065268,
                        ],
                        [
                            "name" => "ale***567",
                            "amount" => "323.51",
                            "avatar" => "",
                            "date" => 1739635916211,
                        ],
                        [
                            "name" => "rod***789",
                            "amount" => "352.72",
                            "avatar" => "",
                            "date" => 1739636023793,
                        ],
                        [
                            "name" => "leo***555",
                            "amount" => "10489.17",
                            "avatar" => "",
                            "date" => 1739635993310,
                        ],
                        [
                            "name" => "eth***913",
                            "amount" => "677.88",
                            "avatar" => "",
                            "date" => 1739635705528,
                        ],
                        [
                            "name" => "eli***125",
                            "amount" => "212.04",
                            "avatar" => "",
                            "date" => 1739635772416,
                        ],
                        [
                            "name" => "edu***123",
                            "amount" => "975.03",
                            "avatar" => "",
                            "date" => 1739635676590,
                        ],
                        [
                            "name" => "bru***008",
                            "amount" => "24165.52",
                            "avatar" => "",
                            "date" => 1739635807680,
                        ],
                        [
                            "name" => "jul***bbb",
                            "amount" => "166.56",
                            "avatar" => "",
                            "date" => 1739635873753,
                        ],
                        [
                            "name" => "kun***xxx",
                            "amount" => "1122.55",
                            "avatar" => "",
                            "date" => 1739635664635,
                        ],
                        [
                            "name" => "jon***991",
                            "amount" => "117.96",
                            "avatar" => "",
                            "date" => 1739635598986,
                        ],
                        [
                            "name" => "cse***ghi",
                            "amount" => "4810.23",
                            "avatar" => "",
                            "date" => 1739635856232,
                        ],
                        [
                            "name" => "epi***xlk",
                            "amount" => "543.56",
                            "avatar" => "",
                            "date" => 1739635945737,
                        ],
                        [
                            "name" => "kun***888",
                            "amount" => "713.35",
                            "avatar" => "",
                            "date" => 1739635616847,
                        ],
                        [
                            "name" => "ang***yes",
                            "amount" => "4584.25",
                            "avatar" => "",
                            "date" => 1739635592649,
                        ],
                        [
                            "name" => "hun***011",
                            "amount" => "819.92",
                            "avatar" => "",
                            "date" => 1739635789136,
                        ],
                        [
                            "name" => "gio***888",
                            "amount" => "139.36",
                            "avatar" => "",
                            "date" => 1739635754865,
                        ],
                        [
                            "name" => "cri***901",
                            "amount" => "647.59",
                            "avatar" => "",
                            "date" => 1739635718710,
                        ],
                        [
                            "name" => "gus***gun",
                            "amount" => "4221.94",
                            "avatar" => "",
                            "date" => 1739635879164,
                        ],
                        [
                            "name" => "rod***234",
                            "amount" => "507.62",
                            "avatar" => "",
                            "date" => 1739635777933,
                        ],
                        [
                            "name" => "vit***996",
                            "amount" => "936.01",
                            "avatar" => "",
                            "date" => 1739635765226,
                        ],
                        [
                            "name" => "wil***pro",
                            "amount" => "498.27",
                            "avatar" => "",
                            "date" => 1739635837393,
                        ],
                        [
                            "name" => "gre***888",
                            "amount" => "1956.06",
                            "avatar" => "",
                            "date" => 1739635645887,
                        ],
                        [
                            "name" => "wil***127",
                            "amount" => "279.52",
                            "avatar" => "",
                            "date" => 1739635742602,
                        ],
                        [
                            "name" => "qui***007",
                            "amount" => "2571.06",
                            "avatar" => "",
                            "date" => 1739635928687,
                        ],
                        [
                            "name" => "jul***770",
                            "amount" => "3144.29",
                            "avatar" => "",
                            "date" => 1739635843414,
                        ],
                        [
                            "name" => "kdh***39y",
                            "amount" => "2945.52",
                            "avatar" => "",
                            "date" => 1739635867070,
                        ],
                        [
                            "name" => "xxj***z2d",
                            "amount" => "290.03",
                            "avatar" => "",
                            "date" => 1739635783564,
                        ],
                        [
                            "name" => "gam***328",
                            "amount" => "8274.69",
                            "avatar" => "",
                            "date" => 1739635850164,
                        ],
                        [
                            "name" => "jac***996",
                            "amount" => "5993.96",
                            "avatar" => "",
                            "date" => 1739635825525,
                        ],
                        [
                            "name" => "vic***007",
                            "amount" => "14644.91",
                            "avatar" => "",
                            "date" => 1739635981617,
                        ],
                        [
                            "name" => "jul***999",
                            "amount" => "9.39",
                            "avatar" => "",
                            "date" => 1739636071775,
                        ],
                        [
                            "name" => "con***666",
                            "amount" => "205.06",
                            "avatar" => "",
                            "date" => 1739635550656,
                        ],
                        [
                            "name" => "qui***god",
                            "amount" => "4141.87",
                            "avatar" => "",
                            "date" => 1739635609544,
                        ],
                        [
                            "name" => "zoe***199",
                            "amount" => "1280.26",
                            "avatar" => "",
                            "date" => 1739635736282,
                        ],
                        [
                            "name" => "lau***417",
                            "amount" => "571.81",
                            "avatar" => "",
                            "date" => 1739635603766,
                        ],
                        [
                            "name" => "vit***993",
                            "amount" => "2862.24",
                            "avatar" => "",
                            "date" => 1739635501314,
                        ],
                        [
                            "name" => "dan***003",
                            "amount" => "837.06",
                            "avatar" => "",
                            "date" => 1739635670376,
                        ],
                        [
                            "name" => "ame***888",
                            "amount" => "1926.65",
                            "avatar" => "",
                            "date" => 1739635562553,
                        ],
                        [
                            "name" => "mar***345",
                            "amount" => "1549.75",
                            "avatar" => "",
                            "date" => 1739635885546,
                        ],
                        [
                            "name" => "hen***win",
                            "amount" => "638.59",
                            "avatar" => "",
                            "date" => 1739635699731,
                        ],
                        [
                            "name" => "pat***hub",
                            "amount" => "612.26",
                            "avatar" => "",
                            "date" => 1739635496739,
                        ],
                        [
                            "name" => "koa***006",
                            "amount" => "1989.98",
                            "avatar" => "",
                            "date" => 1739635969796,
                        ],
                        [
                            "name" => "cam***fun",
                            "amount" => "2617.17",
                            "avatar" => "",
                            "date" => 1739635538789,
                        ],
                        [
                            "name" => "ser***red",
                            "amount" => "266.54",
                            "avatar" => "",
                            "date" => 1739635892202,
                        ],
                        [
                            "name" => "lui***red",
                            "amount" => "862.07",
                            "avatar" => "",
                            "date" => 1739635897543,
                        ],
                        [
                            "name" => "ckj***555",
                            "amount" => "28668.69",
                            "avatar" => "",
                            "date" => 1739635639283,
                        ],
                        [
                            "name" => "mia***998",
                            "amount" => "1701.03",
                            "avatar" => "",
                            "date" => 1739635796288,
                        ],
                        [
                            "name" => "mar***j55",
                            "amount" => "3512.01",
                            "avatar" => "",
                            "date" => 1739635627540,
                        ],
                        [
                            "name" => "jel***503",
                            "amount" => "3534.51",
                            "avatar" => "",
                            "date" => 1739635711234,
                        ],
                        [
                            "name" => "raf***hot",
                            "amount" => "626.23",
                            "avatar" => "",
                            "date" => 1739635958329,
                        ],
                        [
                            "name" => "wbp***991",
                            "amount" => "5735.12",
                            "avatar" => "",
                            "date" => 1739636018643,
                        ],
                        [
                            "name" => "lap***017",
                            "amount" => "1510.02",
                            "avatar" => "",
                            "date" => 1739635831538,
                        ],
                        [
                            "name" => "fer***joy",
                            "amount" => "911.89",
                            "avatar" => "",
                            "date" => 1739635585124,
                        ],
                        [
                            "name" => "eom***vur",
                            "amount" => "773.34",
                            "avatar" => "",
                            "date" => 1739635693233,
                        ],
                        [
                            "name" => "mar***343",
                            "amount" => "4192.20",
                            "avatar" => "",
                            "date" => 1739635633764,
                        ],
                        [
                            "name" => "jos***dkn",
                            "amount" => "532.52",
                            "avatar" => "",
                            "date" => 1739635934121,
                        ],
                        [
                            "name" => "ony***520",
                            "amount" => "1260.05",
                            "avatar" => "",
                            "date" => 1739635544001,
                        ],
                        [
                            "name" => "isa***789",
                            "amount" => "9445.64",
                            "avatar" => "",
                            "date" => 1739635963140,
                        ],
                        [
                            "name" => "ant***007",
                            "amount" => "15855.63",
                            "avatar" => "",
                            "date" => 1739635724874,
                        ],
                    ],
                    "type" => 1,
                ],
            ];
            // Use JSON_UNESCAPED_UNICODE to avoid escaping Unicode characters
            $response_json = json_encode(
                $response,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            );
            echo $response_json;
        }
        // Rota Phillyps/launch (Iniciar Jogo)
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/yarkandev/launch/") {
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $rotaEncontrada = true;
                $code = isset($_REQUEST["code"]) ? $_REQUEST["code"] : "null";
                $game_type = isset($_REQUEST["id"]) ? $_REQUEST["id"] : "null";
                
                if (!empty($code) && !empty($game_type)) {
                    $qry = "SELECT * FROM usuarios WHERE token='" . mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]) . "'";
                    $resp = mysqli_query($mysqli, $qry);
                    
                    if (mysqli_num_rows($resp) > 0) {
                        $datares = mysqli_fetch_assoc($resp);
                        
                        // VERIFICAÇÃO DE SALDO DE AFILIADOS
                        // Se tem apenas saldo de afiliados (saldo principal = 0), bloquear acesso ao jogo
                        if ($datares["saldo"] <= 0 && $datares["saldo_afiliados"] > 0) {
                            $response = [
                                "status" => false,
                                "data" => "Seu saldo é de afiliados, não permitimos acesso ao jogo.",
                                "msg" => "Saldo de afiliados não pode ser usado para jogos"
                            ];
                            echo json_encode($response, JSON_UNESCAPED_SLASHES);
                            exit();
                        }
                        
                        // VERIFICAÇÃO DE SALDO INSUFICIENTE
                        if ($datares["saldo"] <= 0) {
                            $response = [
                                "status" => false,
                                "data" => "Saldo insuficiente para acessar o jogo.",
                                "msg" => "Faça um depósito para jogar"
                            ];
                            echo json_encode($response, JSON_UNESCAPED_SLASHES);
                            exit();
                        }
                        
                        // BUSCAR DADOS COMPLETOS DO JOGO PELO ID (que vem no parâmetro 'code')
                        $game_query = "SELECT * FROM games WHERE id = ? LIMIT 1";
                        $game_stmt = $mysqli->prepare($game_query);
                        $game_stmt->bind_param("i", $code);
                        $game_stmt->execute();
                        $game_result = $game_stmt->get_result();
                        
                        if ($game_result && $game_result->num_rows > 0) {
                            $game_data = $game_result->fetch_assoc();
                            
                            // EXTRAIR OS DADOS CORRETOS DA TABELA
                            $game_code = $game_data['game_code'];        // majestic-ts
                            $distribution = $game_data['distribution'];   // iGameWin
                            $provider_real = $game_data['provider'];     // PGSOFT
                            
                            error_log("[LAUNCH_GAME] ID: $code, Game Code: $game_code, Provider: $provider_real, Distribution: $distribution");
                            
                        } else {
                            error_log("[LAUNCH_GAME] ERRO: Jogo com ID $code não encontrado na tabela games");
                            $response = [
                                "status" => false,
                                "data" => "Jogo não encontrado na base de dados.",
                            ];
                            echo json_encode($response, JSON_UNESCAPED_SLASHES);
                            exit();
                        }
                        $game_stmt->close();
                        
                        // PASSAR O PROVIDER CORRETO PARA CADA DISTRIBUIÇÃO
                        if ($distribution === "Clone" || $distribution === "PGClone") {
                            $gameretur = pegarLinkJogoPGClone($provider_real, $game_code, $datares['mobile'], $datares['saldo']);
                        } elseif ($distribution === "XGaming") {
                            $gameretur = pegarLinkJogoXGaming($game_code, $datares['mobile']);
                        } elseif ($distribution === "PayIGaming") {
                            $gameretur = pegarLinkJogoPayIGaming($game_code, $datares['mobile']);
                        } elseif ($distribution === "Drakon") {
                            $gameretur = pegarLinkJogoDrakon($game_code, $datares['mobile']);
                        } elseif ($distribution === "API30") {
                            $gameretur = pegarLinkJogoApiPhillyps($provider_real, $game_code, $datares["mobile"], $datares["saldo"]);
                        } elseif ($distribution === "InfinitySoft") {
                            $gameretur = pegarLinkJogoInfinitySoft($provider_real, $game_code, $datares["mobile"], $datares["saldo"]);
                        } elseif ($distribution === "iGameWin") {
                            // USAR O PROVIDER REAL DA TABELA GAMES
                            error_log("[LAUNCH_GAME] iGameWin - Provider: $provider_real, Game: $game_code, User: {$datares['mobile']}");
                            $gameretur = pegarLinkJogoigamewin($provider_real, $game_code, $datares['mobile']);
                        } else {
                            // PlayFiver ou padrão
                            $gameretur = pegarLinkJogoApiPlayFiver($provider_real, $game_code, $datares["mobile"], $datares["saldo"]);
                        }
                        
                        // Validar se gameURL existe
                        if (isset($gameretur['gameURL']) && !empty($gameretur['gameURL'])) {
                            error_log("[LAUNCH_GAME] Sucesso - Distribution: $distribution, Provider: $provider_real, Game: $game_code");
                            $response = [
                                "status" => true,
                                "data" => $gameretur['gameURL'],
                            ];
                        } else {
                            error_log("[LAUNCH_GAME] Erro - Distribution: $distribution, Provider: $provider_real, Game: $game_code, Error: " . json_encode($gameretur));
                            $response = [
                                "status" => false,
                                "data" => $gameretur['error'] ?? 'Erro ao obter o link do jogo.',
                            ];
                        }
                    } else {
                        $response = [
                            "status" => 0,
                            "msg" => "Usuário não logado [2]",
                        ];
                    }
                } else {
                    $response = [
                        "status" => 0,
                        "msg" => "Parâmetro 'code' ou 'id' não encontrado",
                    ];
                }
            } else {
                $response = [
                    "status" => 0,
                    "msg" => "Usuário não logado [1]",
                ];
            }
            echo json_encode($response, JSON_UNESCAPED_SLASHES);
            exit();
        }
        // Rota Member/history/detail
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/history/detail"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada

                // Inicializar o array de dados de jogos
                $gamesData = [];

                // Obter o token do usuário
                $token_user = $_COOKIE["token_user"];

                // Consultar o banco de dados para obter o ID do usuário associado ao token
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $token_user);
                $stmt->execute();
                $result_user = $stmt->get_result();

                if ($result_user->num_rows > 0) {
                    $user = $result_user->fetch_assoc();
                    $user_id = $user["id"];

                    // Consultar o histórico do usuário específico
                    $sql = "SELECT historico FROM usuarios WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        // Armazenar os dados do histórico em um array
                        $historico = $result->fetch_assoc()["historico"];

                        // Verifica se o histórico não é nulo e não está vazio
                        if ($historico && !empty(trim($historico))) {
                            // Transforma a string de IDs em um array
                            $historico_ids = explode(",", $historico);
                            // Remove espaços em branco ao redor dos IDs
                            $historico_ids = array_map("trim", $historico_ids);

                            // Iterar sobre o histórico para buscar informações dos jogos
                            foreach ($historico_ids as $gameCode) {
                                // Se o gameCode estiver vazio, pular para o próximo
                                if (empty($gameCode)) {
                                    continue;
                                }

                                $gameQuery = "SELECT * FROM games WHERE id = ?";
                                $stmt = $mysqli->prepare($gameQuery);
                                $stmt->bind_param("s", $gameCode);
                                $stmt->execute();
                                $gameResult = $stmt->get_result();

                                if ($gameResult && $gameResult->num_rows > 0) {
                                    while (
                                        $gameRow = $gameResult->fetch_assoc()
                                    ) {
                                        // Adicione os dados do jogo ao array
                                        $gamesData[] = [
                                            "id" => $gameRow["id"],
                                            "platform_id" => $gameRow["id"],
                                            "en_name" => $gameRow["game_name"],
                                            "client_type" => 0,
                                            "game_type" => 3,
                                            "game_id" => $gameRow["id"],
                                            "img" => $gameRow["banner"],
                                            "is_hot" => $gameRow["popular"],
                                            "is_new" => $gameRow["popular"],
                                            "name" => $gameRow["game_name"],
                                            "sorting" => $gameRow["id"],
                                            "vn_alias" => $gameRow["game_code"],
                                        ];
                                    }
                                }
                            }
                        }

                        // Preparar a resposta
                        $response = [
                            "status" => true,
                            "data" => [
                                "t" => count($gamesData), // Número de jogos encontrados
                                "d" => $gamesData,
                            ],
                        ];
                        echo json_encode($response);
                    } else {
                        // Mesmo se não encontrarmos histórico, retornamos uma resposta vazia bem formada
                        $response = [
                            "status" => true,
                            "data" => [
                                "t" => 0,
                                "d" => [],
                            ],
                        ];
                        echo json_encode($response);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["error" => "Usuário não encontrado"]);
                }
            } else {
                http_response_code(403);
                echo json_encode([
                    "error" => "Token não encontrado ou inválido",
                ]);
            }
        }
        // Rota Member/favorites/detail
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/favorites/detail"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                // Supondo que a variável $mysqli é a conexão com o banco de dados já existente

                // Inicializar o array de dados de jogos (corrige o erro de variável não definida)
                $gamesData = [];

                // Obter o token do usuário
                $token_user = $_COOKIE["token_user"];

                // Consultar o banco de dados para obter o ID do usuário associado ao token
                $qry = "SELECT * FROM usuarios WHERE token=?";
                $stmt = $mysqli->prepare($qry);
                $stmt->bind_param("s", $token_user);
                $stmt->execute();
                $result_user = $stmt->get_result();

                if ($result_user->num_rows > 0) {
                    $user = $result_user->fetch_assoc();
                    $user_id = $user["id"];

                    // Consultar o histórico do usuário específico
                    $sql = "SELECT favoritos FROM usuarios WHERE id = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        // Armazenar os dados do histórico em um array
                        $historico = $result->fetch_assoc()["favoritos"];

                        // Verifica se o histórico não é nulo e não está vazio
                        if ($historico && !empty(trim($historico))) {
                            // Transforma a string de IDs em um array
                            $historico_ids = explode(",", $historico);
                            // Remove espaços em branco ao redor dos IDs
                            $historico_ids = array_map("trim", $historico_ids);

                            // Iterar sobre o histórico para buscar informações dos jogos
                            foreach ($historico_ids as $gameCode) {
                                // Se o gameCode estiver vazio, pular para o próximo
                                if (empty($gameCode)) {
                                    continue;
                                }

                                $gameQuery = "SELECT * FROM games WHERE id = ?";
                                $stmt = $mysqli->prepare($gameQuery);
                                $stmt->bind_param("s", $gameCode);
                                $stmt->execute();
                                $gameResult = $stmt->get_result();

                                if ($gameResult && $gameResult->num_rows > 0) {
                                    while (
                                        $gameRow = $gameResult->fetch_assoc()
                                    ) {
                                        // Adicione os dados do jogo ao array
                                        $gamesData[] = [
                                            "id" => $gameRow["id"],
                                            "platform_id" => $gameRow["id"],
                                            "en_name" => $gameRow["game_name"],
                                            "client_type" => 0,
                                            "game_type" => 3,
                                            "game_id" => $gameRow["id"],
                                            "img" => $gameRow["banner"],
                                            "is_hot" => $gameRow["popular"],
                                            "is_new" => $gameRow["popular"],
                                            "name" => $gameRow["game_name"],
                                            "sorting" => $gameRow["id"],
                                            "vn_alias" => $gameRow["game_code"],
                                        ];
                                    }
                                }
                            }
                        }

                        // Preparar a resposta
                        $response = [
                            "status" => true,
                            "data" => [
                                "t" => count($gamesData), // Número de jogos encontrados
                                "d" => $gamesData,
                            ],
                        ];
                        echo json_encode($response);
                    } else {
                        // Mesmo se não encontrarmos histórico, retornamos uma resposta vazia bem formada
                        $response = [
                            "status" => true,
                            "data" => [
                                "t" => 0,
                                "d" => [],
                            ],
                        ];
                        echo json_encode($response);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(["error" => "Usuário não encontrado"]);
                }
            } else {
                http_response_code(403);
                echo json_encode([
                    "error" => "Token não encontrado ou inválido",
                ]);
            }
        }
        // Rota Finance/Channel/type
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/promo/list/sort") {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1721428630725..webp",
                                "list_h5" => "/image/1730417424536..webp",
                                "title_web" => "/image/1705398003881.webp",
                                "title_h5" => "/image/1705398015397.webp",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 1,
                                "link_url" => "web_login",
                            ],
                            "id" => "17395548563955151",
                            "title" => "Recomende amigos e ganhe bônus",
                            "state" => 2,
                            "flag" => "invite",
                            "grade" =>
                                "35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730417432,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "/image/1721428600234..webp",
                                "list_h5" => "/image/1730417387828..webp",
                                "title_web" => "/image/1705398003881.webp",
                                "title_h5" => "/image/1705398015397.webp",
                                "share_h5" => "/image/1705485335738.webp",
                                "display_mode" => 1,
                                "link_mode" => 1,
                                "link_url" => "web_login",
                            ],
                            "id" => "231401050555111574",
                            "title" => "roda de dinheiro",
                            "state" => 2,
                            "flag" => "turntable",
                            "grade" =>
                                "34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 3,
                            "login_bf" => 0,
                            "show_at" => 1730417389,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "/image/1721428690103..webp",
                                "list_h5" => "/image/1730417443496..webp",
                                "title_web" => "/image/1721428693817..webp",
                                "title_h5" => "/image/1728704565090..webp",
                                "share_h5" => "",
                                "display_mode" => 1,
                                "link_mode" => 1,
                                "link_url" => "web_login",
                            ],
                            "id" => "17395548563954431",
                            "title" =>
                                "Primeiro bônus de recarga para novos membros",
                            "state" => 2,
                            "flag" => "deposit",
                            "grade" =>
                                "2025,47,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730417451,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "/image/1721428725055..webp",
                                "list_h5" => "/image/1730417461324..webp",
                                "title_web" => "/image/1721428728732..webp",
                                "title_h5" => "/image/1728704581144..webp",
                                "share_h5" => "/undefined",
                                "display_mode" => 1,
                                "link_mode" => 1,
                                "link_url" => "web_login",
                            ],
                            "id" => "17405392470691661",
                            "title" => "fundo de ajuda",
                            "state" => 2,
                            "flag" => "rescue",
                            "grade" =>
                                "2025,47,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730417463,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "",
                                "list_h5" => "/image/1730417474499..webp",
                                "title_web" => "",
                                "title_h5" => "",
                                "share_h5" => "",
                                "display_mode" => 1,
                            ],
                            "id" => "12052671887318748",
                            "title" => "Anúncio VIP",
                            "state" => 2,
                            "flag" => "static",
                            "grade" =>
                                "2025,47,45,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730417481,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "",
                                "list_h5" => "/image/1730417490214..webp",
                                "title_web" => "",
                                "title_h5" => "",
                                "share_h5" => "",
                                "display_mode" => 2,
                                "link_mode" => 2,
                                "link_url" => "https://telegram.me//thorbrpg",
                            ],
                            "id" => "12093654993918560",
                            "title" => "especialista em telégrafo",
                            "state" => 2,
                            "flag" => "static",
                            "grade" =>
                                "2025,47,45,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730417524,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "",
                                "list_h5" => "/image/1730417534754..webp",
                                "title_web" => "",
                                "title_h5" => "",
                                "share_h5" => "",
                                "display_mode" => 1,
                            ],
                            "id" => "7589294108015554",
                            "title" => "Bônus misterioso",
                            "state" => 2,
                            "flag" => "static",
                            "grade" =>
                                "2025,47,45,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730417542,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "",
                                "list_h5" => "/image/1730417559866..webp",
                                "title_web" => "",
                                "title_h5" => "",
                                "share_h5" => "",
                                "display_mode" => 2,
                                "link_mode" => 2,
                                "link_url" => "https://telegram.me/seugrupo",
                            ],
                            "id" => "12117535491806041",
                            "title" => "telegram.VIP",
                            "state" => 2,
                            "flag" => "static",
                            "grade" =>
                                "2025,47,45,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730874691,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                    [
                        [
                            "static" => [
                                "list_web" => "/image/1730417410128..webp",
                                "list_h5" => "/image/1730417410128..webp",
                                "title_web" => "/image/redeem_title_web.png",
                                "title_h5" => "/image/redeem_title_h5.png",
                                "share_h5" => "/",
                                "display_mode" => 1,
                                "link_mode" => 2,
                                "link_url" => "/active/redeem",
                            ],
                            "id" => "231401050555112233",
                            "title" => "Resgatar atividade de código",
                            "state" => 2,
                            "flag" => "redeem_code",
                            "grade" =>
                                "2025,35,34,1001,1002,1003,1004,1005,1006,1007,1008",
                            "login_af" => 0,
                            "login_bf" => 0,
                            "show_at" => 1730757057,
                            "show_end_at" => 0,
                            "apply_terminal" => "",
                        ],
                    ],
                ],
                "msg" => null,
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota Member/message/list
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/message/list"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            // SQL para obter os dados dos jogos
            $sql = "SELECT * FROM mensagens WHERE status = 1";
            $result = $mysqli->query($sql);

            $games_data = [
                "d" => [],
                "t" => 0, // Ajuste conforme necessário
                "s" => 0, // Ajuste conforme necessário
            ];

            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $games_data["d"][] = [
                        "id" => $row["id"],
                        "title" => $row["titulo"],
                        "content" => $row["content"],
                        "is_read" => 1,
                        "send_at" => strtotime($row["criado_em"]),
                    ];
                }

                // Ajuste os valores de 't' e 's' conforme necessário
                $games_data["t"] = count($games_data); // Exemplo: número de resultados
                $games_data["s"] = count($games_data); // Exemplo: número total de resultados
            } else {
                // No games data, manter valores padrão ou ajustar conforme necessário
                $games_data["t"] = 0;
                $games_data["s"] = 0;
            }

            $mysqli->close();

            $response = [
                "status" => true,
                "data" => $games_data,
            ];

            echo json_encode($response, JSON_PRETTY_PRINT);
        }
        // Rota member/vip/config
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/vip/config") {
            $rotaEncontrada = true; // Rota encontrada
            $response = [
                "status" => true,
                "data" => [
                    [
                        "id" => "0",
                        "level" => 0,
                        "level_name" => "VIP0",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 0,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 0,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1721318682,
                        "user_count" => 62192,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "1",
                        "level" => 1,
                        "level_name" => "VIP1",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 10000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 5,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1721318677,
                        "user_count" => 56,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "2",
                        "level" => 2,
                        "level_name" => "VIP2",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 30000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 10,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717205468,
                        "user_count" => 10,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "3",
                        "level" => 3,
                        "level_name" => "VIP3",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 100000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 20,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717205472,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "4",
                        "level" => 4,
                        "level_name" => "VIP4",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 300000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 50,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717205477,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "5",
                        "level" => 5,
                        "level_name" => "VIP5",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 600000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 100,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717205481,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "6",
                        "level" => 6,
                        "level_name" => "VIP6",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 1000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 200,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717615192,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "7",
                        "level" => 7,
                        "level_name" => "VIP7",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 3000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 400,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717619261,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "8",
                        "level" => 8,
                        "level_name" => "VIP8",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 5000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 600,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717619266,
                        "user_count" => 1,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "9",
                        "level" => 9,
                        "level_name" => "VIP9",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 7000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 800,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717832417,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "10",
                        "level" => 10,
                        "level_name" => "VIP10",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 10000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 950,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717832425,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "11",
                        "level" => 11,
                        "level_name" => "VIP11",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 13000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 1100,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717832430,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "12",
                        "level" => 12,
                        "level_name" => "VIP12",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 16000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 1250,
                        "birth_gift" => 0,
                        "withdraw_count" => 10,
                        "withdraw_max" => 1000000,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717832435,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "13",
                        "level" => 13,
                        "level_name" => "VIP13",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 20000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 1500,
                        "birth_gift" => 0,
                        "withdraw_count" => 0,
                        "withdraw_max" => 0,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717832442,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "14",
                        "level" => 14,
                        "level_name" => "VIP14",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 100000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 3000,
                        "birth_gift" => 0,
                        "withdraw_count" => 0,
                        "withdraw_max" => 0,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1717832518,
                        "user_count" => 0,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                    [
                        "id" => "15",
                        "level" => 15,
                        "level_name" => "VIP15",
                        "recharge_num" => 0,
                        "upgrade_deposit" => 0,
                        "upgrade_record" => 1000000000,
                        "relegation_flowing" => 0,
                        "upgrade_gift" => 6515,
                        "birth_gift" => 0,
                        "withdraw_count" => 0,
                        "withdraw_max" => 0,
                        "early_month_packet" => 0,
                        "late_month_packet" => 0,
                        "created_at" => 0,
                        "updated_at" => 1714668744,
                        "user_count" => 14002,
                        "remark" => "",
                        "flow_multiple" => 1,
                    ],
                ],
            ];
            $response_json = json_encode($response, JSON_PRETTY_PRINT);
            echo $response_json;
        }
        // Rota de troca de avatar
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/avatar/update"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $userId = $datares["id"];

                    // Pega o novo avatar do parâmetro 'id' na URL
                    $novoAvatar = $mysqli->real_escape_string(
                        $_GET["id"] ?? ""
                    );

                    if (!empty($novoAvatar)) {
                        // Atualiza o campo 'avatar' na tabela 'usuarios' para o usuário correspondente
                        $sql = $mysqli->prepare(
                            "UPDATE usuarios SET avatar = ? WHERE id = ?"
                        );
                        $sql->bind_param("si", $novoAvatar, $userId);

                        if ($sql->execute()) {
                            $response = [
                                "status" => true,
                                "data" => "1000",
                                "msg" => "Avatar atualizado com sucesso",
                            ];
                        } else {
                            $response = [
                                "code" => 0,
                                "msg" => "Erro ao atualizar avatar.",
                            ];
                        }
                    } else {
                        $response = [
                            "code" => 0,
                            "msg" => "Avatar não fornecido.",
                        ];
                    }

                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        
        // Rota Redeem Code - Resgatar códigos promocionais
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/active/redeem" || 
            parse_url($requestURI, PHP_URL_PATH) === "/active/redeem") {
            $rotaEncontrada = true; // Rota encontrada
            
            // Verificar se é uma requisição POST (para resgatar código)
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                // Verificar autenticação
                if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                    $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                    $qry = "SELECT * FROM usuarios WHERE token='$token'";
                    $resp = mysqli_query($mysqli, $qry);
                    
                    if (mysqli_num_rows($resp) > 0) {
                        $user = mysqli_fetch_assoc($resp);
                        $user_id = $user["id"];
                        
                        // Obter código do POST
                        $input = json_decode(file_get_contents('php://input'), true);
                        $redeem_code = isset($input['code']) ? mysqli_real_escape_string($mysqli, $input['code']) : null;
                        
                        if (!$redeem_code) {
                            $response = [
                                "status" => false,
                                "data" => null,
                                "msg" => "Código não fornecido."
                            ];
                        } else {
                            // Verificar se o código existe e está válido
                            $code_qry = "SELECT * FROM redeem_codes 
                                        WHERE code = '$redeem_code' 
                                        AND status = 'ativo' 
                                        AND (expiry_date IS NULL OR expiry_date > NOW())
                                        AND (usage_limit IS NULL OR times_used < usage_limit)";
                            $code_result = mysqli_query($mysqli, $code_qry);
                            
                            if ($code_result && mysqli_num_rows($code_result) > 0) {
                                $code_data = mysqli_fetch_assoc($code_result);
                                
                                // Verificar se o usuário já usou este código
                                $usage_qry = "SELECT * FROM redeem_usage 
                                            WHERE user_id = '$user_id' 
                                            AND redeem_code_id = '{$code_data['id']}'";
                                $usage_result = mysqli_query($mysqli, $usage_qry);
                                
                                if ($usage_result && mysqli_num_rows($usage_result) > 0) {
                                    $response = [
                                        "status" => false,
                                        "data" => null,
                                        "msg" => "Você já utilizou este código."
                                    ];
                                } else {
                                    // Aplicar recompensa
                                    $reward_amount = $code_data['reward_amount'];
                                    $reward_type = $code_data['reward_type']; // 'saldo', 'bonus', etc.
                                    
                                    // Atualizar saldo do usuário
                                    if ($reward_type === 'saldo') {
                                        $update_qry = "UPDATE usuarios 
                                                      SET saldo = saldo + '$reward_amount' 
                                                      WHERE id = '$user_id'";
                                    } else {
                                        $update_qry = "UPDATE usuarios 
                                                      SET bonus = bonus + '$reward_amount' 
                                                      WHERE id = '$user_id'";
                                    }
                                    
                                    if (mysqli_query($mysqli, $update_qry)) {
                                        // Registrar uso do código
                                        $insert_usage = "INSERT INTO redeem_usage 
                                                       (user_id, redeem_code_id, used_at, reward_amount) 
                                                       VALUES ('$user_id', '{$code_data['id']}', NOW(), '$reward_amount')";
                                        mysqli_query($mysqli, $insert_usage);
                                        
                                        // Atualizar contador de usos do código
                                        $update_code = "UPDATE redeem_codes 
                                                       SET times_used = times_used + 1 
                                                       WHERE id = '{$code_data['id']}'";
                                        mysqli_query($mysqli, $update_code);
                                        
                                        $response = [
                                            "status" => true,
                                            "data" => [
                                                "reward_amount" => $reward_amount,
                                                "reward_type" => $reward_type,
                                                "code" => $redeem_code
                                            ],
                                            "msg" => "Código resgatado com sucesso! R$" . number_format($reward_amount, 2, ",", ".") . " adicionado ao seu " . $reward_type . "."
                                        ];
                                    } else {
                                        $response = [
                                            "status" => false,
                                            "data" => null,
                                            "msg" => "Erro ao aplicar recompensa. Tente novamente."
                                        ];
                                    }
                                }
                            } else {
                                $response = [
                                    "status" => false,
                                    "data" => null,
                                    "msg" => "Código inválido ou expirado."
                                ];
                            }
                        }
                    } else {
                        $response = [
                            "status" => false,
                            "data" => null,
                            "msg" => "Usuário não autenticado."
                        ];
                    }
                } else {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Usuário não autenticado."
                    ];
                }
                
                header('Content-Type: application/json');
                echo json_encode($response);
                exit();
            } 
            // Se for GET, retornar informações sobre códigos disponíveis
            else {
                $response = [
                    "status" => true,
                    "data" => [
                        "title" => "Resgatar Código Promocional",
                        "description" => "Digite seu código promocional para resgatar recompensas",
                        "placeholder" => "Digite seu código aqui",
                        "button_text" => "Resgatar"
                    ],
                    "msg" => null
                ];
                
                header('Content-Type: application/json');
                echo json_encode($response);
                exit();
            }
        }

        // Rota para gerenciar códigos (admin)
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/admin/redeem/create") {
            $rotaEncontrada = true; // Rota encontrada
            
            // Verificar se é admin
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                $qry = "SELECT * FROM usuarios WHERE token='$token' AND (tipo = 'admin' OR is_admin = 1)";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        $input = json_decode(file_get_contents('php://input'), true);
                        
                        // Gerar código aleatório se não fornecido
                        $code = isset($input['code']) ? $input['code'] : strtoupper(substr(md5(uniqid()), 0, 8));
                        $reward_amount = isset($input['reward_amount']) ? floatval($input['reward_amount']) : 10.00;
                        $reward_type = isset($input['reward_type']) ? $input['reward_type'] : 'saldo';
                        $usage_limit = isset($input['usage_limit']) ? intval($input['usage_limit']) : null;
                        $expiry_date = isset($input['expiry_date']) ? $input['expiry_date'] : null;
                        $description = isset($input['description']) ? $input['description'] : 'Código promocional';
                        
                        // Inserir código no banco
                        $insert_qry = "INSERT INTO redeem_codes 
                                      (code, reward_amount, reward_type, usage_limit, expiry_date, description, created_at, status) 
                                      VALUES ('$code', '$reward_amount', '$reward_type', " . 
                                      ($usage_limit ? "'$usage_limit'" : "NULL") . ", " .
                                      ($expiry_date ? "'$expiry_date'" : "NULL") . ", '$description', NOW(), 'ativo')";
                        
                        if (mysqli_query($mysqli, $insert_qry)) {
                            $response = [
                                "status" => true,
                                "data" => [
                                    "code" => $code,
                                    "reward_amount" => $reward_amount,
                                    "reward_type" => $reward_type,
                                    "usage_limit" => $usage_limit,
                                    "expiry_date" => $expiry_date
                                ],
                                "msg" => "Código criado com sucesso!"
                            ];
                        } else {
                            $response = [
                                "status" => false,
                                "data" => null,
                                "msg" => "Erro ao criar código: " . mysqli_error($mysqli)
                            ];
                        }
                    } else {
                        $response = [
                            "status" => false,
                            "data" => null,
                            "msg" => "Método não permitido."
                        ];
                    }
                } else {
                    $response = [
                        "status" => false,
                        "data" => null,
                        "msg" => "Acesso negado. Apenas administradores."
                    ];
                }
            } else {
                $response = [
                    "status" => false,
                    "data" => null,
                    "msg" => "Usuário não autenticado."
                ];
            }
            
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        }
        
        // Rota Member/Rebate/Agency/Record - Versão Corrigida
        if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/rebate/agency/record") {
            if (isset($_COOKIE["token_user"]) && !empty($_COOKIE["token_user"])) {
                $rotaEncontrada = true; // Rota encontrada
                
                $token = mysqli_real_escape_string($mysqli, $_COOKIE["token_user"]);
                $qry = "SELECT * FROM usuarios WHERE token='$token'";
                $resp = mysqli_query($mysqli, $qry);
                
                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);
                    $inviteCode = $datares["invite_code"];
                    $userId = $datares["id"];
                    $saldo_afiliados = isset($datares['saldo_afiliados']) ? floatval($datares['saldo_afiliados']) : 0;
                    
                    error_log("[REBATE_AGENCY_RECORD] Processando comissões para usuário: {$datares['mobile']}, ID: $userId");
                    
                    // Função recursiva para buscar todos os níveis de indicados
                    function getDownlineUsers($mysqli, $inviteCode, $level = 1, $maxLevel = 10) {
                        $downlineUsers = [];
                        
                        // Busca usuários diretos deste invite_code
                        $query = "SELECT id, invite_code, mobile FROM usuarios WHERE invitation_code = '$inviteCode'";
                        $result = mysqli_query($mysqli, $query);
                        
                        while ($row = mysqli_fetch_assoc($result)) {
                            $downlineUsers[] = [
                                'id' => $row['id'],
                                'level' => $level,
                                'invite_code' => $row['invite_code'],
                                'mobile' => $row['mobile']
                            ];
                            
                            // Se não atingiu o nível máximo, busca os indicados deste usuário
                            if ($level < $maxLevel) {
                                $subDownline = getDownlineUsers($mysqli, $row['invite_code'], $level + 1, $maxLevel);
                                $downlineUsers = array_merge($downlineUsers, $subDownline);
                            }
                        }
                        
                        return $downlineUsers;
                    }
                    
                    // Busca todos os usuários da downline
                    $allDownlineUsers = getDownlineUsers($mysqli, $inviteCode);
                    
                    // Separar usuários por nível
                    $level1Users = [];
                    $otherLevelUsers = [];
                    
                    foreach ($allDownlineUsers as $user) {
                        if ($user['level'] == 1) {
                            $level1Users[] = $user['id'];
                        } else {
                            $otherLevelUsers[] = $user['id'];
                        }
                    }
                    
                    // Inicializar variáveis de comissões
                    $comissao_direta = 0;      // Comissões do nível 1 (N1)
                    $comissao_outros = 0;      // Comissões dos outros níveis (N2+)
                    $comissao_total = 0;       // Total de comissões (N1 + N2+)
                    
                    error_log("[REBATE_AGENCY_RECORD] Rede encontrada - Nível 1: " . count($level1Users) . ", Outros níveis: " . count($otherLevelUsers));
                    
                    // Calcular comissões do nível 1 (Comissão Direta)
                    if (count($level1Users) > 0) {
                        $level1UserIdsStr = implode(',', $level1Users);
                        
                        $comissaoQuery = "
                            SELECT 
                                SUM(comissao) as total_comissoes,
                                COUNT(*) as transacoes_com_comissao
                            FROM transacoes
                            WHERE usuario IN ($level1UserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND comissao IS NOT NULL
                            AND comissao > 0
                            AND afiliado_id = $userId
                        ";
                        $comissaoResult = mysqli_query($mysqli, $comissaoQuery);
                        $comissaoData = mysqli_fetch_assoc($comissaoResult);
                        
                        $comissao_direta = isset($comissaoData['total_comissoes']) ? floatval($comissaoData['total_comissoes']) : 0;
                        
                        error_log("[REBATE_AGENCY_RECORD] Comissão direta (N1): R$ {$comissao_direta}");
                    }
                    
                    // Calcular comissões dos outros níveis (N2, N3, N4...)
                    if (count($otherLevelUsers) > 0) {
                        $otherLevelUserIdsStr = implode(',', $otherLevelUsers);
                        
                        $comissaoQuery = "
                            SELECT 
                                SUM(comissao) as total_comissoes,
                                COUNT(*) as transacoes_com_comissao
                            FROM transacoes
                            WHERE usuario IN ($otherLevelUserIdsStr)
                            AND tipo = 'deposito'
                            AND status IN ('1', 'pago', 'confirmado')
                            AND comissao IS NOT NULL
                            AND comissao > 0
                            AND afiliado_id = $userId
                        ";
                        $comissaoResult = mysqli_query($mysqli, $comissaoQuery);
                        $comissaoData = mysqli_fetch_assoc($comissaoResult);
                        
                        $comissao_outros = isset($comissaoData['total_comissoes']) ? floatval($comissaoData['total_comissoes']) : 0;
                        
                        error_log("[REBATE_AGENCY_RECORD] Comissão outros níveis (N2+): R$ {$comissao_outros}");
                    }
                    
                    // Calcular total de comissões (N1 + N2+)
                    $comissao_total = $comissao_direta + $comissao_outros;
                    
                    // Buscar dados históricos de comissões (se existir tabela historico_comissoes)
                    $historico_disponivel = false;
                    $historico_query = "SHOW TABLES LIKE 'historico_comissoes'";
                    $historico_result = mysqli_query($mysqli, $historico_query);
                    
                    if (mysqli_num_rows($historico_result) > 0) {
                        $historico_disponivel = true;
                        
                        // Buscar últimas comissões processadas
                        $ultimasComissoesQuery = "
                            SELECT 
                                COUNT(*) as total_processamentos,
                                SUM(valor_comissao) as total_historico,
                                MAX(data_processamento) as ultimo_processamento
                            FROM historico_comissoes
                            WHERE afiliado_id = $userId
                        ";
                        $ultimasComissoesResult = mysqli_query($mysqli, $ultimasComissoesQuery);
                        $ultimasComissoesData = mysqli_fetch_assoc($ultimasComissoesResult);
                        
                        $total_processamentos = isset($ultimasComissoesData['total_processamentos']) ? intval($ultimasComissoesData['total_processamentos']) : 0;
                        $total_historico = isset($ultimasComissoesData['total_historico']) ? floatval($ultimasComissoesData['total_historico']) : 0;
                        $ultimo_processamento = $ultimasComissoesData['ultimo_processamento'];
                        
                        error_log("[REBATE_AGENCY_RECORD] Histórico - Processamentos: $total_processamentos, Total histórico: R$ $total_historico");
                    }
                    
                    // Construindo a resposta
                    $response = [
                        "status" => true,
                        "data" => [
                            "d" => null,  // Dados detalhados (null por enquanto)
                            "t" => count($allDownlineUsers),  // Total de usuários na rede
                            "agg" => [
                                // ===== PRINCIPAIS VALORES PARA A INTERFACE =====
                                "total_paid_amount" => $comissao_total,    // COMISSÕES TOTAIS (N1 + N2+)
                                "paid_amount" => $comissao_direta,         // COMISSÃO DIRETA (apenas N1)
                                "other_paid_amount" => $comissao_outros,   // Comissões de outros níveis (N2+)
                                
                                // ===== DADOS ADICIONAIS =====
                                "saldo_atual" => $saldo_afiliados,         // Saldo atual disponível
                                "usuarios_nivel1" => count($level1Users),  // Quantidade usuários N1
                                "usuarios_outros" => count($otherLevelUsers), // Quantidade usuários N2+
                                "usuarios_total" => count($allDownlineUsers),  // Total da rede
                                
                                // ===== DADOS HISTÓRICOS (se disponível) =====
                                "historico_disponivel" => $historico_disponivel,
                            ],
                            "s" => count($allDownlineUsers), // Total de usuários (para compatibilidade)
                        ],
                        "msg" => null,
                        
                        // Debug info (remover em produção)
                        "debug" => [
                            "user_id" => $userId,
                            "invite_code" => $inviteCode,
                            "user_mobile" => $datares['mobile'],
                            "commission_breakdown" => [
                                "nivel1_commission" => $comissao_direta,
                                "other_levels_commission" => $comissao_outros,
                                "total_commission" => $comissao_total,
                                "current_balance" => $saldo_afiliados
                            ],
                            "network_size" => [
                                "level1_users" => count($level1Users),
                                "other_levels_users" => count($otherLevelUsers),
                                "total_users" => count($allDownlineUsers)
                            ]
                        ]
                    ];
                    
                    // Adicionar dados históricos se disponível
                    if ($historico_disponivel) {
                        $response["data"]["agg"]["total_processamentos"] = $total_processamentos;
                        $response["data"]["agg"]["total_historico"] = $total_historico;
                        $response["data"]["agg"]["ultimo_processamento"] = $ultimo_processamento;
                    }
                    
                    error_log("[REBATE_AGENCY_RECORD] Resposta gerada - Total: R$ {$comissao_total}, Direta: R$ {$comissao_direta}, Outros: R$ {$comissao_outros}");
                    
                    echo json_encode($response);
                    
                } else {
                    error_log("[REBATE_AGENCY_RECORD] Usuário não encontrado para token");
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                }
            } else {
                error_log("[REBATE_AGENCY_RECORD] Token não encontrado ou inválido");
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
            }
        }
        // Rota de member/commission/config
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/member/commission/config"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    $response = [
                        "status" => true,
                        "data" => [
                            [
                                "id" => 70277770214313050,
                                "game_type" => 3,
                                "bet_amount" => 0,
                                "rebate_amount" => 5,
                                "ty" => 2,
                            ],
                            [
                                "id" => 70278155580891617,
                                "game_type" => 2,
                                "bet_amount" => 0,
                                "rebate_amount" => 2,
                                "ty" => 2,
                            ],
                        ],
                        "msg" => null,
                    ];
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "data" => "Usuário não autenticado.",
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => "Usuário não autenticado.",
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota de promo/turntable/detail
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/promo/turntable/detail"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    $response = [
                        "status" => true,
                        "data" => [
                            "withdraw_amount" => 100,
                            "remain_count" => 0,
                            "state" => 2,
                            "other_list" => [
                                [
                                    "avatar" => "",
                                    "username" => "gyi***igc",
                                    "win_at" => 1732846968,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "zwh***hij",
                                    "win_at" => 1732846937,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "odv***007",
                                    "win_at" => 1732846791,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "fbc***lmn",
                                    "win_at" => 1732846540,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "oya***efg",
                                    "win_at" => 1732846467,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "xjp***222",
                                    "win_at" => 1732846302,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "gzd***999",
                                    "win_at" => 1732846100,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "ony***g4x",
                                    "win_at" => 1732845990,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "eiz***999",
                                    "win_at" => 1732845815,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "fze***000",
                                    "win_at" => 1732845523,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "zpm***222",
                                    "win_at" => 1732845417,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "yeo***lmn",
                                    "win_at" => 1732845293,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "joj***777",
                                    "win_at" => 1732845013,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "zzc***666",
                                    "win_at" => 1732844867,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "wbr***111",
                                    "win_at" => 1732844626,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "tqn***d7k",
                                    "win_at" => 1732844503,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "ohz***tu8",
                                    "win_at" => 1732844359,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "dnq***hij",
                                    "win_at" => 1732844264,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "cwu***333",
                                    "win_at" => 1732844166,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "udg***989",
                                    "win_at" => 1732844037,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "vbh***dh6",
                                    "win_at" => 1732843965,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "srq***888",
                                    "win_at" => 1732843843,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "lgk***555",
                                    "win_at" => 1732843687,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "ove***cde",
                                    "win_at" => 1732843614,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "lfo***nop",
                                    "win_at" => 1732843426,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "fva***989",
                                    "win_at" => 1732843394,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "unq***gke",
                                    "win_at" => 1732843170,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "rhi***ere",
                                    "win_at" => 1732842908,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "hfl***555",
                                    "win_at" => 1732842762,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "noz***vwx",
                                    "win_at" => 1732842567,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "wwn***abc",
                                    "win_at" => 1732842397,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "ris***bcd",
                                    "win_at" => 1732842193,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "shp***008",
                                    "win_at" => 1732842171,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "qcc***988",
                                    "win_at" => 1732841885,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "ynl***wen",
                                    "win_at" => 1732841637,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "juj***018",
                                    "win_at" => 1732841413,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "ivf***444",
                                    "win_at" => 1732841313,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "rvy***0l4",
                                    "win_at" => 1732841247,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "nlb***cgk",
                                    "win_at" => 1732840983,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "fci***3ai",
                                    "win_at" => 1732840956,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "acr***q86",
                                    "win_at" => 1732840935,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "nog***002",
                                    "win_at" => 1732840911,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "cdk***996",
                                    "win_at" => 1732840722,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "gsd***f2t",
                                    "win_at" => 1732840481,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "prv***003",
                                    "win_at" => 1732840350,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "uyq***996",
                                    "win_at" => 1732840253,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "jtd***rms",
                                    "win_at" => 1732840152,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "wxz***mzb",
                                    "win_at" => 1732839877,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "bby***011",
                                    "win_at" => 1732839589,
                                    "win_amount" => "100.000000",
                                ],
                                [
                                    "avatar" => "",
                                    "username" => "nqt***7zy",
                                    "win_at" => 1732839408,
                                    "win_amount" => "100.000000",
                                ],
                            ],
                            "child_list" => null,
                            "expiration_at" => 1733133863,
                            "reward_amount" => 92.35,
                            "cash_card" => 0,
                            "username" => "phillyps",
                            "title" => "roda de dinheiro",
                            "content" => [
                                "1. Você pode iniciar um saque quando o valor acumulado atingir 100 BRL.",
                                "2. Convidar amigos para se registrarem no Esta plataforma irá ajudá- lo a sacar dinheiro rapidamente.",
                                "3. Cada usuário receberá uma única rodada grátis por dia.",
                                "4. Recarregue para ganhar rodadas grátis. (O primeiro depósito receberá 5 giros grátis, o segundo depósito receberá 3 giros grátis, o terceiro depósito receberá 2 giros grátis)",
                                "5. Se você receber um bônus de dinheiro extra, pode jogar jogos de graça e ganhar ainda mais dinheiro real.",
                                "6. Se voce nao retirar o dinheiro dentro de 2 dias,ele ser perdido.",
                            ],
                            "rules" => [
                                "bonus_list" => [
                                    [
                                        "id" => 1,
                                        "bonus_ty" => 4,
                                        "win_rate" => 80,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 2,
                                        "bonus_ty" => 1,
                                        "win_rate" => 5,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 3,
                                        "bonus_ty" => 1,
                                        "win_rate" => 5,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 4,
                                        "bonus_ty" => 1,
                                        "win_rate" => 5,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 5,
                                        "bonus_ty" => 1,
                                        "win_rate" => 3,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 6,
                                        "bonus_ty" => 1,
                                        "win_rate" => 2,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 7,
                                        "bonus_ty" => 2,
                                        "win_rate" => 0,
                                        "bonus_amount" => 50,
                                        "flow_multiple" => 5,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                    [
                                        "id" => 8,
                                        "bonus_ty" => 3,
                                        "win_rate" => 0,
                                        "bonus_amount" => 0,
                                        "flow_multiple" => 2,
                                        "is_first" => false,
                                        "reward_amount" => 0,
                                    ],
                                ],
                                "validity_period" => 5,
                                "withdraw_amount" => 100,
                                "min_amount" => 90,
                                "max_amount" => 93,
                                "deposit_mem_limit" => 10,
                                "range_list" => [
                                    [
                                        "range_max" => "7",
                                        "range_min" => "10",
                                        "share_min" => "1",
                                        "share_max" => "4",
                                    ],
                                    [
                                        "range_max" => "4",
                                        "range_min" => "7",
                                        "share_min" => "4",
                                        "share_max" => "7",
                                    ],
                                    [
                                        "range_max" => "1",
                                        "range_min" => "4",
                                        "share_min" => "7",
                                        "share_max" => "10",
                                    ],
                                    [
                                        "range_max" => "0",
                                        "range_min" => "1",
                                        "share_min" => "10",
                                        "share_max" => "13",
                                    ],
                                ],
                                "rule_content" => [
                                    "1. Você pode iniciar um saque quando o valor acumulado atingir 100 BRL.",
                                    "2. Convidar amigos para se registrarem no Esta plataforma irá ajudá- lo a sacar dinheiro rapidamente.",
                                    "3. Cada usuário receberá uma única rodada grátis por dia.",
                                    "4. Recarregue para ganhar rodadas grátis. (O primeiro depósito receberá 5 giros grátis, o segundo depósito receberá 3 giros grátis, o terceiro depósito receberá 2 giros grátis)",
                                    "5. Se você receber um bônus de dinheiro extra, pode jogar jogos de graça e ganhar ainda mais dinheiro real.",
                                    "6. Se voce nao retirar o dinheiro dentro de 2 dias,ele ser perdido.",
                                ],
                                "deposit_1_gift" => 5,
                                "deposit_2_gift" => 3,
                                "deposit_3_gift" => 2,
                                "deposit_gift_list" => [
                                    [
                                        "deposit_gift" => 0,
                                        "deposit_times" => 1,
                                        "deposit_money" => 0,
                                    ],
                                    [
                                        "deposit_gift" => 0,
                                        "deposit_times" => 2,
                                        "deposit_money" => 0,
                                    ],
                                    [
                                        "deposit_gift" => 0,
                                        "deposit_times" => 3,
                                        "deposit_money" => 0,
                                    ],
                                ],
                            ],
                            "basic_config" => [
                                "wheelDisplayStyle" => 1,
                                "wheelPrizeCount" => 8,
                            ],
                        ],
                        "msg" => null,
                    ];
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota de promo/turntable/prize/list
        if (
            parse_url($requestURI, PHP_URL_PATH) ===
            "/api/promo/turntable/prize/list"
        ) {
            if (
                isset($_COOKIE["token_user"]) &&
                !empty($_COOKIE["token_user"])
            ) {
                $rotaEncontrada = true; // Rota encontrada
                $qry =
                    "SELECT * FROM usuarios WHERE token='" .
                    $_COOKIE["token_user"] .
                    "'";
                $resp = mysqli_query($mysqli, $qry);

                if (mysqli_num_rows($resp) > 0) {
                    $datares = mysqli_fetch_assoc($resp);

                    $response = [
                        "status" => true,
                        "data" => [
                            "bonus_list" => [
                                [
                                    "id" => 1,
                                    "bonus_ty" => 4,
                                    "win_rate" => 80,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 2,
                                    "bonus_ty" => 1,
                                    "win_rate" => 5,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 3,
                                    "bonus_ty" => 1,
                                    "win_rate" => 5,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 4,
                                    "bonus_ty" => 1,
                                    "win_rate" => 5,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 5,
                                    "bonus_ty" => 1,
                                    "win_rate" => 3,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 6,
                                    "bonus_ty" => 1,
                                    "win_rate" => 2,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 7,
                                    "bonus_ty" => 2,
                                    "win_rate" => 0,
                                    "bonus_amount" => 50,
                                    "flow_multiple" => 5,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                                [
                                    "id" => 8,
                                    "bonus_ty" => 3,
                                    "win_rate" => 0,
                                    "bonus_amount" => 0,
                                    "flow_multiple" => 2,
                                    "is_first" => false,
                                    "reward_amount" => 0,
                                ],
                            ],
                            "state" => 2,
                        ],
                        "msg" => null,
                    ];
                    echo json_encode($response);
                    exit();
                } else {
                    $response = [
                        "code" => 0,
                        "msg" => "Usuário não autenticado.",
                    ];
                    echo json_encode($response);
                    exit();
                }
            } else {
                $response = [
                    "code" => 0,
                    "data" => null,
                    "msg" => "Usuário não autenticado.",
                    "time" => time(),
                ];
                echo json_encode($response);
                exit();
            }
        }
        // Rota Member/Customer/List
        if (
            parse_url($requestURI, PHP_URL_PATH) === "/api/member/customer/list"
        ) {
            $rotaEncontrada = true; // Rota encontrada
            // Captura a query string
            $queryString = parse_url($requestURI, PHP_URL_QUERY);
            parse_str($queryString, $queryParams);

            // Verifica se a query string contém a chave 'dv'
            if (isset($queryParams["flag"]) && $queryParams["flag"] == 2) {
                $rotaEncontrada = true; // Rota encontrada

                // Captura o link base do site atual
                $base_url =
                    (isset($_SERVER["HTTPS"]) ? "https" : "http") .
                    "://" .
                    $_SERVER["HTTP_HOST"];

                // Busca o valor de grupoplataforma no banco de dados
                $stmt = $mysqli->prepare(
                    "SELECT grupoplataforma FROM config WHERE id = 1"
                ); // ajuste o id conforme necessário
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();

                if ($row) {
                    $grupoplataforma = $row["grupoplataforma"];

                    $data = [
                        [
                            "float_id" => 3,
                            "id" => "764031310417011114",
                            "imId" => "20",
                            "im" =>
                                "https://lvjbmw-7567-ppp.s3.sa-east-1.amazonaws.com/active/ActiveImg8087247179296881.png",
                            "name" => "telegram",
                            "link" => $base_url . "/activity",
                            "remark" => "",
                            "flag" => 2,
                            "sort" => 1,
                            "status" => 2,
                            "method" => 0,
                            "createdAt" => 1712838327,
                            "updatedAt" => 1720066187,
                        ],
                        [
                            "float_id" => 1,
                            "id" => "764031310417011112",
                            "imId" => "20",
                            "im" =>
                                "https://lvjbmw-7567-ppp.s3.sa-east-1.amazonaws.com/active/ActiveImg8075480511658811.gif",
                            "name" => "telegram",
                            "link" => "https://telegram.me/" . $grupoplataforma,
                            "remark" => "",
                            "flag" => 2,
                            "sort" => 1,
                            "status" => 2,
                            "method" => 0,
                            "createdAt" => 1712838327,
                            "updatedAt" => 1720066187,
                        ],
                        [
                            "float_id" => 2,
                            "id" => "150809726257797389",
                            "imId" => "8",
                            "im" =>
                                "https://lvjbmw-7567-ppp.s3.sa-east-1.amazonaws.com/active/ActiveImg8087265457084701.png",
                            "name" => "tlelgram",
                            "link" => "https://telegram.me/" . $grupoplataforma,
                            "remark" => "",
                            "flag" => 2,
                            "sort" => 1,
                            "status" => 2,
                            "method" => 0,
                            "createdAt" => 1709636325,
                            "updatedAt" => 1720066167,
                        ],
                    ];

                    $filteredData = [];
                    foreach ($data as $item) {
                        $floatStmt = $mysqli->prepare(
                            "SELECT status FROM floats WHERE id = ?"
                        );
                        $floatStmt->bind_param("i", $item["float_id"]);
                        $floatStmt->execute();
                        $floatResult = $floatStmt->get_result();
                        $floatRow = $floatResult->fetch_assoc();

                        if ($floatRow && $floatRow["status"] == 1) {
                            $filteredData[] = $item;
                        }
                    }

                    $response = [
                        "status" => true,
                        "data" => $filteredData,
                        "msg" => null,
                    ];

                    echo json_encode($response, JSON_PRETTY_PRINT);
                } else {
                    echo json_encode([
                        "status" => false,
                        "msg" => "Grupo não encontrado no banco de dados.",
                    ]);
                }
            }

            // Verifica se a query string contém a chave 'flag' e processa conforme o valor de 'flag'
            if (isset($queryParams["flag"])) {
                // Se o 'flag' for 1
                if ($queryParams["flag"] == 1) {
                    $rotaEncontrada = true; // Rota encontrada

                    // Verifica se o parâmetro 'fivegaming' está presente na request
                    if (
                        isset($_REQUEST["fivegaming"]) &&
                        !empty($_REQUEST["fivegaming"]) &&
                        strpos(
                            $_REQUEST["fivegaming"],
                            "member/customer/list?flag=1"
                        ) !== false
                    ) {
                        // Caso a condição seja verdadeira, define a resposta
                        $response = [
                            "status" => true,
                            "data" => [
                                [
                                    "id" => "4",
                                    "title" => "Line Suporte",
                                    "im" => "/image/1708679618427.webp",
                                    "flag" => 1,
                                    "sort" => 3,
                                    "createdAt" => 0,
                                    "updatedAt" => 0,
                                    "items" => [
                                        [
                                            "id" => "481783378761001989",
                                            "imId" => "4",
                                            "im" =>
                                                "/image/1720066136856..webp",
                                            "name" => "Suporte para Jogadores",
                                            "link" =>
                                                "https://chatlink.wchatlink.com/widget/standalone.html?eid=8b48fa9a4f0e17b61791701a45f0852e&language=pt",
                                            "remark" =>
                                                "Observação: Nosso horário de atendimento é de segunda a sexta-feira, das 10h às 17h.",
                                            "flag" => 1,
                                            "sort" => 0,
                                            "status" => 2,
                                            "method" => 0,
                                            "createdAt" => 0,
                                            "updatedAt" => 1721718218,
                                        ],
                                    ],
                                ],
                            ],
                            "msg" => null,
                        ];
                    } else {
                        // Caso não entre na condição do 'fivegaming', define outra resposta
                        $response = [
                            "status" => true,
                            "data" => [
                                [
                                    "id" => "4",
                                    "title" => "Line Suporte",
                                    "im" => "/image/1708679618427.webp",
                                    "flag" => 1,
                                    "sort" => 3,
                                    "createdAt" => 0,
                                    "updatedAt" => 0,
                                    "items" => [
                                        [
                                            "id" => "481783378761001989",
                                            "imId" => "4",
                                            "im" =>
                                                "/image/1720066136856..webp",
                                            "name" => "Apoio online 24/7",
                                            "link" =>
                                                "https://chatlink.wchatlink.com/widget/standalone.html?eid=8b48fa9a4f0e17b61791701a45f0852e&language=pt",
                                            "remark" =>
                                                "Observação: Nosso horário de atendimento é de segunda a sexta-feira, das 10h às 17h.",
                                            "flag" => 1,
                                            "sort" => 0,
                                            "status" => 2,
                                            "method" => 0,
                                            "createdAt" => 0,
                                            "updatedAt" => 1721718218,
                                        ],
                                    ],
                                ],
                            ],
                            "msg" => null,
                        ];
                    }

                    // Usa JSON_UNESCAPED_UNICODE para evitar que caracteres Unicode sejam escapados
                    $response_json = json_encode(
                        $response,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                    );
                    echo $response_json;
                }

                // Se o 'flag' for 3
                if ($queryParams["flag"] == 3) {
                    $rotaEncontrada = true; // Rota encontrada

                    // Busca o valor de grupoplataforma no banco de dados
                    $stmt = $mysqli->prepare(
                        "SELECT grupoplataforma FROM config WHERE id = 1"
                    ); // ajuste o id conforme necessário
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    $grupoplataforma = $row["grupoplataforma"]; // Assign the value to the variable

                    $response = [
                        "status" => true,
                        "data" => [
                            [
                                "id" => "11",
                                "title" => "Telegram Suporte",
                                "im" => "/image/1708679594041.webp",
                                "flag" => 3,
                                "sort" => 2,
                                "createdAt" => 0,
                                "updatedAt" => 0,
                                "items" => [
                                    [
                                        "id" => "168772440975260479",
                                        "imId" => "11",
                                        "im" => "/image/1708679594041.webp",
                                        "name" => "Canal oficial",
                                        "link" =>
                                            "https://telegram.me/" .
                                            $grupoplataforma,
                                        "remark" =>
                                            "Atendimento via Telegram poderá haver atrasos de respostas, devido à demanda ser muito alta.",
                                        "flag" => 3,
                                        "sort" => 1,
                                        "status" => 2,
                                        "method" => 0,
                                        "createdAt" => 1710255728,
                                        "updatedAt" => 1720066193,
                                    ],
                                ],
                            ],
                        ],
                        "msg" => null,
                    ];

                    // Usa JSON_UNESCAPED_UNICODE para evitar que caracteres Unicode sejam escapados
                    $response_json = json_encode(
                        $response,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                    );
                    echo $response_json;
                }
            }
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Método não permitido"]);
}

// Rota Member/Record/Trade/Types
if (parse_url($requestURI, PHP_URL_PATH) === "/api/member/agency/report/sub/plat") {
    $rotaEncontrada = true; // Rota encontrada
    
    // Validar parâmetros obrigatórios - mais permissivo para aceitar a requisição
    $ch_flag = isset($_GET["ch_flag"]) ? $_GET["ch_flag"] : null;
    $timestamp = isset($_GET["t"]) ? $_GET["t"] : null;
    
    // Log dos parâmetros recebidos (opcional - remova após depuração)
    // error_log("ch_flag: " . print_r($ch_flag, true));
    // error_log("timestamp: " . print_r($timestamp, true));
    
    // Dados de exemplo baseados no formato correto
    $platforms = [
        [
            "id" => "36595015200322",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "PG Slots",
            "seq" => 99
        ],
        [
            "id" => "26595015100316",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "FC Slots",
            "seq" => 99
        ],
        [
            "id" => "26595015100314",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "TaDa Slots",
            "seq" => 99
        ],
        [
            "id" => "26595015100312",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "JDB Slots",
            "seq" => 99
        ],
        [
            "id" => "36595015200907",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "Mini Game",
            "seq" => 89
        ],
        [
            "id" => "36595015200906",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "SPRIBE",
            "seq" => 88
        ],
        [
            "id" => "26595015100317",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "WG Slots",
            "seq" => 33
        ],
        [
            "id" => "26595015200909",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "TaDa Blockchain",
            "seq" => 28
        ],
        [
            "id" => "26595015200604",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "DB Esport",
            "seq" => 25
        ],
        [
            "id" => "26595015200503",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "JL Cartas",
            "seq" => 10
        ],
        [
            "id" => "26595015200407",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "DB Sport",
            "seq" => 6
        ],
        [
            "id" => "26595015200105",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "EVO Casino ",
            "seq" => 4
        ],
        [
            "id" => "26595015100318",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "JDB Pescaria",
            "seq" => 99
        ],
        [
            "id" => "26595015200203",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "JDB Pescaria",
            "seq" => 3
        ],
        [
            "id" => "26595015200702",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "DB Loteria",
            "seq" => 2
        ],
        [
            "id" => "26595015100323",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "PopOk Slots",
            "seq" => 1
        ],
        [
            "id" => "26595015200206",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "SG Pescaria",
            "seq" => 1
        ],
        [
            "id" => "26595015100322",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "Mascot Slots",
            "seq" => 1
        ],
        [
            "id" => "26595015100325",
            "amount" => "",
            "bet_count" => "",
            "bet_amount" => "",
            "valid_bet_amount" => "",
            "name" => "SPLUS Slots",
            "seq" => 1
        ]
    ];

    $response = [
        "status" => true,
        "data" => [
            "t" => 0,
            "d" => $platforms
        ],
        "msg" => null
    ];
    
    // Definir cabeçalho para JSON
    header('Content-Type: application/json; charset=utf-8');
    
    // Retornar a resposta JSON
    echo json_encode($response);
}

// Se nenhuma rota foi encontrada, retorna 404
if (!$rotaEncontrada) {
    sendError(404, "Rota não encontrada");
}