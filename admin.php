<?php
session_start();

if (isset($_GET['logout']) && $_GET['logout'] ==
1) {
    session_unset();
    session_destroy();
    // Opcional: remover cookies do login aqui
    header("Location: admin.php");
    // Redireciona para o login
    exit;
}

include 'config.php';

// Login Admin Simples
if (!isset($_SESSION['admin']) && !isset($_POST['senha'])) {
    ?>
    <!DOCTYPE html><html><body>
    <form method="POST">
        <h2>Admin Login</h2>
        <input type="password" name="senha" placeholder="Senha Admin" required>
        <button type="submit">Entrar</button>
    </form></body></html>
    <?php exit;
}

if (isset($_POST['senha']) && $_POST['senha'] === 'admin123') {
    $_SESSION['admin'] = true;
} elseif (!isset($_SESSION['admin'])) {
    die('Acesso negado!');
}

// GERENCIAMENTO USUÁRIOS
if (isset($_POST['acao_user']) && isset($_SESSION['admin_id'])) {
    $user_id = (int)$_POST['user_id'];
    $admin_id = $_SESSION['admin_id'];
    $ip = $_SERVER['REMOTE_ADDR'];
    
    switch ($_POST['acao_user']) {
        case 'ativar':
            mysqli_query($conn, "UPDATE usuarios SET ativo = 1 WHERE id = $user_id");
            mysqli_query($conn, "INSERT INTO usuario_logs (user_id, admin_id, acao, detalhes, ip) VALUES ($user_id, $admin_id, 'ativado', 'Admin reativou conta', '$ip')");
            break;
            
        case 'inativar':
            mysqli_query($conn, "UPDATE usuarios SET ativo = 0 WHERE id = $user_id");
            mysqli_query($conn, "INSERT INTO usuario_logs (user_id, admin_id, acao, detalhes, ip) VALUES ($user_id, $admin_id, 'banido', 'Admin baniu conta', '$ip')");
            break;
            
        case 'reset_senha':
            $nova_senha = password_hash('123456', PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE usuarios SET senha = '$nova_senha' WHERE id = $user_id");
            mysqli_query($conn, "INSERT INTO usuario_logs (user_id, admin_id, acao, detalhes, ip) VALUES ($user_id, $admin_id, 'reset_senha', 'Senha resetada para 123456', '$ip')");
            break;
    }
    header('Location: admin.php#usuarios');
    exit;
}

// CRUD Produtos
if (isset($_POST['acao'])) {
    switch ($_POST['acao']) {
        case 'add':
            $nome = mysqli_real_escape_string($conn, $_POST['nome']);
            $preco = $_POST['preco'];
            $imagem = $_FILES['imagem']['name'];
            $descricao = mysqli_real_escape_string($conn, $_POST['descricao']);
            move_uploaded_file($_FILES['imagem']['tmp_name'], "img/" . $imagem);
            mysqli_query($conn, "INSERT INTO produtos (nome, preco, imagem, descricao) VALUES ('$nome', $preco, '$imagem', '$descricao')");
            break;
        case 'edit':
            $id = $_POST['id'];
            $nome = mysqli_real_escape_string($conn, $_POST['nome']);
            $preco = $_POST['preco'];
            $descricao = mysqli_real_escape_string($conn, $_POST['descricao']);
            mysqli_query($conn, "UPDATE produtos SET nome='$nome', preco=$preco, descricao='$descricao' WHERE id=$id");
            break;
        case 'delete':
            $id = $_POST['id'];
            $produto = mysqli_fetch_assoc(mysqli_query($conn, "SELECT imagem FROM produtos WHERE id=$id"));
            unlink("img/" . $produto['imagem']);
            mysqli_query($conn, "DELETE FROM produtos WHERE id=$id");
            break;
    }
}

// Listar Produtos
$produtos = mysqli_query($conn, "SELECT * FROM produtos ORDER BY id DESC");
$pedidos = mysqli_query($conn, "SELECT * FROM pedidos ORDER BY data DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Admin - Loja Gamer</title>
    <style>
        body { background: #222; color: #fff; font-family: Arial; }
        .section { margin: 20px; padding: 20px; background: #333; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #666; padding: 8px; text-align: left; }
        form { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
        input, textarea, button { padding: 8px; background: #444; color: #fff; border: 1px solid #666; }
        button { background: #ff4500; cursor: pointer; }
        .produtos td:last-child button { background: #dc3545; margin-right: 5px; }
        .edit-form { background: #444; padding: 15px; margin: 10px 0; }
    </style>
</head>
<body>
    <header style="background: #ff4500; padding: 15px;">
        <h1>🔧 Painel Admin</h1>
        <a href="index.php" style="color:#fff;">← Voltar Loja</a> | 
        <a href="admin.php?logout=1" style="color:#fff;">Sair</a>
    </header>

    <!-- Adicionar Produto -->
    <div class="section">
        <h2>➕ Novo Produto</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="acao" value="add">
            <input type="text" name="nome" placeholder="Nome do Produto" required>
            <input type="number" name="preco" step="0.01" placeholder="Preço" required>
            <input type="file" name="imagem" accept="image/*" required>
            <textarea name="descricao" placeholder="Descrição"></textarea>
            <button type="submit">Adicionar</button>
        </form>
    </div>

    <!-- Listar/Editar Produtos -->
    <div class="section">
        <h2>📦 Produtos (<?=mysqli_num_rows($produtos)?>)</h2>
        <table>
            <tr><th>ID</th><th>Imagem</th><th>Nome</th><th>Preço</th><th>Descrição</th><th>Ações</th></tr>
            <?php while($p = mysqli_fetch_assoc($produtos)): ?>
            <tr>
                <td><?=$p['id']?></td>
                <td><img src="img/<?=$p['imagem']?>" width="50" onerror="this.src='img/default.jpg'"></td>
                <td><?=$p['nome']?></td>
                <td>R$ <?=number_format($p['preco'],2)?></td>
                <td><?=substr($p['descricao'],0,50)?>...</td>
                <td>
                    <form method="POST" class="edit-form" style="display:inline;">
                        <input type="hidden" name="acao" value="edit">
                        <input type="hidden" name="id" value="<?=$p['id']?>">
                        <input type="text" name="nome" value="<?=$p['nome']?>" size="15">
                        <input type="number" name="preco" value="<?=$p['preco']?>" step="0.01" size="8">
                        <textarea name="descricao" rows="2"><?=$p['descricao']?></textarea>
                        <button>Salvar</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="acao" value="delete">
                        <input type="hidden" name="id" value="<?=$p['id']?>">
                        <button onclick="return confirm('Deletar?')">🗑️</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- Últimos Pedidos -->
    <div class="section">
        <h2>📋 Últimos Pedidos</h2>
        <table>
            <tr><th>ID</th><th>Cliente</th><th>Total</th><th>Data</th><th>Status</th></tr>
            <?php while($ped = mysqli_fetch_assoc($pedidos)): ?>
            <tr>
                <td><?=$ped['id']?></td>
                <td><?=$ped['nome_cliente']?> (<?=$ped['email']?>)</td>
                <td>R$ <?=number_format($ped['total'],2)?></td>
                <td><?=date('d/m H:i', strtotime($ped['data']))?></td>
                <td><?=$ped['status']?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <a href="relatorio_pedidos.php">Ver todos ➔</a>
    </div>
</body>
</html>

<!-- GERENCIAMENTO DE USUÁRIOS -->
<div class="section">
    <h2>👥 Usuários (<?=mysqli_num_rows(mysqli_query($conn, "SELECT id FROM usuarios"))?>)</h2>
    
    <!-- Filtro -->
    <?php 
    $filtro = $_GET['filtro'] ?? 'todos';
    $where = '';
    if ($filtro == 'ativos') $where = 'WHERE ativo = 1';
    elseif ($filtro == 'inativos') $where = 'WHERE ativo = 0';
    $usuarios = mysqli_query($conn, "SELECT u.*, COUNT(p.id) as pedidos FROM usuarios u LEFT JOIN pedidos p ON u.id = p.id $where GROUP BY u.id ORDER BY u.criado_em DESC");
    ?>
    
    <div style="margin-bottom: 15px;">
        <a href="?filtro=todos" style="margin-right:10px; padding:5px 10px; background:#444; color:#fff; text-decoration:none;">Todos</a>
        <a href="?filtro=ativos" style="margin-right:10px; padding:5px 10px; background:#44ff44; color:#000;">Ativos</a>
        <a href="?filtro=inativos" style="margin-right:10px; padding:5px 10px; background:#ff4444; color:#fff;">Inativos</a>
    </div>
    
    <table>
        <tr>
            <th>ID</th><th>Foto</th><th>Nome</th><th>Email</th><th>Pedidos</th><th>Cadastrado</th><th>Status</th><th>Ações</th>
        </tr>
        <?php while($user = mysqli_fetch_assoc($usuarios)): ?>
        <tr style="background: <?=($user['ativo'] ? '#444' : '#666')?>;">
            <td><?=$user['id']?></td>
            <td><div style="width:40px;height:40px;background:#555;border-radius:50%;display:flex;align-items:center;justify-content:center;">👤</div></td>
            <td><strong><?=htmlspecialchars($user['nome'])?></strong></td>
            <td><?=htmlspecialchars($user['email'])?></td>
            <td><?=$user['pedidos']?></td>
            <td><?=date('d/m/y', strtotime($user['criado_em']))?></td>
            <td>
                <?php if($user['ativo']): ?>
                    <span style="color:#44ff44;">✅ Ativo</span>
                <?php else: ?>
                    <span style="color:#ff4444;">❌ Inativo</span>
                <?php endif; ?>
            </td>
            <td>
                <!-- Ativar/Desativar -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="acao_user" value="<?=$user['ativo'] ? 'inativar' : 'ativar'?>">
                    <input type="hidden" name="user_id" value="<?=$user['id']?>">
                    <button style="background:<?=($user['ativo'] ? '#ff4444' : '#44ff44')?>; padding:3px 8px; font-size:12px;">
                        <?=($user['ativo'] ? '❌ Banir' : '✅ Ativar')?>
                    </button>
                </form>
                
                <!-- Reset Senha -->
                <form method="POST" style="display:inline; margin-left:5px;">
                    <input type="hidden" name="acao_user" value="reset_senha">
                    <input type="hidden" name="user_id" value="<?=$user['id']?>">
                    <button style="background:#ffaa00; padding:3px 8px; font-size:12px;" onclick="return confirm('Resetar senha para 123456?')">
                        🔑 Reset Senha
                    </button>
                </form>
                
                <!-- Ver Detalhes -->
                <a href="user_detalhes.php?id=<?=$user['id']?>" style="background:#007bff; color:#fff; padding:3px 8px; text-decoration:none; font-size:12px;">👁️</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

