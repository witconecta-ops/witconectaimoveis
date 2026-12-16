<?php
/* =========================================================
   GERADOR DO SITE — transforma os imóveis (pasta /imoveis) em páginas prontas na pasta /_site.
   Roda sozinho no GitHub a cada alteração (ver .github/workflows/publicar.yml).
   Para testar no computador:  php build.php
   ========================================================= */
define('RAIZ', __DIR__);
require RAIZ . '/inc/nucleo.php';

$SAIDA = RAIZ . '/_site';
$REPO = getenv('GITHUB_REPOSITORY') ?: 'witconecta-ops/witconectaimoveis';
putenv('SITE_VERSAO=' . date('YmdHi'));
$erros = 0;

function apagar_pasta($d) {
  if (!is_dir($d)) return;
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f)
    $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
  rmdir($d);
}
function copiar_pasta($de, $para) {
  if (!is_dir($de)) return;
  @mkdir($para, 0755, true);
  foreach (scandir($de) as $n) {
    if ($n === '.' || $n === '..' || $n === '.gitkeep') continue;
    is_dir("$de/$n") ? copiar_pasta("$de/$n", "$para/$n") : copy("$de/$n", "$para/$n");
  }
}
function escrever($caminho, $conteudo) {
  global $SAIDA;
  $arq = $SAIDA . '/' . ltrim($caminho, '/');
  if (substr($arq, -1) === '/') $arq .= 'index.html';
  @mkdir(dirname($arq), 0755, true);
  file_put_contents($arq, $conteudo);
}
function renderizar($pagina, $caminho, $params = []) {
  global $erros;
  $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(RAIZ . '/inc/render.php') . ' ' . escapeshellarg($pagina) . ' ' . escapeshellarg($caminho);
  foreach ($params as $k => $v) $cmd .= ' ' . escapeshellarg("$k=$v");
  $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
  $html = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
  fclose($pipes[1]); fclose($pipes[2]);
  $cod = proc_close($proc);
  if ($cod !== 0 || $html === '' || $err !== '') { $erros++; fwrite(STDERR, "ERRO ao gerar $caminho: " . trim($err) . "\n"); }
  if ($html !== '') escrever($caminho === '/404' ? '404.html' : $caminho, $html);
}

function abrir_imagem($origem) {
  if (!function_exists('imagecreatetruecolor')) return false;
  $info = @getimagesize($origem);
  if (!$info) return false;
  switch ($info[2]) {
    case IMAGETYPE_JPEG: return @imagecreatefromjpeg($origem);
    case IMAGETYPE_PNG: return @imagecreatefrompng($origem);
    case IMAGETYPE_WEBP: return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($origem) : false;
  }
  return false;
}

/* Marca d'água (assets/marca-dagua.png) no centro da imagem, semitransparente.
   As fotos originais no repositório continuam sem marca; ela é aplicada só no site gerado. */
function aplicar_marca($img) {
  static $marca = null;
  if ($marca === null) $marca = is_file(RAIZ . '/assets/marca-dagua.png') ? @imagecreatefrompng(RAIZ . '/assets/marca-dagua.png') : false;
  if (!$marca) return;
  $w = imagesx($img); $h = imagesy($img); $mw = imagesx($marca); $mh = imagesy($marca);
  $lw = (int)round(min($w * 0.46, $h * 0.62 * $mw / $mh));
  $lh = (int)round($lw * $mh / $mw);
  $tmp = imagecreatetruecolor($lw, $lh);
  imagealphablending($tmp, false); imagesavealpha($tmp, true);
  imagecopyresampled($tmp, $marca, 0, 0, 0, 0, $lw, $lh, $mw, $mh);
  // opacidade de 40%: aumenta o canal alfa de cada pixel
  for ($y = 0; $y < $lh; $y++) for ($x = 0; $x < $lw; $x++) {
    $c = imagecolorat($tmp, $x, $y); $a = ($c >> 24) & 127;
    if ($a >= 127) continue;
    imagesetpixel($tmp, $x, $y, ($c & 0xFFFFFF) | ((int)round(127 - (127 - $a) * 0.40) << 24));
  }
  imagealphablending($img, true);
  imagecopy($img, $tmp, (int)(($w - $lw) / 2), (int)(($h - $lh) / 2), 0, 0, $lw, $lh);
  imagedestroy($tmp);
}

/* Foto do site: no máximo 1920 px de largura, com marca d'água, no mesmo formato do arquivo */
function foto_com_marca($origem, $destino) {
  $img = abrir_imagem($origem);
  if (!$img) return false;
  $w = imagesx($img); $h = imagesy($img);
  if ($w > 1920) {
    $nh = (int)round($h * 1920 / $w);
    $nova = imagecreatetruecolor(1920, $nh);
    imagecopyresampled($nova, $img, 0, 0, 0, 0, 1920, $nh, $w, $h);
    imagedestroy($img); $img = $nova;
  }
  aplicar_marca($img);
  $ext = strtolower(pathinfo($destino, PATHINFO_EXTENSION));
  if ($ext === 'png') { imagesavealpha($img, true); $ok = imagepng($img, $destino, 6); }
  elseif ($ext === 'webp' && function_exists('imagewebp')) $ok = imagewebp($img, $destino, 82);
  else { imageinterlace($img, true); $ok = imagejpeg($img, $destino, 84); }
  imagedestroy($img);
  return $ok;
}

/* Miniatura 640x480 (recorte central) para os cartões da listagem */
function miniatura($origem, $destino) {
  $img = abrir_imagem($origem);
  if (!$img) return false;
  $w = imagesx($img); $h = imagesy($img); $tw = 640; $th = 480;
  $esc = max($tw / $w, $th / $h);
  $cw = (int)round($tw / $esc); $ch = (int)round($th / $esc);
  $mini = imagecreatetruecolor($tw, $th);
  imagefill($mini, 0, 0, imagecolorallocate($mini, 255, 255, 255));
  imagecopyresampled($mini, $img, 0, 0, (int)(($w - $cw) / 2), (int)(($h - $ch) / 2), $tw, $th, $cw, $ch);
  aplicar_marca($mini);
  @mkdir(dirname($destino), 0755, true);
  $ok = imagejpeg($mini, $destino, 78);
  imagedestroy($img); imagedestroy($mini);
  return $ok;
}

/* ---------- 1. Pasta de saída, arquivos fixos e fotos ---------- */
apagar_pasta($SAIDA);
mkdir($SAIDA, 0755, true);
copiar_pasta(RAIZ . '/assets', "$SAIDA/assets");
copiar_pasta(RAIZ . '/fotos', "$SAIDA/fotos");
if (is_dir(RAIZ . '/videos')) copiar_pasta(RAIZ . '/videos', "$SAIDA/videos");
$n_mini = 0;
foreach (glob(RAIZ . '/fotos/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $foto) {
  foto_com_marca($foto, "$SAIDA/fotos/" . basename($foto));
  if (miniatura($foto, $SAIDA . miniatura_de('/fotos/' . basename($foto)))) $n_mini++;
}

/* ---------- 2. Conferência dos imóveis ---------- */
$imoveis = todos_imoveis();
$numeros = [];
foreach ($imoveis as $i) {
  if ($i['id'] <= 0) { fwrite(STDERR, "AVISO: {$i['arquivo']} está sem número de código.\n"); }
  elseif (isset($numeros[$i['id']])) { fwrite(STDERR, "AVISO: o código {$i['codigo']} está repetido ({$numeros[$i['id']]} e {$i['arquivo']}). Troque o número de um deles no painel.\n"); }
  $numeros[$i['id']] = $i['arquivo'];
  foreach ($i['fotos'] as $f) if (!is_file(RAIZ . $f['src'])) fwrite(STDERR, "AVISO: foto não encontrada em {$i['codigo']}: {$f['src']}\n");
}

/* ---------- 3. Páginas ---------- */
renderizar('index', '/');
renderizar('404', '/404');
foreach (['anuncie' => 'anuncie-seu-imovel/', 'consorcio' => 'consorcio/', 'sobre' => 'sobre/', 'contato' => 'contato/'] as $p => $c) renderizar('pagina', "/$c", ['p' => $p]);

$urls = [['', '1.0'], ['imoveis/', '0.9'], ['imoveis/venda/', '0.9'], ['imoveis/aluguel/', '0.8'],
         ['anuncie-seu-imovel/', '0.6'], ['consorcio/', '0.5'], ['sobre/', '0.4'], ['contato/', '0.4']];
renderizar('busca', '/imoveis/');
renderizar('busca', '/imoveis/venda/', ['finalidade' => 'venda']);
renderizar('busca', '/imoveis/aluguel/', ['finalidade' => 'aluguel']);
$combos = [];
foreach (imoveis_ativos() as $i) $combos[$i['finalidade'] . '/' . slugify($i['tipo'])] = [$i['finalidade'], slugify($i['tipo'])];
foreach ($combos as $c => $par) { renderizar('busca', "/imoveis/$c/", ['finalidade' => $par[0], 'tipo' => $par[1]]); $urls[] = ["imoveis/$c/", '0.8']; }
foreach (array_keys(bairros_em_uso()) as $b) { renderizar('busca', '/bairro/' . slugify($b) . '/', ['bairro' => slugify($b)]); $urls[] = ['bairro/' . slugify($b) . '/', '0.7']; }

$publicos = imoveis_publicos();
foreach ($publicos as $i) renderizar('imovel', '/imovel/' . $i['slug'] . '/', ['slug' => $i['slug']]);

/* ---------- 4. Sitemap, robots, domínio ---------- */
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) $xml .= '  <url><loc>' . e(url_absoluta($u[0])) . '</loc><priority>' . $u[1] . "</priority></url>\n";
foreach ($publicos as $i) {
  $data = substr($i['atualizado'], 0, 10);
  $xml .= '  <url><loc>' . e(url_absoluta('imovel/' . $i['slug'] . '/')) . '</loc>' . (preg_match('/^\d{4}-\d\d-\d\d$/', $data) ? "<lastmod>$data</lastmod>" : '') . '<priority>' . ($i['status'] === 'ativo' ? '0.8' : '0.3') . "</priority></url>\n";
}
escrever('sitemap.xml', $xml . '</urlset>' . "\n");
escrever('robots.txt', "User-agent: *\nDisallow: /admin/\nAllow: /\n\nSitemap: " . url_absoluta('sitemap.xml') . "\n");
escrever('CNAME', preg_replace('~^https?://~', '', rtrim(cfg('url'), '/')) . "\n");
escrever('.nojekyll', '');

/* ---------- 5. Painel (Sveltia CMS) ---------- */
copiar_pasta(RAIZ . '/admin', "$SAIDA/admin");
$opcoes = function ($lista) { return array_values($lista); };
$num = function ($nome, $rotulo, $tipo = 'int', $extra = []) { return ['name' => $nome, 'label' => $rotulo, 'widget' => 'number', 'value_type' => $tipo, 'min' => 0, 'required' => false] + $extra; };
$painel = [
  'backend' => ['name' => 'github', 'repo' => $REPO, 'branch' => 'main',
    'commit_messages' => ['create' => 'Novo imóvel: {{slug}}', 'update' => 'Atualiza imóvel: {{slug}}', 'delete' => 'Remove imóvel: {{slug}}',
      'uploadMedia' => 'Envia foto: {{path}}', 'deleteMedia' => 'Remove foto: {{path}}']],
  'site_url' => cfg('url'),
  'display_url' => cfg('url'),
  'logo_url' => '/assets/favicon.svg',
  'media_folder' => 'fotos',
  'public_folder' => '/fotos',
  'media_libraries' => ['default' => ['config' => ['max_file_size' => 30000000,
    'transformations' => ['raster_image' => ['format' => 'webp', 'quality' => 82, 'width' => 1920, 'height' => 1920]]]]],
  'slug' => ['encoding' => 'ascii', 'clean_accents' => true],
  'collections' => [[
    'name' => 'imoveis', 'label' => 'Imóveis', 'label_singular' => 'Imóvel',
    'description' => 'Cada imóvel cadastrado aqui vira uma página no site em 1 a 2 minutos depois de salvar.',
    'folder' => 'imoveis', 'create' => true, 'delete' => true, 'format' => 'json', 'extension' => 'json',
    'identifier_field' => 'numero', 'slug' => 'imovel-{{numero}}',
    'summary' => cfg('prefixo') . '-{{numero}} · {{tipo}} · {{bairro}} · {{status}}',
    'sortable_fields' => ['numero', 'data', 'preco'],
    'view_filters' => [
      ['label' => 'Publicados', 'field' => 'status', 'pattern' => 'ativo'],
      ['label' => 'Rascunhos', 'field' => 'status', 'pattern' => 'rascunho'],
      ['label' => 'Vendidos', 'field' => 'status', 'pattern' => 'vendido'],
      ['label' => 'Alugados', 'field' => 'status', 'pattern' => 'alugado'],
    ],
    'fields' => [
      ['name' => 'numero', 'label' => 'Número do código', 'widget' => 'number', 'value_type' => 'int', 'min' => 1,
        'hint' => 'Ex.: 1 vira ' . codigo_imovel(1) . '. Use um número que ainda não foi usado.'],
      ['name' => 'status', 'label' => 'Situação', 'widget' => 'select', 'default' => 'rascunho', 'options' => [
        ['label' => 'Publicado no site', 'value' => 'ativo'], ['label' => 'Rascunho (não aparece no site)', 'value' => 'rascunho'],
        ['label' => 'Vendido', 'value' => 'vendido'], ['label' => 'Alugado', 'value' => 'alugado'], ['label' => 'Oculto', 'value' => 'inativo']]],
      ['name' => 'destaque', 'label' => 'Destaque na página inicial', 'widget' => 'boolean', 'default' => false, 'required' => false],
      ['name' => 'finalidade', 'label' => 'Finalidade', 'widget' => 'select', 'default' => 'venda',
        'options' => [['label' => 'Venda', 'value' => 'venda'], ['label' => 'Aluguel', 'value' => 'aluguel']]],
      ['name' => 'tipo', 'label' => 'Tipo do imóvel', 'widget' => 'select', 'default' => 'Casa', 'options' => $opcoes(cfg('tipos'))],
      ['name' => 'bairro', 'label' => 'Bairro', 'widget' => 'select', 'required' => false, 'options' => $opcoes(cfg('bairros')),
        'hint' => 'O bairro vira uma página própria no site ("Imóveis no bairro X"). Em outra cidade, deixe em branco.'],
      ['name' => 'condominio', 'label' => 'Condomínio ou edifício', 'widget' => 'string', 'required' => false],
      ['name' => 'cidade', 'label' => 'Cidade (só se não for ' . cfg('cidade') . ')', 'widget' => 'string', 'required' => false,
        'hint' => 'Deixe em branco para ' . cfg('cidade') . '.'],
      ['name' => 'uf', 'label' => 'Estado (sigla, só se não for ' . cfg('uf') . ')', 'widget' => 'string', 'required' => false,
        'hint' => 'Ex.: GO'],
      ['name' => 'titulo', 'label' => 'Título do anúncio (opcional)', 'widget' => 'string', 'required' => false,
        'hint' => 'Deixe em branco para o site criar um título automático, bom para o Google.'],
      $num('preco', 'Valor (R$)', 'float', ['hint' => 'Só números, sem pontos. No aluguel, o valor mensal.']),
      ['name' => 'mostrar_preco', 'label' => 'Mostrar o valor no site', 'widget' => 'boolean', 'default' => true, 'required' => false],
      $num('condominio_valor', 'Condomínio (R$ por mês)', 'float'),
      $num('iptu', 'IPTU (R$ por ano)', 'float'),
      $num('area_construida', 'Área construída ou privativa (m²)', 'float', ['hint' => 'Em apartamento, coloque a área privativa.']),
      $num('area_total', 'Área do terreno ou total (m²)', 'float'),
      $num('quartos', 'Quartos'), $num('suites', 'Suítes'), $num('banheiros', 'Banheiros'), $num('vagas', 'Vagas de garagem'),
      ['name' => 'caracteristicas', 'label' => 'Características', 'widget' => 'select', 'multiple' => true, 'required' => false, 'options' => $opcoes(cfg('caracteristicas'))],
      ['name' => 'descricao', 'label' => 'Descrição', 'widget' => 'text', 'required' => false,
        'hint' => 'Escreva como você apresentaria o imóvel. Linhas que começam com "- " viram uma lista.'],
      ['name' => 'fotos', 'label' => 'Fotos', 'widget' => 'image', 'multiple' => true, 'required' => false,
        'hint' => 'Arraste várias fotos de uma vez. A primeira é a capa; arraste para mudar a ordem.'],
      ['name' => 'video', 'label' => 'Vídeo (opcional)', 'widget' => 'string', 'required' => false, 'hint' => 'Cole o link do YouTube, ou o caminho de um vídeo da pasta videos do site (ex.: /videos/nome.mp4).'],
      ['name' => 'endereco', 'label' => 'Endereço (opcional)', 'widget' => 'string', 'required' => false,
        'hint' => 'Só aparece no site se você marcar a opção abaixo. Sem ela, o mapa mostra só o bairro.'],
      ['name' => 'mostrar_endereco', 'label' => 'Mostrar o endereço exato no site', 'widget' => 'boolean', 'default' => false, 'required' => false],
      ['name' => 'data', 'label' => 'Data do cadastro', 'widget' => 'datetime', 'default' => '{{now}}', 'required' => false],
    ],
  ]],
];
// JSON é YAML válido: o painel lê este arquivo como config.yml
escrever('admin/config.yml', json_encode($painel, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

$total = count($imoveis);
echo "Site gerado em _site: $total " . plural($total, 'imóvel', 'imóveis') . ' (' . count($publicos) . " no site), $n_mini " . plural($n_mini, 'miniatura', 'miniaturas') . ".\n";
if ($erros) { fwrite(STDERR, "$erros " . plural($erros, 'página com erro', 'páginas com erro') . ".\n"); exit(1); }
