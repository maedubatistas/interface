<?php
// cadastro_produto.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html?error=' . urlencode('Acesso restrito. Faça login.'));
    exit;
}
require_once 'db_config.php';

// Recebe termo de busca via GET
$search = trim($_GET['search'] ?? '');

// Conexão
$pdo = getPDO();

// Busca produtos (carrega automaticamente ao abrir)
$sql = "SELECT p.*, c.nome AS categoria_nome, s.nome AS supplier_nome
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id";

$params = [];
if ($search !== '') {
    $sql .= " WHERE p.nome LIKE :term OR p.codigo LIKE :term OR c.nome LIKE :term";
    $params[':term'] = "%{$search}%";
}
$sql .= " ORDER BY p.nome ASC"; // ordena por nome (alfabética)
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Carrega categories e suppliers para selects do form
$cats = $pdo->query("SELECT category_id, nome FROM categories ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$sups = $pdo->query("SELECT supplier_id, nome FROM suppliers ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

// Mensagem via querystring após ações
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8"/>
  <title>Cadastro de Produto - SAEP</title>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <style>
    body{font-family:Arial,Helvetica,sans-serif;margin:0;padding:0;background:#f4f6f8}
    .container{max-width:1100px;margin:20px auto;padding:16px}
    .card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,0.04)}
    h2{margin:0 0 12px}
    .row{display:flex;gap:12px;flex-wrap:wrap}
    .col{flex:1;min-width:180px}
    input[type=text], input[type=number], input[type=date], select, textarea{
      width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;box-sizing:border-box
    }
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th,td{padding:8px;border:1px solid #eee;text-align:left;font-size:14px}
    .actions button{margin-right:6px}
    .btn{padding:8px 12px;border-radius:6px;border:none;background:#0b70d2;color:#fff;cursor:pointer}
    .btn.secondary{background:#6c757d}
    .small{font-size:13px;color:#666;margin-top:8px}
    .msg{padding:10px;border-radius:6px;margin-bottom:12px}
    .success{background:#e9f7ee;color:#1d6b2b;border:1px solid #bfe6c2}
    .error{background:#fff0f0;color:#8b1c1c;border:1px solid #f1c2c2}
    @media(max-width:700px){ .row{flex-direction:column} }
  </style>
</head>
<body>
  <?php include 'header.php'; // opcional ?>
  <div class="container">
    <div class="card" role="region" aria-labelledby="cad-title">
      <h2 id="cad-title">Cadastro de Produto</h2>

      <?php if($msg): ?><div class="msg success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
      <?php if($error): ?><div class="msg error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

      <!-- Busca -->
      <form method="get" action="cadastro_produto.php" style="margin-bottom:12px; display:flex; gap:8px; align-items:center;">
        <input type="text" name="search" placeholder="Buscar por nome, código ou categoria" value="<?php echo htmlspecialchars($search); ?>"/>
        <button type="submit" class="btn">Buscar</button>
        <a href="cadastro_produto.php" class="btn secondary" style="text-decoration:none;display:inline-block;padding:8px 12px;">Limpar</a>
      </form>

      <!-- Formulário de criação/edição -->
      <form id="productForm" method="post" action="product_actions.php" novalidate>
        <input type="hidden" name="action" value="create" id="form-action" />
        <input type="hidden" name="product_id" id="product_id" value="" />

        <div class="row">
          <div class="col">
            <label>Código</label>
            <input type="text" name="codigo" id="codigo" maxlength="50"/>
          </div>
          <div class="col">
            <label>Nome <span style="color:#c00">*</span></label>
            <input type="text" name="nome" id="nome" required/>
          </div>
          <div class="col">
            <label>Categoria</label>
            <select name="category_id" id="category_id">
              <option value="">-- Selecionar --</option>
              <?php foreach($cats as $c): ?>
                <option value="<?php echo $c['category_id']; ?>"><?php echo htmlspecialchars($c['nome']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col">
            <label>Fornecedor</label>
            <select name="supplier_id" id="supplier_id">
              <option value="">-- Selecionar --</option>
              <?php foreach($sups as $s): ?>
                <option value="<?php echo $s['supplier_id']; ?>"><?php echo htmlspecialchars($s['nome']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row" style="margin-top:8px;">
          <div class="col">
            <label>Unidade (ex: saco, balde, kg)</label>
            <input type="text" name="unidade" id="unidade"/>
          </div>
          <div class="col">
            <label>Peso (kg)</label>
            <input type="number" step="0.01" name="peso" id="peso" min="0"/>
          </div>
          <div class="col">
            <label>Quantidade inicial</label>
            <input type="number" step="0.01" name="quantidade" id="quantidade" min="0" value="0"/>
          </div>
          <div class="col">
            <label>Estoque mínimo</label>
            <input type="number" step="0.01" name="estoque_minimo" id="estoque_minimo" min="0" value="0"/>
          </div>
        </div>

        <div style="margin-top:8px;">
          <label>Data de validade</label>
          <input type="date" name="data_validade" id="data_validade"/>
        </div>

        <div style="margin-top:8px;">
          <label>Cor / Textura / Aplicação</label>
          <input type="text" name="cor" id="cor" placeholder="Ex: branco / líquido / acabamento" />
        </div>

        <div style="margin-top:8px;">
          <label>Descrição</label>
          <textarea name="descricao" id="descricao" rows="3"></textarea>
        </div>

        <div style="margin-top:10px;">
          <button type="submit" class="btn" id="submitBtn">Salvar Produto</button>
          <button type="button" class="btn secondary" id="resetBtn">Novo</button>
        </div>
        <div class="small">Campos marcados com * são obrigatórios.</div>
      </form>

      <!-- Tabela de produtos -->
      <table aria-describedby="cad-title">
        <thead>
          <tr>
            <th>Código</th><th>Nome</th><th>Categoria</th><th>Unidade</th><th>Quantidade</th><th>Estoque Mínimo</th><th>Validade</th><th>Ações</th>
          </tr>
        </thead>
        <tbody id="productsTableBody">
          <?php foreach($products as $p): ?>
            <tr data-product='<?php echo json_encode($p, JSON_HEX_APOS|JSON_HEX_QUOT); ?>'>
              <td><?php echo htmlspecialchars($p['codigo']); ?></td>
              <td><?php echo htmlspecialchars($p['nome']); ?></td>
              <td><?php echo htmlspecialchars($p['categoria_nome']); ?></td>
              <td><?php echo htmlspecialchars($p['unidade']); ?></td>
              <td><?php echo (float)$p['quantidade']; ?></td>
              <td><?php echo (float)$p['estoque_minimo']; ?></td>
              <td><?php echo $p['data_validade'] ? htmlspecialchars($p['data_validade']) : '-'; ?></td>
              <td class="actions">
                <button class="btn" onclick="editProduct(this)">Editar</button>
                <form style="display:inline" method="post" action="product_actions.php" onsubmit="return confirm('Confirma exclusão deste produto?');">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>" />
                  <button type="submit" class="btn secondary">Excluir</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if(count($products)===0): ?>
            <tr><td colspan="8">Nenhum produto encontrado.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

    </div>
    <div style="margin-top:12px;text-align:right;"><a href="main.php" class="btn secondary" style="text-decoration:none;padding:8px 12px;">Voltar</a></div>
  </div>

  <?php include 'footer.php'; // opcional ?>

  <script>
    // Helper: preenche o form com dados do produto para edição
    function editProduct(btn){
      const tr = btn.closest('tr');
      const dataJson = tr.getAttribute('data-product');
      const p = JSON.parse(dataJson);

      document.getElementById('form-action').value = 'update';
      document.getElementById('product_id').value = p.product_id;
      document.getElementById('codigo').value = p.codigo || '';
      document.getElementById('nome').value = p.nome || '';
      document.getElementById('category_id').value = p.category_id || '';
      document.getElementById('supplier_id').value = p.supplier_id || '';
      document.getElementById('unidade').value = p.unidade || '';
      document.getElementById('peso').value = p.peso || '';
      document.getElementById('quantidade').value = p.quantidade || 0;
      document.getElementById('estoque_minimo').value = p.estoque_minimo || 0;
      document.getElementById('data_validade').value = p.data_validade || '';
      document.getElementById('cor').value = p.cor || '';
      document.getElementById('descricao').value = p.descricao || '';
      document.getElementById('submitBtn').textContent = 'Atualizar Produto';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Reset form para criação
    document.getElementById('resetBtn').addEventListener('click', function(){
      document.getElementById('productForm').reset();
      document.getElementById('form-action').value = 'create';
      document.getElementById('product_id').value = '';
      document.getElementById('submitBtn').textContent = 'Salvar Produto';
    });

    // Validação cliente simples
    document.getElementById('productForm').addEventListener('submit', function(e){
      const nome = document.getElementById('nome').value.trim();
      const quantidade = document.getElementById('quantidade').value;
      const estoque_minimo = document.getElementById('estoque_minimo').value;

      if(!nome){
        alert('Nome do produto é obrigatório.');
        e.preventDefault(); return false;
      }
      if(quantidade === '' || isNaN(quantidade) || Number(quantidade) < 0){
        alert('Quantidade deve ser número >= 0.');
        e.preventDefault(); return false;
      }
      if(estoque_minimo === '' || isNaN(estoque_minimo) || Number(estoque_minimo) < 0){
        alert('Estoque mínimo deve ser número >= 0.');
        e.preventDefault(); return false;
      }
      return true;
    });
  </script>
</body>
</html>
