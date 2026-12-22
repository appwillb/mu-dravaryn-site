<?php
// Painel de Upload de Atualizacoes do Launcher - MU Dravaryn
// Coloque na pasta /updates/ do site (https://mudravaryn.com.br/updates/upload.php)

session_start();

// Senha carregada APENAS da variavel de ambiente UPDATES_PASS no Coolify
$ADMIN_PASSWORD = getenv('UPDATES_PASS') ?: '';

$baseDir = __DIR__;
$filesDir = $baseDir . DIRECTORY_SEPARATOR . 'files';
$manifestFile = $baseDir . DIRECTORY_SEPARATOR . 'manifest.json';

if (!is_dir($filesDir)) {
    mkdir($filesDir, 0755, true);
}

if (isset($_POST['logout'])) {
    unset($_SESSION['dravaryn_upd_auth']);
}

$authError = '';
if (isset($_POST['password'])) {
    if ($ADMIN_PASSWORD !== '' && hash_equals($ADMIN_PASSWORD, $_POST['password'])) {
        $_SESSION['dravaryn_upd_auth'] = true;
    } else {
        $authError = 'Senha incorreta.';
    }
}

$isAuthed = !empty($_SESSION['dravaryn_upd_auth']);
$statusMsg = '';

function rebuildManifest($filesDir, $manifestFile) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'mudravaryn.com.br';
    $baseUrl = $scheme . '://' . $host . '/updates/files/';

    $entries = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($filesDir, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file->isFile()) continue;
        $fullPath = $file->getPathname();
        $relPath = str_replace('\\', '/', substr($fullPath, strlen($filesDir) + 1));
        $entries[] = [
            'path' => $relPath,
            'sha256' => hash_file('sha256', $fullPath),
            'url' => $baseUrl . implode('/', array_map('rawurlencode', explode('/', $relPath)))
        ];
    }
    usort($entries, function ($a, $b) {
        return strcmp($a['path'], $b['path']);
    });

    $manifest = [
        'version' => date('Y.m.d.His'),
        'files' => $entries
    ];
    file_put_contents($manifestFile, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    return count($entries);
}

if ($isAuthed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['rebuild'])) {
        $count = rebuildManifest($filesDir, $manifestFile);
        $statusMsg = "Manifesto atualizado com $count arquivo(s).";
    } elseif (isset($_POST['delete_path'])) {
        $rel = str_replace(['..', '\\'], ['', '/'], trim($_POST['delete_path'], '/'));
        $target = $filesDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($target)) {
            unlink($target);
            $count = rebuildManifest($filesDir, $manifestFile);
            $statusMsg = "Arquivo '$rel' removido. Manifesto agora tem $count arquivo(s).";
        }
    } elseif (!empty($_FILES['patch_file']['tmp_name'])) {
        $name = $_FILES['patch_file']['name'];
        $tmp = $_FILES['patch_file']['tmp_name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($ext === 'zip' && class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($tmp) === true) {
                $extracted = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = str_replace('\\', '/', $zip->getNameIndex($i));
                    if (substr($entryName, -1) === '/' || strpos($entryName, '..') !== false) continue;
                    $entryName = ltrim($entryName, '/');
                    $dest = $filesDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entryName);
                    $destDir = dirname($dest);
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    file_put_contents($dest, $zip->getFromIndex($i));
                    $extracted++;
                }
                $zip->close();
                $count = rebuildManifest($filesDir, $manifestFile);
                $statusMsg = "ZIP extraido ($extracted arquivo(s)). Manifesto atualizado com $count arquivo(s).";
            } else {
                $statusMsg = "Erro ao abrir o arquivo ZIP.";
            }
        } else {
            $relDir = trim(str_replace(['..', '\\'], ['', '/'], $_POST['target_dir'] ?? ''), '/');
            $safeName = basename($name);
            $relPath = $relDir !== '' ? ($relDir . '/' . $safeName) : $safeName;
            $dest = $filesDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
            $destDir = dirname($dest);
            if (!is_dir($destDir)) mkdir($destDir, 0755, true);
            if (move_uploaded_file($tmp, $dest)) {
                $count = rebuildManifest($filesDir, $manifestFile);
                $statusMsg = "Arquivo '$relPath' enviado! Manifesto atualizado com $count arquivo(s).";
            } else {
                $statusMsg = "Falha ao salvar o arquivo enviado.";
            }
        }
    }
}

$manifestData = file_exists($manifestFile) ? json_decode(file_get_contents($manifestFile), true) : ['version' => '-', 'files' => []];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>MU Dravaryn - Upload de Atualizacoes</title>
<style>
  body { font-family: Segoe UI, sans-serif; background: #0b0d14; color: #e6ebf5; margin: 0; padding: 32px; }
  .box { max-width: 820px; margin: auto; background: #141826; border: 1px solid #2b324d; border-radius: 10px; padding: 24px; }
  h1 { color: #d4af37; margin-top: 0; font-size: 22px; }
  input, button { padding: 10px 14px; border-radius: 6px; border: 1px solid #353e5e; background: #0e111b; color: #fff; }
  button { background: #d4af37; color: #111; font-weight: bold; cursor: pointer; border: none; }
  button.danger { background: #a8323e; color: #fff; padding: 5px 10px; font-size: 12px; }
  .msg { background: #1c2d24; border: 1px solid #2d6a4f; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
  th, td { text-align: left; padding: 8px; border-bottom: 1px solid #252b42; }
  th { color: #d4af37; }
</style>
</head>
<body>
<div class="box">
  <h1>MU Dravaryn • Gerenciador de Atualizacoes do Launcher</h1>
  <?php if (!$isAuthed): ?>
    <?php if ($authError): ?><div class="msg" style="background:#3a1820;border-color:#a8323e;"><?= htmlspecialchars($authError) ?></div><?php endif; ?>
    <form method="post">
      <input type="password" name="password" placeholder="Senha de Administrador" required>
      <button type="submit">Entrar</button>
    </form>
  <?php else: ?>
    <?php if ($statusMsg): ?><div class="msg"><?= htmlspecialchars($statusMsg) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" style="margin-bottom:18px;">
      <p><strong>Enviar arquivo unico ou pacote .ZIP</strong> (mantendo pastas como <code>Data/World7/EncTerrain7.att</code>):</p>
      <input type="text" name="target_dir" placeholder="Pasta destino (ex: Data/World7) - ignore se for .zip" style="width:360px;margin-bottom:8px;"><br>
      <input type="file" name="patch_file" required>
      <button type="submit">Enviar e Atualizar Manifesto</button>
    </form>
    <form method="post" style="display:inline-block;margin-right:10px;">
      <button type="submit" name="rebuild" value="1">Reconstruir manifest.json</button>
    </form>
    <form method="post" style="display:inline-block;">
      <button type="submit" name="logout" value="1" class="danger">Sair</button>
    </form>
    <h3>Arquivos publicados no Launcher (Versao: <?= htmlspecialchars($manifestData['version'] ?? '-') ?>)</h3>
    <table>
      <tr><th>Caminho no Cliente</th><th>SHA256</th><th>Acao</th></tr>
      <?php foreach (($manifestData['files'] ?? []) as $f): ?>
        <tr>
          <td><?= htmlspecialchars($f['path']) ?></td>
          <td><code><?= htmlspecialchars(substr($f['sha256'], 0, 16)) ?>...</code></td>
          <td>
            <form method="post" style="margin:0;">
              <input type="hidden" name="delete_path" value="<?= htmlspecialchars($f['path']) ?>">
              <button type="submit" class="danger">Remover</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>
</body>
</html>
