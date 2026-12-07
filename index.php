<?php
        require_once './DAO/conexao.php';
        $pageTitle = "GamerStore - Loja Gamer";
        include './includes/header.php';

        $db = new conexao();
        $categorias = $db->query("SELECT * FROM categorias ORDER BY nome ASC");

        $catFiltro = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
        $busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';

        $sql = "SELECT p.*, c.nome AS categoria_nome
                FROM produtos p
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                WHERE 1=1";
        $params = [];

        if ($catFiltro > 0) {
            $sql .= " AND p.id_categoria = :cat";
            $params[':cat'] = $catFiltro;
        }
        if ($busca !== '') {
            $sql .= " AND (p.nome LIKE :busca OR p.descricao LIKE :busca)";
            $params[':busca'] = "%{$busca}%";
        }
        $sql .= " ORDER BY p.id_produto DESC";
        $produtos = $db->query($sql, $params);
        ?>

        <section class="hero">
            <div>
                <h1>Setup Gamer de Alta Performance</h1>
                <p>Hardware, periféricos e monitores selecionados para elevar o seu nível no jogo.</p>
            </div>
            <a href="carrinho.php" class="btn btn-primary">Ver Carrinho (<?= $qtdCarrinho ?>)</a>
        </section>

        <div class="filter-bar">
            <div class="category-pills">
                <a href="index.php" class="pill <?= $catFiltro === 0 ? 'active' : '' ?>">Todos</a>
                <?php foreach ($categorias as $cat): ?>
                    <a href="index.php?categoria=<?= $cat['id_categoria'] ?>"
                    class="pill <?= $catFiltro === (int)$cat['id_categoria'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($cat['nome']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="index.php" class="search-form">
                <?php if ($catFiltro > 0): ?>
                    <input type="hidden" name="categoria" value="<?= $catFiltro ?>">
                <?php endif; ?>
                <input type="text" name="busca" placeholder="Buscar produto..." value="<?= htmlspecialchars($busca) ?>">
                <button type="submit" class="btn btn-secondary">Buscar</button>
            </form>
        </div>

        <div class="products-grid">
            <?php if (empty($produtos)): ?>
                <p>Nenhum produto encontrado.</p>
            <?php else: ?>
                <?php foreach ($produtos as $p): ?>
                    <article class="product-card">
                        <img src="<?= htmlspecialchars($p['imagem']) ?>" alt="<?= htmlspecialchars($p['nome']) ?>"
                            class="product-img" onerror="this.src='assets/img/produto_padrao.svg'">
                        <div class="product-body">
                            <span class="product-cat"><?= htmlspecialchars($p['categoria_nome']) ?></span>
                            <h2 class="product-title"><?= htmlspecialchars($p['nome']) ?></h2>
                            <p class="product-desc"><?= htmlspecialchars($p['descricao']) ?></p>
                            <div class="product-footer">
                                <div class="price-row">
                                    <span class="price">R$ <?= number_format((float)$p['preco'], 2, ',', '.') ?></span>
                                    <span class="stock"><?= (int)$p['estoque'] > 0 ? $p['estoque'] . ' un.' : 'Esgotado' ?></span>
                                </div>
                                <?php if ((int)$p['estoque'] > 0): ?>
                                    <form method="POST" action="carrinho.php">
                                        <input type="hidden" name="acao" value="adicionar">
                                        <input type="hidden" name="id_produto" value="<?= $p['id_produto'] ?>">
                                        <button type="submit" class="btn btn-primary btn-block">+ Adicionar ao Carrinho</button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-block" disabled>Indisponível</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php include './includes/footer.php'; ?>