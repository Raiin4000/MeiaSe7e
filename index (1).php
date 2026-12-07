<?php
session_start();

// =========================================================================
// 1. INICIALIZAÇÃO DE DADOS (Substituindo o LocalStorage do JS por Sessão PHP)
// =========================================================================
if (!isset($_SESSION['gs_initialized'])) {
    $_SESSION['gs_categories'] = [
        ['id' => 1, 'nome' => 'Periféricos'],
        ['id' => 2, 'nome' => 'Hardware'],
        ['id' => 3, 'nome' => 'Monitores'],
        ['id' => 4, 'nome' => 'Áudio & Streaming'],
        ['id' => 5, 'nome' => 'Cadeiras & Setup']
    ];

    $_SESSION['gs_products'] = [
        ['id' => 1, 'id_categoria' => 1, 'nome' => 'Mouse Gamer Logitech G Pro X Superlight', 'descricao' => 'Mouse sem fio ultra leve (63g) com sensor HERO 25K e bateria de até 70 horas.', 'preco' => 689.90, 'estoque' => 15, 'imagem' => ''],
        ['id' => 2, 'id_categoria' => 1, 'nome' => 'Teclado Mecânico HyperX Alloy Origins Core', 'descricao' => 'Teclado TKL compacto em alumínio aeronáutico com switches mecânicos e RGB.', 'preco' => 449.90, 'estoque' => 20, 'imagem' => ''],
        ['id' => 3, 'id_categoria' => 4, 'nome' => 'Headset Gamer Sem Fio Razer BlackShark V2 Pro', 'descricao' => 'Áudio espacial THX 7.1, drivers TriForce Titanium de 50mm e microfone removível.', 'preco' => 899.00, 'estoque' => 10, 'imagem' => ''],
        ['id' => 4, 'id_categoria' => 2, 'nome' => 'Placa de Vídeo NVIDIA GeForce RTX 4060 8GB', 'descricao' => 'Arquitetura Ada Lovelace com DLSS 3, Ray Tracing e refrigeração dual-fan.', 'preco' => 1999.90, 'estoque' => 8, 'imagem' => ''],
        ['id' => 5, 'id_categoria' => 3, 'nome' => 'Monitor Gamer AOC Hero 24" 144Hz 1ms IPS', 'descricao' => 'Painel IPS Full HD 144Hz, tempo de resposta 1ms MPRT e AMD FreeSync.', 'preco' => 949.00, 'estoque' => 12, 'imagem' => ''],
        ['id' => 6, 'id_categoria' => 2, 'nome' => 'SSD NVMe Kingston Fury Renegade 1TB PCIe 4.0', 'descricao' => 'Leitura de até 7.300MB/s e gravação de 6.000MB/s com dissipador em grafeno.', 'preco' => 579.90, 'estoque' => 25, 'imagem' => '']
    ];

    $_SESSION['gs_users'] = [
        ['id' => 1, 'nome' => 'Administrador GamerStore', 'email' => 'admin@gamerstore.com', 'cpf' => '000.000.000-00', 'senha' => 'password', 'tipo' => 'admin'],
        ['id' => 2, 'nome' => 'Cliente Gamer Teste', 'email' => 'cliente@gamerstore.com', 'cpf' => '111.111.111-11', 'senha' => 'password', 'tipo' => 'cliente']
    ];

    $_SESSION['gs_currentUser'] = null;
    $_SESSION['gs_cart'] = [];
    $_SESSION['gs_orders'] = [];
    $_SESSION['gs_initialized'] = true;
}

// =========================================================================
// 2. FUNÇÕES AUXILIARES EM PHP
// =========================================================================
function setToast(string $msg): void {
    $_SESSION['toast_msg'] = $msg;
}

function getToast(): ?string {
    if (isset($_SESSION['toast_msg'])) {
        $msg = $_SESSION['toast_msg'];
        unset($_SESSION['toast_msg']);
        return $msg;
    }
    return null;
}

function formatBRL(float $val): string {
    return 'R$ ' . number_format($val, 2, ',', '.');
}

function getCategoryName(int $id): string {
    foreach ($_SESSION['gs_categories'] as $cat) {
        if ((int)$cat['id'] === $id) {
            return $cat['nome'];
        }
    }
    return 'Geral';
}

function getProductSVG(): string {
    return '<svg width="72" height="72" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="6" width="20" height="12" rx="4"/>
        <path d="M6 12h4M8 10v4"/>
        <circle cx="15" cy="11" r="1" fill="#7c3aed"/>
        <circle cx="18" cy="13" r="1" fill="#7c3aed"/>
    </svg>';
}

function renderProductMedia(array $product): string {
    if (!empty($product['imagem'])) {
        $src = htmlspecialchars($product['imagem'], ENT_QUOTES, 'UTF-8');
        $alt = htmlspecialchars($product['nome'], ENT_QUOTES, 'UTF-8');
        return "<img src=\"{$src}\" alt=\"{$alt}\" />";
    }
    return getProductSVG();
}

function findProductIndex(int $productId): ?int {
    foreach ($_SESSION['gs_products'] as $index => $prod) {
        if ((int)$prod['id'] === $productId) {
            return $index;
        }
    }
    return null;
}

// =========================================================================
// 3. CONTROLADOR DE AÇÕES (POST / GET)
// =========================================================================
$activeSection = $_GET['sec'] ?? 'catalogo';
$selectedCategory = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$searchTerm = trim($_GET['q'] ?? '');

// Logout via GET
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION['gs_currentUser'] = null;
    setToast('Você saiu da conta.');
    header('Location: index.php?sec=catalogo');
    exit;
}

// Processamento de Formulários (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- LOGIN ---
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $foundUser = null;

        foreach ($_SESSION['gs_users'] as $u) {
            if ($u['email'] === $email && $u['senha'] === $senha) {
                $foundUser = $u;
                break;
            }
        }

        if ($foundUser) {
            $_SESSION['gs_currentUser'] = $foundUser;
            setToast("Bem-vindo, {$foundUser['nome']}!");
            header('Location: index.php?sec=catalogo');
        } else {
            setToast('E-mail ou senha inválidos!');
            header('Location: index.php?sec=login');
        }
        exit;
    }

    // --- CADASTRO ---
    if ($action === 'register') {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $cpf = trim($_POST['cpf'] ?? '');
        $senha = $_POST['senha'] ?? '';

        $exists = false;
        foreach ($_SESSION['gs_users'] as $u) {
            if (strtolower($u['email']) === strtolower($email)) {
                $exists = true;
                break;
            }
        }

        if ($exists) {
            setToast('Este e-mail já está cadastrado.');
            header('Location: index.php?sec=cadastro');
        } else {
            $newUser = [
                'id' => time(),
                'nome' => $nome,
                'email' => $email,
                'cpf' => $cpf,
                'senha' => $senha,
                'tipo' => 'cliente'
            ];
            $_SESSION['gs_users'][] = $newUser;
            $_SESSION['gs_currentUser'] = $newUser;
            setToast('Conta criada com sucesso!');
            header('Location: index.php?sec=catalogo');
        }
        exit;
    }

    // --- ADICIONAR AO CARRINHO ---
    if ($action === 'add_to_cart') {
        $prodId = (int)($_POST['product_id'] ?? 0);
        $pIndex = findProductIndex($prodId);

        if ($pIndex !== null) {
            $product = $_SESSION['gs_products'][$pIndex];
            if ($product['estoque'] > 0) {
                $cartIndex = null;
                foreach ($_SESSION['gs_cart'] as $idx => $item) {
                    if ((int)$item['id'] === $prodId) {
                        $cartIndex = $idx;
                        break;
                    }
                }

                if ($cartIndex !== null) {
                    if ($_SESSION['gs_cart'][$cartIndex]['qtd'] >= $product['estoque']) {
                        setToast('Limite de estoque atingido!');
                    } else {
                        $_SESSION['gs_cart'][$cartIndex]['qtd']++;
                        setToast('Produto adicionado ao carrinho!');
                    }
                } else {
                    $_SESSION['gs_cart'][] = [
                        'id' => $product['id'],
                        'nome' => $product['nome'],
                        'preco' => (float)$product['preco'],
                        'qtd' => 1
                    ];
                    setToast('Produto adicionado ao carrinho!');
                }
            }
        }
        header('Location: index.php?sec=catalogo');
        exit;
    }

    // --- REMOVER DO CARRINHO ---
    if ($action === 'remove_from_cart') {
        $prodId = (int)($_POST['product_id'] ?? 0);
        $_SESSION['gs_cart'] = array_values(array_filter($_SESSION['gs_cart'], function ($item) use ($prodId) {
            return (int)$item['id'] !== $prodId;
        }));
        setToast('Item removido do carrinho.');
        header('Location: index.php?sec=carrinho');
        exit;
    }

    // --- FINALIZAR PEDIDO (CHECKOUT) ---
    if ($action === 'checkout') {
        if (!$_SESSION['gs_currentUser']) {
            setToast('Faça login para finalizar o pedido.');
            header('Location: index.php?sec=login');
            exit;
        }

        if (!empty($_SESSION['gs_cart'])) {
            $forma = $_POST['forma_pagamento'] ?? 'PIX Simulado';
            $total = 0.0;

            foreach ($_SESSION['gs_cart'] as $item) {
                $total += $item['preco'] * $item['qtd'];
                $pIndex = findProductIndex((int)$item['id']);
                if ($pIndex !== null) {
                    $_SESSION['gs_products'][$pIndex]['estoque'] = max(0, $_SESSION['gs_products'][$pIndex]['estoque'] - $item['qtd']);
                }
            }

            array_unshift($_SESSION['gs_orders'], [
                'id' => time(),
                'userId' => $_SESSION['gs_currentUser']['id'],
                'data' => date('d/m/Y H:i:s'),
                'forma_pagamento' => $forma,
                'status' => 'Confirmado',
                'valor_total' => $total,
                'itens' => $_SESSION['gs_cart']
            ]);

            $_SESSION['gs_cart'] = [];
            setToast('Pedido realizado com sucesso!');
            header('Location: index.php?sec=pedidos');
            exit;
        }
    }

    // --- ADMIN: SALVAR CATEGORIA ---
    if ($action === 'save_category' && ($_SESSION['gs_currentUser']['tipo'] ?? '') === 'admin') {
        $nome = trim($_POST['cat_nome'] ?? '');
        if ($nome !== '') {
            $exists = false;
            $maxId = 0;
            foreach ($_SESSION['gs_categories'] as $c) {
                if (strtolower($c['nome']) === strtolower($nome)) {
                    $exists = true;
                }
                if ((int)$c['id'] > $maxId) {
                    $maxId = (int)$c['id'];
                }
            }

            if ($exists) {
                setToast('Essa categoria já existe!');
            } else {
                $_SESSION['gs_categories'][] = ['id' => $maxId + 1, 'nome' => $nome];
                setToast("Categoria \"{$nome}\" cadastrada!");
            }
        }
        header('Location: index.php?sec=admin');
        exit;
    }

    // --- ADMIN: SALVAR PRODUTO ---
    if ($action === 'save_product' && ($_SESSION['gs_currentUser']['tipo'] ?? '') === 'admin') {
        $nome = trim($_POST['prod_nome'] ?? '');
        $catId = (int)($_POST['prod_cat'] ?? 1);
        $desc = trim($_POST['prod_desc'] ?? '');
        $preco = (float)($_POST['prod_preco'] ?? 0);
        $estoque = (int)($_POST['prod_estoque'] ?? 0);
        $imagemFinal = trim($_POST['prod_foto_url'] ?? '');

        // Processamento de upload de arquivo (converte para Base64 ou salva em pasta)
        if (isset($_FILES['prod_foto_arquivo']) && $_FILES['prod_foto_arquivo']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['prod_foto_arquivo']['tmp_name'];
            $fileType = mime_content_type($fileTmp);
            $fileSize = $_FILES['prod_foto_arquivo']['size'];

            if (strpos($fileType, 'image/') === 0 && $fileSize <= 2 * 1024 * 1024) {
                $data = file_get_contents($fileTmp);
                $imagemFinal = 'data:' . $fileType . ';base64,' . base64_encode($data);
            } else {
                setToast('Imagem inválida ou maior que 2 MB.');
                header('Location: index.php?sec=admin');
                exit;
            }
        }

        $_SESSION['gs_products'][] = [
            'id' => time() + rand(1, 999),
            'id_categoria' => $catId,
            'nome' => $nome,
            'descricao' => $desc,
            'preco' => $preco,
            'estoque' => $estoque,
            'imagem' => $imagemFinal
        ];

        setToast('Produto cadastrado!');
        header('Location: index.php?sec=admin');
        exit;
    }

    // --- ADMIN: EXCLUIR PRODUTO ---
    if ($action === 'delete_product' && ($_SESSION['gs_currentUser']['tipo'] ?? '') === 'admin') {
        $prodId = (int)($_POST['product_id'] ?? 0);
        $_SESSION['gs_products'] = array_values(array_filter($_SESSION['gs_products'], function ($p) use ($prodId) {
            return (int)$p['id'] !== $prodId;
        }));
        setToast('Produto removido.');
        header('Location: index.php?sec=admin');
        exit;
    }
}

// =========================================================================
// 4. PREPARAÇÃO DE DADOS PARA EXIBIÇÃO (VIEW)
// =========================================================================
$currentUser = $_SESSION['gs_currentUser'];
$categories = $_SESSION['gs_categories'];
$products = $_SESSION['gs_products'];
$cart = $_SESSION['gs_cart'];
$orders = $_SESSION['gs_orders'];
$toastMessage = getToast();

// Contagem total de itens no carrinho
$totalCartItems = array_reduce($cart, function ($acc, $item) {
    return $acc + $item['qtd'];
}, 0);

// Filtragem de produtos do catálogo
$filteredProducts = array_filter($products, function ($p) use ($selectedCategory, $searchTerm) {
    $matchCat = ($selectedCategory === 0) || ((int)$p['id_categoria'] === $selectedCategory);
    $matchSearch = ($searchTerm === '') ||
                   (stripos($p['nome'], $searchTerm) !== false) ||
                   (stripos($p['descricao'], $searchTerm) !== false);
    return $matchCat && $matchSearch;
});
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MEIASE7E - Loja Gamer</title>
  <style>
    :root {
      --bg-main: #0b0e14;
      --bg-card: #131824;
      --bg-header: #0f131d;
      --border: #232b3e;
      --text-main: #f1f5f9;
      --text-muted: #94a3b8;
      --primary: #7c3aed;
      --primary-hover: #6d28d9;
      --cyan: #38bdf8;
      --success: #10b981;
      --danger: #ef4444;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background-color: var(--bg-main);
      color: var(--text-main);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Header */
    header {
      background-color: var(--bg-header);
      border-bottom: 1px solid var(--border);
      padding: 1rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 100;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .logo {
      font-size: 1.4rem;
      font-weight: 800;
      letter-spacing: 1px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      text-decoration: none;
      color: var(--text-main);
    }

    .logo span {
      color: var(--cyan);
    }

    nav {
      display: flex;
      align-items: center;
      gap: 1.2rem;
      flex-wrap: wrap;
    }

    nav button, .btn {
      background: none;
      border: none;
      color: var(--text-main);
      cursor: pointer;
      font-size: 0.95rem;
      font-weight: 500;
      transition: 0.2s;
    }

    nav button:hover {
      color: var(--cyan);
    }

    .btn-primary {
      background-color: var(--primary);
      color: #fff;
      padding: 0.55rem 1.1rem;
      border-radius: 8px;
      font-weight: 600;
    }

    .btn-primary:hover {
      background-color: var(--primary-hover);
    }

    .btn-outline {
      border: 1px solid var(--border);
      padding: 0.5rem 1rem;
      border-radius: 8px;
      background: var(--bg-card);
    }

    .btn-outline:hover {
      border-color: var(--cyan);
    }

    .btn-danger {
      background-color: var(--danger);
      color: #fff;
      padding: 0.4rem 0.8rem;
      border-radius: 6px;
      font-size: 0.85rem;
    }

    .badge {
      background-color: var(--primary);
      color: #fff;
      padding: 0.15rem 0.55rem;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 700;
      margin-left: 4px;
    }

    /* Main Container */
    main {
      max-width: 1200px;
      width: 100%;
      margin: 2rem auto;
      padding: 0 1.5rem;
      flex: 1;
    }

    .section {
      display: none;
    }

    .section.active {
      display: block;
    }

    /* Filters */
    .toolbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .categories {
      display: flex;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    .cat-btn {
      background-color: var(--bg-card);
      border: 1px solid var(--border);
      color: var(--text-muted);
      padding: 0.45rem 0.95rem;
      border-radius: 20px;
      cursor: pointer;
      font-size: 0.9rem;
    }

    .cat-btn.active, .cat-btn:hover {
      background-color: var(--primary);
      color: #fff;
      border-color: var(--primary);
    }

    .search-input {
      background-color: var(--bg-card);
      border: 1px solid var(--border);
      color: var(--text-main);
      padding: 0.55rem 1rem;
      border-radius: 8px;
      width: 260px;
    }

    /* Grid de Produtos */
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
      gap: 1.5rem;
    }

    .card {
      background-color: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 12px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      transition: transform 0.2s, border-color 0.2s;
    }

    .card:hover {
      transform: translateY(-4px);
      border-color: var(--primary);
    }

    .card-img {
      height: 170px;
      background: radial-gradient(circle at center, #1e293b 0%, #0f172a 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
      overflow: hidden;
    }

    .card-img img {
      max-width: 100%;
      max-height: 100%;
      width: auto;
      height: auto;
      object-fit: contain;
      border-radius: 6px;
    }

    .img-preview-box {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-top: 0.5rem;
      padding: 0.75rem;
      background-color: var(--bg-main);
      border: 1px dashed var(--border);
      border-radius: 8px;
    }

    .img-preview-box img {
      width: 72px;
      height: 72px;
      object-fit: contain;
      border-radius: 6px;
      background: #0f172a;
      padding: 4px;
    }

    .admin-thumb {
      width: 48px;
      height: 48px;
      object-fit: contain;
      border-radius: 6px;
      background: #0f172a;
      padding: 2px;
      vertical-align: middle;
    }

    .admin-divider {
      border: none;
      border-top: 1px solid var(--border);
      margin: 2rem 0;
    }

    .inline-form {
      display: flex;
      gap: 0.75rem;
      align-items: center;
      flex-wrap: wrap;
      margin-top: 1rem;
    }

    .inline-form input {
      flex: 1;
      min-width: 220px;
      background-color: var(--bg-main);
      border: 1px solid var(--border);
      color: var(--text-main);
      padding: 0.65rem 0.9rem;
      border-radius: 8px;
      font-size: 0.95rem;
    }

    .cat-chips {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 1rem;
    }

    .cat-chip {
      background-color: var(--bg-main);
      border: 1px solid var(--border);
      color: var(--text-main);
      padding: 0.4rem 0.85rem;
      border-radius: 999px;
      font-size: 0.85rem;
    }

    .card-body {
      padding: 1.2rem;
      display: flex;
      flex-direction: column;
      flex: 1;
      gap: 0.6rem;
    }

    .card-cat {
      font-size: 0.75rem;
      text-transform: uppercase;
      color: var(--cyan);
      font-weight: 700;
      letter-spacing: 0.5px;
    }

    .card-title {
      font-size: 1.05rem;
      font-weight: 700;
      line-height: 1.3;
    }

    .card-desc {
      font-size: 0.88rem;
      color: var(--text-muted);
      line-height: 1.4;
      flex: 1;
    }

    .card-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 0.8rem;
      padding-top: 0.8rem;
      border-top: 1px solid var(--border);
    }

    .price {
      font-size: 1.2rem;
      font-weight: 800;
      color: var(--success);
    }

    .stock {
      font-size: 0.8rem;
      color: var(--text-muted);
    }

    /* Forms & Panels */
    .panel {
      background-color: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 1.8rem;
      max-width: 520px;
      margin: 0 auto;
    }

    .panel-wide {
      max-width: 900px;
    }

    .form-group {
      margin-bottom: 1rem;
      display: flex;
      flex-direction: column;
      gap: 0.4rem;
    }

    .form-group label {
      font-size: 0.9rem;
      color: var(--text-muted);
    }

    .form-group input, .form-group select, .form-group textarea {
      background-color: var(--bg-main);
      border: 1px solid var(--border);
      color: var(--text-main);
      padding: 0.65rem 0.9rem;
      border-radius: 8px;
      font-size: 0.95rem;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
    }

    th, td {
      padding: 0.85rem;
      text-align: left;
      border-bottom: 1px solid var(--border);
    }

    th {
      color: var(--text-muted);
      font-size: 0.85rem;
      text-transform: uppercase;
    }

    .alert {
      background-color: rgba(56, 189, 248, 0.1);
      border: 1px solid var(--cyan);
      color: var(--cyan);
      padding: 0.85rem 1rem;
      border-radius: 8px;
      margin-bottom: 1.2rem;
      font-size: 0.9rem;
    }

    footer {
      text-align: center;
      padding: 1.5rem;
      border-top: 1px solid var(--border);
      color: var(--text-muted);
      font-size: 0.88rem;
      margin-top: 3rem;
    }

    .toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background-color: var(--primary);
      color: #fff;
      padding: 0.85rem 1.3rem;
      border-radius: 8px;
      font-weight: 600;
      box-shadow: 0 10px 25px rgba(0,0,0,0.5);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s;
      z-index: 999;
    }

    .toast.show {
      opacity: 1;
    }
  </style>
  <style>
    nav a { background: none; border: none; color: var(--text-main); cursor: pointer; font-size: 0.95rem; font-weight: 500; transition: 0.2s; text-decoration: none; display: inline-block; }
    nav a:hover { color: var(--cyan); }
    .btn-primary { color: #fff !important; text-decoration: none; }
    .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
    .cat-btn { text-decoration: none; }
    .toast { animation: fadeOut 0.5s ease 2.5s forwards; opacity: 1; }
    @keyframes fadeOut { to { opacity: 0; visibility: hidden; } }
  </style>
</head>
<body>

  <header>
    <a class="logo" href="index.php?sec=catalogo">MEIA<span>SE7E</span></a>
    <nav>
      <a href="index.php?sec=catalogo">Catálogo</a>
      <a href="index.php?sec=carrinho">🛒 Carrinho <span class="badge"><?= $totalCartItems ?></span></a>

      <?php if ($currentUser): ?>
        <a href="index.php?sec=pedidos">Meus Pedidos</a>
        <?php if ($currentUser['tipo'] === 'admin'): ?>
          <a href="index.php?sec=admin" style="color: #fbbf24;">Admin</a>
        <?php endif; ?>
        <span style="color: var(--text-muted); font-size: 0.9rem;">
          Olá, <?= htmlspecialchars(explode(' ', $currentUser['nome'])[0], ENT_QUOTES, 'UTF-8') ?>
        </span>
        <a class="btn-outline" href="index.php?action=logout">Sair</a>
      <?php else: ?>
        <a href="index.php?sec=login">Entrar</a>
        <a class="btn-primary" href="index.php?sec=cadastro">Cadastrar</a>
      <?php endif; ?>
    </nav>
  </header>

  <main>
    <?php if ($activeSection === 'catalogo'): ?>
      <section>
        <div class="toolbar">
          <div class="categories">
            <a class="cat-btn <?= $selectedCategory === 0 ? 'active' : '' ?>" href="index.php?sec=catalogo&cat=0&q=<?= urlencode($searchTerm) ?>">Todos</a>
            <?php foreach ($categories as $cat): ?>
              <a class="cat-btn <?= $selectedCategory === (int)$cat['id'] ? 'active' : '' ?>"
                 href="index.php?sec=catalogo&cat=<?= (int)$cat['id'] ?>&q=<?= urlencode($searchTerm) ?>">
                <?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?>
              </a>
            <?php endforeach; ?>
          </div>

          <form method="GET" action="index.php" style="display: flex; gap: 0.5rem;">
            <input type="hidden" name="sec" value="catalogo" />
            <input type="hidden" name="cat" value="<?= $selectedCategory ?>" />
            <input type="text" name="q" class="search-input" placeholder="Buscar produto..." value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>" />
            <button type="submit" class="btn btn-outline">Buscar</button>
          </form>
        </div>

        <?php if (empty($filteredProducts)): ?>
          <p style="color: var(--text-muted);">Nenhum produto encontrado.</p>
        <?php else: ?>
          <div class="grid">
            <?php foreach ($filteredProducts as $p): ?>
              <div class="card">
                <div class="card-img"><?= renderProductMedia($p) ?></div>
                <div class="card-body">
                  <div class="card-cat"><?= htmlspecialchars(getCategoryName((int)$p['id_categoria']), ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="card-title"><?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="card-desc"><?= htmlspecialchars($p['descricao'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="card-footer">
                    <div>
                      <div class="price"><?= formatBRL((float)$p['preco']) ?></div>
                      <div class="stock">Estoque: <?= (int)$p['estoque'] ?> un.</div>
                    </div>
                    <form method="POST" action="index.php">
                      <input type="hidden" name="action" value="add_to_cart" />
                      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>" />
                      <button type="submit" class="btn btn-primary" <?= $p['estoque'] <= 0 ? 'disabled' : '' ?>>
                        <?= $p['estoque'] > 0 ? '+ Adicionar' : 'Esgotado' ?>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($activeSection === 'carrinho'): ?>
      <section>
        <div class="panel panel-wide">
          <h2>🛒 Meu Carrinho</h2>
          <?php if (empty($cart)): ?>
            <p style="margin-top: 1rem; color: var(--text-muted);">Seu carrinho está vazio.</p>
          <?php else: ?>
            <?php
              $totalCarrinho = 0.0;
              foreach ($cart as $item) {
                  $totalCarrinho += $item['preco'] * $item['qtd'];
              }
            ?>
            <table>
              <thead>
                <tr>
                  <th>Produto</th>
                  <th>Qtd</th>
                  <th>Preço Unit.</th>
                  <th>Subtotal</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cart as $item): ?>
                  <tr>
                    <td><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$item['qtd'] ?></td>
                    <td><?= formatBRL((float)$item['preco']) ?></td>
                    <td><?= formatBRL((float)($item['preco'] * $item['qtd'])) ?></td>
                    <td>
                      <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="remove_from_cart" />
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>" />
                        <button type="submit" class="btn-danger">Remover</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

            <div style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
              <div style="font-size: 1.3rem; font-weight: 800;">
                Total: <span style="color: var(--success);"><?= formatBRL($totalCarrinho) ?></span>
              </div>
              <form method="POST" action="index.php" style="display: flex; gap: 0.8rem; align-items: center;">
                <input type="hidden" name="action" value="checkout" />
                <select name="forma_pagamento" style="background: var(--bg-main); color: #fff; border: 1px solid var(--border); padding: 0.55rem; border-radius: 8px;">
                  <option value="PIX Simulado">PIX Simulado</option>
                  <option value="Cartão de Crédito">Cartão de Crédito</option>
                  <option value="Boleto Bancário">Boleto Bancário</option>
                </select>
                <button type="submit" class="btn btn-primary">Finalizar Pedido</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($activeSection === 'pedidos'): ?>
      <section>
        <div class="panel panel-wide">
          <h2>📦 Meus Pedidos</h2>
          <?php if (!$currentUser): ?>
            <p style="margin-top: 1rem;">Faça login para ver seus pedidos.</p>
          <?php else: ?>
            <?php
              $userOrders = array_filter($orders, function ($o) use ($currentUser) {
                  return (int)$o['userId'] === (int)$currentUser['id'];
              });
            ?>
            <?php if (empty($userOrders)): ?>
              <p style="margin-top: 1rem; color: var(--text-muted);">Você ainda não realizou nenhum pedido.</p>
            <?php else: ?>
              <?php foreach ($userOrders as $o): ?>
                <div style="border: 1px solid var(--border); border-radius: 8px; padding: 1rem; margin-top: 1rem; background: var(--bg-main);">
                  <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                    <strong>Pedido #<?= substr((string)$o['id'], -5) ?></strong>
                    <span style="color: var(--success); font-weight: 700;"><?= htmlspecialchars($o['status'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem;">
                    Data: <?= htmlspecialchars($o['data'], ENT_QUOTES, 'UTF-8') ?> | Pagamento: <?= htmlspecialchars($o['forma_pagamento'], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                  <ul style="margin-left: 1.2rem; font-size: 0.9rem; margin-bottom: 0.5rem;">
                    <?php foreach ($o['itens'] as $i): ?>
                      <li><?= (int)$i['qtd'] ?>x <?= htmlspecialchars($i['nome'], ENT_QUOTES, 'UTF-8') ?> (<?= formatBRL((float)$i['preco']) ?>)</li>
                    <?php endforeach; ?>
                  </ul>
                  <div style="font-weight: 700;">Total: <?= formatBRL((float)$o['valor_total']) ?></div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($activeSection === 'admin' && ($currentUser['tipo'] ?? '') === 'admin'): ?>
      <section>
        <div class="panel panel-wide">
          <h2>🛠️ Painel Admin - Gerenciar Categorias e Produtos</h2>

          <h3 style="margin-top: 1.25rem;">Nova Categoria</h3>
          <form method="POST" action="index.php" class="inline-form">
            <input type="hidden" name="action" value="save_category" />
            <input type="text" name="cat_nome" placeholder="Nome da categoria (ex.: Consoles, Controles)" required />
            <button type="submit" class="btn btn-primary">+ Adicionar Categoria</button>
          </form>
          <div class="cat-chips">
            <?php foreach ($categories as $c): ?>
              <span class="cat-chip"><?= htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
          </div>

          <hr class="admin-divider" />

          <h3>Cadastrar Produto</h3>
          <form method="POST" action="index.php" enctype="multipart/form-data" style="margin-top: 1rem;">
            <input type="hidden" name="action" value="save_product" />
            <div class="form-group">
              <label>Nome do Produto</label>
              <input type="text" name="prod_nome" required />
            </div>
            <div class="form-group">
              <label>Categoria</label>
              <select name="prod_cat" required>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Descrição</label>
              <textarea name="prod_desc" rows="2" required></textarea>
            </div>
            <div class="form-group">
              <label>Foto do Produto (Arquivo até 2MB ou URL)</label>
              <input type="file" name="prod_foto_arquivo" accept="image/*" />
              <input type="url" name="prod_foto_url" placeholder="Ou cole aqui a URL da imagem (https://...)" />
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
              <div class="form-group">
                <label>Preço (R$)</label>
                <input type="number" step="0.01" name="prod_preco" required />
              </div>
              <div class="form-group">
                <label>Estoque</label>
                <input type="number" name="prod_estoque" required />
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Cadastrar Produto</button>
          </form>

          <h3 style="margin-top: 2rem;">Produtos Cadastrados</h3>
          <table>
            <thead>
              <tr>
                <th>Foto</th>
                <th>Produto</th>
                <th>Categoria</th>
                <th>Preço</th>
                <th>Estoque</th>
                <th>Ação</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td>
                    <?php if (!empty($p['imagem'])): ?>
                      <img src="<?= htmlspecialchars($p['imagem'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?>" class="admin-thumb" />
                    <?php else: ?>
                      <span style="color: var(--text-muted); font-size: 0.8rem;">SVG</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars(getCategoryName((int)$p['id_categoria']), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= formatBRL((float)$p['preco']) ?></td>
                  <td><?= (int)$p['estoque'] ?></td>
                  <td>
                    <form method="POST" action="index.php">
                      <input type="hidden" name="action" value="delete_product" />
                      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>" />
                      <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($activeSection === 'login'): ?>
      <section>
        <div class="panel">
          <h2 style="margin-bottom: 1rem;">Entrar na GamerStore</h2>
          <div class="alert">
            <strong>Contas de teste:</strong><br />
            Admin: <code>admin@gamerstore.com</code> | Senha: <code>password</code><br />
            Cliente: <code>cliente@gamerstore.com</code> | Senha: <code>password</code>
          </div>
          <form method="POST" action="index.php">
            <input type="hidden" name="action" value="login" />
            <div class="form-group">
              <label>E-mail</label>
              <input type="email" name="email" required placeholder="seu@email.com" />
            </div>
            <div class="form-group">
              <label>Senha</label>
              <input type="password" name="senha" required placeholder="••••••••" />
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Entrar</button>
          </form>
          <p style="margin-top: 1rem; text-align: center; font-size: 0.9rem; color: var(--text-muted);">
            Não tem conta? <a href="index.php?sec=cadastro" style="color: var(--cyan);">Cadastre-se</a>
          </p>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($activeSection === 'cadastro'): ?>
      <section>
        <div class="panel">
          <h2 style="margin-bottom: 1rem;">Criar Conta</h2>
          <form method="POST" action="index.php">
            <input type="hidden" name="action" value="register" />
            <div class="form-group">
              <label>Nome Completo</label>
              <input type="text" name="nome" required />
            </div>
            <div class="form-group">
              <label>E-mail</label>
              <input type="email" name="email" required />
            </div>
            <div class="form-group">
              <label>CPF</label>
              <input type="text" name="cpf" required placeholder="000.000.000-00" />
            </div>
            <div class="form-group">
              <label>Senha</label>
              <input type="password" name="senha" required />
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Cadastrar</button>
          </form>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    GamerStore &copy; 2026 - Versão PHP
  </footer>

  <?php if ($toastMessage): ?>
    <div class="toast"><?= htmlspecialchars($toastMessage, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

</body>
</html>
